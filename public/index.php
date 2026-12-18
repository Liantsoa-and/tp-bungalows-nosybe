<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Model\Reservation;
use Bungalows\Saison;
use Bungalows\ValidateurDemande;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

/** @return list<array{0: string, 1: int}> */
function detailDesNuits(string $arrivee, string $depart, int $prixBase): array
{
    $detail = [];

    foreach (Dates::nuits($arrivee, $depart) as $nuit) {
        $jourSemaine = (int) Dates::lire($nuit)->format('N');
        $coefficientWeekEnd = $jourSemaine >= 5 ? 120 : 100;
        $prix = intdiv($prixBase * Saison::coefficient($nuit) * $coefficientWeekEnd + 5000, 10000);
        $detail[] = [$nuit, $prix];
    }

    return $detail;
}

Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
//   POST /reserver       enregistre la réservation
//   POST /annuler/@id    annule une réservation
Flight::route('POST /devis', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();

    $db = Base::ouvrir();
    $requete = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = ?');
    $requete->execute([$saisie['id_bungalow']]);
    $bungalow = $requete->fetch();

    if ($bungalow === false) {
        $erreurs = ['Numéro de bungalow inexistant.'];
    } else {
        $erreurs = ValidateurDemande::verifier($saisie, $jour, (int) $bungalow['capacite']);
    }

    if ($erreurs === [] && !Reservation::estDisponible($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
        $erreurs[] = 'Bungalow occupé sur cette période.';
    }

    $detail = [];
    if ($erreurs === []) {
        $detail = detailDesNuits($saisie['arrivee'], $saisie['depart'], (int) $bungalow['prix_base']);
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $detail === [] ? [] : [['Nombre de nuits', count($detail)]],
            'detail' => $detail,
            'reservable' => $erreurs === [],
        ],
        'message' => $erreurs === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable.']
            : null,
    ]);
});

Flight::start();
