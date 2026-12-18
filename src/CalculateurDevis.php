<?php

declare(strict_types=1);

namespace Bungalows;

final class CalculateurDevis
{
    /**
     * Retourne le pourcentage de remise de longue durée (R8).
     */
    public static function pourcentageLongueDuree(int $nombreNuits): int
    {
        if ($nombreNuits >= 14) {
            return 15;
        }

        if ($nombreNuits >= 7) {
            return 10;
        }

        return 0;
    }
    /**
     * Retourne le pourcentage de remise fidélité selon les séjours terminés.
     */
    public static function pourcentageFidelite(int $nombreSejours): int
    {
        if ($nombreSejours >= 5) {
            return 8;
        }

        if ($nombreSejours >= 2) {
            return 5;
        }

        return 0;
    }

    /**
     * Choisit la meilleure remise sans cumul.
     * En cas d'égalité, la remise longue durée est prioritaire.
     */
    public static function choisirRemise(
        int $remiseLongueDuree,
        int $remiseFidelite
    ): array {
        if ($remiseLongueDuree >= $remiseFidelite) {
            return [
                'type' => 'LONGUE_DUREE',
                'pourcentage' => $remiseLongueDuree,
            ];
        }

        return [
            'type' => 'FIDELITE',
            'pourcentage' => $remiseFidelite,
        ];
    }

    /**
     * Calcule le montant de la remise avec un arrondi au ariary le plus proche.
     */
    public static function calculerMontantRemise(
        int $sousTotal,
        int $pourcentage
    ): int {
        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}
