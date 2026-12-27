# Changelog

## [Non publié]
### Sprint 21 : stabilisation
- Une voiture ne peut plus partir deux fois : confirmation et départ vérifient qu'elle est rentrée, active et pas bloquée, même si deux personnes agissent au même moment
- Départ refusé avant la date prévue ; « Avancer le départ à aujourd'hui » change les dates et le prix après accord, et prévient le client
- Maintenance ou retrait d'une voiture : les réservations touchées sont signalées, avec une autre voiture à proposer au client ; rien n'est annulé automatiquement
- Tableau de bord : « La flotte aujourd'hui », « Conflits à régler », « Cautions à rendre » (réservation annulée avec une caution encore gardée)
- Planning : confirmée, chez le client, en retard, terminée, bloquée et maintenance ont chacune leur couleur ; une voiture en retard reste visible jusqu'à aujourd'hui
- La même disponibilité partout : catalogue, page d'agence, fiche, API, comptoir ; une demande en attente aujourd'hui retire la voiture du catalogue sans dates
- Statistiques : occupation réelle et prévue, jours facturés et occupés, voitures retirées du parc gardées dans l'historique, export de l'occupation ; le taux ne dépasse plus 100 %
- **Change** : le chiffre d'affaires du tableau de bord compte les contrats qui partent dans le mois, comme la page Statistiques (avant, il était réparti par jour)
- Prix et cautions : montants à deux décimales au plus ; 0, 0,001 ou un texte sont refusés avec un message
- Appli : une réponse en retard d'un ancien compte est ignorée ; déconnexion immédiate, même hors ligne ; l'appli s'ouvre même si le serveur ne répond pas
- Site installé : le service worker ne supprime plus les caches des autres projets
- Affichage sur téléphone : le planning ne déborde plus de l'écran, les gros montants ne sont plus coupés
- Appli : ESLint, tests, adresse de l'API vérifiée avant chaque build ; le faux domaine est retiré de `eas.json`
- GitHub Actions : `checkout` et `setup-node` v7, service worker, ESLint, tests et exports de l'appli
- Migration `010` : `reservations.rendue_at`, `vehicules.date_entree`, `vehicules.date_sortie`
- Tests : `disponibilite`, `sprint21`, `cautions`, `statistiques`, service worker, session de l'appli. Guide : `docs/11-sprint21-stabilisation.md`

### Sprint technique : versions, emails SMTP, design sans site externe
- PHP 8.4 minimum et MySQL 8.4 ; les tests GitHub se lancent sur PHP 8.4 et 8.5
- Emails par SMTP (PHPMailer 7.5.0), réglés dans `config/config.local.php` ; sur le PC, ils restent écrits dans `storage/emails`
- Serveur d'emails en panne : la page répond quand même, l'erreur est notée dans le journal PHP
- « Mot de passe oublié » : même durée de réponse que le compte existe ou non
- Bootstrap 5.3.9 et polices Manrope et Playfair Display dans `assets/vendor/` : plus rien ne vient de jsdelivr ou de Google
- Pas de migration de base de données
- Tests : `tests/emails.php`, avec un faux serveur SMTP

### Sprint 20 : locations au comptoir et dates bloquées
- « Nouvelle location » (Réservations, Planning, ou clic sur une case libre) : client sans compte, nom et téléphone, location confirmée tout de suite, puis contrat, caution et états des lieux comme d'habitude
- Prix calculé automatiquement ; seul le gérant peut accorder un autre prix, à la saisie ou plus tard sur le dossier
- « Bloquer des dates » : une voiture, du premier au dernier jour, avec un motif visible seulement par l'agence ; un clic dans le planning pour retirer le blocage
- Les dates bloquées comptent partout : catalogue, fiche voiture, réservation, API, appli, comptoir
- Une location au comptoir peut être annulée le jour même, tant que la voiture n'est pas partie
- Statistiques : les locations au comptoir comptent dans le chiffre d'affaires et les jours loués ; les demandes et le taux d'acceptation concernent seulement le site et l'appli ; colonne « Origine » dans l'export
- Migration `009` : `reservations.origine`, `client_nom`, `client_tel`, `id_utilisateur` facultatif ; table `vehicule_blocages`
- Tests : `tests/sprint20.php`

