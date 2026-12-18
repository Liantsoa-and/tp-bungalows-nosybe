<?php

declare(strict_types=1);

namespace Bungalows\Model;
use Bungalows\CalculateurDevis;
use Bungalows\Dates;
use Bungalows\Prix;
use Bungalows\ValidateurDemande;
use Throwable;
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
 * Enregistre une réservation après vérification complète,
 * dans une transaction SQLite verrouillée dès le début.
 *
 * @return array{erreurs: list<string>, id: ?int, devis: array}
 */
public static function enregistrerSecurise(
    PDO $db,
    array $demande,
    string $jour
): array {
    try {
        $db->exec('BEGIN IMMEDIATE');

        // 1. Vérifier que le bungalow existe.
        $stmt = $db->prepare(
            'SELECT capacite, prix_base FROM bungalow WHERE id = :id'
        );
        $stmt->execute([':id' => $demande['id_bungalow']]);
        $bungalow = $stmt->fetch();

        if ($bungalow === false) {
            $db->exec('ROLLBACK');

            return [
                'erreurs' => ['Numéro de bungalow inexistant.'],
                'id' => null,
                'devis' => [],
            ];
        }

        // 2. Validation de la demande.
        $erreurs = ValidateurDemande::verifier(
            $demande,
            $jour,
            (int) $bungalow['capacite']
        );

        // 3. Disponibilité et séjour minimal.
        if ($erreurs === []) {
            if (!self::estDisponible(
                $db,
                (int) $demande['id_bungalow'],
                $demande['arrivee'],
                $demande['depart']
            )) {
                $erreurs[] = 'Bungalow occupé sur cette période.';
            }

            array_push(
                $erreurs,
                ...ValidateurDemande::verifierSejourMinimal(
                    $demande['arrivee'],
                    $demande['depart']
                )
            );
        }

        if ($erreurs !== []) {
            $db->exec('ROLLBACK');

            return [
                'erreurs' => $erreurs,
                'id' => null,
                'devis' => [],
            ];
        }

        // 4. Nombre de nuits et prix de chaque nuit.
        $nuits = Dates::nuits(
            $demande['arrivee'],
            $demande['depart']
        );

        $nombreNuits = count($nuits);

        $detail = Prix::detail(
            $demande['arrivee'],
            $demande['depart'],
            (int) $bungalow['prix_base']
        );

        $sousTotal = array_sum(array_column($detail, 1));

        // 5. Calcul des remises.
        $remiseLongueDuree =
            CalculateurDevis::pourcentageLongueDuree($nombreNuits);

        $nombreSejours = self::compterSejoursTermines(
            $db,
            $demande['email'],
            $jour
        );

        $remiseFidelite = CalculateurDevis::fideliteApplicable($nuits)
            ? CalculateurDevis::pourcentageFidelite($nombreSejours)
            : 0;

        $remise = CalculateurDevis::choisirRemise(
            $remiseLongueDuree,
            $remiseFidelite
        );

        $remiseMontant = CalculateurDevis::calculerMontantRemise(
            $sousTotal,
            $remise['pourcentage']
        );

        // 6. Net, taxe, total et acompte.
        $net = $sousTotal - $remiseMontant;

        $taxe = Prix::taxeSejour(
            (int) $demande['adultes'],
            $nombreNuits
        );

        $total = $net + $taxe;

        $acompte = Prix::acompte(
            $net,
            $demande['arrivee'],
            $jour
        );

        // 7. Insertion dans la même transaction.
        $stmt = $db->prepare("
            INSERT INTO reservation (
                id_bungalow,
                nom_client,
                email,
                arrivee,
                depart,
                adultes,
                enfants,
                statut,
                net,
                taxe,
                verse,
                cree_le
            ) VALUES (
                :id_bungalow,
                :nom_client,
                :email,
                :arrivee,
                :depart,
                :adultes,
                :enfants,
                'CONFIRMEE',
                :net,
                :taxe,
                :verse,
                :cree_le
            )
        ");

        $stmt->execute([
            ':id_bungalow' => $demande['id_bungalow'],
            ':nom_client' => $demande['nom_client'],
            ':email' => $demande['email'],
            ':arrivee' => $demande['arrivee'],
            ':depart' => $demande['depart'],
            ':adultes' => $demande['adultes'],
            ':enfants' => $demande['enfants'],
            ':net' => $net,
            ':taxe' => $taxe,
            ':verse' => $acompte,
            ':cree_le' => $jour,
        ]);

        $id = (int) $db->lastInsertId();

        // 8. Valider définitivement la réservation.
        $db->exec('COMMIT');

        return [
            'erreurs' => [],
            'id' => $id,
            'devis' => [
                'nuits' => $nombreNuits,
                'detail' => $detail,
                'sous_total' => $sousTotal,
                'remise' => $remise,
                'remise_montant' => $remiseMontant,
                'net' => $net,
                'taxe' => $taxe,
                'total' => $total,
                'acompte' => $acompte,
            ],
        ];
    } catch (Throwable $e) {
        // Toute erreur doit annuler la transaction.
        try {
            $db->exec('ROLLBACK');
        } catch (Throwable) {
            // La transaction a éventuellement déjà été annulée.
        }

        throw $e;
    }
}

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

