# Notes du binôme

**Binôme :** Ny Aina Andréane FENOHERILIANTSOA (A) et Jedidia FANEVA (B)
**Groupe / classe :** B/P18 (A) et A/P18 (B)

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7)| Remises, taxe, acompte (R8 à R12) |
| 3 | | |

## Architecture choisie

- `src/Dates.php` : utilitaires dates (lecture/validation `AAAA-MM-JJ`, écart, nuits) — réutilisé.
- `src/ValidateurDemande.php` : contrôles de la demande (R1 dates réelles/cohérentes, R3 capacité, R4 durée max 30 nuits et au moins un adulte) ; reçoit la date du jour en paramètre.
- `src/Saison.php` (R5) : `Saison::coefficient(string $nuit): int` retourne 100/120/150 selon la date de la nuit. Comparaison sur `mois-jour` (chaîne `MM-DD`, extraite par `substr`) pour gérer la plage haute saison qui enjambe le changement d'année (15 déc → 5 jan) sans manipuler d'objets date.
- `src/Model/Reservation.php` / `src/Model/Fermeture.php` (R2) : disponibilité (chevauchement de réservations confirmées et des fermetures), branchés dans `POST /devis` après la validation R1/R3/R4.
- `public/index.php` : routes minces ; `POST /devis` lit la demande, charge le bungalow (capacité), appelle le validateur, vérifie la disponibilité, puis rend la page.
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

## Bogue le plus instructif

- **Symptôme :** `POST /devis` renvoyait une réponse vide lors des tests R1.
- **Cause :** la route construisait le tableau `$page` mais n'appelait jamais `page(...)`.
- **Correction :** remplacer l'affectation par un appel `page([...])` pour rendre la vue avec le résultat.
