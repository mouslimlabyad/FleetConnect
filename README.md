# FleetConnect

Plateforme web qui connecte les clients et les agences de location de voitures (SaaS B2B/B2C), éditée par **FluxCore Labs**.

## Stack
PHP 8 (PDO) · MySQL (WampServer, port 3309) · HTML5/CSS3/JS · Bootstrap 5 · Git/GitHub

## Installation locale
1. Cloner le dépôt dans `C:\wamp64\www\fleetconnect`
2. Importer `database/schema.sql` dans phpMyAdmin
3. Copier `config/db.example.php` vers `config/db.php` et renseigner les accès
4. Ouvrir `http://localhost/fleetconnect/`

## Structure
```
config/     configuration et connexion BDD
includes/   header, footer, fonctions communes
admin/      back-office (dark mode)
assets/     css, js, images
uploads/    photos des véhicules (non versionné)
database/   schéma SQL et migrations
docs/       cahier des charges, MCD, maquettes
```

## Règles de développement
- Toute requête SQL passe par PDO `prepare/execute`
- Toute sortie HTML passe par `e()` (anti-XSS)
- Tout formulaire POST contient `csrf_field()` et appelle `csrf_verify()`
- Branches : `main` (stable), `develop`, `feature/<nom>`
- Commits : `feat:`, `fix:`, `docs:`, `refactor:`
