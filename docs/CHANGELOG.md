# Changelog

## [Non publié]
### Sprint 3 : réservation
- Confirmation de réservation (POST + CSRF) créée dans une transaction avec verrou `SELECT … FOR UPDATE` : deux clients ne peuvent pas réserver la même voiture aux mêmes dates
- Prix total et nombre de jours recalculés par le serveur, jamais lus dans le formulaire
- Limite de 3 demandes en attente par client
- Page « Mes réservations » : à venir et historique, statut, caution, contact WhatsApp de l'agence
- Annulation par le client avant le départ (propriété, statut et date vérifiés dans la requête SQL)
### Design : système visuel « la route »
- Analyse de références (Higgsfield, Getaround) et système de design documenté (`docs/07-design.md`)
- Hero asphalte avec ligne de marquage jaune, barre de recherche centrale façon « prompt »
- Police Archivo (largeur élargie pour les titres), couleurs en variables CSS, un seul accent jaune
- Cartes « photo d'abord » avec silhouette de voiture quand il n'y a pas encore de photo
- Filtres repliables sous les résultats sur mobile, lien d'évitement et focus visible
- Prix sans décimales inutiles (250 MAD)
### Sprint 2 : catalogue, filtres, disponibilité
- Page d'accueil avec recherche par ville et dates
- Filtres (prix max, boîte, carburant, places), tri, pagination (9 par page), listes blanches côté serveur
- Disponibilité réelle par dates (réservations `en_attente` et `validee` bloquent le véhicule)
- Prix total affiché selon les dates choisies
- Fiche véhicule (`vehicule.php`) : caractéristiques, caution, agence, WhatsApp, vérification de disponibilité
- Bouton Réserver : un visiteur est envoyé vers la connexion / l'inscription puis ramené à sa réservation (`reserver.php`, récapitulatif ; la confirmation arrive au Sprint 3)
- Retour après connexion sécurisé (chemins internes uniquement, pas de redirection ouverte)
- Design : thème clair en variables CSS (`assets/css/style.css`)
- Données de démo supplémentaires : `database/seeds/demo_catalogue.sql`
### Corrigé
- CSRF : une session neuve sans jeton acceptait un formulaire sans jeton. Un jeton vide est maintenant toujours refusé.
- Dossier `docs/` : règles de codage, Git, sécurité, base de données, tests

## [v0.1.0] : à publier
### Ajouté
- Base de données multi-agences (plans, agences, utilisateurs, véhicules, réservations) avec données de démo
- Squelette du projet (config, includes, Bootstrap 5) et catalogue public
- Authentification : inscription, connexion, déconnexion, rôles `client` / `agence_admin` / `super_admin`
- Page `admin/index.php` protégée par rôle
- Scripts `database/install.sh` et `database/create_admin.sh`
