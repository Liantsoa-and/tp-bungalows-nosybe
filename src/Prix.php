<?php
declare(strict_types=1);

namespace Bungalows;

final class Prix
{
    public static function nuit(int $base, string $nuit): int
    {
        $jourSemaine = Dates::lire($nuit)->format('N');
        $weekEnd = $jourSemaine === '5' || $jourSemaine === '6' ? 120 : 100;
        return intdiv($base * Saison::coefficient($nuit) * $weekEnd
            + 5000, 10000);
    }

    /** @return list<array{0: string, 1: int}> */
    public static function detail(
        string $arrivee,
        string $depart,
        int $base
    ): array {
        $detail = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $detail[] = [$nuit, self::nuit($base, $nuit)];
        }
        return $detail;
    }

    public static function taxeSejour(int $adultes, int $nombreNuits): int
    {
        return 2000 * $adultes * min($nombreNuits, 7);
    }

    public static function acompte(int $net, string $arrivee, string $jour): int
    {
        if (Dates::ecartJours($jour, $arrivee) < 7) {
            return $net;
        }

        // 30 % du net, arrondi au millier supérieur
        $acompte = intdiv($net * 30 + 99_999, 100_000) * 1_000;

        return min($acompte, $net);
    }
}


