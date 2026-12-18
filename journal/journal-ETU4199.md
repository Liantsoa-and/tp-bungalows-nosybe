# Journal de bord individuel

**Nom et prénom :** FENOHERILIANTSOA Ny Aina Andréane
**Numéro étudiant :** ETU4199
**Binôme avec :** FANEVA Jedidia (ETU4042)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12/2026 12h30 | 1 | Validation des dates (R1) | `e5f831f` | Date invalide, arrivée passée, arrivée le jour même, départ = arrivée | `php -l` + 5 cas ciblés |
| 2 | 18/12/2026 13h27 | 1 | Capacité (R3) + bungalow inexistant | `da12256` | Ylang 2/1 refusé, Vanille 2/4 accepté, 2/5 refusé | `adultes + intdiv(enfants+1,2)`, calcul entier |
| 3 | 18/12/2026 13h27 | 1 | Durée max / min adultes (R4) | `0723bd1` | 0 adulte refusé, 31 nuits refusé, 29 nuits accepté | Nuits comptées via `Dates::nuits()`, pas de boucle PHP |
| 4 | 18/12/2026 14h09 | 2 | Saison par nuit (R5) | `1ce1552` | 17 cas unitaires, bornes 14-15/12 et 05-06/01 | Comparaison `MM-DD` en chaîne, pas d'objets `DateTime` |
| 5 | 18/12/2026 14h30 | 2 | Tarif nuit + séjour minimal (R6, R7) | `00f5d77` | Exemples sujet : 180 000 / 216 000 / 324 000 Ar ; refus Noël et haute saison | Arrondi entier ; refus R7 cumulable avec refus R2 |
| 6 | 18/12/2026 14h48 | 2 | Taxe de séjour (R11) | `a9b177a` | Vanille 3 nuits : 12 000 Ar ; Baobab 14 nuits : 28 000 Ar (plafond) | `2000 × adultes × min(nuits, 7)` |
| 7 | 18/12/2026 14h51 | 2 | Correction : dimanche non majoré (R6) | `f019b8e` | Jeu F (Baobab 14 nuits) : 3 800 000 → 3 700 000 Ar | Bug `>= 5` incluait le dimanche ; corrigé en `=== 5 \|\| === 6` |
| 8 | 18/12/2026 14h56 | 2 | Acompte (R12) | `a183fae` | 9 cas du tableau du sujet (A-H, G) conformes | Net entier si arrivée < 7 j, sinon 30 % arrondi au millier supérieur |
| 9 | 18/12/2026 15h11 | 2 | Remises R8-R10 + fidélité R9 branchées dans `/devis` | `5588dbe` | 9 cas du sujet conformes, dont C et E | Fidélité à 0 % si nuit haute saison ; remise la plus forte retenue |
| 10 | 18/12/2026 15h23 | 2 | Nuits comptées par `Dates::ecartJours()` ; acompte protégé par la validation | `aa16cec` | Date invalide : refus propre au lieu d'une erreur 500 | `Prix::acompte()` était appelé sans garder les erreurs — corrigé |
| 11 | 18/12/2026 15h52 | 3 | Annulation logique et calcul de pénalité (R13, avec seuils R14) | `86e2e39` | Valeurs de référence du sujet, essais à rejouer dans l'application | Mise à jour du statut, pénalité sur le net, remboursement et reste dû ; syntaxe PHP vérifiée |
| 12 | 18/12/2026 16h06 | 3 | Vérification R13-R14 par les essais du sujet (Rakoto, Vanille haute saison) ; correction d'un bug 500 sur `POST /annuler/@id` | `2963561` | Rakoto (J-14/J-7/J-5) et Vanille haute saison (J-28/J-13/J-4/J-3) conformes au sujet | Flight passe `@id` en string ; `function (int $id)` avec `strict_types=1` levait un `TypeError` |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `a8360d7` | Les classes `Reservation::estDisponible()` et `Fermeture::estFerme()` (R2) sont correctes (requête SQL paramétrée, bornes `<`/`>` cohérentes avec le chevauchement), mais jamais appelées : `POST /devis` ne contrôlait pas la disponibilité | `c7bd8e3` |
| 2 | `46b7ff0` | Les classes `CalculateurDevis` (R8-R10) et `Reservation::compterSejoursTermines()` (R9) sont correctes isolément, mais comme le R2 de B au niveau 1 : jamais appelées dans `POST /devis` (`net` restait égal au sous-total) ; l'exception « pas de fidélité en haute saison » (R9) manquait aussi | `5588dbe` |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `3b1c547` |
| 2 | `niveau-2` | `1a72a61`|
| 3 | `niveau-3` | |
