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
}