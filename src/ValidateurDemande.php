<?php
declare(strict_types=1);

namespace Bungalows;

final class ValidateurDemande
{
    /** @return list<string> */
    public static function verifierDates(array $demande, string $jour): array
    {
        $arrivee = (string) ($demande['arrivee'] ?? '');
        $depart = (string) ($demande['depart'] ?? '');

        $arriveeOk = Dates::lire($arrivee) !== null;
        $departOk = Dates::lire($depart) !== null;
        if (!$arriveeOk || !$departOk) {
            return ['Date invalide (format AAAA-MM-JJ).'];
        }

        $erreurs = [];
        if ($arrivee < $jour) {
            $erreurs[] = 'La date d’arrivée ne doit pas être dans le passé.';
        }
        if ($depart <= $arrivee) {
            $erreurs[] = 'La date de départ doit être strictement après la date d’arrivée.';
        }

        return $erreurs;
    }

    /** @return list<string> */
    public static function verifier(array $demande, string $jour, int $capacite): array
    {
        $erreursDates = self::verifierDates($demande, $jour);
        $arriveeValide = Dates::lire((string) ($demande['arrivee'] ?? '')) !== null;
        $departValide = Dates::lire((string) ($demande['depart'] ?? '')) !== null;
        if (!$arriveeValide || !$departValide) {
            return $erreursDates;
        }

        $adultes = (int) ($demande['adultes'] ?? 0);
        $enfants = (int) ($demande['enfants'] ?? 0);
        $places = $adultes + intdiv(max(0, $enfants) + 1, 2);
        if ($places > $capacite) {
            $erreursDates[] = "Capacité dépassée : {$places} place(s) demandée(s) pour une capacité de {$capacite}.";
        }

        if ($adultes < 1) {
            $erreursDates[] = 'Il faut au moins un adulte.';
        }

        $nuits = count(Dates::nuits((string) $demande['arrivee'], (string) $demande['depart']));
        if ($nuits > 30) {
            $erreursDates[] = "Séjour trop long : {$nuits} nuits demandées, 30 au plus.";
        }

        return $erreursDates;
    }

    /** Contrôle la durée minimale selon les nuits incluses dans le séjour (R7). */
    public static function verifierSejourMinimal(string $arrivee, string $depart): array
    {
        $nuits = Dates::nuits($arrivee, $depart);
        $minimum = 1;
        $contientHauteSaison = false;

        foreach ($nuits as $nuit) {
            $moisJour = substr($nuit, 5, 5);
            if ($moisJour >= '12-24' || $moisJour <= '01-01') {
                $minimum = 5;
                break;
            }

            if (Saison::coefficient($nuit) === Saison::HAUTE) {
                $contientHauteSaison = true;
            }
        }

        if ($minimum !== 5 && $contientHauteSaison) {
            $minimum = 3;
        }

        if (count($nuits) < $minimum) {
            return ["Séjour trop court : {$minimum} nuit(s) minimum requise(s) pour cette période."];
        }

        return [];
    }
}
