# Journal d'usage de l'IA individuel

**Nom et prénom :** FENOHERILIANTSOA Ny Aina Andréane
**Numéro étudiant :** ETU4199
**Binôme avec :** FANEVA Jedidia (ETU4042)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 11h20–11h28 | Opencode / Big Pickle | Créer `AGENTS.md` selon les conventions du TP | Gardée | Aucune | Relecture | `60eceb3` |
| 2 | 12h15–12h30 | Copilot SDK (VS Code) | Implémenter R1 | Gardée, messages ajustés | Documentation concise | `php -l` + 5 cas ciblés | `e5f831f` |
| 3 | 13h12–13h27 | Opencode / Big Pickle | Vérifier R3 (capacité) | Gardée | Complétion journal/NOTES | `curl` R3 (Ylang, Vanille, bornes) | `da12256` |
| 4 | 13h27 | Claude Code (Sonnet 5) | Implémenter R4 (adulte, durée max) | Gardée | `Dates::nuits()` plutôt qu'un recalcul manuel | `curl` (0 adulte, 31/29 nuits) | `0723bd1` |
| 5 | 13h35–13h44 | Claude Code (Sonnet 5) | Brancher R2 (déjà écrit par B) dans `/devis`, pas encore appelé | Gardée | Appel `estDisponible()`, flag `reservable` | `curl` sur les 13 cas niveau 1 du sujet | `c7bd8e3` |
| 6 | 13h50–14h09 | Claude Code (Sonnet 5) | Implémenter `Saison::coefficient()` (R5) | Gardée | Classe `Saison`, coefficients 100/120/150 | 17 cas unitaires | `1ce1552`, `e23475d` |
| 7 | 14h10–14h17 | OpenAI Codex (GPT-6) | Relier R5 au devis affiché (avec R6) | Gardée, intégrée à `Prix` | Calcul du prix par nuit, arrondi entier | Exemples du sujet (180k/216k/324k Ar) | `59f27c2` |
| 8 | 14h18–14h30 | OpenAI Codex (GPT-6) | Simplifier `/devis` (skill `code-simplification`) | Gardée | Extraction de `Prix::detail()` | `php -l` + `git diff --check` | `00f5d77` |
| 9 | 14h20–14h30 | OpenAI Codex (GPT-6) | Implémenter R7 (séjour minimal) | Gardée | `verifierSejourMinimal()`, refus cumulable avec R2 | Cas Noël, haute saison | `00f5d77` |
| 10 | 14h40–14h51 | Claude Code (Sonnet 5) | Vérifier R5-R7 déjà commités ; bug trouvé : dimanche majoré à tort (R6) | Gardée après vérification | `format('N')` : `=== 5 \|\| === 6` au lieu de `>= 5` | Jeu F du sujet : 3 800 000 → 3 700 000 Ar | `f019b8e` |
| 11 | 14h52–15h11 | Claude Code (Sonnet 5) | Brancher R8-R10/R9 (déjà écrits par B) dans `/devis`, pas encore appelés | Gardée | Ajout de `fideliteApplicable()` (exception haute saison R9) | 9 cas du sujet (A-H, G), dont C et E | `5588dbe` |
| 12 | 15h12–15h23 | Claude Code (Sonnet 5) | Compter les nuits avec `Dates::ecartJours()` plutôt que `count()` ; bug trouvé : crash 500 sur date invalide | Gardée | Garde `$erreurs === []` ajoutée autour de `Prix::acompte()` | `curl` avec date invalide : 500 → refus propre | `aa16cec` |
| 13 | 15h52 | OpenAI Codex (GPT-6) | Implémenter l'annulation logique R13 et les seuils saisonniers R14 dans une classe métier et une route | Gardée | Ajout de `Annulation::annuler()`, des calculs pénalité/remboursement/reste dû et de `POST /annuler/@id` | Commit retrouvé et attribué à ETU4199 ; `php -l` sur les deux fichiers ; cas métier à rejouer | `86e2e39` |
| 14 | 16h00–16h06 | Claude Code (Sonnet 5) | Rejouer les 7 cas R13/R14 du sujet via `POST /annuler/@id` ; bug trouvé : 500 sur chaque appel | Gardée | `function (string $id)` + `(int) $id`, Flight transmettant `@id` en chaîne sous `strict_types=1` | `curl` sur Rakoto (J-14/J-7/J-5) et Vanille haute saison (J-28/J-13/J-4/J-3), valeurs toutes conformes | `2963561` |

## Bilan personnel (trois à cinq lignes)

1. R1 : dates réelles (`AAAA-MM-JJ`), arrivée >= jour simulé, départ strictement après l'arrivée ; une date invalide donne un seul refus.
2. R3 : capacité = `adultes + intdiv(enfants+1,2)` (entier, sans float) ; comparaison avec `bungalow.capacite`.
3. La date du jour est un paramètre (champ « Date du jour (simulation) »), jamais `date()` dans les règles métier.
4. R4 : refus si moins d'un adulte, et si le séjour dépasse 30 nuits (compté avec `Dates::nuits()`, sans boucle sur les réservations).
5. R13/R14 : pénalité calculée sur le net, arrondie à l'ariary ; les seuils sont doublés si la nuit d'arrivée est de haute saison.

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
