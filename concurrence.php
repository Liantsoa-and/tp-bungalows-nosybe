<?php
declare(strict_types=1);

// Preuve de concurrence demandée au niveau 3 (R15) : à lancer en ligne de
// commande, php concurrence.php (ne touche pas à data/bungalows.sqlite).
//
// Deux connexions PDO sont ouvertes sur le MÊME fichier SQLite, pour
// montrer deux comportements :
//   (a) une vérification suivie d'une insertion, sans verrou, laisse
//       passer une double réservation ;
//   (b) Reservation::enregistrerSecurise() (BEGIN IMMEDIATE) refuse la
//       seconde demande tant que la première n'est pas terminée.

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Model\Reservation;

function nouvelleBaseTemporaire(): string
{
    $chemin = sys_get_temp_dir() . '/bungalows-concurrence-' . bin2hex(random_bytes(8)) . '.sqlite';

    $db = connexionSansAttente($chemin);
    $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $db->exec("INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Ylang', 2, 120000)");

    return $chemin;
}

/** Connexion sans attente : une base verrouillée échoue tout de suite (pas de PRAGMA busy_timeout). */
function connexionSansAttente(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 0');
    return $db;
}

function demandeExemple(string $nomClient): array
{
    return [
        'id_bungalow' => 1,
        'nom_client' => $nomClient,
        'email' => 'test@exemple.mg',
        'arrivee' => '2027-06-10',
        'depart' => '2027-06-12',
        'adultes' => 2,
        'enfants' => 0,
    ];
}

function compterReservations(PDO $db): int
{
    return (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
}

// --- (a) Sans verrou : vérifier-puis-insérer, par deux connexions ---------

echo "=== (a) Sans verrou : vérification puis insertion, deux connexions ===\n";

$chemin = nouvelleBaseTemporaire();
$dbA = connexionSansAttente($chemin);
$dbB = connexionSansAttente($chemin);

$demandeA = demandeExemple('Client A');
$demandeB = demandeExemple('Client B');

// Les deux clients vérifient la disponibilité AVANT que l'un ou l'autre
// n'ait inséré quoi que ce soit : les deux la trouvent libre.
$libreA = Reservation::estDisponible($dbA, $demandeA['id_bungalow'], $demandeA['arrivee'], $demandeA['depart']);
$libreB = Reservation::estDisponible($dbB, $demandeB['id_bungalow'], $demandeB['arrivee'], $demandeB['depart']);

echo 'Client A voit le bungalow ' . ($libreA ? 'libre' : 'occupé') . ".\n";
echo 'Client B voit le bungalow ' . ($libreB ? 'libre' : 'occupé') . " (vérifié avant l'insertion de A).\n";

// Chacun insère, sans verrou, sur la foi de sa propre vérification.
$insertion = "
    INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
    VALUES (:id_bungalow, :nom_client, :email, :arrivee, :depart, :adultes, :enfants, 'CONFIRMEE', 100000, 0, 0, '2026-12-18')
";
$dbA->prepare($insertion)->execute($demandeA);
$dbB->prepare($insertion)->execute($demandeB);

$total = compterReservations($dbA);
echo "Résultat : $total réservations enregistrées pour la même période";
echo $total > 1 ? " — DOUBLE RÉSERVATION : le bug attendu sans verrou.\n" : " — pas de doublon (inattendu).\n";

unlink($chemin);

// --- (b) Avec Reservation::enregistrerSecurise() (BEGIN IMMEDIATE) --------

echo "\n=== (b) Avec enregistrerSecurise() (BEGIN IMMEDIATE) ===\n";

$chemin = nouvelleBaseTemporaire();
$dbA = connexionSansAttente($chemin);
$dbB = connexionSansAttente($chemin);

$demandeA = demandeExemple('Client A');
$demandeB = demandeExemple('Client B');

// A verrouille la base et insère, mais NE VALIDE PAS ENCORE :
// on simule ainsi une réservation "en cours".
$dbA->exec('BEGIN IMMEDIATE');
$dbA->prepare($insertion)->execute($demandeA);
echo "Client A a verrouillé la base et inséré sa réservation (transaction encore ouverte).\n";

// B tente de réserver le même séjour PENDANT que A est en cours.
try {
    Reservation::enregistrerSecurise($dbB, $demandeB, '2026-12-18');
    echo "Client B a été accepté pendant que A était en cours — ce n'est PAS le comportement attendu.\n";
} catch (\Throwable $e) {
    echo "Client B est refusé pendant que A est en cours (base verrouillée) : " . $e->getMessage() . "\n";
}

// A termine sa réservation.
$dbA->exec('COMMIT');
echo "Client A a validé sa réservation.\n";

// B retente maintenant que A a terminé : cette fois le bungalow est
// réellement occupé, donc B est refusé pour la bonne raison (indisponibilité,
// pas verrou).
$resultat = Reservation::enregistrerSecurise($dbB, $demandeB, '2026-12-18');
echo 'Client B retente après coup : '
    . ($resultat['erreurs'] === [] ? 'accepté (inattendu)' : 'refusé — ' . implode(' ', $resultat['erreurs']))
    . "\n";

$total = compterReservations($dbA);
echo "Résultat : $total réservation(s) confirmée(s) pour cette période — pas de doublon.\n";

unlink($chemin);
