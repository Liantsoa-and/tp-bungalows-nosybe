<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Applique les règles R13 et R14 à l'annulation d'une réservation. */
final class Annulation
{
    /**
     * @return array{succes: bool, texte: string}
     */
    public static function annuler(PDO $db, int $idReservation, string $jour): array
    {
        $requete = $db->prepare('SELECT arrivee, depart, net, verse, statut FROM reservation WHERE id = :id');
        $requete->execute([':id' => $idReservation]);
        $reservation = $requete->fetch();

        if ($reservation === false) {
            return ['succes' => false, 'texte' => 'Réservation inconnue.'];
        }
        if ($reservation['statut'] === 'ANNULEE') {
            return ['succes' => false, 'texte' => 'Cette réservation est déjà annulée.'];
        }
        if (Dates::lire($jour) === null) {
            return ['succes' => false, 'texte' => 'Date d’annulation invalide.'];
        }
        if ($jour >= $reservation['depart']) {
            return ['succes' => false, 'texte' => 'Annulation refusée : le séjour est terminé ou a déjà commencé.'];
        }

        $joursAvant = Dates::ecartJours($jour, $reservation['arrivee']);
        $hauteSaison = Saison::coefficient($reservation['arrivee']) === Saison::HAUTE;
        $pourcentage = self::pourcentagePenalite($joursAvant, $hauteSaison);
        $penalite = intdiv((int) $reservation['net'] * $pourcentage + 50, 100);
        $remboursement = max(0, (int) $reservation['verse'] - $penalite);
        $resteDu = max(0, $penalite - (int) $reservation['verse']);

        $miseAJour = $db->prepare(
            "UPDATE reservation
             SET statut = 'ANNULEE', penalite = :penalite,
                 remboursement = :remboursement, annulee_le = :annulee_le
             WHERE id = :id AND statut = 'CONFIRMEE'"
        );
        $miseAJour->execute([
            ':penalite' => $penalite,
            ':remboursement' => $remboursement,
            ':annulee_le' => $jour,
            ':id' => $idReservation,
        ]);

        if ($miseAJour->rowCount() !== 1) {
            return ['succes' => false, 'texte' => 'Cette réservation est déjà annulée.'];
        }

        $texte = 'Réservation annulée. Pénalité : ' . number_format($penalite, 0, ',', ' ')
            . ' Ar ; remboursement : ' . number_format($remboursement, 0, ',', ' ') . ' Ar';
        if ($resteDu > 0) {
            $texte .= ' ; reste dû : ' . number_format($resteDu, 0, ',', ' ') . ' Ar';
        }

        return ['succes' => true, 'texte' => $texte . '.'];
    }

    private static function pourcentagePenalite(int $joursAvant, bool $hauteSaison): int
    {
        if ($hauteSaison) {
            return match (true) {
                $joursAvant >= 28 => 0,
                $joursAvant >= 14 => 30,
                $joursAvant >= 4 => 70,
                default => 100,
            };
        }

        return match (true) {
            $joursAvant >= 14 => 0,
            $joursAvant >= 7 => 30,
            $joursAvant >= 2 => 70,
            default => 100,
        };
    }
}
