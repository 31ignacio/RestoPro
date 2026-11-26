<?php

namespace App;

final class Montant
{
    /** Arrondit toujours un montant monétaire vers l'entier supérieur. */
    public static function entierSuperieur(mixed $montant): int
    {
        return (int) ceil(round((float) $montant, 2));
    }
}
