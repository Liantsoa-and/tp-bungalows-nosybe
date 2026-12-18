# Notes du binôme

**Binôme :** Ny Aina Andréane FENOHERILIANTSOA (A) et Jedidia FANEVA (B)
**Groupe / classe :** B/P18 (A) et A/P18 (B)

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal, taxe de séjour, acompte (R5 à R7, R11, R12) | Remises (R8 à R10) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |


## Architecture choisie

- `src/Dates.php` : utilitaires dates (`lire`, `ecartJours`, `ajouter`, `nuits`), réutilisé partout.
- `src/ValidateurDemande.php` : R1 (dates), R3 (capacité), R4 (durée max 30 nuits, ≥ 1 adulte) ; `verifierSejourMinimal()` applique R7 après le niveau 1.
- `src/Saison.php` (R5) : `coefficient(nuit)` → 100/120/150, comparaison en chaîne `MM-DD` (gère le passage d'année 15 déc → 5 jan).
- `src/Prix.php` (R6/R11/R12) : `nuit()` applique saison + majoration vendredi/samedi, arrondi entier ; `detail()` boucle sur les nuits ; `taxeSejour()` = `2000 × adultes × min(nuits, 7)` ; `acompte(net, arrivee, jour)` prend le **net en paramètre** (testable indépendamment de R8-R10) : net entier si arrivée < 7 j, sinon 30 % arrondi au millier supérieur.
- `src/CalculateurDevis.php` (R8-R10) : `pourcentageLongueDuree()` (0/10/15 %), `pourcentageFidelite()` (0/5/8 %), `fideliteApplicable(nuits)` (R9 : remise à 0 si une nuit est en haute saison), `choisirRemise()` (pas de cumul, la plus forte gagne, longue durée prioritaire à égalité), `calculerMontantRemise()`.
- `src/Model/Reservation.php` / `Fermeture.php` (R2/R9) : disponibilité (chevauchement) et `compterSejoursTermines(email, jour)` (réservations `CONFIRMEE` terminées, courriel comparé en minuscules).
- `src/Annulation.php` (R13/R14) : refuse une réservation inconnue, déjà annulée, une date invalide ou une annulation au départ/après ; calcule la pénalité sur le net (arrondi à l'ariary le plus proche), le remboursement et le reste dû ; la haute saison est déterminée uniquement par la nuit d'arrivée.
- `POST /annuler/@id` dans `public/index.php` transmet la date simulée à `Annulation::annuler()`. Une annulation acceptée met à jour la ligne (`statut = ANNULEE`, pénalité, remboursement, date) ; l'historique est conservé et les requêtes de disponibilité ignorent les lignes annulées.
- `public/index.php` : `POST /devis` enchaîne R1/R3/R4 → R2/R7 → `detail()` → remise (R8-R10) → `net = sous_total - remise` → taxe (R11) → `total` → `acompte` sur le net (R12), puis transmet tout à la vue.
- `src/Base.php` : connexion SQLite (`ouvrir()` / `enMemoire()` pour tests) ; charge aussi `bonus-declencheur.sql` après le schéma, y compris pour une base déjà créée.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Date inexistante (`2027-02-30`) | Seul refus « Date invalide », aucun cumul | `curl` POST `/devis` |
| 2 | R1 | Départ = arrivée | Refusé (0 nuit) ; arrivée = jour simulé acceptée | `curl` POST `/devis` |
| 3 | R3 | 2 adultes + 4 enfants, capacité 4 | Accepté : `2 + intdiv(4+1,2) = 4`, pile la capacité | `curl` POST `/devis` |
| 4 | R4 | 0 adulte / 31 nuits / 30 nuits pile | Refus / refus / accepté (30 nuits autorisées « au plus ») | `curl` POST `/devis` |
| 5 | R5 | Nuits du 14-15/12 et 05-06/01 (bornes de la haute saison à cheval sur l'année) | 14/12 et 06/01 → basse ; 15/12 et 05/01 → haute | Script PHP sur `Saison::coefficient()` |
| 6 | R6 | Vanille, jeu. 04/02, ven. 05/02, ven. 16/07/2027 | 180 000 / 216 000 / 324 000 Ar (coefficients multipliés) | Script PHP sur `Prix::nuit()` |
| 7 | R6 | Dimanche (Baobab, séjour de 14 nuits) | Dimanche = jour normal, seuls vendredi/samedi majorés — bug `>= 5` corrigé en `=== 5 \|\| === 6` | Jeu F du sujet (3 800 000 → 3 700 000 Ar) |
| 8 | R7 | 24→27/12 (Noël), 14→16/07 (haute saison), 20→23/12 | Refusé, refusé, accepté (5 / 3 / 1 nuit minimum selon la période) | `verifierSejourMinimal()` |
| 9 | R11 | Baobab, 14 nuits, 2 adultes | Taxe plafonnée à 28 000 Ar (7 nuits max), pas 14 | Jeu F du sujet |
| 10 | R12 | Baobab, arrivée dans 3 jours (jeu G) | Acompte = net entier (2 600 000 Ar), pas 30 % | `curl` POST `/devis` |
| 11 | R12 | Net 1 350 000 Ar, déjà multiple de 1 000 (jeu E) | Acompte = 405 000 Ar, sans millier ajouté en trop | Script PHP sur `Prix::acompte()` |
| 12 | R10 | Client fidèle (8 %) sur un séjour de 7 nuits (jeu C) | Remise longue durée (10 %) retenue, pas cumulée avec la fidélité | `curl` POST `/devis` |
| 13 | R9 | Client fidèle en haute saison (jeu E) | Fidélité **non applicable** (0 %, pas juste écartée) : aucune remise | `curl` POST `/devis` |
| 14 | — | Date invalide + `Prix::acompte()` appelé hors garde | Provoquait une erreur 500 au lieu d'un refus propre | Corrigé en protégeant l'appel par `$erreurs === []` |
| 15 | R14 | Arrivées le 14/07 et le 15/07, annulées 13 jours avant | 30 % en saison moyenne ; 70 % en haute saison, car seule la nuit d'arrivée détermine les seuils | Appel direct de `Annulation::annuler()` sur `Base::enMemoire()` |
| 16 | — | `POST /annuler/@id` plantait en 500 à chaque appel | Flight transmet `@id` en chaîne ; `function (int $id)` sous `strict_types=1` levait un `TypeError` avant même d'exécuter `Annulation::annuler()` | Corrigé en `function (string $id)` + cast `(int) $id` ; rejoué via `curl` |
| 17 | Bonus B | Deux INSERT confirmés sur le même bungalow, séjours 10–12 avril et 11–13 avril 2027 | Le second INSERT est refusé par SQLite avec `CHEVAUCHEMENT` | `sqlite3 :memory:`, chargement du schéma et du déclencheur, INSERT SQL direct |
| 18 | Bonus B | Séjours confirmés 10–12 avril et 12–14 avril 2027 sur le même bungalow | Le second INSERT est accepté : le départ est exclu des nuits occupées | Même essai SQLite en mémoire ; le résultat final contient les deux lignes |

## Preuve du Bonus B : déclencheur SQLite

Test exécuté dans une base temporaire en mémoire avec `sqlite3 :memory:`, après chargement de `schema.sql` et `bonus-declencheur.sql`. Le premier INSERT confirmé (10–12 avril 2027) est accepté. Le second (11–13 avril) échoue avec `CHEVAUCHEMENT`. Après cet échec, l'INSERT du 12 au 14 avril est accepté : les deux séjours se suivent sans partager de nuit.

Le déclencheur ne rend pas `BEGIN IMMEDIATE` inutile. Le déclencheur est une dernière protection d'intégrité au moment de l'insertion, y compris pour du SQL exécuté hors de l'application. `BEGIN IMMEDIATE` verrouille la transaction avant le contrôle de disponibilité et empêche deux demandes concurrentes de réussir leur vérification avant d'insérer.

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Arrivée en haute saison (seuils doublés) |
|---|---|---|
| 14 ou plus (28 ou plus) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou arrivée dépassée | 100 % | 100 % |

*La haute saison d'annulation dépend de la nuit d'arrivée uniquement (R14). Pénalité sur le net, arrondie à l'ariary le plus proche.*

### Cas de référence R13/R14 du sujet

Les cas haute saison et la comparaison 14/15 juillet ont été exécutés directement avec `Annulation::annuler()` et une base SQLite en mémoire. Les autres exemples de la table sont les résultats de référence du sujet et restent à rejouer.

| Réservation et date d'annulation | Seuil appliqué | Pénalité attendue | Remboursement attendu | Reste dû attendu |
|---|---:|---:|---:|---:|
| Ylang, arrivée 10/01/2027, net 456 000, versé 137 000 ; annulation 27/12/2026 | 14 jours, 0 % | 0 Ar | 137 000 Ar | 0 Ar |
| Même réservation ; annulation 03/01/2027 | 7 jours, 30 % | 136 800 Ar | 200 Ar | 0 Ar |
| Même réservation ; annulation 05/01/2027 | 5 jours, 70 % | 319 200 Ar | 0 Ar | 182 200 Ar |
| Vanille, arrivée haute saison 10/08/2027, net 1 458 000, versé 438 000 ; annulation 13/07/2027 | 28 jours, 0 % | 0 Ar | 438 000 Ar | 0 Ar |
| Même réservation ; annulation 28/07/2027 | 13 jours, 70 % (seuils doublés) | 1 020 600 Ar | 0 Ar | 582 600 Ar |
| Même réservation ; annulation 06/08/2027 | 4 jours, 70 % | 1 020 600 Ar | 0 Ar | 582 600 Ar |
| Même réservation ; annulation 07/08/2027 | 3 jours, 100 % | 1 458 000 Ar | 0 Ar | 1 020 000 Ar |

Le commit correspondant à l'implémentation est `86e2e39` (18/12/2026 à 15h52, auteur ETU4199) : il contient `src/Annulation.php` et la route `POST /annuler/@id`.

Les 7 cas ci-dessus (Ylang à 14/7/5 jours, Vanille haute saison à 28/13/4/3 jours) ont tous été rejoués via `curl` contre `POST /annuler/@id` (`2963561`) : valeurs conformes au sujet. Cette vérification a révélé que la route plantait systématiquement en 500 (voir cas limite n° 16) ; corrigée avant la validation finale.

## Réponses aux questions

1. Deux séjours se chevauchent dès qu'ils partagent au moins une nuit, ce qui donne une seule condition à deux comparaisons : `arrivee1 < depart2 ET arrivee2 < depart1`. Le départ n'étant pas une nuit, une arrivée pile le jour d'un départ ne déclenche pas la condition.
2. Oui, et c'est voulu : le départ n'est pas une nuit occupée, donc le premier client libère le bungalow le matin et le suivant peut arriver le soir même — comme une chambre d'hôtel qu'on rend à midi pour la cliente suivante.
3. Dans l'exemple C, le client a droit aux deux remises, mais on ne garde que la plus forte : c'est le **non-cumul** (R10). Dans l'exemple E, la remise de fidélité ne rentre même pas en compétition : elle est **non applicable** d'office parce qu'une nuit du séjour est en haute saison (R9). Même résultat (pas de remise fidélité), mais pas pour la même raison.
4. Parce que la taxe de séjour plafonne à 7 nuits (R11), même sur un séjour plus long : `2 000 Ar × 2 adultes × 7 nuits = 28 000 Ar`, et pas × 14.
5. Les deux arrivées sont annulées 13 jours avant. Pour le 14 juillet (saison moyenne), 13 jours tombe dans le palier 7–13 jours → 30 %. Pour le 15 juillet (haute saison), les seuils doublent (R14) : 13 jours tombe alors dans le palier 4–13 jours → 70 %. Un seul jour de décalage sur l'arrivée change tout le barème.
6. Un `DELETE` ferait disparaître la réservation annulée comme si elle n'avait jamais existé, alors que la gérante a besoin d'en garder la trace : la **pénalité appliquée** (combien le client doit encore, ou combien lui rembourser) et le fait même qu'un client a réservé puis annulé (utile si elle veut suivre son comportement, ou en cas de litige).
7. Sans verrou, A et B peuvent se croiser : A vérifie que le bungalow est libre, B fait la même vérification avant que A n'ait inséré sa réservation, puis les deux insèrent — double réservation. `BEGIN IMMEDIATE` empêche ça en prenant le verrou d'écriture dès le début : A verrouille, vérifie, insère et valide ; B reste bloqué pendant ce temps et ne peut vérifier qu'une fois A terminé, où il voit alors le bungalow occupé.
8. **Bonus :** Non. Le déclencheur protège la base contre un `INSERT` mal formé ou écrit à la main, mais il n'empêche pas deux requêtes concurrentes de vérifier la disponibilité **en même temps**, avant qu'aucune n'ait inséré. `BEGIN IMMEDIATE` reste nécessaire pour que la vérification et l'insertion restent atomiques ensemble ; le déclencheur n'est qu'un filet de sécurité en plus.

## Bogue le plus instructif

- **Symptôme :** `POST /devis` renvoyait une réponse vide lors des tests R1.
- **Cause :** la route construisait le tableau `$page` mais n'appelait jamais `page(...)`.
- **Correction :** remplacer l'affectation par un appel `page([...])` pour rendre la vue avec le résultat.
