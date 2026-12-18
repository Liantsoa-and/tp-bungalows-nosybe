# AGENTS.md — Bungalows de Nosy Be

## Aperçu du projet
- Simulateur de réservation de bungalows (Nosy Be) réalisé avec **Flight PHP** et **SQLite**.
- Projet de départ étudiant (TP) à faire évoluer en binôme selon le cahier des charges `tp-etudiant.md`.
- L'application démarre déjà : elle affiche la liste des bungalows, le formulaire de demande de séjour et les réservations existantes. Le formulaire de devis/réservation/annulation est à implémenter.

## Objectifs
- Implémenter les exigences R1 à R15 décrites dans `tp-etudiant.md` (validation/disponibilité, tarification, annulation, réservation sûre).
- Conserver un code lisible, testable, et fidèle aux règles métier du sujet.

## Pile technique
- **PHP** >= 8.1 (`composer.json`).
- **FlightPHP** (`flightphp/core` ^3.0) pour le routage et le rendu de vues.
- **SQLite** via PDO (`src/Base.php`).
- **Composer** avec autoload PSR-4 : `Bungalows\` → `src/`.
- Pas de framework frontend ; vue PHP simple dans `app/views/accueil.php`.

## Structure du projet
- `public/index.php` — point d'entrée et routes Flight (page d'accueil existante ; routes `POST /devis`, `POST /reserver`, `POST /annuler/@id` à ajouter).
- `app/views/accueil.php` — page unique (formulaire, résultat, liste des réservations).
- `src/Base.php` — connexion SQLite (`ouvrir()` crée/ouvre `data/bungalows.sqlite` ; `enMemoire()` fournit une base vide avec schéma pour tests).
- `src/Dates.php` — utilitaires de dates (lire, écart en jours, ajouter, liste des nuits).
- `schema.sql`, `seed.sql` — schéma et données de démonstration (source de vérité pour la base).
- `tp-etudiant.md` — sujet complet (règles R1–R15, cas, consignes).
- `NOTES.md` — notes du binôme à compléter.
- `journal/` — modèles et journaux individuels (bord + usage IA), versionnés dans le dépôt.

## Installation et exécution
```bash
composer install
php -S localhost:8000 -t public    # puis ouvrir http://localhost:8000
```
- La base `data/bungalows.sqlite` est créée au premier appel à partir de `schema.sql` et `seed.sql`.
- Pour repartir d'une base neuve : supprimer `data/bungalows.sqlite` (le fichier est ignoré par git).

## Conventions de code et d'architecture
- Garder les routes de `public/index.php` **courtes** : la logique métier va dans des classes de `src/` (espace de noms `Bungalows`, chargées automatiquement par Composer).
- Respecter le contrat de la vue `accueil.php` / la fonction `page()` : variables `saisie`, `resultat` (`erreurs`, `lignes`, `detail`, `reservable`), `message` (`type`, `texte`), `jour`.
- Réutiliser `Bungalows\Base` pour la connexion et `Bungalows\Dates` pour la manipulation des dates ; ne pas dupliquer ces utilitaires.
- Conserver le style existant : PHP strict types (`declare(strict_types=1);`), classes/méthodes typées, noms explicites en français cohérents avec le sujet.
- Ne pas modifier `schema.sql`/`seed.sql` sauf nécessité explicite du sujet ; toute évolution de schéma doit rester cohérente avec R13–R15.

## Conventions métier (obligatoires)
- **Dates** : texte `AAAA-MM-JJ`. Les comparaisons de textes (`<`, `>=`) fonctionnent avec ce format.
- **Une nuit** est désignée par la date du soir. Un séjour du 10 au 12 comporte deux nuits : le 10 et le 11. Le jour du départ n'est pas une nuit.
- **Montants** : entiers, en ariary. Aucun nombre à virgule dans les calculs d'argent. Pour arrondir à l'entier le plus proche (0,5 vers le haut) avec des entiers : `intdiv(valeur * pourcentage + moitié_du_diviseur, diviseur)`.
- **La date du jour est un paramètre** de vos méthodes, jamais lue au milieu des calculs. Le formulaire propose un champ « Date du jour (simulation) » : utilisez-le pour simuler une autre date. Un `date()` caché dans une règle rend les vérifications impossibles.
- **Refus** : chaque refus s'affiche sous forme de texte clair dans la page.
- **Données fictives** uniquement : noms comme Rakoto Andrianina ou Rasoa Miora, adresses en `@exemple.mg`. Aucune donnée personnelle réelle.

## Règles fonctionnelles à respecter (rappel)
- Appliquer les règles R1–R15 et la procédure/refus décrits dans `tp-etudiant.md` (ordre des contrôles, chevauchement sur les nuits, fermetures, capacité, saisons/week-end, remises, taxe, acompte, annulation, transaction).
- Une réservation acceptée enregistre net, taxe et acompte (versé). Une annulation est une suppression **logique** (`statut` → `ANNULEE`, pénalité/remboursement/date renseignés) ; une réservation annulée ne bloque plus le bungalow.
- La vérification de disponibilité et l'enregistrement se font dans la **même transaction**, verrouillée dès le début (R15).

## Tests et vérification
- Aucun framework de test n'est configuré dans le dépôt. Pour des tests automatisés, s'appuyer sur `Bungalows\Base::enMemoire()` (schéma seul) et des cas issus de `tp-etudiant.md`.
- Vérifier manuellement via le serveur local avec le champ « Date du jour (simulation) » (ne pas dépendre de la date réelle).
- Avant de conclure, rejouer les cas limites du sujet (chevauchement J/J, capacité enfants, bornes de saison, arrondi 0,5 vers le haut, haute saison pour annulation = nuit d'arrivée).

## Git et livraison
- Dépôt public (GitHub/GitLab.com), un par binôme ; travailler avec son propre compte.
- Commits petits et fréquents (au moins un par tâche), messages courts en français (ex. « Ajout du contrôle de capacité »). Pousser après chaque commit.
- Étiquettes `niveau-1`, `niveau-2`, `niveau-3` en fin de niveau (`git push --tags`).
- Tenir à jour son journal individuel dans `journal/` (bord et usage IA) ; le hash noté doit correspondre à un commit de son auteur.
- Ne jamais committer de secret, mot de passe, clé ou donnée personnelle réelle. `vendor/` et `data/bungalows.sqlite` sont ignorés (`.gitignore`).

## Contraintes importantes
- Ne pas lire la date courante (`date()`, `time()`, etc.) dans les règles métier : la date du jour est toujours passée en paramètre.
- Ne pas utiliser de flottants pour l'argent ; calculs en entiers (ariary) uniquement.
- Ne pas mettre la logique métier dans la vue ; la vue affiche les données préparées par la route/les classes.
- Ne pas publier de données personnelles réelles (utiliser les exemples du sujet).
