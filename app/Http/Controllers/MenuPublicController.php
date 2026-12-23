<?php
namespace App\Http\Controllers;

use App\Montant;
use App\AccompagnementGrillade;
use App\StockService;
use App\Models\{TableRestaurant, Categorie, Produit, Commande, CommandeItem, Parametre};
use App\CategorieCommande;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MenuPublicController extends Controller
{
    public function index(string $uuid)
    {
        $table = TableRestaurant::where('uuid', $uuid)
            ->where('actif', true)
            ->firstOrFail();

        // ✅ Commandes actives sur cette table
        $commandesActives = Commande::where('table_id', $table->id)
            ->whereNotIn('statut', ['payee', 'annulee'])
            ->with(['items.produit'])
            ->latest()
            ->get();

        // ✅ Si commandes en cours → rediriger vers suivi multi-commandes
        if ($commandesActives->count() > 0) {
            return redirect()->route('menu.suivi_table', $uuid);
        }

        [$categories, $accompagnements, $categorieGrilladesId] = $this->categoriesEtAccompagnements();
        $grilladeProductIds = $categories->flatMap->produits
            ->filter(fn (Produit $produit) => CategorieCommande::produitEstPlatPrincipal($produit))
            ->pluck('id')->values();
        $accompagnementProductIds = $accompagnements->pluck('id')->values();

        $restaurant = $this->getRestaurantInfo();
        $commandeActive = null;

        return view('menu.index', compact('table', 'categories', 'accompagnements', 'categorieGrilladesId', 'grilladeProductIds', 'accompagnementProductIds', 'restaurant', 'commandeActive'));
    }
    public function suiviTable(string $uuid)
    {
        $table = TableRestaurant::where('uuid', $uuid)
            ->where('actif', true)
            ->firstOrFail();

        $commandesActives = Commande::where('table_id', $table->id)
            ->whereNotIn('statut', ['payee', 'annulee'])
            ->with(['items.produit'])
            ->latest()
            ->get();

        if ($commandesActives->count() === 0) {
            return redirect()->route('menu.index', $uuid);
        }

        // ✅ Charger tous les produits pour la modification
        [$categories, $accompagnements, $categorieGrilladesId] = $this->categoriesEtAccompagnements();
        $grilladeProductIds = $categories->flatMap->produits
            ->filter(fn (Produit $produit) => CategorieCommande::produitEstPlatPrincipal($produit))
            ->pluck('id')->values();
        $accompagnementProductIds = $accompagnements->pluck('id')->values();

        $restaurant = $this->getRestaurantInfo();

        return view('menu.suivi_table', compact(
            'table', 'commandesActives', 'restaurant', 'categories', 'accompagnements',
            'categorieGrilladesId', 'grilladeProductIds', 'accompagnementProductIds'
        ));
    }

    private function categoriesEtAccompagnements(): array
    {
        $categories = $this->categoriesMenu();
        $categorieGrillades = $categories->first(fn (Categorie $categorie) => CategorieCommande::estGrillades($categorie->nom));
        $categoriesAccompagnements = $categories->filter(fn (Categorie $categorie) => CategorieCommande::estAccompagnement($categorie->nom));
        $accompagnements = $categories->contains(fn (Categorie $categorie) => CategorieCommande::estPlatPrincipal($categorie->nom))
            ? $categoriesAccompagnements->flatMap->produits->values()
            : collect();
        $categories = $categories->reject(fn (Categorie $categorie) => $categoriesAccompagnements->contains('id', $categorie->id))->values();

        return [$categories, $accompagnements, $categorieGrillades?->id];
    }

    public function commander(Request $request)
    {
        $request->validate([
            'table_uuid'         => 'required|exists:tables_restaurant,uuid',
            'items'              => 'required|array|min:1',
            'items.*.produit_id' => 'required|distinct|exists:produits,id',
            'items.*.quantite'   => 'required|numeric|min:0.5|max:99',
            'items.*.notes'      => 'nullable|string|max:200',
            'notes'              => 'nullable|string|max:500',
        ]);

        $table = TableRestaurant::where('uuid', $request->table_uuid)->where('actif', true)->firstOrFail();

        DB::beginTransaction();
        try {
            $serveur = \App\Models\User::whereHas('role', fn($q) =>
                $q->whereIn('nom', ['admin', 'serveur'])
            )->first();

            if (!$serveur) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Aucun serveur disponible.'], 500);
            }

            $editToken = Str::random(64);
            $commande = Commande::create([
                'numero'    => Commande::genererNumero(),
                'table_id'  => $table->id,
                'client_id' => null,
                'user_id'   => $serveur->id,
                'type'      => 'sur_place',
                'statut'    => 'en_attente',
                'notes'     => $request->notes,
                'public_edit_token' => Hash::make($editToken),
            ]);

            $sousTotal = 0;
            $grilladeDansCommande = AccompagnementGrillade::contientGrillade(collect($request->items)->pluck('produit_id'));
            $platsDansCommande = AccompagnementGrillade::contientPlatsAfricainsFrancais(collect($request->items)->pluck('produit_id'));
            foreach ($request->items as $item) {
                $produit = Produit::whereKey($item['produit_id'])
                    ->where('disponible', true)
                    ->whereHas('categorie', fn ($query) => $query->where('actif', true))
                    ->firstOrFail();
                if ($produit->gerer_stock) {
                    $stockRestant = app(StockService::class)->reserver($produit, (float) $item['quantite'], $commande->id, $serveur->id, 'Réservation commande '.$commande->numero);
                    if ($stockRestant === null) {
                        DB::rollBack();
                        return response()->json(['success' => false, 'message' => $produit->nom.' : stock insuffisant. Disponible : '.($produit->stock?->quantite ?? 0).'.'], 422);
                    }
                }
                $prixUnitaire = AccompagnementGrillade::prixUnitaire($produit, $grilladeDansCommande, $platsDansCommande);
                $ligne = Montant::entierSuperieur($item['quantite'] * $prixUnitaire);
                $sousTotal += $ligne;

                CommandeItem::create([
                    'commande_id'   => $commande->id,
                    'produit_id'    => $produit->id,
                    'quantite'      => $item['quantite'],
                    'prix_unitaire' => $prixUnitaire,
                    'sous_total'    => $ligne,
                    'notes'         => $item['notes'] ?? null,
                    'stock_reserve' => $produit->gerer_stock,
                ]);
            }

            $commande->update([
                'sous_total' => Montant::entierSuperieur($sousTotal),
                'total'      => Montant::entierSuperieur($sousTotal),
                'remise'     => 0,
            ]);

            $table->update(['statut' => 'occupee']);

            \App\Models\Notification::notifier(
                '🛎 Commande client — Table ' . $table->numero,
                $commande->numero . ' · Table ' . $table->numero . ' · ' . count($request->items) . ' article(s)',
                ['cuisinier', 'serveur', 'admin'],
                'cuisine',
                '/cuisine'
            );

            DB::commit();

            return response()->json([
                'success'    => true,
                'message'    => 'Commande envoyée !',
                'numero'     => $commande->numero,
                'edit_token' => $editToken,
                'total'      => $commande->total,
                'suivi_url'  => route('menu.suivi_table', $table->uuid),
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return response()->json(['success' => false, 'message' => 'Impossible d’enregistrer la commande. Réessayez.'], 500);
        }
    }

    // ✅ Modifier une commande (seulement si en_attente)
    // public function modifierCommande(Request $request, string $numero)
    // {
    //     $commande = Commande::where('numero', $numero)
    //         ->with('items.produit')
    //         ->firstOrFail();

    //     // ✅ Autoriser modification si en_attente OU en_cuisson
    //     if (!in_array($commande->statut, ['en_attente', 'en_cuisson'])) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Cette commande ne peut plus être modifiée (statut : '.$commande->statut.').',
    //             'bloquee' => true,
    //         ], 422);
    //     }

    //     $request->validate([
    //         'mode'               => 'nullable|in:modifier,ajouter',
    //         'items'              => 'required|array|min:1',
    //         'items.*.produit_id' => 'required|exists:produits,id',
    //         'items.*.quantite'   => 'required|numeric|min:0',
    //         'items.*.notes'      => 'nullable|string|max:200',
    //     ]);

    //     DB::beginTransaction();
    //     try {
    //         $mode = $request->input('mode', 'modifier');

    //         if ($mode === 'modifier') {
    //             $commande->items()->delete();
    //         }

    //         foreach ($request->items as $item) {
    //             $produit    = Produit::findOrFail($item['produit_id']);
    //             $ligne      = $item['quantite'] * $produit->prix;

    //             CommandeItem::create([
    //                 'commande_id'   => $commande->id,
    //                 'produit_id'    => $produit->id,
    //                 'quantite'      => $item['quantite'],
    //                 'prix_unitaire' => $produit->prix,
    //                 'sous_total'    => $ligne,
    //                 'notes'         => $item['notes'] ?? null,
    //                 'statut'        => 'en_attente',
    //             ]);
    //         }

    //         if ($mode === 'ajouter' && $commande->statut === 'en_cuisson') {
    //             $commande->update([
    //                 'statut'             => 'en_attente',
    //                 'prise_en_charge_at' => null,
    //                 'prete_at'           => null,
    //             ]);
    //         }

    //         $commande->load('items');
    //         $commande->calculerTotal();

    //         $commande->update([
    //             'notes'      => $request->notes ?? $commande->notes,
    //         ]);

    //         \App\Models\Notification::notifier(
    //             $mode === 'ajouter' ? 'Ajout sur commande client' : 'Modification de commande client',
    //             $commande->numero.' · '.$commande->items->count().' article(s) au total',
    //             ['cuisinier', 'serveur', 'admin'],
    //             'cuisine',
    //             '/cuisine'
    //         );

    //         DB::commit();

    //         return response()->json([
    //             'success' => true,
    //             'message' => $mode === 'ajouter'
    //                 ? 'Articles ajoutés et renvoyés en cuisine.'
    //                 : 'Commande modifiée avec succès.',
    //         ]);

    //     } catch (\Exception $e) {
    //         DB::rollBack();
    //         return response()->json([
    //             'success' => false,
    //             'message' => $e->getMessage(),
    //         ], 500);
    //     }
    // }

    public function modifierCommande(Request $request, string $numero)
    {
        $commande = Commande::where('numero', $numero)->firstOrFail();

        $data = $request->validate([
            'mode'                => 'required|in:modifier,ajouter',
            'edit_token'          => 'required|string|size:64',
            'items'               => 'required|array|min:1',
            'items.*.produit_id'  => 'required|distinct|exists:produits,id',
            'items.*.quantite'    => 'required|numeric|min:0.5|max:99',
            'items.*.notes'       => 'nullable|string|max:255',
        ]);

        if (! $commande->public_edit_token || ! Hash::check($data['edit_token'], $commande->public_edit_token)) {
            abort(403, 'Autorisation de modification invalide.');
        }

        if ($data['mode'] === 'modifier' && ! in_array($commande->statut, ['en_attente', 'en_cuisson'], true)) {
            return response()->json(['success' => false, 'bloquee' => true, 'message' => 'Cette commande ne peut plus être modifiée.'], 409);
        }
        if ($data['mode'] === 'ajouter' && $commande->statut !== 'prete') {
            return response()->json(['success' => false, 'bloquee' => true, 'message' => 'L’ajout est disponible une fois la commande prête.'], 409);
        }

        DB::beginTransaction();
        try {
        $grilladeDansCommande = AccompagnementGrillade::contientGrillade(
            collect($data['items'])->pluck('produit_id')->merge($commande->items->pluck('produit_id'))
        );
        $platsDansCommande = AccompagnementGrillade::contientPlatsAfricainsFrancais(
            collect($data['items'])->pluck('produit_id')->merge($commande->items->pluck('produit_id'))
        );

        if ($data['mode'] === 'modifier') {
            // ── ÉDITION : uniquement tant que la commande est modifiable ──
            if (!in_array($commande->statut, ['en_attente', 'en_cuisson'], true)) {
                return response()->json([
                    'success' => false,
                    'bloquee' => true,
                    'message' => 'Cette commande ne peut plus être modifiée.',
                ], 409);
            }

            $statutCourant = $commande->statut;
            $payload = collect($data['items'])->keyBy('produit_id');

            // On ne touche QUE les lignes dans le statut courant de la commande
            // (par sécurité, au cas où des lignes à d'autres statuts existeraient)
            $lignesEditables = $commande->items()->where('statut', $statutCourant)->get();

            // Suppression des lignes retirées par l'utilisateur
            foreach ($lignesEditables as $ligne) {
                if (!$payload->has($ligne->produit_id)) {
                    app(StockService::class)->liberer($ligne, $commande->user_id, 'Article retiré de la commande '.$commande->numero);
                    $ligne->delete();
                } else {
                    app(StockService::class)->liberer($ligne, $commande->user_id, 'Ajustement panier commande '.$commande->numero);
                }
            }

            // Mise à jour / création
            foreach ($payload as $produitId => $item) {
                $ligne = $commande->items()
                    ->where('produit_id', $produitId)
                    ->where('statut', $statutCourant)
                    ->first();

                $produit = Produit::whereKey($produitId)->where('disponible', true)
                    ->whereHas('categorie', fn ($query) => $query->where('actif', true))->firstOrFail();
                if ($produit->gerer_stock && app(StockService::class)->reserver($produit, (float) $item['quantite'], $commande->id, $commande->user_id, 'Réservation commande '.$commande->numero) === null) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => $produit->nom.' : stock insuffisant.'], 422);
                }
                $prixUnitaire = AccompagnementGrillade::prixUnitaire($produit, $grilladeDansCommande, $platsDansCommande);

                if ($ligne) {
                    $ligne->update([
                        'quantite'      => $item['quantite'],
                        'prix_unitaire' => $prixUnitaire,
                        'sous_total'    => Montant::entierSuperieur($prixUnitaire * $item['quantite']),
                        'notes'         => $item['notes'] ?? null,
                        'stock_reserve' => $produit->gerer_stock,
                    ]);
                } else {
                    $commande->items()->create([
                        'produit_id'    => $produit->id,
                        'quantite'      => $item['quantite'],
                        'prix_unitaire' => $prixUnitaire,
                        'sous_total'    => Montant::entierSuperieur($prixUnitaire * $item['quantite']),
                        'notes'         => $item['notes'] ?? null,
                        'statut'        => $statutCourant,
                        'stock_reserve' => $produit->gerer_stock,
                    ]);
                }
            }

        } else {
            // ── AJOUT DE COMPLÉMENT : uniquement une fois la commande "prête" ──
            if ($commande->statut !== 'prete') {
                return response()->json([
                    'success' => false,
                    'bloquee' => true,
                    'message' => 'L\'ajout de plats est disponible une fois la commande prête.',
                ], 409);
            }

            // On NE touche PAS aux articles déjà là : ils gardent leur statut "prete"
            foreach ($data['items'] as $item) {
                $produit = Produit::whereKey($item['produit_id'])->where('disponible', true)
                    ->whereHas('categorie', fn ($query) => $query->where('actif', true))->firstOrFail();
                if ($produit->gerer_stock && app(StockService::class)->reserver($produit, (float) $item['quantite'], $commande->id, $commande->user_id, 'Réservation commande '.$commande->numero) === null) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => $produit->nom.' : stock insuffisant.'], 422);
                }
                $prixUnitaire = AccompagnementGrillade::prixUnitaire($produit, $grilladeDansCommande, $platsDansCommande);
                $commande->items()->create([
                    'produit_id'    => $produit->id,
                    'quantite'      => $item['quantite'],
                    'prix_unitaire' => $prixUnitaire,
                    'sous_total'    => Montant::entierSuperieur($prixUnitaire * $item['quantite']),
                    'notes'         => $item['notes'] ?? null,
                    'statut'        => 'en_attente',
                    'stock_reserve' => $produit->gerer_stock,
                ]);
            }

            // Renvoi automatique en cuisine
            $commande->update([
                'statut'             => 'en_attente',
                'prise_en_charge_at' => null,
                'prete_at'           => null,
            ]);
        }

        $commande->refresh();
        $commande->update([
            'total' => Montant::entierSuperieur($commande->items->sum('sous_total')),
        ]);
        DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return response()->json(['success' => false, 'message' => 'Impossible de mettre à jour la commande. Réessayez.'], 500);
        }

        return response()->json([
            'success' => true,
            'message' => $data['mode'] === 'ajouter'
                ? 'Complément envoyé en cuisine.'
                : 'Commande modifiée.',
        ]);
    }
    // ✅ Polling statut des commandes d'une table
    public function statutCommandes(string $uuid)
    {
        $table = TableRestaurant::where('uuid', $uuid)->firstOrFail();

        $commandes = Commande::where('table_id', $table->id)
            ->whereNotIn('statut', ['payee', 'annulee'])
            ->with(['items.produit'])
            ->latest()
            ->get()
            ->map(fn($c) => [
                'id'         => $c->id,
                'numero'     => $c->numero,
                'statut'     => $c->statut,
                // ✅ Recalculer depuis les items pour être sûr
                'total'      => Montant::entierSuperieur($c->items->sum('sous_total')),
                'sous_total' => Montant::entierSuperieur($c->items->sum('sous_total')),
                'modifiable' => in_array($c->statut, ['en_attente', 'en_cuisson']),
                'minutes'    => $c->created_at->diffInMinutes(now()),
                'items'      => $c->items->map(fn($i) => [
                    'produit_id'    => $i->produit_id,
                    'nom'           => $i->produit->nom,
                    'prix_unitaire' => (float) $i->prix_unitaire,
                    'quantite'      => (float) $i->quantite,
                    'sous_total'    => (float) $i->sous_total,
                    'statut'        => $i->statut,
                ]),
            ]);

        return response()->json([
            'commandes' => $commandes,
            'count'     => $commandes->count(),
        ]);
    }

    public function suivi(string $numero)
    {
        $commande = Commande::where('numero', $numero)
            ->with(['items.produit', 'table'])
            ->firstOrFail();

        $restaurant = $this->getRestaurantInfo();

        return view('menu.suivi', compact('commande', 'restaurant'));
    }

    private function getRestaurantInfo(): array
    {
        return [
            'nom'     => Parametre::get('restaurant_nom', 'OASIS LOUNGE BAR'),
            'adresse' => Parametre::get('restaurant_adresse', ''),
            'tel'     => Parametre::get('restaurant_tel', ''),
            'monnaie' => Parametre::get('monnaie_symbole', 'F'),
        ];
    }

    private function categoriesMenu()
    {
        return Categorie::with([
            'produits.stock',
            'produits' => function ($query) {
                $query->where('disponible', true)
                    ->where(function ($query) {
                        $query->where('gerer_stock', false)
                            ->orWhereHas('stock', fn ($stock) => $stock->where('quantite', '>=', 0.5));
                    })
                    ->orderBy('ordre');
            },
        ])
            ->where('actif', true)
            ->orderBy('ordre')
            ->get()
            ->filter(fn ($categorie) => $categorie->produits->isNotEmpty())
            ->values();
    }
}
