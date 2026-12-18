<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Annulation;
use Bungalows\Base;
use Bungalows\CalculateurDevis;
use Bungalows\Dates;
use Bungalows\Model\Reservation;
use Bungalows\Prix;
use Bungalows\RechercheDisponibilite;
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
        'rechercheLibre' => [],
        'rechercheResultat' => null,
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

    if ($erreurs === []) {
        if (!Reservation::estDisponible($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])) {
            $erreurs[] = 'Bungalow occupé sur cette période.';
        }

        array_push($erreurs, ...ValidateurDemande::verifierSejourMinimal($saisie['arrivee'], $saisie['depart']));
    }

    $detail = [];
    $nombreNuits = 0;
    if ($erreurs === []) {
        $detail = Prix::detail($saisie['arrivee'], $saisie['depart'], (int) $bungalow['prix_base']);
        $nombreNuits = Dates::ecartJours($saisie['arrivee'], $saisie['depart']);
    }

    $sousTotal = array_sum(array_column($detail, 1));

    $remiseType = null;
    $remisePourcentage = 0;
    $remiseMontant = 0;
    if ($erreurs === []) {
        $nuits = Dates::nuits($saisie['arrivee'], $saisie['depart']);
        $pourcentageLongueDuree = CalculateurDevis::pourcentageLongueDuree($nombreNuits);

        $nombreSejours = Reservation::compterSejoursTermines($db, $saisie['email'], $jour);
        $pourcentageFidelite = CalculateurDevis::fideliteApplicable($nuits)
            ? CalculateurDevis::pourcentageFidelite($nombreSejours)
            : 0;

        $remise = CalculateurDevis::choisirRemise($pourcentageLongueDuree, $pourcentageFidelite);
        $remisePourcentage = $remise['pourcentage'];
        $remiseType = $remisePourcentage > 0 ? $remise['type'] : null;
        $remiseMontant = CalculateurDevis::calculerMontantRemise($sousTotal, $remisePourcentage);
    }

    $net = $sousTotal - $remiseMontant;
    $taxeSejour = Prix::taxeSejour($saisie['adultes'], $nombreNuits);
    $total = $net + $taxeSejour;

    $accompte = 0;
    if ($erreurs === []) {
        $accompte = Prix::acompte($net, $saisie['arrivee'], $jour);
    }

    $lignes = [];
    if ($erreurs === []) {
        $libelleRemise = 'aucune';
        if ($remiseType !== null) {
            $libelleRemise = ($remiseType === 'LONGUE_DUREE' ? 'longue durée' : 'fidélité')
                . " {$remisePourcentage} % : " . number_format($remiseMontant, 0, ',', ' ') . ' Ar';
        }

        $lignes = [
            ['Nombre de nuits', (string) $nombreNuits],
            ['Sous-total', $sousTotal],
            ['Remise', $libelleRemise],
            ['Net', $net],
            ['Taxe de séjour (à payer sur place)', $taxeSejour],
            ['Total', $total],
            ['Acompte à verser en ligne', $accompte],
        ];
    }

    page([
        'saisie' => $saisie,
        'jour' => $jour,
        'resultat' => [
            'erreurs' => $erreurs,
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => $erreurs === [],
        ],
        'message' => $erreurs === []
            ? ['type' => 'ok', 'texte' => 'Demande acceptable.']
            : null,
    ]);
});
Flight::route('POST /reserver', function (): void {
    $saisie = demande();
    $jour = jourDuFormulaire();

    $db = Base::ouvrir();

    try {
        $resultat = Reservation::enregistrerSecurise(
            $db,
            $saisie,
            $jour
        );

        if ($resultat['erreurs'] !== []) {
            page([
                'saisie' => $saisie,
                'jour' => $jour,
                'resultat' => [
                    'erreurs' => $resultat['erreurs'],
                    'lignes' => [],
                    'detail' => [],
                    'reservable' => false,
                ],
            ]);
            return;
        }

        page([
            'saisie' => [],
            'jour' => $jour,
            'message' => [
                'type' => 'ok',
                'texte' => 'Réservation enregistrée avec succès. Numéro : '
                    . $resultat['id'],
            ],
        ]);
    } catch (Throwable $e) {
        error_log($e->getMessage());

        page([
            'saisie' => $saisie,
            'jour' => $jour,
            'message' => [
                'type' => 'erreur',
                'texte' => 'Impossible d’enregistrer la réservation. Veuillez réessayer.',
            ],
        ]);
    }
});

Flight::route('POST /annuler/@id', function (string $id): void {
    $jour = jourDuFormulaire();
    $resultat = Annulation::annuler(Base::ouvrir(), (int) $id, $jour);

    page([
        'jour' => $jour,
        'message' => [
            'type' => $resultat['succes'] ? 'ok' : 'erreur',
            'texte' => $resultat['texte'],
        ],
    ]);
});

Flight::route('POST /prochaine-arrivee-libre', function (): void {
    $d = Flight::request()->data;
    $rechercheLibre = [
        'id_bungalow' => (int) $d->id_bungalow,
        'nombre_nuits' => (int) $d->nombre_nuits,
        'date_debut' => (string) $d->date_debut,
    ];

    $date = RechercheDisponibilite::prochaineArriveeLibre(
        Base::ouvrir(),
        $rechercheLibre['id_bungalow'],
        $rechercheLibre['nombre_nuits'],
        $rechercheLibre['date_debut']
    );

    page([
        'rechercheLibre' => $rechercheLibre,
        'rechercheResultat' => [
            'id_bungalow' => $rechercheLibre['id_bungalow'],
            'nombre_nuits' => $rechercheLibre['nombre_nuits'],
            'date' => $date,
        ],
    ]);
});

Flight::start();
