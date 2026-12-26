<?php
namespace App\Http\Controllers;

use App\BusinessDay;
use App\Models\{Stock, MouvementStock, Produit};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $recherche = $filters['recherche'] ?? null;
        $alerteSeulement = ($filters['alerte'] ?? null) === '1';

        Produit::where('gerer_stock', true)->whereDoesntHave('stock')->get()
            ->each(fn ($produit) => Stock::create(['produit_id' => $produit->id, 'quantite' => 0]));

        $stocksQuery = $this->stocksFiltres($recherche, $alerteSeulement);
        $stocks = $stocksQuery
            ->orderByRaw('quantite <= seuil_alerte DESC')
            ->orderBy('quantite')
            ->paginate(12, ['*'], 'stocks_page');
        $stocks->appends(array_filter([
            'recherche' => $recherche,
            'alerte' => $alerteSeulement ? '1' : null,
            'vue' => 'stock',
        ], fn ($value) => $value !== null && $value !== ''));

        $mouvementsQuery = $this->mouvementsFiltres($filters);
        $entrees = (clone $mouvementsQuery)->where('type', 'entree')->sum('quantite');
        $sorties = (clone $mouvementsQuery)->where('type', 'sortie')->sum('quantite');
        $mouvements = $mouvementsQuery
            ->latest()
            ->paginate(15, ['*'], 'mouvements_page')
            ->appends(array_merge($filters, ['vue' => 'historique']));

        $stocksTotal = Stock::whereHas('produit', fn (Builder $query) => $query->where('gerer_stock', true));
        $alertes = (clone $stocksTotal)->whereColumn('quantite', '<=', 'seuil_alerte')->count();
        $produitsSuivis = Produit::where('gerer_stock', true)->orderBy('nom')->get(['id', 'nom']);
        $stocksPourMouvement = Stock::with('produit')
            ->whereHas('produit', fn (Builder $query) => $query->where('gerer_stock', true))
            ->orderBy('id')
            ->get();

        return view('stocks.index', [
            'stocks' => $stocks,
            'stocksTotal' => (clone $stocksTotal)->count(),
            'alertes' => $alertes,
            'entrees' => $entrees,
            'sorties' => $sorties,
            'mouvements' => $mouvements,
            'produitsSuivis' => $produitsSuivis,
            'stocksPourMouvement' => $stocksPourMouvement,
            'recherche' => $recherche,
            'alerteSeulement' => $alerteSeulement,
            'showHistory' => $request->query('vue') === 'historique'
                || $request->hasAny(['debut', 'fin', 'type', 'produit_id', 'mouvements_page']),
        ]);
    }

    public function exportEtatPdf(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $stocks = $this->stocksFiltres(
            $filters['recherche'] ?? null,
            ($filters['alerte'] ?? null) === '1'
        )->get()->sort(function (Stock $a, Stock $b) {
            $categorieA = $a->produit->categorie;
            $categorieB = $b->produit->categorie;
            $ordre = ((int) $categorieA->ordre) <=> ((int) $categorieB->ordre);
            $nomCategorie = strnatcasecmp($categorieA->nom, $categorieB->nom);

            return $ordre ?: ($nomCategorie ?: strnatcasecmp($a->produit->nom, $b->produit->nom));
        })->values();

        return Pdf::loadView('stocks.etat-pdf', [
            'stocks' => $stocks,
            'alertes' => $stocks->filter(fn (Stock $stock) => $stock->isEnAlerte())->count(),
            'recherche' => $filters['recherche'] ?? null,
            'alerteSeulement' => ($filters['alerte'] ?? null) === '1',
        ])->setPaper('a4', 'portrait')->download('etat-stock-ventes-'.now()->format('Y-m-d').'.pdf');
    }

    public function exportMouvementsPdf(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $mouvements = $this->mouvementsFiltres($filters)->latest()->get();
        $produitFiltre = isset($filters['produit_id'])
            ? Produit::find($filters['produit_id'])
            : null;

        return Pdf::loadView('stocks.mouvements-pdf', compact('mouvements', 'filters', 'produitFiltre'))
            ->setPaper('a4', 'landscape')
            ->download('historique-stock-ventes-'.now()->format('Y-m-d').'.pdf');
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'debut' => ['nullable', 'date_format:Y-m-d'],
            'fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:debut'],
            'type' => ['nullable', Rule::in(['entree', 'sortie', 'ajustement'])],
            'produit_id' => ['nullable', 'integer', 'exists:produits,id'],
            'recherche' => ['nullable', 'string', 'max:100'],
            'alerte' => ['nullable', Rule::in(['1'])],
        ]);
    }

    private function stocksFiltres(?string $recherche, bool $alerteSeulement = false): Builder
    {
        $query = Stock::with(['produit.categorie'])
            ->whereHas('produit', function (Builder $produit) use ($recherche) {
                $produit->where('gerer_stock', true);

                if ($recherche !== null && $recherche !== '') {
                    $produit->where(function (Builder $query) use ($recherche) {
                        $query->where('nom', 'like', '%'.$recherche.'%')
                            ->orWhereHas('categorie', fn (Builder $categorie) => $categorie->where('nom', 'like', '%'.$recherche.'%'));
                    });
                }
            });

        if ($alerteSeulement) {
            $query->whereColumn('quantite', '<=', 'seuil_alerte');
        }

        return $query;
    }

    private function mouvementsFiltres(array $filters): Builder
    {
        $query = MouvementStock::with(['stock.produit.categorie', 'user'])
            ->whereHas('stock.produit', fn (Builder $produit) => $produit->where('gerer_stock', true));

        if (isset($filters['debut'])) {
            $query->where('created_at', '>=', BusinessDay::startAt($filters['debut']));
        }
        if (isset($filters['fin'])) {
            $query->where('created_at', '<', BusinessDay::endExclusive($filters['fin']));
        }

        return $query
            ->when($filters['type'] ?? null, fn (Builder $query, $type) => $query->where('type', $type))
            ->when($filters['produit_id'] ?? null, fn (Builder $query, $produitId) => $query->whereHas(
                'stock',
                fn (Builder $stock) => $stock->where('produit_id', $produitId)
            ));
    }

    public function show(Stock $stock)
    {
        $stock->load('produit');
        $mouvements = MouvementStock::with(['user', 'commande'])
            ->where('stock_id', $stock->id)
            ->latest()
            ->take(20)
            ->get();

        return response()->json([
            'stock'      => $stock,
            'produit'    => $stock->produit,
            'mouvements' => $mouvements,
        ]);
    }

    public function entree(Request $request)
    {
        $request->validate([
            'produit_id' => 'required|exists:produits,id',
            'quantite'   => 'required|numeric|min:0.001',
            'motif'      => 'nullable|string|max:200',
        ]);
        abort_unless(Produit::whereKey($request->produit_id)->where('gerer_stock', true)->exists(), 422, 'Ce produit ne gère pas le stock.');

        DB::beginTransaction();
        try {
            $stock = Stock::firstOrCreate(
                ['produit_id' => $request->produit_id],
                ['quantite' => 0, 'unite' => $request->unite ?? 'unité', 'seuil_alerte' => 5]
            );

            $avant = $stock->quantite;
            $stock->increment('quantite', $request->quantite);
            $stock->refresh();

            MouvementStock::create([
                'stock_id'       => $stock->id,
                'user_id'        => auth()->id(),
                'type'           => 'entree',
                'quantite'       => $request->quantite,
                'quantite_avant' => $avant,
                'quantite_apres' => $stock->quantite,
                'motif'          => $request->motif ?? 'Entrée manuelle',
            ]);

            DB::commit();
            $stock->refresh();
            if ($stock->isEnAlerte()) {
                \App\Models\Notification::notifier(
                    'Stock faible',
                    $stock->produit->nom.' : '.$stock->quantite.' '.$stock->unite.' restant(s)',
                    ['admin', 'caissier'],
                    'stock',
                    '/stocks'
                );
            }
            return response()->json([
                'success'  => true,
                'message'  => 'Entrée stock enregistrée.',
                'quantite' => $stock->quantite,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function sortie(Request $request)
    {
        $request->validate([
            'produit_id' => 'required|exists:produits,id',
            'quantite'   => 'required|numeric|min:0.001',
            'motif'      => 'nullable|string|max:200',
        ]);
        abort_unless(Produit::whereKey($request->produit_id)->where('gerer_stock', true)->exists(), 422, 'Ce produit ne gère pas le stock.');

        DB::beginTransaction();
        try {
            $stock = Stock::where('produit_id', $request->produit_id)->firstOrFail();

            if ($stock->quantite < $request->quantite) {
                return response()->json([
                    'success' => false,
                    'message' => 'Stock insuffisant. Disponible : '.$stock->quantite.' '.$stock->unite,
                ], 422);
            }

            $avant = $stock->quantite;
            $stock->decrement('quantite', $request->quantite);
            $stock->refresh();

            MouvementStock::create([
                'stock_id'       => $stock->id,
                'user_id'        => auth()->id(),
                'type'           => 'sortie',
                'quantite'       => $request->quantite,
                'quantite_avant' => $avant,
                'quantite_apres' => $stock->quantite,
                'motif'          => $request->motif ?? 'Sortie manuelle',
            ]);

            DB::commit();

            $stock->refresh();
            if ($stock->isEnAlerte()) {
                \App\Models\Notification::notifier(
                    'Stock faible',
                    $stock->produit->nom.' : '.$stock->quantite.' '.$stock->unite.' restant(s)',
                    ['admin', 'caissier'],
                    'stock',
                    '/stocks'
                );
            }
            return response()->json([
                'success'  => true,
                'message'  => 'Sortie stock enregistrée.',
                'quantite' => $stock->quantite,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function ajusterSeuil(Request $request, Stock $stock)
    {
        $request->validate([
            'seuil_alerte' => 'required|numeric|min:0',
            'unite'        => 'required|string|max:20',
        ]);

        $stock->update([
            'seuil_alerte' => $request->seuil_alerte,
            'unite'        => $request->unite,
        ]);

        return response()->json(['success' => true, 'message' => 'Seuil mis à jour.']);
    }
}
