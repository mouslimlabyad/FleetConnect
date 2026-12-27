# FleetConnect

Plateforme web qui connecte les clients et les agences de location de voitures (SaaS B2B/B2C), éditée par **FluxCore Labs**.

## Stack
PHP 8.4 (PDO) · MySQL 8.4 (WampServer, port 3309) · HTML5/CSS3/JS · Bootstrap 5 · Git/GitHub

## Prérequis
WampServer avec PHP 8.4+, MySQL 8.4 et les extensions `pdo_mysql`, `mbstring`, `openssl`, `curl` et `fileinfo` activées (changer la version de PHP de Wamp : `docs/11-sprint21-stabilisation.md`).

## Installation locale (Git Bash)
1. Cloner le dépôt dans `C:\wamp64\www\fleetconnect`
2. `bash database/install.sh` : crée la base, applique les migrations, charge les données de démo et génère `config/db.php` (`--prod` : sans démo)
3. `bash database/create_admin.sh` : crée un compte super_admin (ou gérant d'agence)
4. Ouvrir `http://localhost/fleetconnect/`

Données de démo du catalogue (12 véhicules, 2 agences) : `"$MYSQL" -h 127.0.0.1 -P 3309 -u root fleetconnect < database/seeds/demo_catalogue.sql`

Mettre à jour une base existante (nouvelles migrations) : `bash database/migrate.sh`

Réinitialiser la base de développement : `bash database/install.sh --reset` (efface les données).

## Documentation
Les règles du projet (codage, Git, sécurité, base de données, tests) sont dans le dossier [`docs/`](docs/README.md). À lire avant de contribuer.

## Structure
```
config/     configuration et connexion BDD
includes/   header, footer, fonctions communes ; lib/ : PHPMailer
admin/      espace agence : gérant et réception (dark mode)
plateforme/ espace du super admin
assets/     css, js, images ; vendor/ : Bootstrap et polices
uploads/    photos des véhicules (non versionné)
database/   schéma SQL et migrations
docs/       règles du projet, décisions, tests
tests/      tests automatiques (base séparée) : bash tests/run.sh
mobile/     application Expo (Android, iOS, web)
```

## Règles de développement
- Toute requête SQL passe par PDO `prepare/execute`
- Toute sortie HTML passe par `e()` (anti-XSS)
- Tout formulaire POST contient `csrf_field()` et appelle `csrf_verify()`
- Branches : `main` (stable), `develop`, `feature/<nom>`
- Commits : `feat:`, `fix:`, `docs:`, `refactor:`

## Authentification (Sprint 1)
- Rôles : `client`, `agence_admin` (gérant ou réception, table `agence_membres`), `super_admin`
- Mots de passe : `password_hash` (bcrypt), 8 à 72 caractères
- Session : `session_regenerate_id` à la connexion, cookies HttpOnly + SameSite
- Déconnexion : POST + jeton CSRF uniquement
- Protéger une page : `require_login()`, `require_admin_agence($pdo, 'droit')` (espace agence) ou `require_plateforme()`

## Sprints
- [x] Sprint 0 : base de données, squelette, installation
- [x] Sprint 1 : inscription, connexion, rôles
- [x] Sprint 2 : catalogue, filtres, disponibilité par dates, accès à la réservation
- [x] Design : système visuel « la route » (voir `docs/07-design.md`)
- [x] Sprint 3 : réservation (transaction anti double réservation), mes réservations, annulation
- [x] Sprint 4 : espace agence (tableau de bord, réservations, flotte, photos)
- [x] Sprint 5 : contrat imprimable, état des lieux avec photos, caution, alertes documents
- [x] Sprint 6 : limitation des tentatives de connexion, abonnements des agences
- [x] Sprint 7 : page publique d'agence, notifications, messages WhatsApp
- [x] Sprint 8 : prêt pour la mise en ligne (sécurité Apache, mode prod, création d'agences, guide `docs/08-deploiement.md`)
- [x] Sprint 9 : planning visuel de la flotte, page « Mon compte » (profil, mot de passe)
- [x] Sprint 10 : mot de passe oublié, notifications par email, offres en français
- [x] Sprint 11 : statistiques de l'agence (CA par mois, occupation, par voiture), export Excel
- [x] Sprint 12 : application installable (PWA) : icône sur l'écran d'accueil, plein écran, barre d'onglets, mode hors connexion

### Prochaines étapes : l'application mobile client
- [x] Sprint 13 : API JSON sécurisée (`api/v1`) : connexion par jeton, catalogue, fiche voiture (doc : `docs/09-api.md`)
- [x] Sprint 14 : API : réservations, notifications, compte, appareils, suppression de compte
- [x] Sprint 15 : application React Native (Expo) : catalogue, recherche, fiche voiture (dossier `mobile/`)
- [x] Sprint 16 : application : connexion, réservation, suivi, alertes, compte (push au Sprint 17)
- [x] Sprint 17 : notifications push, page confidentialité, préparation des stores (guide `docs/10-publication.md`)
- [x] Sprint 18 : identité charbon, rouge et or partout ; voitures louées masquées du catalogue public
- [x] Sprint 19 : équipe de l'agence (gérant, réception), invitations par email, journal, espace plateforme, tests automatiques
- [x] Sprint 20 : locations au comptoir et blocage de dates dans le planning
- [x] Sprint technique : PHP 8.4, MySQL 8.4, emails par SMTP, Bootstrap et polices dans le projet
- [x] Sprint 21 : stabilisation (départs, disponibilité, statistiques, cautions, session de l'appli, service worker), guide `docs/11-sprint21-stabilisation.md`
- [ ] Publication : comptes développeur, Firebase, builds EAS, fiches, revue (étapes de `docs/10-publication.md`)
- [ ] Ensuite : paiement des abonnements des agences
