<?php
namespace App\Http\Controllers;

use App\Montant;
use App\BusinessDay;
use App\StockService;
use App\Models\{Categorie, Commande, Paiement, Produit, Stock, MouvementStock, Parametre};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CaisseController extends Controller
{
    public function index()
    {
        $commandes_pretes = Commande::with(['table', 'items.produit', 'client', 'serveur'])
            ->whereDoesntHave('hotelStayOrder')
            ->whereIn('statut', ['prete', 'servie'])
            ->oldest()
            ->get();

        $businessDate = BusinessDay::today()->toDateString();
        $stats_jour = [
            'ca'        => BusinessDay::constrain(Paiement::query(), 'created_at', $businessDate)->sum('montant_du'),
            'nb_encais' => BusinessDay::constrain(Paiement::query(), 'created_at', $businessDate)->count(),
            'especes'   => BusinessDay::constrain(Paiement::where('mode', 'especes'), 'created_at', $businessDate)->sum('montant_du'),
            'mobile'    => BusinessDay::constrain(Paiement::where('mode', 'mobile_money'), 'created_at', $businessDate)->sum('montant_du'),
            'carte'     => BusinessDay::constrain(Paiement::where('mode', 'carte'), 'created_at', $businessDate)->sum('montant_du'),
        ];

        $monnaie = Parametre::get('monnaie_symbole', 'F');
        $produits = Produit::orderBy('nom')->get(['id', 'nom']);
        $categories = Categorie::orderBy('ordre')->orderBy('nom')->get(['id', 'nom']);

        return view('caisse.index', compact('commandes_pretes', 'stats_jour', 'monnaie', 'businessDate', 'produits', 'categories'));
    }

    public function historique(Request $request)
    {
        $dates = $request->validate([
            'debut' => 'nullable|date_format:Y-m-d',
            'fin' => 'nullable|date_format:Y-m-d',
        ]);
        $businessDate = BusinessDay::today()->toDateString();
        $debut = $dates['debut'] ?? $businessDate;
        $fin = $dates['fin'] ?? $businessDate;

        $query = Paiement::with([
            'commande.table',
            'commande.items.produit',
            'commande.client',
            'caissier'
        ])->latest();
        BusinessDay::constrain($query, 'created_at', $debut, $fin);

        if ($request->filled('mode')) {
            $query->where('mode', $request->mode);
        }

        // ✅ Retourner JSON si demandé via AJAX
        if ($request->expectsJson() || $request->has('json')) {
            $paiements = $query->get();
            $totauxParMode = $paiements->groupBy('mode')->map(
                fn ($paiementsDuMode) => $paiementsDuMode->sum('montant_du')
            );
            return response()->json([
                'paiements' => $paiements,
                'stats'     => [
                    'total'               => $paiements->sum('montant_du'),
                    'count'               => $paiements->count(),
                    'total_especes'       => $totauxParMode->get('especes', 0),
                    'total_mobile_money'  => $totauxParMode->get('mobile_money', 0),
                ],
            ]);
        }

        $paiements  = $query->paginate(20)->withQueryString();
        $monnaie    = Parametre::get('monnaie_symbole', 'F');
        $restaurant = [
            'nom'     => Parametre::get('restaurant_nom', 'OASIS LOUNGE BAR'),
            'adresse' => Parametre::get('restaurant_adresse', ''),
            'tel'     => Parametre::get('restaurant_tel', ''),
            'message' => Parametre::get('ticket_message', 'Merci de votre visite !'),
        ];

        return view('caisse.historique', compact('paiements', 'monnaie', 'restaurant', 'debut', 'fin'));
    }

    public function produitsVendus(Request $request)
    {
        $filters = $this->validateProductSalesFilters($request);
        return response()->json($this->productSalesReport($filters));
    }

    public function exporterProduitsVendusPdf(Request $request)
    {
        $filters = $this->validateProductSalesFilters($request);
        $report = $this->productSalesReport($filters);
        $categorie = isset($filters['categorie_id']) ? Categorie::find($filters['categorie_id']) : null;
        $produit = isset($filters['produit_id']) ? Produit::find($filters['produit_id']) : null;
        $monnaie = Parametre::get('monnaie_symbole', 'F');
        $filename = "ventes-produits-{$filters['debut']}-{$filters['fin']}.pdf";

        return Pdf::loadView('caisse.rapport-produits-pdf', compact(
            'report',
            'filters',
            'categorie',
            'produit',
            'monnaie'
        ))->setPaper('a4', 'portrait')->download($filename);
    }

    private function validateProductSalesFilters(Request $request): array
    {
        return $request->validate([
            'debut' => 'required|date_format:Y-m-d',
            'fin' => 'required|date_format:Y-m-d|after_or_equal:debut',
            'produit_id' => 'nullable|integer|exists:produits,id',
            'categorie_id' => 'nullable|integer|exists:categories,id',
        ]);
    }

    private function productSalesReport(array $filters): array
    {
        $ventes = DB::table('commande_items')
            ->join('produits', 'produits.id', '=', 'commande_items.produit_id')
            ->join('categories', 'categories.id', '=', 'produits.categorie_id')
            ->whereIn('commande_items.commande_id', function ($query) use ($filters) {
                $query->select('commande_id')->from('paiements');
                BusinessDay::constrain($query, 'created_at', $filters['debut'], $filters['fin']);
            })
            ->when($filters['categorie_id'] ?? null, fn ($query, $categorieId) =>
                $query->where('categories.id', $categorieId)
            )
            ->when($filters['produit_id'] ?? null, fn ($query, $produitId) =>
                $query->where('produits.id', $produitId)
            )
            ->select(
                'categories.id as categorie_id',
                'categories.nom as categorie',
                'produits.id',
                'produits.nom',
                DB::raw('SUM(commande_items.quantite) as quantite'),
                DB::raw('SUM(commande_items.sous_total) as ca'),
                DB::raw('COUNT(DISTINCT commande_items.commande_id) as commandes')
            )
            ->groupBy('categories.id', 'categories.nom', 'produits.id', 'produits.nom')
            ->orderBy('categories.nom')
            ->orderBy('produits.nom')
            ->get();

        $caBoissons = $ventes
            ->filter(fn ($produit) => $this->categorieEstBoisson($produit->categorie))
            ->sum('ca');
        $caTotal = $ventes->sum('ca');

        return [
            'produits' => $ventes,
            'stats' => [
                'quantite' => $ventes->sum('quantite'),
                'produits' => $ventes->count(),
                'ca' => $caTotal,
                'ca_repas' => $caTotal - $caBoissons,
                'ca_boissons' => $caBoissons,
            ],
        ];
    }

    private function categorieEstBoisson(string $categorie): bool
    {
        $nom = Str::ascii(mb_strtolower($categorie));

        return preg_match('/cocktail|glace|jus|energ|vin|alcool|biere\s*pression/', $nom) === 1;
    }

    public function detailPaiement(Paiement $paiement)
    {
        $paiement->load(['commande.table', 'commande.serveur', 'commande.items.produit', 'commande.client', 'caissier']);
        return response()->json($paiement);
    }

    public function commandesPretes()
    {
        $commandes = Commande::with(['table', 'items', 'serveur', 'client'])
            ->whereDoesntHave('hotelStayOrder')
            ->whereIn('statut', ['prete', 'servie'])
            ->oldest()
            ->get()
            ->map(fn($c) => [
                'id'       => $c->id,
                'numero'   => $c->numero,
                'table'    => $c->table?->numero,
                'type'     => $c->type,
                'client'   => $c->client?->nom,
                'serveur_id' => $c->user_id,
                'serveur'  => $c->serveur?->name,
                'total'    => $c->items->sum(fn ($item) => Montant::entierSuperieur($item->sous_total))
                    + Montant::entierSuperieur($c->frais_livraison ?? 0),
                'nb_items' => $c->items->count(),
                'prete_at' => $c->prete_at?->diffForHumans(),
            ]);

        return response()->json($commandes);
    }

   public function encaisser(Request $request, Commande $commande)
{
    $data = $request->validate([
        'mode'         => 'required|in:especes,mobile_money,carte,mixte',
        'montant_recu' => 'required|numeric|min:0',
        'remise'       => 'nullable|numeric|min:0|max:10000000',
        'reference'    => 'nullable|string|max:100',
    ]);

    if ($commande->hotelStayOrder()->exists()) {
        return response()->json(['success' => false, 'message' => 'Cette commande est imputée au séjour '.$commande->hotelStayOrder->stay->reference.' et ne peut pas être encaissée séparément.'], 422);
    }

    if (in_array($commande->statut, ['payee', 'annulee'], true)) {
        return response()->json([
            'success' => false,
            'message' => $commande->statut === 'payee'
                ? 'Déjà payée.'
                : 'Cette commande a été annulée.',
        ], 422);
    }

    DB::beginTransaction();
    try {
        // Verrouille la ligne le temps de la transaction pour éviter
        // un double encaissement (double-clic, double requête concurrente)
        $commande = Commande::where('id', $commande->id)->lockForUpdate()->firstOrFail();

        if ($commande->hotelStayOrder()->exists()) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Cette commande est imputée au compte d’un séjour et ne peut pas être encaissée séparément.'], 422);
        }

        if (in_array($commande->statut, ['payee', 'annulee'], true)) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'Déjà payée.'], 422);
        }

        // Recharge les items à jour AVANT de calculer le total :
        // des plats ont pu être ajoutés après le passage à "prête"
        // (statut commande repassé à en_attente), donc on ne fait
        // JAMAIS confiance à un champ 'sous_total' potentiellement périmé.
        $commande->load('items.produit');

        $sousTotal = $commande->items->sum(
            fn ($item) => Montant::entierSuperieur($item->sous_total)
        );
        $fraisLivraison = Montant::entierSuperieur($commande->frais_livraison ?? 0);
        $remise = Montant::entierSuperieur($data['remise'] ?? 0);
        $montantRecu = Montant::entierSuperieur($data['montant_recu']);
        $totalBrut = $sousTotal + $fraisLivraison;
        if ($remise > $totalBrut) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => 'La remise ne peut pas dépasser le total de la commande.'], 422);
        }
        $montantRestaurant = max(0, Montant::entierSuperieur($totalBrut - $remise));

        if ($montantRecu < $montantRestaurant) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Montant reçu insuffisant.',
            ], 422);
        }

        $monnaieRendue = max(0, $montantRecu - $montantRestaurant);

        // Info pour le caissier : si des plats ajoutés après coup
        // n'ont pas encore été préparés/marqués prêts, il vaut mieux
        // le signaler plutôt que d'encaisser en silence.
        $itemsNonPrets = $commande->items
            ->where('statut', '!=', 'prete')
            ->pluck('produit.nom')
            ->values();

        foreach ($commande->items->where('produit.gerer_stock', true)->where('stock_reserve', false)->groupBy('produit_id') as $produitId => $items) {
            $stock = Stock::where('produit_id', $produitId)->lockForUpdate()->first();
            $besoin = $items->sum('quantite') + \App\Models\CommandeItem::where('produit_id', $produitId)
                ->where('stock_reserve', false)
                ->where('commande_id', '!=', $commande->id)
                ->whereHas('commande', fn ($q) => $q->whereNotIn('statut', ['payee', 'annulee']))
                ->sum('quantite');
            if (! $stock || (float) $stock->quantite < (float) $besoin) {
                $nom = $items->first()->produit->nom;
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => $nom.' : stock insuffisant. Disponible : '.($stock?->quantite ?? 0).' '.($stock?->unite ?? 'unité(s)').'.',
                ], 422);
            }
        }

        $paiement = Paiement::create([
            'commande_id'    => $commande->id,
            'user_id'        => auth()->id(),
            'mode'           => $data['mode'],
            'montant_recu'   => $montantRecu,
            'montant_du'     => $montantRestaurant,
            'monnaie_rendue' => $monnaieRendue,
            'reference'      => $data['reference'] ?? null,
        ]);

        $commande->update([
            'statut'     => 'payee',
            'sous_total' => $sousTotal,
            'frais_livraison' => $fraisLivraison,
            'remise'     => $remise,
            'total'      => $montantRestaurant,
        ]);

        if ($commande->table_id) {
            $autresActives = Commande::where('table_id', $commande->table_id)
                ->whereNotIn('statut', ['payee', 'annulee'])
                ->where('id', '!=', $commande->id)
                ->count();
            if ($autresActives === 0) {
                $commande->table->update(['statut' => 'libre']);
            }
        }

        // Déduction du stock — sur TOUS les items, quel que soit leur
        // statut individuel (prete / en_attente / en_cuisson), car au
        // moment de l'encaissement l'ensemble de la commande est
        // considéré comme consommé.
        foreach ($commande->items as $item) {
            $stock = $item->produit->stock;
            if ($stock && $item->produit->gerer_stock) {
                if ($item->stock_reserve) continue;
                $avant = $stock->quantite;
                $stock->decrement('quantite', $item->quantite);
                $stock->refresh();
                MouvementStock::create([
                    'stock_id'       => $stock->id,
                    'user_id'        => auth()->id(),
                    'type'           => 'sortie',
                    'quantite'       => $item->quantite,
                    'quantite_avant' => $avant,
                    'quantite_apres' => $stock->quantite,
                    'motif'          => 'Vente — '.$commande->numero,
                    'commande_id'    => $commande->id,
                ]);
                $item->update(['stock_reserve' => true]);
            }
        }

        $commande->load(['items.produit', 'table', 'serveur', 'client', 'livreur']);

        DB::commit();

        return response()->json([
            'success'             => true,
            'message'             => $itemsNonPrets->isNotEmpty()
                ? 'Paiement enregistré. Attention, certains plats ne sont pas encore marqués prêts.'
                : 'Paiement enregistré.',
            'paiement_id'         => $paiement->id,
            'commande_num'        => $commande->numero,
            'total'               => $commande->total,
            'remise'              => $remise,
            'frais_livraison'     => $commande->frais_livraison,
            'montant_restaurant'  => $montantRestaurant,
            'monnaie_rendue'      => $monnaieRendue,
            'mode'                => $data['mode'],
            'type'                => $commande->type,
            'table'               => $commande->table?->numero,
            'serveur'             => $commande->serveur?->name,
            'date_commande'       => $commande->created_at,
            'date_facture'        => $paiement->created_at,
            'business_date'       => $paiement->business_date,
            'livreur'             => $commande->livreur?->name,
            'client'              => $commande->client?->nom,
            'items_non_prets'     => $itemsNonPrets, // liste des noms, vide si tout est prêt
            'items'               => $commande->items->map(fn($i) => [
                'nom'        => $i->produit->nom,
                'pack_nom'   => $i->pack_nom,
                'quantite'   => $i->quantite,
                'prix'       => $i->prix_unitaire,
                'sous_total' => $i->sous_total,
                'statut'     => $i->statut,
            ]),
        ]);

    } catch (\Exception $e) {
        DB::rollBack();
        return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
    }
}
}
