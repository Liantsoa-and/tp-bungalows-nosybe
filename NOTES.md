# Notes du binôme

**Binôme :** Ny Aina Andréane FENOHERILIANTSOA (A) et Jedidia FANEVA (B)
**Groupe / classe :** B/P18 (A) et A/P18 (B)

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal, taxe de séjour, acompte (R5 à R7, R11, R12) | Remises (R8 à R10) |
| 3 | | |

## Architecture choisie

- `src/Dates.php` : utilitaires dates (lecture/validation `AAAA-MM-JJ`, écart, nuits) — réutilisé.
- `src/ValidateurDemande.php` : contrôles de la demande (R1 dates réelles/cohérentes, R3 capacité, R4 durée max 30 nuits et au moins un adulte) ; `verifierSejourMinimal()` applique R7 après validation du niveau 1.
- `src/Saison.php` (R5) : `Saison::coefficient(string $nuit): int` retourne 100/120/150 selon la date de la nuit. Comparaison sur `mois-jour` (chaîne `MM-DD`, extraite par `substr`) pour gérer la plage haute saison qui enjambe le changement d'année (15 déc → 5 jan).
- `src/Prix.php` (R5/R6/R11/R12) : `Prix::nuit()` combine le coefficient saisonnier et la majoration de vendredi/samedi ; `Prix::detail()` calcule le montant de chaque nuit avec un arrondi entier, à 0,5 vers le haut. `Prix::taxeSejour(adultes, nombreNuits)` calcule la taxe de séjour (R11), indépendante des remises (R8-R10) : elle n'a besoin que du nombre d'adultes et de nuits, donc codable et testable avant que B ait fini R8-R10. `Prix::acompte(net, arrivee, jour)` (R12) prend le **net en paramètre** (même logique : testable sans attendre R8-R10) ; retourne le net entier si l'arrivée est à moins de 7 jours, sinon 30 % du net arrondi au millier supérieur, plafonné au net.
- `src/CalculateurDevis.php` (R8-R10) : `pourcentageLongueDuree(nombreNuits)` (0/10/15 %) et `pourcentageFidelite(nombreSejours)` (0/5/8 %) sont des fonctions pures indépendantes ; `fideliteApplicable(array $nuits)` ajoutée pour R9 (met la fidélité hors-jeu dès qu'une nuit du séjour est de haute saison, avant même de regarder le nombre de séjours) ; `choisirRemise()` ne cumule pas (R10) et retient la plus forte, la longue durée l'emportant à égalité ; `calculerMontantRemise(sousTotal, pourcentage)` arrondit à l'ariary le plus proche.
- `src/Model/Reservation.php` / `src/Model/Fermeture.php` (R2) : disponibilité (chevauchement de réservations confirmées et des fermetures), branchés dans `POST /devis` après la validation R1/R3/R4. `Reservation::compterSejoursTermines(db, email, jour)` (R9) compte les réservations `CONFIRMEE` du client (courriel comparé en minuscules, espaces ignorés) dont le départ est à la date du jour ou avant.
- `public/index.php` : routes minces ; `POST /devis` lit la demande, charge capacité et prix de base, applique les validations R1/R3/R4, puis contrôle disponibilité (R2) et séjour minimal (R7). Si aucun refus, il demande le détail des prix à `Prix::detail()`, calcule la remise (longue durée vs fidélité, la plus forte retenue) puis `net = sous_total - remise`, `taxe`, `total = net + taxe` et `acompte` sur le **net** (pas le sous-total), et transmet le tout à la vue (nombre de nuits, sous-total, remise avec son type et son pourcentage, net, taxe, total, acompte, détail nuit par nuit).
- `src/Base.php` : connexion SQLite (`ouvrir()` / `enMemoire()` pour tests).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-02-30` (date inexistante) | Refus « Date invalide » et **aucun autre** refus affiché | `curl` POST `/devis` (jour simulé 2026-12-18) |
| 2 | R1 | Arrivée = jour simulé (`2026-12-18 -> 2026-12-20`) | Accepté (arriver le jour même est permis) | `curl` POST `/devis` |
| 3 | R1 | Départ = arrivée (`2027-02-10 -> 2027-02-10`) | Refus (départ strictement après l'arrivée, 0 nuit) | `curl` POST `/devis` |
| 4 | R3 | Vanille (cap. 4), 2 adultes + 4 enfants | Accepté : 2 + 4/2 = 4 places (pile la capacité) | `curl` POST `/devis` |
| 5 | R3 | Date invalide + capacité dépassée (Ylang, 2 ad. + 5 enf., 30/02) | Seul refus « Date invalide » (pas de cumul avec capacité) | `curl` POST `/devis` |
| 6 | R3 | 1 adulte + 1 enfant = 2 places (arrondi au supérieur) | `intdiv(enfants+1,2)` en entiers (pas de float) | Cas Ylang 1 ad./3 enf. refusé, 1 ad./2 enf. accepté |
| 7 | R4 | 0 adulte, 1 enfant | Refus « Il faut au moins un adulte » | `curl` POST `/devis` |
| 8 | R4 | Séjour de 31 nuits (10 février → 13 mars 2027) | Refus « Séjour trop long : 31 nuits... » | `curl` POST `/devis` |
| 9 | R4 | Séjour de 30 nuits pile | Accepté (30 nuits autorisées « au plus ») | `curl` POST `/devis` |
| 10 | R5 | Nuit du 14/12 vs 15/12 (veille/jour du début de la haute saison de fin d'année) | 14/12 → basse (100), 15/12 → haute (150) | Script PHP de cas unitaires (`Saison::coefficient`) |
| 11 | R5 | Nuit du 05/01 vs 06/01 (fin/lendemain de la haute saison à cheval sur l'année) | 05/01 → haute (150), 06/01 → basse (100) | Script PHP de cas unitaires |
| 12 | R6 | Prix de Vanille (base 180 000 Ar), jeudi 04/02/2027, vendredi 05/02/2027 et vendredi 16/07/2027 | Respectivement 180 000, 216 000 et 324 000 Ar ; coefficients saison/week-end multipliés | Script PHP utilisant `Prix::nuit()` |
| 13 | R7 | Séjour 24→27/12/2027 (3 nuits) | Refus : 5 nuits minimum, car une nuit tombe dans la période Noël/Nouvel An | Appel PHP à `ValidateurDemande::verifierSejourMinimal()` |
| 14 | R7 | Séjour 14→16/07/2027 (2 nuits) et 20→23/12/2027 (3 nuits) | Premier refusé (3 nuits minimum, nuit du 15 en haute saison) ; second accepté (minimum 1 nuit) | Appel PHP à `verifierSejourMinimal()` |
| 15 | R7 | Séjour 31/12/2027→02/01/2028 (2 nuits) et 15→18/07/2027 (3 nuits) | Premier refusé (période Noël/Nouvel An), second accepté (minimum 3 nuits en haute saison) | Appel PHP à `verifierSejourMinimal()` |
| 16 | R11 | Baobab, 1er→15 mars 2027, 2 adultes, 14 nuits | Taxe plafonnée à 28 000 Ar (2 000 × 2 adultes × 7 nuits, pas 14) | `curl` POST `/devis`, comparé au jeu d'essai F du sujet |
| 17 | R6 | Nuit du dimanche (ex. 7 et 14 mars 2027, dans un séjour Baobab de 14 nuits) | Le dimanche est un jour normal (100 %), **pas** un jour de week-end majoré — seuls vendredi et samedi le sont | Script PHP comparant le sous-total au jeu d'essai F (3 700 000 Ar attendu) ; a révélé un bug (`>= 5` incluait le dimanche), corrigé en `=== 5 \|\| === 6` |
| 18 | R12 | Baobab, 1er→11 mars 2027, date du jour 2027-02-26 (arrivée dans 3 jours) | Acompte = net entier (2 600 000 Ar), pas 30 % | `curl` POST `/devis`, comparé au jeu d'essai G du sujet |
| 19 | R12 | Net 1 350 000 Ar (exemple E) : 30 % = 405 000 Ar pile, déjà multiple de 1 000 | Acompte = 405 000 Ar (pas de millier ajouté inutilement) | Script PHP sur `Prix::acompte()` |
| 20 | R9/R10 | Vanille, 8→15 fév. 2027, `faly@exemple.mg` (5 séjours terminés => fidélité 8 % possible), 7 nuits (exemple C du sujet) | Remise de 10 % (longue durée) retenue, **pas** 8 % (fidélité) : les remises ne se cumulent pas, la plus forte gagne | `curl` POST `/devis` : net 1 198 800 Ar, identique à l'exemple B (client inconnu) |
| 21 | R9 | Vanille, 13→18 juillet 2027, `faly@exemple.mg` (exemple E du sujet) : client fidèle mais séjour en haute saison (nuits du 15 au 17 juillet) | Remise fidélité **non applicable** (0 %), pas seulement écartée : aucune remise, net = sous-total | `curl` POST `/devis` : remise « aucune », net 1 350 000 Ar |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Arrivée en haute saison (seuils doublés) |
|---|---|---|
| 14 ou plus (28 ou plus) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % | 100 % |

*La haute saison d'annulation dépend de la nuit d'arrivée uniquement (R14). Pénalité sur le net, arrondie à l'ariary le plus proche.*

## Réponses aux questions

1. Chevauchement de deux séjours `[arrivee, depart)` (nuit = date du soir, départ exclu) : `arrivee1 < depart2 AND arrivee2 < depart1`. Elle couvre les 4 cas (arrivée = départ d'un autre => non, car `14 < 14` est faux).
2. Une arrivée le jour d'un départ est acceptée car le départ libère le bungalow ce jour-là (le départ n'est pas une nuit). Exemple réel : un client quitte sa chambre le 14 au matin, le suivant peut arriver le 14 au soir.
3. **Non cumulable (R10)** veut dire que les deux remises sont calculables, mais qu'on n'en garde qu'une (la plus forte) : c'est le cas de l'exemple C, où la fidélité (8 %) existe bel et bien (le client a 5 séjours terminés) mais s'efface devant la longue durée (10 %). **Non applicable (R9)** veut dire que la remise fidélité ne se calcule même pas : dès qu'une nuit du séjour est de haute saison, son pourcentage est mis à 0 avant toute comparaison — c'est le cas de l'exemple E, où le client est fidèle mais où la règle l'exclut d'office.
4. Dans l'exemple F (14 nuits), la taxe de séjour est plafonnée aux 7 premières nuits par R11 (`2000 × adultes × min(nombreNuits, 7)`) : `2000 × 2 × 7 = 28 000 Ar`, et non `2000 × 2 × 14`. Au-delà de 7 nuits, les nuits supplémentaires n'augmentent plus la taxe.

## Bogue le plus instructif

- **Symptôme :** `POST /devis` renvoyait une réponse vide lors des tests R1.
- **Cause :** la route construisait le tableau `$page` mais n'appelait jamais `page(...)`.
- **Correction :** remplacer l'affectation par un appel `page([...])` pour rendre la vue avec le résultat.
