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
| 1 | 11h20–11h28 | Opencode / Big Pickle | Création du fichier AGENTS.md selon les conventions du TP | Gardée | Aucune | Relecture du fichier généré | `60eceb3` |
| 2 | 12h15–12h30 | Copilot SDK en VS Code (modèle non précisé) | Implémenter R1 puis compléter les journaux et les notes | Gardée, avec ajustement des messages | Validation R1 et documentation concise | `php -l` et cinq cas ciblés réussis | `e5f831f` |
| 3 | 13h12–13h27 | Opencode / Big Pickle | Vérifier/tester R3 (capacité) et compléter journaux/NOTES | Gardée (tests/vérification) | Complétion manuelle des entrées de journal/notes | Tests `curl` R3 (Ylang 2/1, Vanille 2/4, 2/5, bornes) + non-régression R1 | `da12256` |
| 4 | 13h27 | Claude Code (Sonnet 5) | Implémenter R4 (au moins un adulte, séjour ≤ 30 nuits) et vérifier par `curl` | Gardée | Relecture du code, choix de `Dates::nuits()` plutôt qu'un recalcul manuel | `php -l`, serveur de dev lancé, tests `curl` (0 adulte refus, 31 nuits refus, 29 nuits accepté) + non-régression R1/R3 | `0723bd1` |
| 5 | 13h35–13h44 | Claude Code (Sonnet 5) | Brancher la disponibilité (R2, classes déjà écrites par B) dans la route `POST /devis`, qui ne l'appelait pas encore | Gardée | Ajout de l'appel `Reservation::estDisponible()` après R1/R3/R4, ajout du message « Demande acceptable » et du flag `reservable` | Régénération de la base, tests `curl` sur les 13 cas niveau 1 de `tp-etudiant.md` (dont les 3 cas de chevauchement Ylang et les bornes de fermeture Vanille) | `c7bd8e3` |
| 6 | 13h50–14h09 | Claude Code (Sonnet 5) | Implémenter et vérifier `Saison::coefficient()` selon R5, puis compléter NOTES/journal | Gardée après relecture | Création de la classe `Saison` avec coefficients 100/120/150 et bornes inclusives | Script PHP de 17 cas unitaires (basse/moyenne/haute, bornes 14-15/12 et 05-06/01) | `1ce1552`, `e23475d` |
| 7 | 14h10–14h17 | OpenAI Codex (GPT-6) | Relier la saison R5 au devis affiché, en suivant le détail nuit par nuit du sujet (avec R6) | Gardée, puis intégrée à `Prix` | Calcul du tarif par nuit selon saison et vendredi/samedi, avec arrondi entier ; affichage du détail via la route `/devis` | Exemples du sujet : 180 000 Ar (4 février), 216 000 Ar (5 février), 324 000 Ar (16 juillet) | `59f27c2` |
| 8 | 14h18–14h30 | OpenAI Codex (GPT-6) | Simplifier la route `POST /devis` avec le skill `code-simplification` sans changer son comportement | Gardée, avec extraction du calcul des prix | Regroupement des calculs de nuit dans `Prix::detail()` et lecture conjointe capacité/prix de base | `php -l public/index.php` et `git diff --check` réussis | `00f5d77` |
| 9 | 14h20–14h30 | OpenAI Codex (GPT-6) | Implémenter R7 et respecter l'ordre de validation/refus décrit dans `tp-etudiant.md` | Gardée après vérification des bornes | Ajout de `ValidateurDemande::verifierSejourMinimal()` ; contrôle après validation niveau 1, refus R7 cumulable avec indisponibilité | Cas 24→27 décembre refusé, 14→16 juillet refusé, 20→23 décembre accepté ; cas 31 décembre→2 janvier refusé ; 15→18 juillet accepté ; `php -l` réussi | `00f5d77` |
| 10 | 14h40–14h51 | Claude Code (Sonnet 5) | Vérifier R5/R6/R7 déjà commités (via `curl` bout en bout), trouver et corriger un bug réel : le dimanche était à tort majoré comme un jour de week-end (R6) | Gardée après vérification du jeu d'essai F du sujet | Correction de la comparaison `format('N')` dans `Prix::nuit()` (`=== 5 \|\| === 6` au lieu de `>= 5`) | Script PHP sur le jeu d'essai F (Baobab, 14 nuits) : 3 800 000 Ar avant correction, 3 700 000 Ar après, conforme au sujet | `f019b8e` |
| 11 | 14h52–15h11 | Claude Code (Sonnet 5) | Vérifier R12 (acompte, déjà implémenté) puis brancher les remises R8-R10 et la fidélité R9 (déjà écrites par B dans `CalculateurDevis`/`Reservation`) dans `POST /devis`, qui ne les appelait pas encore | Gardée, avec ajout de `CalculateurDevis::fideliteApplicable()` pour l'exception haute saison de R9 | Calcul `remise → net → taxe → total → acompte` dans la route, affichage complet du devis (remise type/pourcentage, net) | 9 cas du tableau du sujet (A à H, G) vérifiés par `curl` : tous conformes, y compris C (R10, non-cumul) et E (R9, non-applicable en haute saison) | `5588dbe` |

## Bilan personnel (trois à cinq lignes)

1. R1 : dates réelles (`AAAA-MM-JJ`), arrivée >= jour simulé, départ strictement après l'arrivée ; une date invalide donne un seul refus.
2. R3 : capacité = `adultes + intdiv(enfants+1,2)` (entier, sans float) ; comparaison avec `bungalow.capacite`.
3. La date du jour est un paramètre (champ « Date du jour (simulation) »), jamais `date()` dans les règles métier.
4. R4 : refus si moins d'un adulte, et si le séjour dépasse 30 nuits (compté avec `Dates::nuits()`, sans boucle sur les réservations).

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
