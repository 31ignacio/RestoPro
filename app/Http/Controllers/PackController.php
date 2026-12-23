<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Pack;
use App\Models\Produit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PackController extends Controller
{
    public function index()
    {
        return view('packs.index', [
            'packs' => Pack::with('produits')->latest()->get(),
            'produits' => Produit::orderBy('nom')->get(),
            'editingPack' => null,
        ]);
    }

    public function store(Request $request)
    {
        [$data, $produits] = $this->validatedPack($request);

        DB::transaction(function () use ($data, $produits) {
            $pack = Pack::create($data);
            $pack->produits()->sync($produits);
        });

        return redirect()->route('packs.index')->with('success', 'Pack créé.');
    }

    public function edit(Pack $pack)
    {
        return view('packs.index', [
            'packs' => Pack::with('produits')->latest()->get(),
            'produits' => Produit::orderBy('nom')->get(),
            'editingPack' => $pack->load('produits'),
        ]);
    }

    public function update(Request $request, Pack $pack)
    {
        [$data, $produits] = $this->validatedPack($request);

        DB::transaction(function () use ($pack, $data, $produits) {
            $pack->update($data);
            $pack->produits()->sync($produits);
        });

        return redirect()->route('packs.index')->with('success', 'Pack mis à jour.');
    }

    public function destroy(Pack $pack)
    {
        $pack->delete();

        return redirect()->route('packs.index')->with('success', 'Pack supprimé.');
    }

    private function validatedPack(Request $request): array
    {
        $data = $request->validate([
            'nom' => 'required|string|max:150',
            'description' => 'nullable|string|max:2000',
            'prix' => 'required|numeric|min:0|max:99999999.99',
            'disponible' => 'nullable|boolean',
            'produits' => 'required|array|min:2',
            'produits.*' => 'required|distinct|exists:produits,id',
            'quantites' => 'required|array',
            'quantites.*' => 'required|numeric|min:0.5|max:99',
        ]);

        $produitIds = array_map('intval', $data['produits']);
        $disponibles = Produit::whereIn('id', $produitIds)
            ->where('disponible', true)
            ->whereHas('categorie', fn ($query) => $query->where('actif', true))
            ->count();

        if ($disponibles !== count($produitIds)) {
            throw ValidationException::withMessages([
                'produits' => 'Choisissez uniquement des produits disponibles dans une catégorie active.',
            ]);
        }

        $pivot = [];
        foreach ($produitIds as $produitId) {
            if (! array_key_exists($produitId, $data['quantites'])) {
                throw ValidationException::withMessages([
                    'produits' => 'Veuillez renseigner la quantité de chaque produit du pack.',
                ]);
            }
            $pivot[$produitId] = ['quantite' => $data['quantites'][$produitId]];
        }

        return [[
            'nom' => $data['nom'],
            'description' => $data['description'] ?? null,
            'prix' => $data['prix'],
            'disponible' => $request->boolean('disponible'),
        ], $pivot];
    }
}
