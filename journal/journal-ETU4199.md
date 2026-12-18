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
| 1 | 18/12/2026 12h30 | 1 | Validation des dates (R1) | `e5f831f` | Date invalide, arrivée passée, arrivée le jour même, départ égal à l'arrivée | `php -l` et cinq cas ciblés réussis |
| 2 | 18/12/2026 13h27 | 1 | Contrôle de capacité (R3) + refus bungalow inexistant | `da12256` | Ylang 2/1 refus, Vanille 2/4 accepté, Vanille 2/5 refus, date invalide+capacité => seul refus date | Calcul entier `adultes + intdiv(enfants+1,2)` ; R1 non régressé (tests curl) |
| 3 | 18/12/2026 13h27 | 1 | Durée max et minimum d'adultes (R4) | `0723bd1` | 0 adulte => refus, 31 nuits => refus, 29 nuits => accepté, R1/R3 non régressés | Nuits comptées via `Dates::nuits()` (pas de boucle PHP sur les réservations) |
| 4 | 18/12/2026 14h09 | 2 | Calcul de la saison par nuit (R5) | `1ce1552` | 17 cas unitaires (basse/moyenne/haute), bornes du 14-15/12 et 05-06/01 (saison haute à cheval sur l'année) | Comparaison en chaîne `MM-DD` (`substr($nuit, 5, 5)`), pas d'objets `DateTime` ; convenu avec B que `Saison::coefficient()` sera appelée par son calcul de prix (R6/R8-R12) |
| 5 | 18/12/2026 14h30 | 2 | Tarification des nuits et séjour minimal (R6 et R7) | `00f5d77` | Prix d'exemple : 180 000 Ar (jeudi 4 février), 216 000 Ar (vendredi 5 février), 324 000 Ar (vendredi 16 juillet) ; séjour minimal : refus 24→27 décembre et 14→16 juillet, acceptation 20→23 décembre | Calcul du prix par nuit avec coefficients saison et week-end, arrondi à l'ariary ; R7 applique 5 nuits pour Noël/Nouvel An, 3 en haute saison, sinon 1 ; les refus R7 et d'indisponibilité peuvent se cumuler |
| 6 | 18/12/2026 14h48 | 2 | Taxe de séjour (R11) | `a9b177a` | Vanille 4→7 fév., 2 adultes : taxe 12 000 Ar (2 000 × 2 × 3 nuits) ; Baobab 1er→15 mars, 2 adultes, 14 nuits : taxe 28 000 Ar (plafond à 7 nuits) | `Prix::taxeSejour(adultes, nombreNuits)` = `2000 × adultes × min(nuits, 7)` ; indépendante des remises R8-R10, branchée directement dans `/devis` |
| 7 | 18/12/2026 15h05 | 2 | Correction : le dimanche n'est pas majoré (R6) | `f019b8e` | Baobab 1er→15 mars 2027 (14 nuits, inclut 2 dimanches) : sous-total 3 800 000 Ar avant correction, 3 700 000 Ar après, conforme au jeu d'essai F du sujet | `Dates::lire($nuit)->format('N')` renvoie 1 (lundi) à 7 (dimanche) ; le test `>= 5` incluait à tort le dimanche (7) comme jour de week-end majoré ; corrigé en `=== 5 \|\| === 6` (vendredi/samedi uniquement) |
| 8 | 18/12/2026 15h20 | 2 | Acompte (R12) | `a183fae` | 8 cas du tableau du sujet (A, B, C, D, D2, E, F, H) + jeu G (arrivée à 3 jours => net entier) : tous conformes | `Prix::acompte(net, arrivee, jour)` prend le net en paramètre (testable sans R8-R10) ; net entier si `Dates::ecartJours(jour, arrivee) < 7`, sinon 30 % arrondi au millier supérieur, plafonné au net |
| 9 | 18/12/2026 16h10 | 2 | Branchement complet des remises (R8-R10) et de la fidélité (R9) dans `POST /devis`, affichage du devis complet | `5588dbe` | 9 cas du tableau du sujet (A à H + G) : nombre de nuits, sous-total, remise (type et %), net, taxe, total, acompte — tous conformes, y compris C (remise fidélité écartée car longue durée plus forte) et E (fidélité non applicable car haute saison) | `CalculateurDevis::fideliteApplicable()` ajoutée : la remise fidélité (R9) est mise à 0 % si une nuit du séjour est de haute saison, avant l'appel à `choisirRemise()` ; `net = sous_total - remise`, `total = net + taxe`, `acompte` calculé sur le net (pas le sous-total) |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | `a8360d7` | Les classes `Reservation::estDisponible()` et `Fermeture::estFerme()` (R2) sont correctes (requête SQL paramétrée, bornes `<`/`>` cohérentes avec le chevauchement), mais jamais appelées : `POST /devis` ne contrôlait pas la disponibilité | `c7bd8e3` |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | `3b1c547` |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
