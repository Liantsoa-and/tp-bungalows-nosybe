# Journal de bord individuel

**Nom et prénom :** FANEVA Jedidia
**Numéro étudiant :** ETU4042
**Binôme avec :** FENOHERILIANTSOA Ny Aina Andreane (ETU4199)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12;34 | 1 | Creer la fonction estDisponible(R2)|`b9a4de7`|Ylang : réservation confirmée => indisponible ; période libre => disponible ; Vanille : période de fermeture => indisponible ; après fermeture => disponible| Les testes sont dans test.php |
| 2 | 18/12 14:21 | 2 | Implémentation de la remise longue durée (R8) | `d0e8b3d` | 6 nuits : 0 % ; 7 nuits : 10 % ; 13 nuits : 10 % ; 14 nuits : 15 % | 4/4 tests réussis dans `test.php` |
| 3 | 18/12/2026 | 2 | Implémentation de la remise fidélité (R9) et du comptage des séjours terminés par email | `31a98ec` | 0 séjour : 0 % ; 2 séjours : 5 % ; 5 séjours : 8 % ; comptage par email avec espaces et majuscules | 6/6 tests de pourcentage réussis ; 3 tests de comptage à vérifier après correction |
| 4 | 18/12/2026 | 2 | Implémentation du choix de remise et de son arrondi (R10) | `46b7ff0` | Comparaison des remises : 5 cas ; arrondi : 4 cas | 9/9 tests réussis dans `test.php` |  |
| 15 | 18/12/2026 – 15:57 | Niveau 3 | Implémentation de la réservation sécurisée avec transaction SQLite `BEGIN IMMEDIATE`, vérification de disponibilité, recalcul du devis et insertion atomique. | À renseigner | Oui : réservation enregistrée et deuxième réservation sur la même période refusée. | Test de concurrence `concurrence.php` encore à réaliser. |
## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` |`3b1c547`|
| 2 | `niveau-2` | `6144698`|
| 3 | `niveau-3` | `e616000`|
