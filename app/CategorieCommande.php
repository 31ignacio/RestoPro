<?php

namespace App;

use App\Models\Categorie;
use App\Models\Produit;
use Illuminate\Support\Str;

class CategorieCommande
{
    private static function normaliser(?string $nom): string
    {
        return trim(preg_replace('/\s+/', ' ', Str::ascii(Str::lower($nom ?? ''))));
    }

    public static function estGrillades(?string $nom): bool
    {
        return str_contains(self::normaliser($nom), 'grillade');
    }

    public static function estPlatsAfricainsOuFrancais(?string $nom): bool
    {
        $nom = self::normaliser($nom);
        return str_contains($nom, 'nos plats africains') || str_contains($nom, 'nos plats francais');
    }

    public static function estGarniture(?string $nom): bool
    {
        return str_contains(self::normaliser($nom), 'garniture au choix');
    }

    public static function estAccompagnement(?string $nom): bool
    {
        $nom = self::normaliser($nom);
        return str_contains($nom, 'accompagnement aux choix') || str_contains($nom, 'garniture au choix');
    }

    public static function estPlatPrincipal(?string $nom): bool
    {
        $nom = self::normaliser($nom);
        return str_contains($nom, 'grillade') || str_contains($nom, 'nos plats africains') || str_contains($nom, 'nos plats francais');
    }

    public static function produitEstGrillade(Produit $produit): bool
    {
        return self::estGrillades($produit->categorie?->nom);
    }

    public static function produitEstPlatPrincipal(Produit $produit): bool
    {
        return self::estPlatPrincipal($produit->categorie?->nom);
    }

    public static function produitEstAccompagnement(Produit $produit): bool
    {
        return self::estAccompagnement($produit->categorie?->nom);
    }

    public static function categorieGrilladesId(): ?int
    {
        return Categorie::query()->get(['id', 'nom'])
            ->first(fn (Categorie $categorie) => self::estGrillades($categorie->nom))?->id;
    }

    public static function categorieAccompagnementsId(): ?int
    {
        return Categorie::query()->get(['id', 'nom'])
            ->first(fn (Categorie $categorie) => self::estAccompagnement($categorie->nom))?->id;
    }
}
