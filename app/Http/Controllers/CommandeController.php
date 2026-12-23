<?php
namespace App\Http\Controllers;

use App\Montant;
use App\BusinessDay;
use App\AccompagnementGrillade;
use App\StockService;
use App\Models\{Commande, CommandeItem, TableRestaurant, Client, Produit, Notification, Pack};
use App\Models\HotelStay;
use App\Models\HotelStayOrder;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CommandeController extends Controller
{
    public function index(Request $request)
    {
        $dates = $request->validate([
            'debut' => 'nullable|date_format:Y-m-d',
            'fin' => 'nullable|date_format:Y-m-d',
        ]);
        $businessDate = BusinessDay::today()->toDateString();
        $debut = $dates['debut'] ?? $businessDate;
        $fin = $dates['fin'] ?? $businessDate;

        $query = Commande::with(['table', 'serveur', 'client', 'items', 'hotelStayOrder.stay.room', 'hotelStayOrder.stay.customer'])
            ->orderByRaw("FIELD(statut,'en_attente','en_cuisson','prete','servie','payee','annulee')")
            ->latest();

        BusinessDay::constrain($query, 'created_at', $debut, $fin);

        // Filtre statut
        if ($request->filled('statut') && $request->statut !== 'tous') {
            $query->where('statut', $request->statut);
        }

        // Filtre recherche
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('numero', 'like', "%{$s}%")
                ->orWhereHas('table', fn($t) => $t->where('numero', 'like', "%{$s}%"))
                ->orWhereHas('serveur', fn($u) => $u->where('name', 'like', "%{$s}%"));
            });
        }

        $commandes = $query->paginate(15)->withQueryString();

        return view('commandes.index', compact('commandes', 'debut', 'fin', 'businessDate'));
    }

    public function poll(Request $request)
    {
        $dates = $request->validate([
            'debut' => 'nullable|date_format:Y-m-d',
            'fin' => 'nullable|date_format:Y-m-d',
        ]);
        $businessDate = BusinessDay::today()->toDateString();
        $debut = $dates['debut'] ?? $businessDate;
        $fin = $dates['fin'] ?? $businessDate;

        $query = Commande::with(['table', 'serveur', 'client', 'hotelStayOrder.stay.room', 'hotelStayOrder.stay.customer'])
            ->withCount('items')
            ->latest();

        BusinessDay::constrain($query, 'created_at', $debut, $fin);

        $commandes = $query
            ->get()
            ->map(fn ($commande) => [
                'id' => $commande->id,
                'numero' => $commande->numero,
                'statut' => $commande->statut,
                'type' => $commande->type,
                'total' => $commande->total,
                'created_at' => $commande->created_at,
                'business_date' => $commande->business_date,
                'table' => $commande->table,
                'serveur' => $commande->serveur,
                'client' => $commande->client,
                'items_count' => $commande->items_count,
            ]);

        return response()->json($commandes);
    }

    public function create()
    {
        $tables   = TableRestaurant::where('actif', true)->orderBy('numero')->get();
        $produits = Produit::with(['categorie', 'stock'])
            ->where('disponible', true)
            ->orderBy('ordre')
            ->get()
            ->groupBy('categorie.nom');
        $clients  = Client::orderBy('nom')->get(['id', 'nom', 'telephone']);
        $sejours  = HotelStay::with(['room', 'customer'])->where('statut', 'en_cours')->orderBy('arrive_at')->get();
        $packs = Pack::where('disponible', true)
            ->with(['produits' => fn ($query) => $query
                ->where('disponible', true)
                ->whereHas('categorie', fn ($categorie) => $categorie->where('actif', true))])
            ->latest()
            ->get()
            ->filter(fn ($pack) => $pack->produits->count() >= 2)
            ->values();

        return view('commandes.create', compact('tables', 'produits', 'clients', 'sejours', 'packs'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'type'     => 'required|in:sur_place,emporter,livraison',
            'table_id' => ['nullable', Rule::requiredIf(fn () => $request->input('type') === 'sur_place' && ! $request->filled('hotel_stay_id')), 'exists:tables_restaurant,id'],
            'hotel_stay_id' => ['nullable', Rule::exists('hotel_stays', 'id')->where('statut', 'en_cours')],
            'client_id' => 'nullable|exists:clients,id',
            'cuisinier_id' => 'nullable|exists:users,id',
            'livreur_id' => 'nullable|exists:users,id',
            'frais_livraison' => 'nullable|numeric|min:0|max:10000000',
            'notes' => 'nullable|string|max:2000',
            'items'    => 'required_without:packs|array|min:1',
            'items.*.produit_id' => 'required|distinct|exists:produits,id',
            'items.*.quantite'   => 'required|numeric|min:0.5|max:99',
            'items.*.notes'      => 'nullable|string|max:255',
            'packs' => 'required_without:items|array|min:1',
            'packs.*.pack_id' => 'required|distinct|exists:packs,id',
            'packs.*.quantite' => 'required|integer|min:1|max:99',
            'packs.*.notes' => 'nullable|string|max:255',
        ]);

        $items = $data['items'] ?? [];
        $packSelections = $data['packs'] ?? [];
        DB::beginTransaction();
        try {
            $hotelStay = null;
            if ($request->filled('hotel_stay_id')) {
                $hotelStay = HotelStay::whereKey($request->integer('hotel_stay_id'))->lockForUpdate()->first();
                if (! $hotelStay || $hotelStay->statut !== 'en_cours') {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Le séjour sélectionné n’est plus actif.'], 422);
                }
            }

            $directProductIds = collect($items)->pluck('produit_id');
            $grilladeDansCommande = AccompagnementGrillade::contientGrillade($directProductIds);
            $platsDansCommande = AccompagnementGrillade::contientPlatsAfricainsFrancais($directProductIds);
            $orderLines = [];

            foreach ($items as $item) {
                $produit = Produit::whereKey($item['produit_id'])->where('disponible', true)
                    ->whereHas('categorie', fn ($query) => $query->where('actif', true))->first();
                if (! $produit) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => 'Un produit de la commande n’est plus disponible.'], 422);
                }

                $prixUnitaire = AccompagnementGrillade::prixUnitaire($produit, $grilladeDansCommande, $platsDansCommande);
                $quantite = (float) $item['quantite'];
                $orderLines[] = [
                    'produit' => $produit,
                    'quantite' => $quantite,
                    'prix_unitaire' => $prixUnitaire,
                    'sous_total' => Montant::entierSuperieur($quantite * $prixUnitaire),
                    'notes' => $item['notes'] ?? null,
                    'pack_nom' => null,
                    'pack_instance' => null,
                ];
            }

            $packIds = collect($packSelections)->pluck('pack_id')->map(fn ($id) => (int) $id);
            $packsById = Pack::whereIn('id', $packIds)
                ->where('disponible', true)
                ->with(['produits.categorie'])
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($packsById->count() !== count($packSelections)) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => 'Un pack sélectionné n’est plus disponible.'], 422);
            }

            foreach ($packSelections as $selection) {
                $pack = $packsById->get((int) $selection['pack_id']);
                $composants = $pack->produits->filter(
                    fn ($produit) => $produit->disponible && $produit->categorie?->actif
                )->values();

                if ($composants->count() < 2 || $composants->count() !== $pack->produits->count()) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Le pack « '.$pack->nom.' » contient un produit indisponible.',
                    ], 422);
                }

                $nombrePacks = (int) $selection['quantite'];
                $prixTotalPack = Montant::entierSuperieur($pack->prix) * $nombrePacks;
                $poids = $composants->map(
                    fn ($produit) => max(0, (float) $produit->prix * (float) $produit->pivot->quantite)
                );
                $poidsTotal = $poids->sum();
                if ($poidsTotal <= 0) {
                    $poids = $composants->map(fn ($produit) => (float) $produit->pivot->quantite);
                    $poidsTotal = $poids->sum();
                }

                $resteARepartir = $prixTotalPack;
                $packInstance = (string) \Illuminate\Support\Str::uuid();
                foreach ($composants as $index => $produit) {
                    $quantiteParPack = (float) $produit->pivot->quantite;
                    $quantiteTotale = $quantiteParPack * $nombrePacks;
                    $sousTotal = $index === $composants->count() - 1
                        ? $resteARepartir
                        : (int) floor($prixTotalPack * $poids->get($index) / $poidsTotal);
                    $resteARepartir -= $sousTotal;

                    $orderLines[] = [
                        'produit' => $produit,
                        'quantite' => $quantiteTotale,
                        'prix_unitaire' => $quantiteTotale > 0 ? round($sousTotal / $quantiteTotale, 2) : 0,
                        'sous_total' => $sousTotal,
                        'notes' => $selection['notes'] ?? null,
                        'pack_nom' => $pack->nom,
                        'pack_instance' => $packInstance,
                    ];
                }
            }

            $stockItems = array_map(fn ($line) => [
                'produit_id' => $line['produit']->id,
                'quantite' => $line['quantite'],
            ], $orderLines);
            if ($messageStock = $this->verifierDisponibiliteStock($stockItems)) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => $messageStock], 422);
            }

            $commande = Commande::create([
                'numero'        => Commande::genererNumero(),
                'table_id'      => $request->table_id,
                'client_id'     => $request->client_id,
                'user_id'       => auth()->id(),
                'cuisinier_id'  => $request->cuisinier_id ?: null,
                'livreur_id'    => $request->livreur_id ?: null,
                'frais_livraison' => Montant::entierSuperieur($request->frais_livraison ?: 0),
                'type'          => $request->type,
                'statut'        => 'en_attente',
                'vague_actuelle'  => 1,
                'notes'         => $request->notes,
            ]);

            $sousTotal = 0;
            foreach ($orderLines as $line) {
                $produit = $line['produit'];
                $erreurStock = $this->reserverQuantiteProduit($produit, $line['quantite'], $commande->id, 'Réservation commande '.$commande->numero);
                if ($erreurStock) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => $erreurStock], 422);
                }
                $sousTotal += $line['sous_total'];

                CommandeItem::create([
                    'commande_id'   => $commande->id,
                    'produit_id'    => $produit->id,
                    'quantite'      => $line['quantite'],
                    'prix_unitaire' => $line['prix_unitaire'],
                    'sous_total'    => $line['sous_total'],
                    'notes'         => $line['notes'],
                    'pack_nom'      => $line['pack_nom'],
                    'pack_instance' => $line['pack_instance'],
                    'statut'        => 'en_attente',
                    'stock_reserve' => $produit->gerer_stock,
                    'vague'         => 1,
                ]);
            }

            $commande->update([
                'sous_total' => $sousTotal,
                'total'      => Montant::entierSuperieur($sousTotal + ($request->frais_livraison ?: 0)),
                'remise'     => 0,
            ]);

            if ($hotelStay) {
                HotelStayOrder::create([
                    'hotel_stay_id' => $hotelStay->id,
                    'commande_id' => $commande->id,
                    'imputed_by' => auth()->id(),
                ]);
            }

            // Occuper la table
            if ($request->table_id) {
                TableRestaurant::find($request->table_id)
                    ->update(['statut' => 'occupee']);
            }

            DB::commit();

            // Notifier la cuisine
            \App\Models\Notification::notifier(
                'Nouvelle commande',
                'Commande '.$commande->numero.' — '.$commande->items->count().' article(s)',
                ['cuisinier', 'admin'],
                'cuisine',
                '/cuisine'
            );

            return response()->json([
                'success' => true,
                'message' => 'Commande '.$commande->numero.' créée.',
                'commande_id' => $commande->id,
            ]);

        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
            return response()->json(['success' => false, 'message' => 'Impossible d’enregistrer la commande. Réessayez.'], 500);
        }
    }

    public function show(Commande $commande)
    {
        $commande->load(['table', 'serveur', 'client', 'items.produit', 'paiement', 'hotelStayOrder.stay.room', 'hotelStayOrder.stay.customer']);

        if (request()->expectsJson() || request()->wantsJson() || request()->ajax()) {
            return response()->json($commande);
        }

        // Charger les produits pour la vue show (ajout d'articles)
        $produits = \App\Models\Produit::with(['categorie', 'stock'])
            ->where('disponible', true)
            ->orderBy('ordre')
            ->get();

        return view('commandes.show', compact('commande', 'produits'));
    }

    // public function update(Request $request, Commande $commande)
    // {
    //     // Ajout d'articles à une commande existante
    //     if ($request->has('items')) {
    //         DB::beginTransaction();
    //         try {
    //             foreach ($request->items as $item) {
    //                 $produit = Produit::findOrFail($item['produit_id']);
    //                 $existing = $commande->items()
    //                     ->where('produit_id', $produit->id)->first();

    //                 if ($existing) {
    //                     $existing->update([
    //                         'quantite'  => $existing->quantite + $item['quantite'],
    //                         'sous_total'=> ($existing->quantite + $item['quantite']) * $existing->prix_unitaire,
    //                     ]);
    //                 } else {
    //                     CommandeItem::create([
    //                         'commande_id'   => $commande->id,
    //                         'produit_id'    => $produit->id,
    //                         'quantite'      => $item['quantite'],
    //                         'prix_unitaire' => $produit->prix,
    //                         'sous_total'    => $item['quantite'] * $produit->prix,
    //                         'notes'         => $item['notes'] ?? null,
    //                     ]);
    //                 }
    //             }
    //             $commande->calculerTotal();
    //             DB::commit();
    //             $this->notifierModificationCuisine($commande);
    //             return response()->json(['success' => true, 'message' => 'Articles ajoutés.']);
    //         } catch (\Exception $e) {
    //             DB::rollBack();
    //             return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    //         }
    //     }

    //     // Changement de statut
    //     if ($request->has('statut')) {
    //         $user = auth()->user();
    //         if ($user && $user->hasRole('cuisinier') && ! $commande->canBeManagedBy($user) && ! $user->hasRole('admin')) {
    //             return response()->json([
    //                 'success' => false,
    //                 'message' => 'Cette commande ne vous est pas attribuée.',
    //             ], 403);
    //         }

    //         $commande->update(['statut' => $request->statut]);

    //         // Libérer la table si payée ou annulée
    //         if (in_array($request->statut, ['payee', 'annulee']) && $commande->table_id) {
    //             $autresCommandes = Commande::where('table_id', $commande->table_id)
    //                 ->whereNotIn('statut', ['payee', 'annulee'])
    //                 ->where('id', '!=', $commande->id)
    //                 ->count();

    //             if ($autresCommandes === 0) {
    //                 TableRestaurant::find($commande->table_id)
    //                     ->update(['statut' => 'libre']);
    //             }
    //         }

    //         return response()->json(['success' => true, 'message' => 'Statut mis à jour.']);
    //     }

    //     return response()->json(['success' => false, 'message' => 'Aucune action.'], 400);
    // }

    public function destroy(Request $request, Commande $commande)
    {
        // ✅ Annulation possible UNIQUEMENT si la commande n'a encore jamais
        // été envoyée en cuisine — même si elle est repassée à "en_attente"
        // suite à l'ajout d'un complément après avoir été "prête".
        if ($commande->statut !== 'en_attente' || $commande->deja_envoyee_cuisine) {
            return response()->json([
                'success' => false,
                'message' => $commande->deja_envoyee_cuisine
                    ? 'Cette commande a déjà été transmise en cuisine et ne peut plus être annulée.'
                    : 'Cette commande ne peut plus être annulée (statut : '.$commande->statut.').',
            ], 422);
        }

        $validated = $request->validate([
            'motif_annulation' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($commande, $validated) {
            foreach ($commande->items as $item) {
                app(StockService::class)->liberer($item, auth()->id(), 'Libération commande annulée '.$commande->numero);
            }
            $commande->update([
                'statut'           => 'annulee',
                'motif_annulation' => $validated['motif_annulation'] ?: null,
            ]);
            if ($commande->table_id) {
                TableRestaurant::find($commande->table_id)?->update(['statut' => 'libre']);
            }
        });

        return response()->json(['success' => true, 'message' => 'Commande annulée.']);
    }
    // Supprimer un article
   public function removeItem(Commande $commande, CommandeItem $item)
    {
        if ($item->commande_id !== $commande->id) {
            abort(404);
        }

        // Un article n'est supprimable QUE tant qu'il n'a jamais quitté
        // 'en_attente' — dès qu'il a été envoyé en cuisine (statut synchronisé
        // vers en_cuisson au moment de l'envoi), il est figé définitivement,
        // que ce soit un article de la commande initiale ou d'un complément.
        if ($item->statut !== 'en_attente') {
            return response()->json([
                'success' => false,
                'bloquee' => true,
                'message' => 'Cet article a déjà été transmis en cuisine et ne peut plus être retiré.',
            ], 422);
        }

        // Sécurité supplémentaire : la commande elle-même doit être en_attente
        // (sinon incohérence — normalement déjà garanti par le check ci-dessus)
        if ($commande->statut !== 'en_attente') {
            return response()->json([
                'success' => false,
                'bloquee' => true,
                'message' => 'Cette commande ne peut plus être modifiée à ce stade.',
            ], 422);
        }

        $removed = DB::transaction(function () use ($item, $commande) {
            $commandeVerrouillee = Commande::whereKey($commande->id)->lockForUpdate()->first();
            if (! $commandeVerrouillee || $commandeVerrouillee->statut !== 'en_attente') {
                return false;
            }

            $items = $commandeVerrouillee->items()
                ->when($item->pack_instance, fn ($query) => $query->where('pack_instance', $item->pack_instance))
                ->when(! $item->pack_instance, fn ($query) => $query->whereKey($item->id))
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty() || $items->contains(fn ($line) => $line->statut !== 'en_attente')) {
                return false;
            }

            foreach ($items as $line) {
                app(StockService::class)->liberer($line, auth()->id(), 'Article retiré de la commande '.$commande->numero);
                $line->delete();
            }

            return true;
        });

        if (! $removed) {
            return response()->json([
                'success' => false,
                'bloquee' => true,
                'message' => 'Le pack ou l’article a déjà été transmis en cuisine et ne peut plus être retiré.',
            ], 422);
        }

        $commande->calculerTotal();
        $this->notifierModificationCuisine($commande);
        return response()->json([
            'success' => true,
            'message' => $item->pack_instance ? 'Pack retiré.' : 'Article retiré.',
            'total' => $commande->total,
        ]);
    }

    private function notifierModificationCuisine(Commande $commande): void
    {
        if (! in_array($commande->statut, ['en_attente', 'en_cuisson'], true)) {
            return;
        }

        if (! $commande->cuisinier_id) {
            return;
        }

        Notification::create([
            'type' => 'cuisine',
            'titre' => 'Modification de commande',
            'message' => 'La commande '.$commande->numero.' a été modifiée. Vérifiez les changements rapidement.',
            'icone' => 'fire',
            'couleur' => 'warning',
            'lien' => '/cuisine',
            'roles' => ['cuisinier'],
            'user_id' => $commande->cuisinier_id,
            'lue' => false,
        ]);
    }

    private function verifierDisponibiliteStock(array $items, ?Commande $commande = null): ?string
    {
        $quantites = [];
        if ($commande) {
            foreach ($commande->items as $itemExistant) {
                if (! $itemExistant->stock_reserve) {
                    $quantites[$itemExistant->produit_id] = ($quantites[$itemExistant->produit_id] ?? 0) + (float) $itemExistant->quantite;
                }
            }
        }
        foreach ($items as $item) {
            $id = (int) $item['produit_id'];
            $quantites[$id] = ($quantites[$id] ?? 0) + (float) $item['quantite'];
        }
        foreach ($quantites as $produitId => $quantiteDemandee) {
            $produit = Produit::find($produitId);
            if (! $produit || ! $produit->gerer_stock) continue;
            $stock = \App\Models\Stock::where('produit_id', $produitId)->lockForUpdate()->first();
            $disponible = (float) ($stock?->quantite ?? 0);
            if ($disponible < $quantiteDemandee) {
                return $produit->nom.' : quantité insuffisante. Disponible : '.$disponible.' '.($stock?->unite ?? 'unité(s)').'.';
            }
        }
        return null;
    }

    private function reserverQuantiteProduit(Produit $produit, float $quantite, int $commandeId, string $motif): ?string
    {
        if (! $produit->gerer_stock) return null;
        $stockRestant = app(StockService::class)->reserver($produit, $quantite, $commandeId, auth()->id(), $motif);
        if ($stockRestant === null) {
            $stock = \App\Models\Stock::where('produit_id', $produit->id)->first();
            return $produit->nom.' : quantitÃ© insuffisante. Disponible : '.($stock?->quantite ?? 0).' '.($stock?->unite ?? 'unitÃ©(s)').'.';
        }
        return null;
    }

    // Transitions valides : clé = statut actuel, valeur = statuts autorisés à suivre
    private const TRANSITIONS_AUTORISEES = [
        'en_attente' => ['en_cuisson', 'annulee'],
        'en_cuisson' => ['prete'],              // ❌ plus d'annulation possible ici
        'prete'      => ['servie'],             // ❌ plus d'annulation possible ici (le retour à en_attente se fait via l'ajout d'articles, pas via ce endpoint)
        'servie'     => ['payee'],
        'payee'      => [],
        'annulee'    => [],
    ];

    public function update(Request $request, Commande $commande)
    {
        // ── AJOUT D'ARTICLES ──────────────────────────────────
        if ($request->has('items')) {

            $statutActuel = $commande->statut;

            // Cas bloqué : commande en cuisson, servie, payée ou annulée
            if (!in_array($statutActuel, ['en_attente', 'prete'], true)) {
                return response()->json([
                    'success' => false,
                    'bloquee' => true,
                    'message' => 'Cette commande ne peut plus être modifiée à ce stade.',
                ], 422);
            }

            $request->validate([
                'items'               => 'required|array|min:1',
                'items.*.produit_id'  => 'required|exists:produits,id',
                'items.*.quantite'    => 'required|numeric|min:0.5',
                'items.*.notes'       => 'nullable|string|max:255',
            ]);

            DB::beginTransaction();
            try {
                $grilladeDansCommande = AccompagnementGrillade::contientGrillade(
                    collect($request->items)->pluck('produit_id')->merge($commande->items->pluck('produit_id'))
                );
                $platsDansCommande = AccompagnementGrillade::contientPlatsAfricainsFrancais(
                    collect($request->items)->pluck('produit_id')->merge($commande->items->pluck('produit_id'))
                );
                if ($messageStock = $this->verifierDisponibiliteStock($request->items, $commande)) {
                    DB::rollBack();
                    return response()->json(['success' => false, 'message' => $messageStock], 422);
                }

                foreach ($commande->items as $itemExistant) {
                    if (! $itemExistant->stock_reserve && $itemExistant->produit->gerer_stock) {
                        $erreurStock = $this->reserverQuantiteProduit($itemExistant->produit, (float) $itemExistant->quantite, $commande->id, 'Réservation commande '.$commande->numero);
                        if ($erreurStock) {
                            DB::rollBack();
                            return response()->json(['success' => false, 'message' => $erreurStock], 422);
                        }
                        $itemExistant->update(['stock_reserve' => true]);
                    }
                }

                if ($statutActuel === 'en_attente') {
                    // ── Cas 1 : la commande n'a pas encore été envoyée en cuisine.
                    // Modification "normale" : on fusionne avec les lignes existantes
                    // de la vague en cours.
                    foreach ($request->items as $item) {
                        $produit = Produit::findOrFail($item['produit_id']);
                        $erreurStock = $this->reserverQuantiteProduit($produit, (float) $item['quantite'], $commande->id, 'Réservation commande '.$commande->numero);
                        if ($erreurStock) {
                            DB::rollBack();
                            return response()->json(['success' => false, 'message' => $erreurStock], 422);
                        }
                        $existing = $commande->items()
                            ->where('produit_id', $produit->id)
                            ->where('vague', $commande->vague_actuelle)
                            ->first();

                        if ($existing) {
                            $nouvelleQte = $existing->quantite + $item['quantite'];
                            $prixUnitaire = Montant::entierSuperieur($existing->prix_unitaire);
                            $existing->update([
                                'prix_unitaire' => $prixUnitaire,
                                'quantite'   => $nouvelleQte,
                                'sous_total' => Montant::entierSuperieur($nouvelleQte * $prixUnitaire),
                                'stock_reserve' => $produit->gerer_stock || $existing->stock_reserve,
                            ]);
                        } else {
                            $prixUnitaire = AccompagnementGrillade::prixUnitaire($produit, $grilladeDansCommande, $platsDansCommande);
                            CommandeItem::create([
                                'commande_id'   => $commande->id,
                                'produit_id'    => $produit->id,
                                'quantite'      => $item['quantite'],
                                'prix_unitaire' => $prixUnitaire,
                                'sous_total'    => Montant::entierSuperieur($item['quantite'] * $prixUnitaire),
                                'notes'         => $item['notes'] ?? null,
                                'statut'        => 'en_attente',
                                'stock_reserve' => $produit->gerer_stock,
                                'vague'         => $commande->vague_actuelle,
                            ]);
                        }
                    }

                    $message = 'Articles ajoutés.';

                } else {
                    // ── Cas 2 : commande "prête" → NOUVELLE VAGUE.
                    // Les articles déjà présents (vague précédente, statut 'prete')
                    // restent figés : on ne les touche jamais ici.
                    $nouvelleVague = $commande->vague_actuelle + 1;

                    foreach ($request->items as $item) {
                        $produit = Produit::findOrFail($item['produit_id']);
                        $erreurStock = $this->reserverQuantiteProduit($produit, (float) $item['quantite'], $commande->id, 'Réservation commande '.$commande->numero);
                        if ($erreurStock) {
                            DB::rollBack();
                            return response()->json(['success' => false, 'message' => $erreurStock], 422);
                        }
                        $prixUnitaire = AccompagnementGrillade::prixUnitaire($produit, $grilladeDansCommande, $platsDansCommande);
                        CommandeItem::create([
                            'commande_id'   => $commande->id,
                            'produit_id'    => $produit->id,
                            'quantite'      => $item['quantite'],
                            'prix_unitaire' => $prixUnitaire,
                            'sous_total'    => Montant::entierSuperieur($item['quantite'] * $prixUnitaire),
                            'notes'         => $item['notes'] ?? null,
                            'statut'        => 'en_attente',
                            'stock_reserve' => $produit->gerer_stock,
                            'vague'         => $nouvelleVague,
                        ]);
                    }

                    // Nouveau cycle cuisine, uniquement pour cette vague.
                    // Les anciens articles gardent leur statut 'prete'.
                    $commande->update([
                        'statut'             => 'en_attente',
                        'vague_actuelle'     => $nouvelleVague,
                        'prise_en_charge_at' => null,
                        'prete_at'           => null,
                    ]);

                    $message = 'Complément envoyé en cuisine (vague '.$nouvelleVague.').';
                }

                $commande->calculerTotal();
                DB::commit();
                $this->notifierModificationCuisine($commande);

                return response()->json(['success' => true, 'message' => $message]);

            } catch (\Exception $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
        }

        // ── CHANGEMENT DE STATUT ──────────────────────────────
        if ($request->has('statut')) {
            $request->validate([
                'statut' => 'required|in:en_attente,en_cuisson,prete,servie,payee,annulee',
            ]);

            $user = auth()->user();
            $nouveauStatut = $request->statut;
            $statutActuel  = $commande->statut;

            $estCuisineOuAdmin = $user && ($user->hasPermission('kitchen.manage') || $user->hasPermission('orders.manage'));
            $estServeurQuiSert = $user && $user->hasPermission('orders.manage')
                && $statutActuel === 'prete' && $nouveauStatut === 'servie';

            if (!$estCuisineOuAdmin && !$estServeurQuiSert) {
                return response()->json([
                    'success' => false,
                    'message' => 'Vous ne pouvez pas effectuer cette transition.',
                ], 403);
            }

            if ($user->hasPermission('kitchen.manage') && !$user->hasPermission('orders.manage') && !$commande->canBeManagedBy($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cette commande ne vous est pas attribuée.',
                ], 403);
            }

            $transitionsPossibles = self::TRANSITIONS_AUTORISEES[$statutActuel] ?? [];
            if (!in_array($nouveauStatut, $transitionsPossibles, true)) {
                return response()->json([
                    'success' => false,
                    'message' => "Transition invalide : impossible de passer de « {$statutActuel} » à « {$nouveauStatut} ».",
                ], 422);
            }

           if ($nouveauStatut === 'annulee') {
               DB::transaction(function () use ($commande) {
                   foreach ($commande->items as $item) {
                       app(StockService::class)->liberer($item, auth()->id(), 'Libération commande annulée '.$commande->numero);
                   }
                   $commande->update(['statut' => 'annulee']);
               });
           } else {
               $commande->update(['statut' => $nouveauStatut]);
           }

// ✅ Dès la première fois que la commande part en cuisine, elle est
// définitivement marquée comme "transmise" — même si elle revient
// ensuite à en_attente via un complément après avoir été "prête".
if ($nouveauStatut === 'en_cuisson' && !$commande->deja_envoyee_cuisine) {
    $commande->update(['deja_envoyee_cuisine' => true]);
}

// Synchronisation du statut des articles de la vague en cours uniquement
if (in_array($nouveauStatut, ['en_cuisson', 'prete'], true)) {
    $commande->items()
        ->where('vague', $commande->vague_actuelle)
        ->update(['statut' => $nouveauStatut]);
}
            return response()->json(['success' => true, 'message' => 'Statut mis à jour.']);
        }

        return response()->json(['success' => false, 'message' => 'Aucune action.'], 400);
    }

}
