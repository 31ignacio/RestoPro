<?php

namespace App;

use App\Models\Produit;

class AccompagnementGrillade
{
    private static function categorieSideQuery($query)
    {
        return $query->whereRaw('UPPER(TRIM(nom)) IN (?, ?)', ['ACCOMPAGNEMENT AUX CHOIX', 'GARNITURE AU CHOIX']);
    }

    public static function produitsAccompagnement()
    {
        return Produit::with(['categorie', 'stock'])
            ->where('disponible', true)
            ->whereHas('categorie', fn ($q) => self::categorieSideQuery($q)->where('actif', true))
            ->orderBy('ordre')->get();
    }

    public static function idsGrillades(): array
    {
        return Produit::whereHas('categorie', fn ($q) => $q->whereRaw('UPPER(TRIM(nom)) = ?', ['GRILLADES']))
            ->pluck('id')->all();
    }

    public static function idsAccompagnements(): array
    {
        return Produit::whereHas('categorie', fn ($q) => self::categorieSideQuery($q))
            ->pluck('id')->all();
    }

    public static function contientPlatPrincipal(iterable $produitIds): bool
    {
        $ids = collect($produitIds)->map(fn ($id) => (int) $id)->filter()->unique();
        if ($ids->isEmpty()) return false;

        return Produit::whereIn('id', $ids)->whereHas('categorie', function ($q) {
            $q->where(function ($q) {
                $q->whereRaw('UPPER(TRIM(nom)) LIKE ?', ['%GRILLADE%'])
                    ->orWhereRaw('UPPER(TRIM(nom)) LIKE ?', ['%NOS PLATS AFRICAINS%'])
                    ->orWhereRaw('UPPER(TRIM(nom)) LIKE ?', ['%NOS PLATS FRANCAIS%'])
                    ->orWhereRaw('UPPER(TRIM(nom)) LIKE ?', ['%NOS PLATS FRANÇAIS%']);
            });
        })->exists();
    }

    public static function contientGrillade(iterable $produitIds): bool
    {
        $ids = collect($produitIds)->map(fn ($id) => (int) $id)->filter()->unique();
        return $ids->isNotEmpty() && Produit::whereIn('id', $ids)
            ->whereHas('categorie', fn ($q) => $q->whereRaw('UPPER(TRIM(nom)) LIKE ?', ['%GRILLADE%']))
            ->exists();
    }

    public static function contientPlatsAfricainsFrancais(iterable $produitIds): bool
    {
        $ids = collect($produitIds)->map(fn ($id) => (int) $id)->filter()->unique();
        return $ids->isNotEmpty() && Produit::whereIn('id', $ids)->whereHas('categorie', function ($q) {
            $q->where(function ($q) {
                $q->whereRaw('UPPER(TRIM(nom)) LIKE ?', ['%NOS PLATS AFRICAINS%'])
                    ->orWhereRaw('UPPER(TRIM(nom)) LIKE ?', ['%NOS PLATS FRANCAIS%'])
                    ->orWhereRaw('UPPER(TRIM(nom)) LIKE ?', ['%NOS PLATS FRANÇAIS%']);
            });
        })->exists();
    }

    public static function prixUnitaire(Produit $produit, bool $grilladeDansCommande, bool $platsDansCommande = false): int
    {
        $categorie = mb_strtoupper(trim((string) ($produit->categorie?->nom ?? '')));
        if ($grilladeDansCommande && $categorie === 'ACCOMPAGNEMENT AUX CHOIX') return 0;
        if ($platsDansCommande && $categorie === 'GARNITURE AU CHOIX') return 0;

        return Montant::entierSuperieur($produit->prix);
    }
}
