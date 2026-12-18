<?php
declare(strict_types=1);

namespace Bungalows;

/** Coefficients saisonniers applicables à une nuit (date d'arrivée incluse). */
final class Saison
{
    public const BASSE = 100;
    public const MOYENNE = 120;
    public const HAUTE = 150;

    /** Retourne le coefficient en pourcentage pour la nuit donnée. */
    public static function coefficient(string $nuit): int
    {
        $moisJour = substr($nuit, 5, 5);

        if (
            ($moisJour >= '07-15' && $moisJour <= '09-15')
            || $moisJour >= '12-15'
            || $moisJour <= '01-05'
        ) {
            return self::HAUTE;
        }

        if (
            ($moisJour >= '05-01' && $moisJour <= '07-14')
            || ($moisJour >= '09-16' && $moisJour <= '11-30')
        ) {
            return self::MOYENNE;
        }

        return self::BASSE;
    }
}
