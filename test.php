
<?php

require_once __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Model\Reservation;
use Bungalows\CalculateurDevis;

$db = Base::ouvrir();

$tests = [
    [
        'nom' => 'Reservation deja confirmee',
        'bungalow' => 1,
        'arrivee' => '2027-01-10',
        'depart' => '2027-01-12',
        'attendu' => false,
    ],
    [
        'nom' => 'Periode libre',
        'bungalow' => 1,
        'arrivee' => '2027-02-01',
        'depart' => '2027-02-05',
        'attendu' => true,
    ],
    [
        'nom' => 'Reservation passee',
        'bungalow' => 1,
        'arrivee' => '2026-03-02',
        'depart' => '2026-03-05',
        'attendu' => false,
    ],
    [
        'nom' => 'Periode pendant une fermeture',
        'bungalow' => 2,
        'arrivee' => '2027-03-03',
        'depart' => '2027-03-06',
        'attendu' => false,
    ],
    [
        'nom' => 'Periode apres une fermeture',
        'bungalow' => 2,
        'arrivee' => '2027-03-08',
        'depart' => '2027-03-10',
        'attendu' => true,
    ],
];

echo "\n";
echo "============================================\n";
echo "          TEST DE DISPONIBILITE\n";
echo "============================================\n";

$reussis = 0;

foreach ($tests as $i => $test) {
    $disponible = Reservation::estDisponible(
        $db,
        $test['bungalow'],
        $test['arrivee'],
        $test['depart']
    );

    $resultat = $disponible ? 'DISPONIBLE' : 'INDISPONIBLE';
    $statut = $disponible === $test['attendu'] ? 'OK' : 'ERREUR';

    if ($statut === 'OK') {
        $reussis++;
    }

    echo "\nTEST " . ($i + 1) . " : {$test['nom']}\n";
    echo "Bungalow : {$test['bungalow']}\n";
    echo "Periode  : {$test['arrivee']} -> {$test['depart']}\n";
    echo "Resultat : $resultat\n";
    echo "Statut   : $statut\n";
}

echo "\n============================================\n";
echo "BILAN : $reussis / " . count($tests) . " tests reussis\n";
echo "============================================\n\n";


echo "\n============================================\n";
echo "          TEST REMISE LONGUE DUREE R8\n";
echo "============================================\n";

$testsR8 = [
    ['nuits' => 6,  'attendu' => 0],
    ['nuits' => 7,  'attendu' => 10],
    ['nuits' => 13, 'attendu' => 10],
    ['nuits' => 14, 'attendu' => 15],
];

$reussisR8 = 0;

foreach ($testsR8 as $index => $test) {
    $resultat = CalculateurDevis::pourcentageLongueDuree($test['nuits']);

    $ok = $resultat === $test['attendu'];

    echo "TEST " . ($index + 1) . " : {$test['nuits']} nuits\n";
    echo "Attendu : {$test['attendu']} % | Obtenu : {$resultat} %\n";
    echo "Statut  : " . ($ok ? "OK" : "ECHEC") . "\n\n";

    if ($ok) {
        $reussisR8++;
    }
}

echo "BILAN R8 : {$reussisR8} / " . count($testsR8) . " tests reussis\n";