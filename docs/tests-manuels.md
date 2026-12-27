# Tests manuels

À rejouer avant chaque version. Pour chaque ligne : résultat attendu, puis ✔ ou ✘.

## Installation (Sprint 0)
| Test | Attendu |
|---|---|
| `bash database/install.sh` sur une machine neuve | Base `fleetconnect` créée, `config/db.php` généré |
| Relancer `install.sh` | Refus : la base existe déjà |
| `/` | Catalogue avec 3 véhicules (la Picanto en maintenance est masquée) |

## Authentification (Sprint 1)
| Test | Attendu |
|---|---|
| Inscription valide | Redirection vers la connexion, message de succès |
| Inscription avec mot de passe < 8 caractères | Message d'erreur |
| Inscription avec un email déjà utilisé | Message d'erreur |
| Formulaire envoyé sans jeton CSRF | Erreur 403 |
| Connexion avec un mauvais mot de passe | « Email ou mot de passe incorrect » |
| Connexion avec un email inconnu | Même message |
| Connexion client réussie | Nom et bouton Déconnexion dans la barre |
| Client ouvre `/admin/index.php` | Accès refusé (403) |
| Visiteur ouvre `/admin/index.php` | Redirection vers la connexion |
| `super_admin` ouvre `/admin/index.php` | Renvoyé vers la plateforme tant qu'il ne consulte pas une agence |
| Ouvrir `/logout.php` directement | Pas de déconnexion |
| Bouton Déconnexion | Déconnecté, message d'information |
| Nom contenant `<script>` | Affiché comme du texte, non exécuté |
| Mot de passe en base | Commence par `$2y$`, jamais en clair |

## Catalogue et recherche (Sprint 2)
Avant de tester : `"$MYSQL" -h 127.0.0.1 -P 3309 -u root fleetconnect < database/seeds/demo_catalogue.sql` (12 véhicules actifs, 2 agences).

| Test | Attendu |
|---|---|
| `/` sans filtre | 12 véhicules, 9 par page, page 2 avec 3 véhicules |
| Filtre boîte automatique | 5 véhicules |
| Filtre ville Marrakech | 6 véhicules |
| Filtre prix max 300 | 5 véhicules |
| Tri prix décroissant | Kia Sportage en premier |
| Valeur inventée dans l'URL (`ville=Paris`, `tri=xxx`, `prix_max=1 OR 1=1`) | Ignorée, catalogue normal |
| Dates avec une réservation `validee` ou `en_attente` sur un véhicule | Le véhicule disparaît, compteur -1 |
| Même test avec une réservation `refusee` | Le véhicule reste visible |
| Date passée / fin avant début / plus de 90 jours / une seule date | Message d'avertissement |
| Prix total sur les cartes | prix/jour × nombre de jours (fin incluse) |
| `vehicule.php?id=` d'un véhicule en maintenance ou inexistant | Page 404 |
| Fiche véhicule avec des dates déjà réservées | « Déjà réservé sur ces dates » |
| Lien WhatsApp de l'agence | Ouvre `wa.me/<numéro>` |

## Bouton Réserver (Sprint 2)
| Test | Attendu |
|---|---|
| Visiteur clique sur Réserver | Redirigé vers la connexion avec « Connectez-vous ou créez un compte gratuit pour réserver » |
| Il crée un compte puis se connecte | Revient automatiquement sur la page de réservation, dates conservées |
| Client connecté avec des dates libres | Récapitulatif : période, durée, caution, total |
| Client avec des dates déjà réservées | Refus avec message |
| Compte admin ou agence sur Réserver | Message : les comptes agence ne peuvent pas réserver |
| Connexion normale (sans passer par Réserver) | Page d'accueil selon le rôle |

