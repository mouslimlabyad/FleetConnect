# 1. Règles de codage

## Structure des fichiers
| Dossier | Contenu |
|---|---|
| `/` (racine) | Pages publiques : `index.php`, `login.php`, `register.php`... |
| `admin/` | Espace agence (gérant et réception ; super admin en lecture seule) |
| `plateforme/` | Espace du super admin |
| `tests/` | Tests automatiques : `bash tests/run.sh` |
| `config/` | `config.php` (global), `db.php` (accès BDD, **jamais commité**) |
| `includes/` | Code partagé : `auth.php`, `functions.php`, `header.php`, `footer.php` |
| `assets/css`, `assets/js` | Styles et scripts |
| `uploads/` | Fichiers envoyés (non versionnés, sauf `.gitkeep`) |
| `database/` | `schema.sql`, `migrations/`, scripts d'installation |
| `docs/` | Cette documentation |

## Structure d'une page
```php
<?php
require_once __DIR__ . '/config/config.php';   // 1. toujours en premier
$idAgence = require_admin_agence($pdo, 'flotte.voir');   // 2. contrôle d'accès : espace agence, avec le droit nécessaire
//   plateforme/ : require_plateforme();   client : require_role(ROLE_CLIENT);
// 3. traitement POST (csrf_verify() d'abord), puis lecture des données
$pageTitle = '...';
require __DIR__ . '/includes/header.php';       // 4. affichage
?>
... HTML ...
<?php require __DIR__ . '/includes/footer.php'; ?>
```
Le traitement (PHP) vient **avant** tout affichage. On ne mélange pas les requêtes SQL au milieu du HTML.

## PHP
- PHP 8.4 minimum (tests sur 8.4 et 8.5). Fonctions avec types de paramètres et de retour.
- **SQL : uniquement `prepare()` + `execute()`** avec des paramètres. Jamais de variable dans le texte SQL.
- Les colonnes de tri (`ORDER BY`) viennent d'une **liste blanche** (tableau de valeurs autorisées), jamais directement de l'URL.
- **Toute valeur affichée passe par `e()`** (anti-XSS), sans exception.
- **Tout formulaire POST** contient `<?= csrf_field() ?>` et son traitement commence par `csrf_verify()`.
- Une requête GET **ne modifie jamais** de données (pas de suppression ni de validation par simple lien).
- Les erreurs techniques vont dans `error_log()`. L'utilisateur voit un message générique.
- Pas de code mort ni de code commenté laissé dans les commits.

## Règle multi-agences (la plus importante)
Chaque requête du back-office filtre sur l'agence **de la session** :
```php
$idAgence = require_admin_agence($pdo, 'flotte.voir');   // jamais $_GET / $_POST
$pdo->prepare('SELECT ... FROM vehicules WHERE id_agence = ? AND id = ?')
```
Un `super_admin` est le seul à pouvoir voir plusieurs agences, en lecture seule. Un nouveau droit s'ajoute dans `DROITS` (`includes/equipe.php`), une nouvelle action du journal dans `JOURNAL_ACTIONS`. Modifier ou supprimer une ligne demande **toujours** de vérifier qu'elle appartient à l'agence de l'utilisateur.

## Règles métier
- Montants en `DECIMAL`, affichés avec `money()` (MAD).
- Dates au format `Y-m-d`. **`date_fin` est inclusive** (10 → 12 = 3 jours, `nb_jours()`).
- Fuseau horaire : `Africa/Casablanca`.
- La disponibilité d'un véhicule est **calculée** (`vehicule_disponible()` : réservations, dates bloquées, retards), jamais stockée.
- Le prix total d'une réservation est **figé** à la création (`prix_total`, `nb_jours`).
- La réservation (vérification + insertion) se fait dans **une transaction** pour éviter les doubles réservations.

## Nommage
- Base de données : `snake_case`, noms métier en français (`vehicules`, `date_debut`).
- Fonctions et variables PHP : `snake_case` pour les fonctions, `camelCase` pour les variables, noms métier en français, termes techniques en anglais usuel (`csrf`, `flash`).
- Fichiers : minuscules, mots séparés par `_` si besoin (`mes_reservations.php`).
- Classes CSS personnalisées : `kebab-case`, préfixées par le contexte (`vehicle-card`, `admin-stat`).

## HTML / CSS / JS
- **Aucun fichier chargé depuis un autre site** (CDN, Google Fonts) : les bibliothèques sont copiées, sans les modifier, dans `assets/vendor/` (design) ou `includes/lib/` (PHP).
- **Mobile-first**, Bootstrap 5. Tout doit fonctionner sur un téléphone.
- **Aucun style en ligne** (`style="..."`). Tout le CSS est dans `assets/css/`.
- **Couleurs, polices et espacements en variables CSS** (`:root { --fc-primary: ... }`) pour pouvoir refaire le design sans toucher aux pages.
- Site public : thème clair (`style.css`). Admin : dark mode glassmorphism, cyan et bleu néon (`admin.css`, à créer au Sprint 4).
- Pas de texte écrit en dur dans la logique métier : les textes sont dans les vues, pour permettre l'arabe et l'anglais plus tard.
- Accessibilité de base : `label` sur chaque champ, `alt` sur les images, contrastes lisibles.

## Commentaires
On explique **pourquoi**, pas ce que fait la ligne. Chaque fonction partagée a un commentaire d'une ligne en tête.
