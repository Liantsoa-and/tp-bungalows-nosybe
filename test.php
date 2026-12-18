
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
echo "\n============================================\n";
echo "          TEST REMISE FIDELITE R9\n";
echo "============================================\n";

$testsR9 = [
    ['sejours' => 0, 'attendu' => 0],
    ['sejours' => 1, 'attendu' => 0],
    ['sejours' => 2, 'attendu' => 5],
    ['sejours' => 4, 'attendu' => 5],
    ['sejours' => 5, 'attendu' => 8],
    ['sejours' => 6, 'attendu' => 8],
];

$reussisR9 = 0;

foreach ($testsR9 as $index => $test) {
    $resultat = CalculateurDevis::pourcentageFidelite($test['sejours']);

    $ok = $resultat === $test['attendu'];

    echo "TEST " . ($index + 1) . " : {$test['sejours']} séjours\n";
    echo "Attendu : {$test['attendu']} % | Obtenu : {$resultat} %\n";
    echo "Statut  : " . ($ok ? "OK" : "ECHEC") . "\n\n";

    if ($ok) {
        $reussisR9++;
    }
}

echo "BILAN R9 : {$reussisR9} / " . count($testsR9) . " tests reussis\n";

echo "\n============================================\n";
echo "       TEST COMPTAGE SEJOURS TERMINES R9\n";
echo "============================================\n";
echo "\n============================================\n";
echo "       TEST COMPTAGE SEJOURS TERMINES R9\n";
echo "============================================\n";

$testsComptageR9 = [
    [
        'email' => ' rakoto@exemple.mg ',
        'jour' => '2027-01-14',
        'attendu' => 3,
    ],
    [
        'email' => 'RAKOTO@EXEMPLE.MG',
        'jour' => '2027-01-13',
        'attendu' => 2,
    ],
    [
        'email' => 'inconnu@exemple.mg',
        'jour' => '2027-12-31',
        'attendu' => 0,
    ],
];

$reussisComptageR9 = 0;

foreach ($testsComptageR9 as $index => $test) {
    $resultat = Reservation::compterSejoursTermines(
        $db,
        $test['email'],
        $test['jour']
    );

    $ok = $resultat === $test['attendu'];

    echo "TEST " . ($index + 1) . " : {$test['email']} au {$test['jour']}\n";
    echo "Attendu : {$test['attendu']} | Obtenu : {$resultat}\n";
    echo "Statut  : " . ($ok ? "OK" : "ECHEC") . "\n\n";

    if ($ok) {
        $reussisComptageR9++;
    }
}

echo "BILAN COMPTAGE R9 : {$reussisComptageR9} / "
    . count($testsComptageR9) . " tests reussis\n";