<?php

declare(strict_types=1);

namespace Bungalows\Model;

use PDO;

final class Reservation
{
    /**
     * Compte les réservations confirmées qui chevauchent une période.
     */
    public static function compterConflits(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $reservationId = null
    ): int {
        $sql = "
            SELECT COUNT(*)
            FROM reservation
            WHERE id_bungalow = :id_bungalow
            AND statut = 'CONFIRMEE'
            AND arrivee < :depart
            AND depart > :arrivee
        ";

        $params = [
            ':id_bungalow' => $idBungalow,
            ':depart' => $depart,
            ':arrivee' => $arrivee
        ];

        if ($reservationId !== null) {
            $sql .= " AND id <> :reservation_id";
            $params[':reservation_id'] = $reservationId;
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Vérifie si le bungalow est disponible.
     */
    public static function estDisponible(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $reservationId = null
    ): bool {
        $conflitsReservations = self::compterConflits(
            $db,
            $idBungalow,
            $arrivee,
            $depart,
            $reservationId
        );

        if ($conflitsReservations > 0) {
            return false;
        }

        return !Fermeture::estFerme(
            $db,
            $idBungalow,
            $arrivee,
            $depart
        );
    }

    /**
 * Compte les séjours terminés d'un client à partir de son email.
 */
public static function compterSejoursTermines(
    PDO $db,
    string $email,
    string $jour
): int {
    $sql = "
        SELECT COUNT(*)
        FROM reservation
        WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
        AND statut = 'CONFIRMEE'
        AND depart <= :jour
    ";

    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':email' => $email,
        ':jour' => $jour
    ]);

    return (int) $stmt->fetchColumn();
}
}