### Corrections du 26/12/2026 : retards, suppression de compte, sessions
- Voiture en retard de retour : plus réservable (site, API, appli), visible « En retard » dans le planning et le tableau de bord, impossible à retirer du parc
- Suppression de compte : refusée tant qu'une voiture n'est pas rendue ; le nom du conducteur, son CIN et son permis sont effacés des contrats
- Demande jamais traitée dont les dates sont passées : elle ne compte plus dans la limite de 3, le client peut l'annuler, l'agence ne peut plus la confirmer
- Voiture déjà remise au client : la réservation ne peut plus être annulée ; un retour avant la date prévue termine bien la location
- Planning : une voiture rendue plus tôt puis relouée montre la nouvelle location
- Réservations : au-delà de 200, les plus récentes restent visibles (avant, c'étaient les plus anciennes)
- Site : changer ou réinitialiser le mot de passe, ou supprimer le compte, déconnecte les autres navigateurs
- PHP et MySQL utilisent la même heure ; une adresse mal formée (`?debut[]=x`) ne provoque plus d'erreur ; message clair quand les photos sont trop lourdes ; numéros WhatsApp en 00212 acceptés
- Appli : la connexion et l'inscription attendent la fin de l'ouverture de session ; une panne du serveur ou du réseau au démarrage ne déconnecte plus
- Tests : `tests/regles.php`, lancé par `bash tests/run.sh`

### Sprint 19 : équipe de l'agence et rôles
- Chaque employé a son compte, **gérant** ou **réception** ; les comptes agence existants deviennent gérants
- Réception : demandes, planning, contrats, états des lieux, caution, flotte en lecture. Gérant seulement : voitures et prix, chiffre d'affaires et statistiques, page publique, abonnement, équipe, journal
- Page « Équipe » : invitation par email (lien de 72 heures, mot de passe choisi par la personne), renvoi, annulation, changement de rôle, désactivation et réactivation ; toujours au moins un gérant
- Comptes par offre : 2 (Starter), 5 (Pro), sans limite (Business)
- Un membre désactivé est déconnecté à son prochain clic ; « Mot de passe oublié » ne lui rend pas l'accès
- Journal « qui a fait quoi » pour le gérant (son agence) et la plateforme (toutes)
- Espace `plateforme/` pour le super admin : agences, abonnements, création d'agence avec invitation du gérant, équipe, journal, « Voir comme cette agence » en lecture seule. Le sélecteur d'agence disparaît
- Les notifications de l'agence arrivent à tous les membres actifs
- Tests dans le dépôt : `bash tests/run.sh`, lancés aussi par GitHub Actions
- Migration `008` : tables `agence_membres` et `journal`, `plans.max_membres`, `mot_de_passe_jetons.type`

### Sprint 18 : palette charbon, rouge et or ; voitures louées masquées
- Nouvelle identité sur le site, l'espace agence, l'appli, la page hors connexion et le contrat imprimable : fond charbon, bandes rouge profond, filet d'or, titres en Playfair Display, texte en Manrope (docs/07-design.md, section 6)
- Accueil : les résultats sont posés sur une bande rouge sous le filet d'or ; sans dates, « Disponibles aujourd'hui »
- Le rouge ne sert plus qu'aux actions : statuts « Refusée » et « Annulée » en gris, bouton « Refuser » en contour gris
- Catalogue public (site, page agence, API, appli) : sans dates, une voiture louée aujourd'hui ou partie et pas encore rentrée n'est plus affichée ; avec des dates, une voiture en retard de retour est masquée
- Appli : polices Playfair Display et Manrope embarquées (Archivo retirée), thème sombre, barre de couleur des notifications en rouge
- Tests : `t18a` (12 vérifications)

### Sprint 17 : notifications push et préparation des stores
- Notifications push par le service Expo : chaque notification (confirmation, refus, annulation…) part aussi sur les téléphones du client ; la toucher ouvre la réservation
- API : `POST /moi/push` et `DELETE /moi/push` ; un téléphone est lié à sa connexion : déconnexion, mot de passe changé ou compte supprimé = plus de notifications ; application désinstallée (DeviceNotRegistered) = téléphone oublié
- Envoi limité à 5 secondes et sans effet sur l'action si Expo ne répond pas ; désactivé par défaut en local (`'push' => ['actif' => true]` en ligne)
- Application : autorisation demandée après la première demande de réservation ; canal Android « Réservations » ; rien n'est tenté dans Expo Go ni sur le web
- Page « Confidentialité » (`politique-confidentialite.php`) : données gardées, raisons, partage, durées, droits, suppression du compte ; lien dans le pied de page et à l'inscription
- Préparation des stores : `eas.json` (development, preview, production), version 1.0.0, icône de notification, permissions réduites au strict nécessaire, `expo-dev-client`
- Guide `docs/10-publication.md` : Firebase et Apple, builds, fiches des stores prêtes, questionnaires de confidentialité, compte de démonstration pour Apple
- Migration `007` : table `push_jetons`

### Sprint 16 : application mobile, compte et réservations
- Onglets Voitures, Réservations, Alertes (pastille des non lues) et Compte
- Connexion, inscription, mot de passe oublié ; jeton d'accès dans le stockage sécurisé du téléphone ; jeton refusé = retour propre à la connexion
- Réservation dans l'application : écran de confirmation (dates, prix, caution, étapes), demande envoyée, détail avec statut, motif de refus, contact de l'agence, annulation confirmée
- « Mes réservations » à venir / passées, rechargées à chaque retour sur l'onglet
- Alertes : réponses des agences, nouvelles mises en avant puis marquées lues, ouverture de la réservation
- Compte : nom, téléphone, mot de passe, appareils connectés, déconnexion, suppression du compte
- Après une réservation ou une connexion, la flèche retour et les onglets sont toujours là

### Sprint 15 : application mobile client (React Native)
- Dossier `mobile/` : Expo SDK 58, Expo Router, TypeScript, polices Archivo, couleurs du site (asphalte, marquage jaune)
- Catalogue : villes en puces, calendrier de dates maison (départ puis retour, 90 jours max, jours passés grisés), voitures libres avec prix total, pages de 9 au défilement, tirer pour rafraîchir
- Fiche voiture : caractéristiques, caution, « Libre / Déjà réservée à ces dates », prix détaillé, appeler ou écrire sur WhatsApp à l'agence, changer les dates ; « Réserver » ouvre la réservation du site jusqu'au Sprint 16
- Page agence avec ses voitures
- L'application trouve seule l'API du PC qui lance `npx expo start` ; `EXPO_PUBLIC_API_URL` pour le site en ligne
- Icône, icône adaptative Android et écran de démarrage FleetConnect ; identifiants `ma.fluxcorelabs.fleetconnect`
- Une nouvelle recherche annule les réponses de la précédente (plus de liste mélangée quand on change vite les filtres)

### Sprint 14 : API JSON (réservations, notifications, compte)
- Réservations : liste (à venir / passées), création avec prix recalculé et agence prévenue, détail, annulation ; motif de refus de l'agence
- Notifications : liste avec l'identifiant de la réservation, nombre de non lues, tout marquer comme lu
- Compte : modifier nom et téléphone, changer le mot de passe (autres appareils déconnectés), voir et déconnecter ses appareils
- Suppression de compte, dans l'application et dans « Mon compte » du site : données personnelles effacées, réservations gardées anonymes pour les agences, refusée tant qu'une location est en cours ou à venir

### Sprint 13 : API JSON (catalogue et comptes)
- `api/v1` : routeur JSON (avec ou sans réécriture d'URL), réponses `data`/`meta` et erreurs `{code, message, champs}`, en-têtes `no-store`, CORS limité aux origines configurées
- Jetons d'accès par appareil (`Authorization: Bearer fc_…`) : seul le hachage SHA-256 est stocké, expiration après 90 jours sans usage, déconnexion par appareil
- Routes publiques : villes, catalogue avec filtres et prix total, fiche voiture avec disponibilité, page agence
- Comptes : inscription, connexion (comptes agence refusés), déconnexion, mot de passe oublié, profil
- Mêmes limites que le site (connexion, mot de passe oublié) ; 5 inscriptions par IP sur 15 minutes
- Changer ou réinitialiser le mot de passe déconnecte les autres appareils
- Règles d'inscription regroupées dans `inscrire_client()` (site et API)
- Migration `006` : table `api_jetons` ; documentation `docs/09-api.md`

## [1.1.0] - 2026-12-15
Sprints 9 à 12 réunis sur `main` (pull requests #11 à #15).

### Sprint 12 : application installable (PWA)
- Manifeste (`manifest.webmanifest`) et icônes : FleetConnect s'installe sur l'écran d'accueil (Android, iPhone, ordinateur), s'ouvre en plein écran
- Service worker (`sw.js`) : design, Bootstrap, polices et photos des voitures gardés sur le téléphone ; les pages viennent toujours du serveur (jamais de données personnelles en cache) ; sans réseau, page « Pas de connexion » qui se recharge seule
- Dans l'application installée sur téléphone : barre d'onglets en bas (Voitures, Réservations, Alertes, Compte ; Agence pour les gérants), sans menu ni pied de page
- Page « L'application » (`application.php`) : bouton « Installer » (Chrome, Edge, Samsung Internet) et étapes pour iPhone ; bandeau d'invitation sur téléphone, refermable 14 jours
- Raccourcis de l'icône (appui long) : Mes réservations, Notifications
- Nouvelle roadmap : API (Sprints 13-14), application React Native (15-16), stores (17), puis paiement

### Sprint 11 : statistiques de l'agence
- Page « Statistiques » de l'espace agence : chiffre d'affaires (dont locations à venir), nombre de locations et durée moyenne, taux d'occupation, panier moyen
- Graphique du chiffre d'affaires sur 12 mois (ou une année au choix), mois en cours en jaune, nombre de locations sous chaque mois
- Tableau par voiture : locations, jours loués, CA, occupation ; demandes (taux d'acceptation, refus, annulations, en attente) ; clients différents et clients revenus
- Export Excel (CSV `;`, UTF-8) des réservations de la période, dates jj/mm/aaaa, cellules protégées contre les formules
- Réservé aux offres Pro et Business : une agence Starter voit une page qui présente l'offre ; le super admin voit toujours les chiffres

### Sprint 10 : mot de passe oublié et emails
- « Mot de passe oublié ? » sur la page de connexion : lien par email valable 1 heure, une seule fois ; seul le hachage SHA-256 du jeton est stocké ; même réponse que l'email existe ou non
- Limites : 5 demandes par adresse IP sur 15 minutes, 3 emails par compte et par heure
- Après réinitialisation : tous les autres liens du compte sont annulés et le blocage de connexion levé ; email « mot de passe changé » (aussi après un changement dans Mon compte)
- Chaque notification (nouvelle demande, confirmation, refus, annulation) part aussi par email avec son lien
- Liens des emails construits depuis `site_url` (config), jamais depuis l'en-tête Host envoyé par le navigateur
- En local, les emails sont écrits dans `storage/emails/` et lisibles sur `dev-emails.php` (mode dev et cet ordinateur uniquement)
- Migration `005` : table `mot_de_passe_jetons`, descriptions des offres en français

### Sprint 9 : planning de la flotte et compte utilisateur
- Espace agence « Planning » : une ligne par voiture, 14 jours, période précédente / suivante / date au choix ; réservations à traiter (pointillés), confirmées, terminées ; voitures en maintenance hachurées ; chaque barre ouvre le dossier de réservation
- Page « Mon compte » (`profil.php`) pour tous les rôles : nom et téléphone modifiables, changement de mot de passe avec l'actuel ; session renouvelée après le changement
- Le nom dans le menu (site public et espace agence) mène à « Mon compte »
- Toutes les dates se saisissent et s'affichent en jj/mm/aaaa, quelle que soit la langue du navigateur (`assets/js/date-fr.js`) ; bouton calendrier ; on peut taper 25122026 ; le serveur reçoit toujours AAAA-MM-JJ

## [1.0.0] - 2026-12-14
Sprints 0 à 8 réunis sur `main`.
### Sprint 8 : prêt pour la mise en ligne
- Réglages par serveur hors Git (`config/config.local.php` : mode prod, adresse du site) ; cookie de session `Secure` en HTTPS
- `.htaccess` : dossiers privés (`config`, `database`, `docs`, `includes`, `.git`) et fichiers SQL/Markdown/scripts jamais servis, en-têtes de sécurité, page 404, redirection HTTPS prête
- Données de démo sorties de `schema.sql` (`seeds/demo_base.sql`) ; `install.sh --prod` installe sans démo
- `build_prod_sql.sh` : un seul fichier SQL pour phpMyAdmin ; `create_admin.sh --sql` pour créer le premier compte sans SSH
- Super admin : « Ajouter une agence » crée l'agence (essai gratuit) et le compte de son gérant ; redirection vers ce formulaire quand aucune agence n'existe
- Guide de mise en ligne : `docs/08-deploiement.md`
### Sprint 7 : page publique d'agence et notifications
- Page publique par agence (`agence.php?a=<slug>`) : logo, adresse, horaires, présentation, voitures libres par dates, WhatsApp, partage, balises de partage (Open Graph)
- Espace agence « Ma page publique » : lien à copier et à partager, textes, contact et logo modifiables
- Notifications dans l'application : nouvelle demande (tous les admins de l'agence), confirmation, refus avec motif, annulation ; pastille de nombre non lu dans les deux menus
- Bouton « Prévenir sur WhatsApp » avec message prêt pour le client ; numéros marocains 06... convertis pour WhatsApp
- Carte de véhicule partagée entre le catalogue et la page agence (`includes/partials/carte_vehicule.php`)
### Corrigé
- Les imports SQL forcent l'UTF-8 (accents des données de démo)
- Base pas à jour : page claire « lancez `bash database/migrate.sh` » au lieu d'une erreur SQL fatale
### Sprint 6 : sécurité de connexion et abonnements
- Limitation des tentatives de connexion : 5 échecs par email et adresse IP, 20 par IP, sur 15 minutes ; réponse 429 avec `Retry-After` ; les essais bloqués ne prolongent pas le blocage
- Abonnement des agences : l'état réel est calculé (essai jusqu'à `fin_essai`, abonnement actif jusqu'à `fin_abonnement`) ; une agence sans abonnement en cours n'est plus visible sur le site et son espace passe en lecture seule
- Page « Abonnement » pour l'agence (offre, statut, jours restants, voitures utilisées) et bandeau d'alerte 7 jours avant la fin
- Page « Toutes les agences » pour le super admin : changer l'offre, le statut et les dates, avec historique
- Migration `003` : `connexion_tentatives`, `agences.fin_abonnement`, `abonnement_historique`
- Reporté au Sprint 7 : contrat PDF serveur, notifications
### Sprint 5 : contrat, état des lieux, caution, documents
- Migrations de base de données : `database/migrate.sh` + table `schema_migrations` ; migration `002` (documents des véhicules, conducteur, caution, états des lieux, photos)
- Dossier de réservation côté agence : conducteur (CIN/passeport, permis), caution (encaissée, rendue, retenue avec motif)
- États des lieux de départ et de retour : kilométrage, carburant, propreté, remarques, jusqu'à 8 photos datées ; le retour termine la location et met à jour le compteur
- Contrat de location imprimable (A4), enregistrable en PDF depuis le navigateur
- Alertes « Documents à renouveler » : assurance, visite technique (30 jours), vignette de l'année
- Le client voit le résultat de sa caution
### Sprint 4 : espace agence
- Back-office sombre (verre dépoli, jaune pour l'action, cyan pour les données) avec menu latéral, responsive
- Tableau de bord : demandes à traiter, voitures louées aujourd'hui, chiffre d'affaires et taux d'occupation du mois, prochains départs et retours
- Réservations : accepter, refuser avec motif, marquer comme rendue, annuler ; filtres par statut
- Flotte : ajouter, modifier, mettre en maintenance, retirer (archivage qui garde l'historique)
- Photos : JPG/PNG/WEBP, 2 Mo max, type réel vérifié (finfo + getimagesize), nom aléatoire, ancienne photo supprimée ; `uploads/.htaccess` bloque l'exécution de code
- Limite de voitures selon l'offre de l'agence
- Isolation stricte entre agences : l'agence vient toujours de la session ; le super admin choisit l'agence dans un menu vérifié
- Le client voit le motif de refus de l'agence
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
