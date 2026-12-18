<?php
declare(strict_types=1);

namespace Bungalows;

use Bungalows\Model\Reservation;
use PDO;

/**
 * Bonus A : recherche de la prochaine arrivée libre pour un bungalow.
 */
final class RechercheDisponibilite
{
    private const HORIZON_JOURS = 365;

    /**
     * Cherche, à partir de $dateDebut, la première date d'arrivée telle que
     * les $nombreNuits nuits suivantes soient toutes libres pour ce bungalow.
     * Retourne null si aucune date n'est trouvée dans l'horizon d'un an.
     */
    public static function prochaineArriveeLibre(
        PDO $db,
        int $idBungalow,
        int $nombreNuits,
        string $dateDebut
    ): ?string {
        $arrivee = $dateDebut;

        for ($i = 0; $i <= self::HORIZON_JOURS; $i++) {
            $depart = Dates::ajouter($arrivee, $nombreNuits);

            if (Reservation::estDisponible($db, $idBungalow, $arrivee, $depart)) {
                return $arrivee;
            }

            $arrivee = Dates::ajouter($arrivee, 1);
        }

        return null;
    }
}
