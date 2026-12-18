<?php

declare(strict_types=1);

namespace Bungalows\Model;

use PDO;

final class Fermeture
{
    /**
     * Compte les fermetures qui chevauchent une période.
     */
    public static function compterConflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart
    ): int {
        $sql = "
            SELECT COUNT(*)
            FROM fermeture
            WHERE id_bungalow = :id_bungalow
            AND debut < :depart
            AND fin > :arrivee
        ";

        $stmt = $db->prepare($sql);

        $stmt->execute([
            ':id_bungalow' => $idBungalow,
            ':depart' => $depart,
            ':arrivee' => $arrivee
        ]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Vérifie si le bungalow est fermé pendant la période.
     */
    public static function estFerme(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart
    ): bool {
        return self::compterConflits(
            $db,
            $idBungalow,
            $arrivee,
            $depart
        ) > 0;
    }
}
