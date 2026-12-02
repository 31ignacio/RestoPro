<?php

namespace App\Http\Controllers;

use App\Models\{Produit, Categorie, Stock, MouvementStock};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class ProduitController extends Controller
{
    public function index(Request $request)
    {
        $query = Produit::with(['categorie', 'stock'])->orderBy('ordre');

        // Filtre recherche texte
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('nom', 'like', "%{$s}%")
                ->orWhere('description', 'like', "%{$s}%");
            });
        }

        // Filtre catégorie
        if ($request->filled('categorie_id')) {
            $query->where('categorie_id', $request->categorie_id);
        }

        // Filtre disponibilité
        if ($request->filled('disponible') && $request->disponible !== '') {
            $query->where('disponible', (bool) $request->disponible);
        }

        // Pagination — withQueryString() conserve les filtres dans les liens
        $produits = $query->paginate(12)->withQueryString();

        $categories = Categorie::where('actif', true)->orderBy('ordre')->get();

        // Stats globales (pas affectées par les filtres de la page)
        $stats = [
            'total'   => Produit::count(),
            'dispo'   => Produit::where('disponible', true)->count(),
            'indispo' => Produit::where('disponible', false)->count(),
            'cats'    => $categories->count(),
        ];

        return view('produits.index', compact('produits', 'categories', 'stats'));
    }

 

    public function show(Produit $produit)
    {
        return response()->json($produit->load('categorie', 'stock'));
    }

 // app/Http/Controllers/ProduitController.php

private function storePhoto($file, ?string $oldFilename = null): string
{
    if ($oldFilename && file_exists(public_path('produits/' . $oldFilename))) {
        @unlink(public_path('produits/' . $oldFilename));
    }

    $filename = 'prod_' . \Illuminate\Support\Str::random(40) . '.' . $file->extension();
    $file->move(public_path('produits'), $filename);

    return $filename;
}

public function store(Request $request)
{
    
    $data = $request->validate([
        'categorie_id' => 'required|exists:categories,id',
        'nom'          => 'required|string|max:150',
        'description'  => 'nullable|string',
        'prix'         => 'required|numeric|min:0',
        'disponible'   => 'boolean',
        'gerer_stock'  => 'boolean',
        'quantite'     => 'required_if:gerer_stock,1|nullable|numeric|min:0',
        'ordre'        => 'nullable|integer',
        'photo'        => 'nullable|image|max:2048',
    ]);

    if ($request->hasFile('photo')) {
        $data['photo'] = $this->storePhoto($request->file('photo'));
    }

    $quantite = $data['quantite'] ?? 0;
    unset($data['quantite']);
    $produit = DB::transaction(function () use ($data, $quantite) {
        $produit = Produit::create($data);
        if ($produit->gerer_stock) {
            $stock = Stock::create(['produit_id' => $produit->id, 'quantite' => $quantite]);
            if ((float) $quantite > 0) {
                MouvementStock::create(['stock_id' => $stock->id, 'user_id' => auth()->id(), 'type' => 'entree', 'quantite' => $quantite, 'quantite_avant' => 0, 'quantite_apres' => $quantite, 'motif' => 'Stock initial']);
            }
        }
        return $produit;
    });

    return response()->json([
        'success' => true,
        'message' => 'Produit créé avec succès.',
        'data'    => $produit->load('categorie'),
    ]);
}

public function update(Request $request, Produit $produit)
{
    $data = $request->validate([
        'categorie_id' => 'required|exists:categories,id',
        'nom'          => 'required|string|max:150',
        'description'  => 'nullable|string',
        'prix'         => 'required|numeric|min:0',
        'disponible'   => 'boolean',
        'gerer_stock'  => 'boolean',
        'quantite'     => 'required_if:gerer_stock,1|nullable|numeric|min:0',
        'ordre'        => 'nullable|integer',
        'photo'        => 'nullable|image|max:2048',
    ]);

    if ($request->hasFile('photo')) {
        $data['photo'] = $this->storePhoto($request->file('photo'), $produit->photo);
    }

    $quantite = $data['quantite'] ?? null;
    unset($data['quantite']);
    DB::transaction(function () use ($data, $produit, $quantite) {
        $produit->update($data);
        if ($produit->gerer_stock) {
            $stock = Stock::firstOrCreate(['produit_id' => $produit->id], ['quantite' => 0]);
            if ($quantite !== null && (float) $quantite !== (float) $stock->quantite) {
                $avant = (float) $stock->quantite;
                $apres = (float) $quantite;
                $stock->update(['quantite' => $apres]);
                MouvementStock::create([
                    'stock_id' => $stock->id, 'user_id' => auth()->id(),
                    'type' => $apres > $avant ? 'entree' : 'sortie',
                    'quantite' => abs($apres - $avant), 'quantite_avant' => $avant,
                    'quantite_apres' => $apres, 'motif' => 'Ajustement depuis la fiche produit',
                ]);
            }
        }
    });

    return response()->json([
        'success' => true,
        'message' => 'Produit mis à jour.',
        'data'    => $produit->load('categorie'),
    ]);
}

// Toggle isolé sur sa propre route — plus de heuristique fragile sur count($request->all())
public function toggleDisponible(Produit $produit)
{
    $produit->update(['disponible' => !$produit->disponible]);

    return response()->json([
        'success'    => true,
        'message'    => $produit->disponible ? 'Produit activé.' : 'Produit désactivé.',
        'disponible' => $produit->disponible,
    ]);
}

public function destroy(Produit $produit)
{
    if ($produit->photo && file_exists(public_path('produits/' . $produit->photo))) {
        @unlink(public_path('produits/' . $produit->photo));
    }
    $produit->delete();

    return response()->json(['success' => true, 'message' => 'Produit supprimé.']);
}
}
