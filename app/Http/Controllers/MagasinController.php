<?php

namespace App\Http\Controllers;

use App\BusinessDay;
use App\Models\MagasinProduit;
use App\Models\MagasinProduitStock;
use App\Models\MouvementMagasinProduit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MagasinController extends Controller
{
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $recherche = $this->validatedProductSearch($request);
        $produitsQuery = $this->produitsFiltres($recherche);
        $produits = $produitsQuery->paginate(12, ['*'], 'produits_page');
        if ($recherche !== null && $recherche !== '') {
            $produits->appends(['recherche' => $recherche]);
        }
        $produits->appends(['vue' => 'produits']);
        $produitsListe = MagasinProduit::orderBy('nom')->get(['id', 'nom']);
        $mouvementsQuery = $this->mouvementsFiltres($filters);
        $entrees = (clone $mouvementsQuery)->where('type', 'entree')->sum('quantite');
        $sorties = (clone $mouvementsQuery)->where('type', 'sortie')->sum('quantite');
        $mouvements = $mouvementsQuery
            ->latest()
            ->paginate(15, ['*'], 'mouvements_page')
            ->appends(array_merge($filters, ['vue' => 'historique']));

        return view('magasin.index', [
            'produits' => $produits,
            'produitsListe' => $produitsListe,
            'produitsSuivis' => MagasinProduit::count(),
            'recherche' => $recherche,
            'entrees' => $entrees,
            'sorties' => $sorties,
            'mouvements' => $mouvements,
            'showHistory' => $request->query('vue') === 'historique',
        ]);
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate(['nom' => ['required', 'string', 'max:150']]);
        MagasinProduit::create(['nom' => $data['nom']]);

        return redirect()->route('magasin.index')->with(
            'success',
            'Produit créé dans le catalogue indépendant du magasin.'
        );
    }

    public function storeMovement(Request $request)
    {
        $data = $request->validate([
            'produit_id' => ['required', 'integer', 'exists:magasin_produits,id'],
            'type' => ['required', Rule::in(['entree', 'sortie'])],
            'quantite' => ['required', 'numeric', 'gt:0', 'decimal:0,3', 'max:999999999.999'],
            'motif' => ['nullable', 'string', 'max:200'],
        ]);

        DB::transaction(function () use ($data) {
            MagasinProduit::whereKey($data['produit_id'])->lockForUpdate()->firstOrFail();
            $stock = MagasinProduitStock::where('magasin_produit_id', $data['produit_id'])
                ->lockForUpdate()->first();
            $quantite = (float) $data['quantite'];

            if ($data['type'] === 'sortie' && ! $stock) {
                throw ValidationException::withMessages([
                    'quantite' => 'Aucun stock magasin disponible pour ce produit.',
                ]);
            }

            $stock ??= MagasinProduitStock::create([
                'magasin_produit_id' => $data['produit_id'],
                'quantite' => 0,
            ]);

            $avant = (float) $stock->quantite;
            if ($data['type'] === 'sortie' && $quantite > $avant) {
                throw ValidationException::withMessages([
                    'quantite' => 'Stock magasin insuffisant. Quantité disponible : '.$stock->quantite.'.',
                ]);
            }

            $apres = round($data['type'] === 'entree' ? $avant + $quantite : $avant - $quantite, 3);
            if ($apres > 999999999.999) {
                throw ValidationException::withMessages([
                    'quantite' => 'La quantité dépasse la capacité maximale du stock magasin.',
                ]);
            }

            $stock->update(['quantite' => $apres]);
            MouvementMagasinProduit::create([
                'magasin_produit_id' => $data['produit_id'],
                'user_id' => auth()->id(),
                'type' => $data['type'],
                'quantite' => $quantite,
                'quantite_avant' => $avant,
                'quantite_apres' => $apres,
                'motif' => $data['motif'] ?? null,
            ]);
        });

        return redirect()->route('magasin.index')->with(
            'success',
            $data['type'] === 'entree' ? 'Entrée magasin enregistrée.' : 'Sortie magasin enregistrée.'
        );
    }

    public function exportPdf(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $mouvements = $this->mouvementsFiltres($filters)->latest()->get();
        $produitFiltre = isset($filters['produit_id'])
            ? MagasinProduit::find($filters['produit_id'])
            : null;

        return Pdf::loadView('magasin.historique-pdf', compact('mouvements', 'filters', 'produitFiltre'))
            ->setPaper('a4', 'landscape')
            ->download('historique-magasin-'.now()->format('Y-m-d').'.pdf');
    }

    public function exportEtatPdf(Request $request)
    {
        $recherche = $this->validatedProductSearch($request);
        $produits = $this->produitsFiltres($recherche)
            ->reorder()
            ->orderBy('nom')
            ->get();
        $produitsEnStock = $produits->filter(
            fn (MagasinProduit $produit) => (float) ($produit->stock?->quantite ?? 0) > 0
        )->count();

        return Pdf::loadView('magasin.etat-pdf', compact('produits', 'produitsEnStock', 'recherche'))
            ->setPaper('a4', 'portrait')
            ->download('etat-magasin-'.now()->format('Y-m-d').'.pdf');
    }

    private function validatedProductSearch(Request $request): ?string
    {
        return $request->validate([
            'recherche' => ['nullable', 'string', 'max:100'],
        ])['recherche'] ?? null;
    }

    private function produitsFiltres(?string $recherche): Builder
    {
        $query = MagasinProduit::with('stock')->orderBy('nom');

        if ($recherche !== null && $recherche !== '') {
            $query->where(function (Builder $query) use ($recherche) {
                $query->where('nom', 'like', '%'.$recherche.'%');
            });
        }

        return $query;
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'debut' => ['nullable', 'date_format:Y-m-d'],
            'fin' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:debut'],
            'type' => ['nullable', Rule::in(['entree', 'sortie'])],
            'produit_id' => ['nullable', 'integer', 'exists:magasin_produits,id'],
        ]);
    }

    private function mouvementsFiltres(array $filters): Builder
    {
        $query = MouvementMagasinProduit::with(['produit', 'user']);

        if (isset($filters['debut'])) {
            $query->where('created_at', '>=', BusinessDay::startAt($filters['debut']));
        }
        if (isset($filters['fin'])) {
            $query->where('created_at', '<', BusinessDay::endExclusive($filters['fin']));
        }

        return $query
            ->when($filters['type'] ?? null, fn (Builder $query, $type) => $query->where('type', $type))
            ->when($filters['produit_id'] ?? null, fn (Builder $query, $produitId) => $query->where('magasin_produit_id', $produitId));
    }
}
