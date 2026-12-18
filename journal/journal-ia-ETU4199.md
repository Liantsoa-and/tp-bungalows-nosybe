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
| 1 | 11h25 | Opencode / Big Pickle | Création du fichier AGENTS.md selon les conventions du TP | Gardée | Aucune | Relecture du fichier généré | `60eceb3` |
| 2 | 12h03–12h19 | Copilot SDK en VS Code (modèle non précisé) | Implémenter R1 puis compléter les journaux et les notes | Gardée, avec ajustement des messages | Validation R1 et documentation concise | `php -l` et cinq cas ciblés réussis | `e5f831f` |
| 3 | 13h30–13h45 | Opencode / Big Pickle | Vérifier/tester R3 (capacité) et compléter journaux/NOTES | Gardée (tests/vérification) | Complétion manuelle des entrées de journal/notes | Tests `curl` R3 (Ylang 2/1, Vanille 2/4, 2/5, bornes) + non-régression R1 | `da12256` |
| 4 | 14h00–14h20 | Claude Code (Sonnet 5) | Implémenter R4 (au moins un adulte, séjour ≤ 30 nuits) et vérifier par `curl` | Gardée | Relecture du code, choix de `Dates::nuits()` plutôt qu'un recalcul manuel | `php -l`, serveur de dev lancé, tests `curl` (0 adulte refus, 31 nuits refus, 29 nuits accepté) + non-régression R1/R3 | `0723bd1` |
| 5 | 17h10–17h35 | Claude Code (Sonnet 5) | Brancher la disponibilité (R2, classes déjà écrites par B) dans la route `POST /devis`, qui ne l'appelait pas encore | Gardée | Ajout de l'appel `Reservation::estDisponible()` après R1/R3/R4, ajout du message « Demande acceptable » et du flag `reservable` | Régénération de la base, tests `curl` sur les 13 cas niveau 1 de `tp-etudiant.md` (dont les 3 cas de chevauchement Ylang et les bornes de fermeture Vanille) | `c7bd8e3` |
| 6 | 18h00–18h30 | Claude Code (Sonnet 5) | Vérifier `Saison::coefficient()` (R5, écrite par moi-même) et compléter NOTES/journal | Gardée | Aucune modification du code (déjà correct) ; rédaction des entrées de documentation | Script PHP de 17 cas unitaires (basse/moyenne/haute, bornes 14-15/12 et 05-06/01) | `1ce1552`, `e23475d` |

## Bilan personnel (trois à cinq lignes)

1. R1 : dates réelles (`AAAA-MM-JJ`), arrivée >= jour simulé, départ strictement après l'arrivée ; une date invalide donne un seul refus.
2. R3 : capacité = `adultes + intdiv(enfants+1,2)` (entier, sans float) ; comparaison avec `bungalow.capacite`.
3. La date du jour est un paramètre (champ « Date du jour (simulation) »), jamais `date()` dans les règles métier.
4. R4 : refus si moins d'un adulte, et si le séjour dépasse 30 nuits (compté avec `Dates::nuits()`, sans boucle sur les réservations).

## Déclaration

- [ ] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [ ] Je peux expliquer l'ensemble du code livré.
