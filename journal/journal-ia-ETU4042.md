# Journal d'usage de l'IA individuel

**Nom et prénom :** FANEVA Jedidia
**Numéro étudiant :** ETU4042
**Binôme avec :** FENOHILIANTSOA Ny Aina Andreane (ETU4199)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 18/12/2026 | ChatGPT, GPT-6 | Implémentation de la remise longue durée (R8) et de ses seuils de remise | Gardée | Création de `CalculateurDevis.php` et ajout de 4 tests dans `test.php` | 4/4 tests réussis | `31a98ec` |
| 2 | 18/12/2026 | ChatGPT, GPT-6 | Implémentation de la remise fidélité (R9) et du comptage des séjours terminés par email | Modifiée | Ajout de `pourcentageFidelite()` et `compterSejoursTermines()` ; correction des résultats attendus selon les données SQLite | 6/6 tests de pourcentage réussis ; comptage réel à confirmer après correction | `31a98ec` |
| 3 | 14:21 | ChatGPT, GPT-6 | Implémentation du choix entre remise longue durée et fidélité, sans cumul, avec arrondi du montant (R10) | Gardée | Ajout de `choisirRemise()` et `calculerMontantRemise()` dans `CalculateurDevis.php`, avec tests dans `test.php` | 5/5 tests de choix et 4/4 tests d'arrondi réussis | `46b7ff0` |
| 4 | À renseigner | ChatGPT – GPT-6 | Analyser les fichiers `Prix.php` et `accueil.php` pour préparer l'implémentation de R15. | Gardée | Aucune modification du formulaire existant ; conservation des champs cachés nécessaires à la réservation. | Relecture du formulaire et vérification des champs transmis à `/reserver`. | À renseigner |
| 5 | À renseigner | ChatGPT – GPT-6 | Examiner l'implémentation actuelle de `Reservation.php` et identifier les éléments manquants. | Modifiée | Conservation de la méthode existante `enregistrerSecurise()` et ajout de `compterSejoursTermines()`. | Vérification de la méthode et de la syntaxe PHP. | À renseigner |
| 6 | À renseigner | ChatGPT – GPT-6 | Mettre en place la route `POST /reserver` pour appeler la méthode de réservation sécurisée. | Gardée | Ajout de la route dans `public/index.php` et gestion des erreurs. Suppression de l'import inutile `use Throwable;` et utilisation de `\Throwable`. | `php -l public/index.php` sans erreur ni avertissement. | À renseigner |
| 7 | À renseigner | ChatGPT – GPT-6 | Vérifier le fonctionnement de l'enregistrement et prévenir les doubles réservations. | Gardée | Exécution de deux essais manuels avec le même bungalow et les mêmes dates. | Première réservation acceptée ; deuxième réservation refusée avec le message « Bungalow occupé sur cette période. » | À renseigner |


## Bilan personnel (trois à cinq lignes)

1. **Un cas où l'IA s'est trompée, et comment vous l'avez repéré :** L'IA avait proposé des résultats attendus incorrects pour le comptage des séjours terminés. Je l'ai repéré en comparant les résultats avec les réservations réellement présentes dans la base SQLite.

2. **Une chose comprise grâce à elle :** J'ai compris comment compter les séjours terminés avec une requête SQL utilisant `COUNT(*)`, `LOWER()` et `TRIM()` pour identifier correctement un client par son email.

3. **Une règle (R1 à R15) que je sais maintenant expliquer sans elle :** R8 : une réservation de 7 nuits bénéficie d'une remise de 10 %, et une réservation de 14 nuits ou plus bénéficie d'une remise de 15 %.

## Déclaration

- [x] Ce journal est complet : tous les usages de l'IA qui ont influencé mon travail y figurent.
- [x] Je peux expliquer l'ensemble du code livré.
