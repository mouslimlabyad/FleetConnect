# 6. Journal des décisions

| # | Décision | Raison | Statut |
|---|---|---|---|
| 1 | Premier produit de FluxCore Labs : plateforme de location de voitures, abonnement pour les agences | Projet personnel du fondateur, marché en croissance | Confirmé |
| 2 | Stack : PHP 8 natif, MySQL (WampServer, port 3309), PDO, Bootstrap 5, Git/GitHub | Choix initial du projet, maîtrisé | Confirmé |
| 3 | On vend d'abord un outil aux agences (SaaS), puis on ouvre la recherche aux clients | Évite le problème de l'œuf et de la poule d'un marketplace | Recommandé, à valider avec les agences |
| 4 | Base multi-agences dès la version 1 | Ajouter plus tard serait coûteux | Appliqué |
| 5 | `date_fin` inclusive | Évite les ambiguïtés de calcul | Appliqué |
| 6 | La disponibilité est calculée, pas stockée | Pas de statut « loué » à mettre à jour à la main | Appliqué |
| 7 | Les comptes admin ne se créent que par script | Pas d'inscription admin publique | Appliqué |
| 8 | Interface en français d'abord, arabe et anglais plus tard | Marché cible | Hypothèse à confirmer |
| 9 | Design public clair, back-office dark glassmorphism, styles centralisés pour pouvoir changer le design facilement | Demande du fondateur | Confirmé |
| 10 | Prix des abonnements (199 / 399 / 799 MAD) | Valeurs provisoires | À fixer après entretiens avec des agences |
| 11 | Dépôt GitHub privé | Protéger le code et l'idée | Recommandé |
| 12 | Nom « FleetConnect » : plusieurs produits portent déjà ce nom | Risque de confusion, de référencement et de marque | À vérifier (domaine, OMPIC) avant le lancement |
| 13 | Le client paie et dépose la caution à l'agence, au retrait de la voiture (pas de paiement en ligne dans la v1) | Pratique actuelle des agences ; le paiement en ligne (CMI) demande un contrat bancaire | Appliqué, à revoir |
| 14 | Une réservation commence « en attente » et l'agence la confirme | L'agence garde la main sur sa flotte (Sprint 4) | Appliqué |
| 15 | 3 demandes en attente maximum par client | Éviter qu'un client bloque plusieurs voitures | Appliqué |
| 16 | Design public « la route » : asphalte, marquage jaune, police Archivo | Se distinguer des sites de location bleus et blancs, inspiré de la barre centrale d'Higgsfield | Remplacé au Sprint 18 (décision 59) |
| 17 | Retirer une voiture = l'archiver, jamais la supprimer | Garder l'historique des réservations et du chiffre d'affaires | Appliqué |
| 18 | Le nombre de voitures est limité par l'offre (plans.max_vehicules) | Base du modèle par abonnement | Appliqué, prix à valider |
| 19 | Back-office sombre « verre », jaune = action, cyan = données | Plan de design initial du projet | Appliqué |
| 20 | Contrat en HTML imprimable, PDF via le navigateur | Aucune bibliothèque à installer sur le serveur ; rendu identique | Appliqué |
| 21 | Les conditions générales du contrat sont un modèle | Elles doivent être relues par un juriste avant toute utilisation réelle | À faire avant le pilote |
| 22 | On stocke les numéros de CIN et de permis, pas les scans | Moins de données sensibles (loi 09-08) | Appliqué |
| 23 | Enregistrer l'état de retour termine la location | Une seule action pour l'agence au retour des clés | Appliqué |
| 24 | Sprint 6 limité à la sécurité de connexion et aux abonnements ; contrat PDF serveur et notifications reportés au Sprint 7 | Choix du fondateur ; le PDF par le navigateur (décision 20) suffit en attendant | Appliqué |
| 25 | L'état d'un abonnement est calculé à partir des dates, jamais réécrit par un visiteur | Pas de tâche planifiée à maintenir ; une agence expirée disparaît du site le jour même | Appliqué |
| 26 | Agence sans abonnement en cours : lecture seule (toute requête POST du back-office refusée), voitures masquées | Garder l'accès aux données et au contrat, sans laisser vendre sans payer | Appliqué |
| 27 | Limite de connexion par (email, IP) et par IP, pas par email seul | Un blocage par email seul permettrait de bloquer le compte de quelqu'un d'autre | Appliqué |
| 28 | Paiement des abonnements hors plateforme, saisi par le super admin avec une note | Pas de contrat bancaire pour le moment (voir 13) | Appliqué, à revoir |
| 29 | Notifications dans l'application + liens WhatsApp préremplis, pas d'API WhatsApp payante | WhatsApp est le canal réel des clients ; emails ajoutés au Sprint 10 (décision 37) | Remplacé en partie par 37 |
| 30 | Ouvrir les notifications ne les marque pas comme lues (bouton en POST) | Une requête GET ne modifie jamais de données | Appliqué |
| 31 | Les réglages propres à chaque serveur vont dans `config/config.local.php` (hors Git) | Le même code tourne en local et en production sans modification | Appliqué |
| 32 | Pas de données de démo dans `schema.sql` | Une installation de production ne doit pas contenir de fausse agence | Appliqué |
| 33 | Le super admin crée l'agence et le compte du gérant ; pas d'inscription publique d'agence pour l'instant | Pilote accompagné, contrôle de qui entre sur la plateforme | Appliqué |
| 34 | Le planning n'affiche que les réservations à traiter, confirmées ou terminées | Une demande refusée ou annulée n'occupe pas la voiture | Appliqué |
| 35 | L'email de connexion ne se change pas depuis « Mon compte » | Il sert d'identifiant ; un changement sans vérification par email permettrait de prendre un compte. À revoir quand l'envoi d'emails existera | Appliqué |
| 36 | Dates en jj/mm/aaaa partout, par un script qui garde le vrai champ date caché | Un navigateur en anglais affichait mm/jj/aaaa : un super admin a enregistré le 11 janvier au lieu du 1er novembre. Le PHP ne change pas | Appliqué |
| 37 | Emails en texte simple, envoyés par `mail()` de l'hébergeur ; en local écrits dans des fichiers | Aucune bibliothèque à installer, fonctionne sur un hébergement mutualisé ; un SMTP (PHPMailer) pourra remplacer `mail()` si les emails arrivent en spam | Appliqué |
| 38 | Les liens des emails viennent de `site_url` et jamais de l'en-tête Host | Sinon un attaquant peut faire partir un lien de réinitialisation vers son propre site | Appliqué |
| 39 | « Mot de passe oublié » répond pareil que le compte existe ou non | Ne pas révéler qui est inscrit | Appliqué |
| 40 | Statistiques : on compte les réservations confirmées ou terminées, au mois de leur départ ; les jours loués sont coupés aux limites de la période | Un chiffre d'affaires que l'agence retrouve dans ses contrats ; une location à cheval sur deux mois compte ses jours dans chacun | Appliqué |
| 41 | Statistiques réservées aux offres Pro et Business | C'est ce que disent les descriptions des offres ; donne une raison de passer à Pro | Appliqué |
| 42 | Export en CSV (`;`, UTF-8 avec BOM) plutôt qu'en .xlsx | S'ouvre directement dans Excel en français sans bibliothèque ; une cellule qui commence par = + - @ est préfixée d'une apostrophe | Appliqué |
| 43 | Application client en trois temps : PWA, puis API JSON, puis application React Native (Expo) | La PWA donne une app tout de suite sans rien réécrire ; l'API servira l'app native et plus tard le paiement ; React Native est connu du fondateur | Appliqué (PWA) |
| 44 | Le service worker ne met jamais une page en cache, seulement design, polices et photos | Les pages contiennent des données personnelles et des disponibilités qui doivent être exactes ; sur un téléphone partagé rien ne reste | Appliqué |
| 45 | L'espace agence reste web, pas dans l'application client | Les gérants travaillent surtout sur ordinateur ; une app gérant pourra venir plus tard | Appliqué |
| 46 | API REST JSON en PHP natif dans `api/v1`, réutilisant les fonctions du site | Une seule source de règles (prix, disponibilité, limites) pour le site et l'application ; versionnée pour ne jamais casser une app déjà installée | Appliqué |
| 47 | Authentification de l'API par jeton opaque par appareil, haché en base, plutôt que JWT | Révocable tout de suite (déconnexion, mot de passe changé) ; rien de secret à gérer côté serveur | Appliqué |
| 48 | L'API ne sert que les comptes clients | Les gérants travaillent dans l'espace agence web (décision 45) ; surface d'attaque réduite | Appliqué |
| 49 | Supprimer un compte rend les réservations anonymes au lieu de les effacer | L'App Store l'exige et la loi 09-08 le prévoit ; les agences doivent garder leurs contrats et leur comptabilité | Appliqué |
| 50 | Refuser la suppression tant qu'une demande est en attente ou une location confirmée pas terminée | Une agence ne doit pas perdre le contact d'un client qui a ses clés ou qu'elle attend | Appliqué |
| 51 | Application dans `mobile/` du même dépôt, Expo + Expo Router + TypeScript | Un seul dépôt pour le portfolio ; Expo Go permet de tester sur un vrai téléphone sans Mac ni Android Studio | Appliqué |
| 52 | Calendrier de dates écrit pour l'application plutôt que le sélecteur natif | Même comportement sur Android, iPhone et web, sélection d'une période en deux touches, limites du serveur (passé, 90 jours) visibles | Appliqué |
| 53 | Au Sprint 15, « Réserver » ouvre la page du site | Le client peut déjà réserver ; la réservation dans l'application arrive au Sprint 16 avec la connexion | Remplacé au Sprint 16 |
| 54 | Jeton gardé dans `expo-secure-store` (Keychain / Keystore), jamais le mot de passe | Une autre application ou une sauvegarde du téléphone ne peut pas le lire ; le serveur peut le révoquer à tout moment | Appliqué |
| 55 | Notifications push reportées au Sprint 17 | Elles exigent un compte Expo (EAS), un identifiant de projet et les certificats Apple / Google, préparés avec la publication ; d'ici là, alertes dans l'application et par email | Fait au Sprint 17 |
| 56 | Notifications push par le service Expo, envoyées par le serveur PHP avec cURL | Gratuit, un seul appel pour Android et iPhone, pas de SDK Firebase dans le PHP | Appliqué |
| 57 | Autorisation des notifications demandée après la première demande de réservation | C'est le moment où le client comprend pourquoi ; un refus au premier lancement est presque définitif sur iPhone | Appliqué |
| 58 | Un téléphone de notifications est lié à sa connexion (api_jetons) | Déconnexion, mot de passe changé ou compte supprimé coupent les notifications sans rien à nettoyer | Appliqué |
| 59 | Palette charbon, rouge et or à la place de l'asphalte et du jaune | Plus haut de gamme et distinctif, validé sur une maquette ; le rouge est réservé aux actions pour ne jamais être lu comme une erreur | Appliqué |
| 60 | Sans dates, le catalogue montre les voitures disponibles aujourd'hui | Un client qui ne donne pas de dates veut une voiture maintenant ; une voiture déjà sur la route ne doit pas apparaître | Appliqué |
| 61 | Une voiture partie (état des lieux de départ) et pas rentrée est considérée comme sortie jusqu'au retour, même en retard | Sa date de retour réelle est inconnue ; « Marquer comme rendue » ou l'état des lieux de retour la remettent en ligne | Appliqué |
