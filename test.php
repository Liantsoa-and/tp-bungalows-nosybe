<?php

require_once __DIR__ . '/vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Model\Reservation;

$db = Base::ouvrir();

$disponible = Reservation::estDisponible(
    $db,
    1,
    '2027-02-01',
    '2027-02-05'
);

echo $disponible ? "Disponible\n" : "Indisponible\n";