## Réservation (Sprint 3)
| Test | Attendu |
|---|---|
| Client confirme des dates libres | Demande « En attente de l'agence » dans Mes réservations, prix calculé par le serveur |
| Formulaire de confirmation sans jeton CSRF | Erreur 403 |
| Deuxième client sur des dates qui chevauchent (même d'un jour) | Refus : « Cette voiture vient d'être réservée » |
| Deux clients confirment la même voiture au même instant | Une seule réservation créée (verrou `FOR UPDATE`) |
| Dates passées ou invalides envoyées à la main | Refus avec message |
| 4e demande en attente pour le même client | Refus (3 demandes en attente maximum) |
| Compte admin ou agence qui envoie le formulaire | Erreur 403 |
| Client annule sa réservation avant le départ | Statut « Annulée », la voiture redevient libre |
| Client essaie d'annuler la réservation d'un autre client | Refus, rien ne change |
| Annuler une location déjà commencée | Impossible (pas de bouton, refus côté serveur) |
| Visiteur ouvre Mes réservations | Redirection vers la connexion |

## Espace agence (Sprint 4)
Préparer : `bash database/create_admin.sh`, rôle 2 (admin d'agence), agence 1 (Atlas) puis agence 2 (Menara).

| Test | Attendu |
|---|---|
| Client ou visiteur ouvre `/admin/` | 403 pour le client, connexion pour le visiteur |
| Tableau de bord | Demandes à traiter, voitures louées aujourd'hui, chiffre d'affaires et occupation du mois, de SA seule agence |
| Accepter une demande | Statut « Confirmée », visible par le client |
| Refuser avec un motif | Statut « Refusée », le client voit le message de l'agence |
| Agence B essaie d'accepter ou d'annuler une réservation de l'agence A | Refus, rien ne change |
| « Marquer comme rendue » sur une location pas encore commencée | Impossible |
| Ajouter une voiture avec une photo PNG/JPG/WEBP | Visible dans la flotte et sur le site avec sa photo |
| Immatriculation déjà utilisée dans l'agence | Message d'erreur |
| Fichier PHP renommé en .jpg | « Format refusé », rien n'est enregistré |
| Photo de plus de 2 Mo | « Photo trop lourde » |
| Remplacer la photo | L'ancienne est supprimée du dossier uploads |
| Agence B ouvre `admin/vehicule.php?id=` d'une voiture de A | Retour à la flotte, « Voiture introuvable » |
| Mettre en maintenance | La voiture disparaît du site public (404 sur sa fiche) |
| Retirer une voiture avec des réservations à venir | Refusé |
| Retirer une voiture sans réservation à venir | Archivée (historique conservé), masquée partout |
| Dépasser le nombre de voitures de l'offre (Starter : 10) | Ajout bloqué avec message |
| Super admin change d'agence dans le menu | Le tableau de bord affiche l'autre agence ; une agence inventée est ignorée |

## Contrat, état des lieux, caution, documents (Sprint 5)
Base existante : `bash database/migrate.sh` (applique `002_...`). Nouvelle base : `install.sh` le fait tout seul.

| Test | Attendu |
|---|---|
| `migrate.sh` lancé deux fois | La 2e fois : « Migrations applied: 0 » |
| Agence B ouvre le dossier ou le contrat d'une réservation de A | Retour à la liste, rien n'est affiché |
| Réservation en attente | Pas de contrat ni d'état des lieux tant qu'elle n'est pas confirmée |
| Conducteur avec CIN/permis | Enregistré et imprimé sur le contrat ; valeurs invalides refusées |
| Caution : rendre avant d'avoir encaissé | Impossible |
| Retenir plus que le montant encaissé, ou sans motif | Refusé |
| Retenue de 400 MAD avec motif | Le client voit « 400 MAD retenus (motif) » dans Mes réservations |
| État de retour avant l'état de départ | Refusé |
| Kilométrage inférieur au compteur du véhicule ou au départ | Refusé |
| Départ avec 2 photos | Enregistré, photos datées en `uploads/etats/` avec un nom aléatoire, compteur du véhicule mis à jour |
| Une photo invalide ou plus de 8 photos | Tout l'état des lieux est refusé, aucun fichier gardé |
| État de retour enregistré | Location « Terminée », distance parcourue affichée |
| Contrat | Numéro FC-AAAA-NNNNN, conducteur, véhicule, prix, caution, états des lieux, bouton Imprimer / PDF |
| Assurance qui expire dans moins de 30 jours, visite technique dépassée | Listées dans « Documents à renouveler » du tableau de bord |
| Mettre à jour la date dans la fiche voiture | L'alerte disparaît |

## Sprint 6 : connexion et abonnements
| Test | Attendu |
|---|---|
| `migrate.sh` | « Applying 003_sprint6_securite_abonnements » |
| 5 mauvais mots de passe pour le même email | 6e essai : « Trop de tentatives. Réessayez dans 15 minute(s). », code 429 |
| Pendant le blocage, le bon mot de passe | Toujours refusé ; autre email depuis la même IP : accepté tant que l'IP a moins de 20 échecs |
| Connexion réussie | Les échecs de cet email et de cette IP sont effacés |
| Date de fin d'essai dans le passé | Voitures de l'agence absentes du catalogue, fiche voiture et réservation refusées |
| Agence expirée ou suspendue : n'importe quel formulaire du back-office | Redirection vers « Abonnement », message « lecture seule » ; les pages restent consultables |
| Essai qui se termine dans 7 jours ou moins | Bandeau jaune sur toutes les pages du back-office |
| Super admin : activer sans date de fin, date invalide, offre inconnue | Refusé avec un message |
| Super admin : offre Pro, actif, date de fin, note | « Abonnement mis à jour », ligne dans l'historique, voitures de nouveau visibles |
| Formulaire d'abonnement sans jeton CSRF, ou compte agence | 403 |

## Page publique d'agence et notifications (Sprint 7)
Base existante : `bash database/migrate.sh` (applique `004_...`).

| Test | Attendu |
|---|---|
| `agence.php?a=atlas-auto-location` | Logo ou initiale, adresse, horaires, présentation, voitures de cette agence seulement |
| Dates choisies sur la page agence | Seules les voitures libres de l'agence s'affichent |
| Agence inconnue, suspendue ou nom bizarre dans l'URL | Page 404 |
| Nom d'agence sur une carte du catalogue | Ouvre la page de l'agence |
| Espace agence > Ma page publique | Lien à copier, partage WhatsApp, modification des textes, du contact et du logo |
| Téléphone ou email invalide | Refusé |
| Agence B enregistre sa page | Seule la page de B change |
| Client envoie une demande | Tous les admins de l'agence reçoivent une notification (pastille dans le menu) |
| Agence accepte ou refuse | Le client reçoit une notification, avec le motif en cas de refus |
| Client annule | L'agence reçoit une notification |
| Ouvrir la page Notifications | Ne marque rien comme lu ; le bouton « Tout marquer comme lu » le fait (POST + CSRF) |
| Bouton « Prévenir sur WhatsApp » dans la liste des réservations | Message prêt pour le client ; un numéro 06... devient 2126... |

## Mise en ligne (Sprint 8)
| Test | Attendu |
|---|---|
| `/database/schema.sql`, `/config/db.php`, `/docs/`, `/includes/header.php`, `/README.md`, `/.git/config` | 404 |
| Fichier `.php` ou `.phtml` déposé dans `uploads/` | Jamais exécuté (404) ; les photos restent visibles |
| `config/config.local.php` avec `'env' => 'prod'` | Plus aucun message d'erreur PHP visible |
| `install.sh --prod` ou import de `dist/fleetconnect_prod.sql` | Base vide (3 offres), toutes les migrations notées |
| Super admin sans agence ouvre l'espace agence | Redirigé vers « Ajouter une agence » |
| Ajouter une agence | Agence en essai + invitation du gérant par email ; même nom → adresse `-2` ; email de gérant déjà utilisé → refus |
| Admin d'agence ouvre « Ajouter une agence » | 403 |

## Planning et compte (Sprint 9)
| Test | Attendu |
|---|---|
| Agence ouvre « Planning » | 14 jours à partir d'aujourd'hui (colonne du jour en jaune), une ligne par voiture non archivée |
| Réservation confirmée en cours | Barre cyan qui commence aujourd'hui ; clic → dossier de la réservation |
| Demande à traiter | Barre en pointillés jaunes ; une demande refusée ou annulée n'apparaît pas |
| Voiture en maintenance | Ligne hachurée |
| « Période suivante » / date choisie / date invalide | Fenêtre décalée de 14 jours / à la date / retour à aujourd'hui |
| Planning d'une autre agence, client, visiteur | Jamais les voitures d'une autre agence ; client 403 ; visiteur → connexion |
| « Mon compte » : nom et téléphone | Enregistrés, nouveau nom visible dans le menu ; téléphone avec lettres refusé |
| Mot de passe : actuel faux, moins de 8 caractères, confirmation différente | Refus, l'ancien mot de passe marche toujours |
| Mot de passe changé | L'ancien ne marche plus, le nouveau oui ; on reste connecté |
| Envoyer un champ `email` dans le formulaire | Ignoré, l'email ne change pas |
| Navigateur en anglais : champs de date | Affichés `jj/mm/aaaa` ; « 25122026 » devient 25/12/2026 ; 31/02/2027 refusé avec message ; retour avant départ refusé |
| Calendrier (bouton à droite du champ) | La date choisie s'affiche en jj/mm/aaaa |

## Mot de passe oublié et emails (Sprint 10)
En local, les emails s'ouvrent sur `http://localhost/fleetconnect/dev-emails.php`.

| Test | Attendu |
|---|---|
| Connexion → « Mot de passe oublié ? » avec un email inscrit | Message « Si un compte existe… » ; un email avec un lien `.../reinitialiser-mot-de-passe.php?jeton=…` |
| Même chose avec un email inconnu | Même message, aucun email |
| Ouvrir le lien, mettre un nouveau mot de passe | Retour à la connexion ; l'ancien mot de passe ne marche plus, le nouveau oui ; email « mot de passe changé » |
| Rouvrir le même lien | « Ce lien n'est plus valable » |
| Lien de plus d'une heure | « Ce lien n'est plus valable » |
| 4 demandes pour le même compte en une heure | 3 emails seulement |
| 6 demandes en 15 minutes depuis la même connexion | « Trop de demandes » |
| Client fait une demande de réservation | Le gérant reçoit un email « Nouvelle demande » avec le lien |
| Gérant confirme ou refuse | Le client reçoit l'email correspondant |
| `/storage/emails/` dans le navigateur | 404 |
| `dev-emails.php` en production (`env` = prod) | 404 |

## Statistiques (Sprint 11)
| Test | Attendu |
|---|---|
| Gérant d'une agence Starter ouvre « Statistiques » | Page « Inclus dans les offres Pro et Business » avec lien vers les offres ; l'export ne télécharge rien |
| Super admin, même agence | Les chiffres s'affichent, avec une note sur l'offre |
| Agence Pro | Chiffre d'affaires = somme des réservations confirmées et terminées qui démarrent dans la période ; refusées, annulées, en attente non comptées |
| Location confirmée dans le futur | Comptée, et rappelée dans « dont … de locations à venir » |
| Location du 30/12 au 02/01 | Ses jours comptent dans les deux mois, son montant au mois de départ |
| Choisir une année dans le menu | Graphique et chiffres de cette année seulement |
| « Exporter les réservations (Excel) » | Fichier .csv qui s'ouvre dans Excel avec les accents, dates jj/mm/aaaa, statuts en français ; jamais les réservations d'une autre agence |
| Client dont le nom commence par `=` | Dans Excel, le nom s'affiche comme texte, aucune formule ne s'exécute |

## Application installable (Sprint 12)
À tester sur un vrai téléphone : le service worker demande `https://` ou `localhost`. En local depuis un téléphone (adresse IP du PC), l'installation ne marche pas : tester sur le site en ligne.

| Test | Attendu |
|---|---|
| Android, Chrome : ouvrir le site | Bandeau « FleetConnect sur votre téléphone » ; sur « L'application », bouton « Installer l'application » |
| Installer | Icône F jaune et noire sur l'écran d'accueil ; s'ouvre en plein écran sur le catalogue |
| Dans l'application | Barre d'onglets en bas ; l'onglet de la page ouverte est en jaune ; pas de menu ni de pied de page |
| iPhone, Safari | Bandeau ; la page « L'application » affiche « Vous êtes sur iPhone » et les 3 étapes ; « Sur l'écran d'accueil » installe l'icône |
| Couper le réseau, ouvrir une page | « Pas de connexion » ; au retour du réseau la page se recharge |
| Fermer le bandeau | Il ne revient pas pendant 14 jours |
| Appui long sur l'icône (Android) | Raccourcis « Mes réservations » et « Notifications » |
| Outils de développement → Application → Cache | Seulement des fichiers `assets/`, polices, Bootstrap, photos ; aucune page `.php` |

## API : catalogue et comptes (Sprint 13)
Avec curl, Postman ou Insomnia (voir `docs/09-api.md`). Après `bash database/migrate.sh`.

| Test | Attendu |
|---|---|
| `GET /api/v1/` | `{"data":{"nom":"FleetConnect API","version":"1.0",…}}` |
| `GET /api/v1/vehicules?ville=Casablanca` | Voitures de Casablanca, 9 par page, `meta.total` |
| Avec `debut` et `fin` | Seulement les voitures libres, `periode.prix_total` = jours × prix |
| `debut` dans le passé | `422`, `erreur.code` = `dates` |
| `POST /auth/inscription` (JSON) | `201`, un jeton `fc_…` ; le même compte se connecte sur le site |
| `POST /auth/connexion` avec un compte agence | `403 compte_agence` |
| `GET /moi` sans jeton / avec jeton | `401` / le client |
| 6 mauvais mots de passe | `429` avec `Retry-After` |
| Changer le mot de passe sur le site | L'ancien jeton rend `401` |
| `POST` en `application/x-www-form-urlencoded` | `415` |
| `/api/v1/routes/auth.php` dans le navigateur | 404 |

## API : réservations, notifications, compte (Sprint 14)
| Test | Attendu |
|---|---|
| `POST /reservations` avec `id_vehicule`, `debut`, `fin` | `201`, statut `en_attente`, prix calculé par le serveur ; le gérant reçoit la notification et l'email |
| Même voiture, mêmes dates, autre client | `409 reservation_impossible` |
| 4e demande en attente | `409`, message « 3 demandes en attente » |
| Le gérant confirme ou refuse sur le site | `GET /reservations/{id}` montre `validee` ou `refusee` avec `motif_agence` |
| `GET /reservations/{id}` d'un autre client | `404` |
| Annuler deux fois | `409 non_annulable` |
| `GET /notifications` | `meta.non_lues`, `reservation_id` ; `POST /notifications/lues` remet à 0 |
| Changer le mot de passe depuis l'app | Cet appareil reste connecté, les autres reçoivent `401` |
| `DELETE /moi` avec une demande en attente | `409` ; après annulation : `204`, plus de connexion possible, l'email peut resservir |
| « Mon compte » sur le site (client) | Section « Supprimer mon compte » ; absente pour un gérant |

## Application mobile : catalogue (Sprint 15)
Sur un vrai téléphone avec Expo Go (voir `mobile/README.md`).

| Test | Attendu |
|---|---|
| Ouvrir l'application | Écran de démarrage noir avec le F, puis le catalogue « Trouvez une voiture libre à vos dates » |
| Toucher une ville | La liste et le nombre de voitures changent |
| Choisir les dates | Calendrier : jours passés grisés, départ puis retour, résumé « 3 jours » ; après validation « N voitures libres » et prix totaux |
| Faire défiler | Les voitures suivantes se chargent (pages de 9) |
| Tirer la liste vers le bas | Rafraîchissement |
| Toucher une voiture | Fiche avec « Libre à ces dates », prix × jours, caution |
| « Appeler » / « WhatsApp » | Ouvre le téléphone / WhatsApp avec un message prérempli |
| « Réserver » | Ouvre la page de réservation du site |
| « Voir toutes les voitures de l'agence » | Page de l'agence |
| Couper le Wi-Fi puis « Réessayer » | Message « Pas de connexion au serveur », la liste revient avec le réseau |

## Application mobile : compte et réservations (Sprint 16)
| Test | Attendu |
|---|---|
| Onglet Réservations sans être connecté | « Vos réservations » avec « Se connecter » et « Créer un compte » |
| Créer un compte avec un téléphone « abc » | Message sous le champ téléphone ; corrigé, retour sur l'onglet Réservations vide |
| Choisir dates → voiture → Réserver | Écran « Confirmer la demande » : dates, prix × jours, caution, 4 étapes |
| « Envoyer la demande » | Réservation n° … « En attente », flèche retour et onglets présents ; le gérant reçoit la demande sur le site |
| Le gérant confirme sur le site | Onglet Réservations : « Confirmée » ; pastille 1 sur Alertes |
| Ouvrir Alertes | Message de confirmation mis en avant, la pastille disparaît ; toucher → la réservation |
| « Annuler la réservation » | Fenêtre de confirmation ; « Oui, annuler » → « Annulée », l'agence est prévenue |
| Compte : changer le téléphone | « Informations enregistrées » |
| Compte : mauvais mot de passe actuel | Message d'erreur ; bon mot de passe → « Mot de passe changé », les autres appareils sont déconnectés |
| Se déconnecter puis se reconnecter | L'ancien mot de passe est refusé, le nouveau marche |
| Changer le mot de passe sur le site | Au prochain écran, l'application redemande de se connecter |
| Supprimer mon compte (avec mot de passe) | Retour à « Votre compte » déconnecté ; plus de connexion possible avec cet email |

## Notifications push et confidentialité (Sprint 17)
Notifications : sur un téléphone avec la development build (pas Expo Go), `eas init` fait, `'push' => ['actif' => true]` sur le serveur.

| Test | Attendu |
|---|---|
| Première demande de réservation | Le téléphone demande l'autorisation des notifications |
| Accepter, fermer l'application, l'agence confirme sur le site | Notification « FleetConnect » avec le message de confirmation |
| Toucher la notification | L'application s'ouvre sur la réservation |
| Application ouverte quand l'agence répond | Bannière en haut, pastille « Alertes » mise à jour |
| Se déconnecter, puis l'agence refuse une demande | Aucune notification sur ce téléphone |
| Refuser l'autorisation | Tout marche ; les alertes restent dans l'onglet et par email |
| Expo Go | Aucune demande d'autorisation, aucune erreur |
| `politique-confidentialite.php` | Page lisible, contact affiché, section « supprimer votre compte » |
| Pied de page et page d'inscription | Lien « Confidentialité » |

## Palette et voitures louées (Sprint 18)
Mettre à jour le dossier `mobile` avec `npm install` (nouvelles polices) avant `npx expo start`.

| Test | Attendu |
|---|---|
| Accueil du site | Fond charbon, titre en serif champagne, résultats sur une bande rouge sous un filet d'or, boutons rouges |
| Mes réservations, demande refusée | Statut « Refusée » en gris, pas en rouge |
| Espace agence, tableau de bord | Carte « Demandes à traiter » en rouge profond, chiffres en serif, filet d'or sous le titre |
| Espace agence, planning | Aujourd'hui en or, réservations confirmées en champagne, demandes en pointillés or |
| Contrat, « Imprimer » | Feuille blanche, titre en serif, filet d'or sous l'en-tête |
| Appli, onglet Voitures | En-tête charbon, filet d'or, liste sur fond rouge ; tous les onglets sur fond charbon |
| Confirmer une réservation qui couvre aujourd'hui, puis ouvrir l'accueil sans dates | La voiture n'est plus listée (site, page de l'agence, appli) |
| Même voiture, recherche avec des dates après son retour | Elle est listée |
| Faire l'état des lieux de départ d'une location finie hier, sans retour | La voiture est masquée, avec ou sans dates |
| Faire l'état des lieux de retour, ou « Marquer comme rendue » | La voiture revient dans le catalogue |

## Équipe, rôles et journal (Sprint 19)
Avant : `bash database/migrate.sh` (« Applying 008_sprint19_equipe_roles_journal »). En local, les emails se lisent sur `dev-emails.php`.
Les mêmes règles sont vérifiées automatiquement par `bash tests/run.sh` (base séparée `fleetconnect_test`).

| Test | Attendu |
|---|---|
| Ancien compte d'agence | Il se connecte comme avant et voit « Équipe » et « Journal » |
| Équipe : inviter une réception | « Invitation envoyée », lien dans `dev-emails.php` |
| Ouvrir le lien, choisir un mot de passe, se connecter | Espace agence sans Statistiques, Abonnement, Équipe, Journal ni page publique |
| Réception ouvre `/admin/equipe.php` à la main | « Accès réservé au gérant » (403) |
| Réception : tableau de bord et flotte | Pas de chiffre d'affaires ; pas de boutons Modifier ou Retirer |
| Offre Starter avec 2 comptes | Le formulaire d'invitation est remplacé par un message |
| Désactiver la réception, puis cliquer dans sa fenêtre | Retour à la connexion ; reconnexion refusée |
| Désactiver le seul gérant | Refusé, avec un message |
| Changer un prix, puis ouvrir Journal | Ancien et nouveau prix, avec le nom du gérant |
| Super admin : se connecter | Espace « Plateforme », liste des agences |
| « Voir comme cette agence », puis essayer une action | Bandeau « lecture seule », rien n'est modifié ; début et fin dans le journal de l'agence |
| Ajouter une agence | Le gérant reçoit une invitation, plus de mot de passe provisoire |

## Retards, suppression de compte, sessions (26/12/2026)
Les règles du site et de l'API sont vérifiées par `bash tests/run.sh`. À faire à la main :

| Test | Attendu |
|---|---|
| Planning avec une voiture partie dont la date de retour est passée | Barre rayée « En retard » après la date prévue |
| Appli, sur un vrai téléphone : choisir une voiture sans être connecté, « Réserver », se connecter | L'écran de confirmation s'ouvre directement, sans revoir la connexion |
| Appli connectée : couper internet, fermer et rouvrir l'appli, remettre internet | Le compte revient seul en quelques secondes |

## Comptoir et dates bloquées (Sprint 20)
Avant : `bash database/migrate.sh` (« Applying 009_sprint20_comptoir_blocages »). Les règles sont vérifiées par `bash tests/run.sh`.

| Test | Attendu |
|---|---|
| Planning : cliquer sur une case libre | « Nouvelle location » avec la voiture et la date déjà remplies |
| Changer le retour | Le prix calculé change tout de suite |
| Enregistrer avec un nom et un téléphone | Dossier ouvert, statut « Confirmée », étiquette « Comptoir » |
| Compléter le conducteur, ouvrir le contrat | Nom et téléphone du client sur le contrat |
| Compte réception | Pas de champ pour changer le prix |
| Bloquer 3 jours pour entretien | Barre grise rayée ; la voiture disparaît du site et de l'appli à ces dates |
| Cliquer sur la barre, « Retirer le blocage » | La voiture revient sur le site |
| Statistiques, export Excel | Colonne « Origine » |

## Sprint technique
Les emails SMTP sont vérifiés par `bash tests/run.sh` avec un faux serveur. À faire à la main :

| Test | Attendu |
|---|---|
| Outils de développement → Réseau, ouvrir le catalogue et l'espace agence | Aucun appel à `jsdelivr.net`, `googleapis.com` ou `gstatic.com` |
| Site ouvert sur le PC sans internet | Le design et les polices s'affichent normalement |
| En ligne : « Mot de passe oublié » vers une adresse Gmail | L'email arrive, pas dans les spams |

## Stabilisation (Sprint 21)
Avant : `bash database/migrate.sh` (« Applying 010_sprint21_dates_reelles »). Les règles sont vérifiées par `bash tests/run.sh`. À regarder à la main :

| Test | Attendu |
|---|---|
| Mettre en maintenance une voiture réservée | Message avec le nombre de réservations touchées, puis « Conflits à régler » sur le tableau de bord |
| Ouvrir le dossier en conflit, choisir une autre voiture | Le dossier change de voiture, le prix reste, le client est prévenu |
| Dossier d'une réservation qui part demain | Pas de formulaire de départ ; « Avancer le départ à aujourd'hui » montre le nouveau prix |
| Statistiques → « Exporter l'occupation » | Le total du fichier est celui de la page |
| Planning et tableau de bord sur téléphone | La page ne glisse pas sur le côté ; seul le tableau défile |
| Appli sur un vrai téléphone : A se déconnecte, B se connecte tout de suite | Aucune réservation ni alerte de A |
| Appli : mode avion, déconnexion, puis réseau | Déconnecté tout de suite ; plus de notification de ce compte |

## Sprint 22 et suivants
À compléter au fur et à mesure.
