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
}
