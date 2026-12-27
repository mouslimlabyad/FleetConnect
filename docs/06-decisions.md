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
| 37 | Emails en texte simple, envoyés par `mail()` de l'hébergeur ; en local écrits dans des fichiers | Aucune bibliothèque à installer, fonctionne sur un hébergement mutualisé ; un SMTP (PHPMailer) pourra remplacer `mail()` si les emails arrivent en spam | Remplacé en ligne par 82 |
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
| 62 | Une table `agence_membres` (gérant ou réception) et une seule liste de droits (`DROITS`, fonction `peut()`) | Un compte par personne ; chaque page nomme le droit dont elle a besoin, et `require_admin_agence()` l'exige sans valeur par défaut | Appliqué |
| 63 | Le rôle est relu dans la base à chaque page, jamais cru depuis la session | Un membre désactivé ou changé de rôle perd ses droits dès son prochain clic, sans gérer une liste de sessions | Appliqué |
| 64 | Comptes par offre : 2 (Starter), 5 (Pro), sans limite (Business) | Même une petite agence évite de partager un mot de passe ; Business garde un avantage. Remplace « plusieurs utilisateurs » réservé à Business | Appliqué |
| 65 | Invitation par email valable 72 heures, le membre choisit son mot de passe ; aussi pour le gérant d'une nouvelle agence | Personne ne connaît le mot de passe d'un autre. Réutilise les liens à usage unique du Sprint 10 | Appliqué |
| 66 | Un membre est désactivé, jamais supprimé ; une invitation jamais acceptée peut être annulée | Le journal et les états des lieux gardent leur auteur ; annuler libère l'email mal saisi | Appliqué |
| 67 | Un email = un compte = une agence | Plus simple et plus sûr ; une personne déjà cliente donne un autre email. À revoir si un gérant a plusieurs agences | Appliqué |
| 68 | « Voir comme cette agence » en lecture seule, noté dans le journal visible par l'agence | Aider sans rien modifier par erreur ; l'agence sait quand on regarde ses données. L'entrée est refusée si elle ne peut pas être notée | Appliqué |
| 69 | Le journal ne contient ni CIN, ni permis, ni nom de client, ni texte libre | Loi 09-08 : la trace dit qui a fait quoi, pas les données des clients. Durée de conservation à fixer avec la déclaration CNDP | Appliqué, durée à fixer |
| 70 | Désactiver un membre reste possible avec un abonnement expiré | C'est une action de sécurité, pas un usage de l'offre | Appliqué |
| 71 | Tests dans le dépôt (`tests/`), sur une copie temporaire et une base `fleetconnect_test`, lancés par GitHub Actions | La base de travail n'est jamais touchée ; chaque pull request est vérifiée | Appliqué |
| 72 | Une voiture en retard bloque toutes les dates jusqu'à son retour, partout (catalogue, fiche, réservation, planning) | Complète la décision 61 : la réservation directe l'ignorait. Sa date de retour est inconnue, on ne promet pas une voiture absente | Appliqué |
| 73 | La suppression du compte efface aussi le nom du conducteur, le CIN et le permis des contrats | C'est la trace anonyme promise au client. L'agence ne retrouve plus le conducteur d'un ancien contrat | Appliqué |
| 74 | La session du site garde une empreinte du mot de passe, comparée à chaque page | Un mot de passe changé ou un compte supprimé ferme tous les navigateurs, sans table de sessions | Appliqué |
| 75 | Un client au comptoir n'a pas de compte : son nom et son téléphone sont sur la réservation, `id_utilisateur` est vide | Créer un faux compte demanderait un email et mélangerait les vrais clients. Durée de conservation à fixer avec la déclaration CNDP | Appliqué, durée à fixer |
| 76 | Une location au comptoir est confirmée tout de suite ; si une demande en ligne occupe les dates, l'agence y répond d'abord | Le client est devant l'agence ; une demande en ligne n'est jamais écrasée sans réponse | Appliqué |
| 77 | Prix calculé par défaut ; seul le gérant peut accorder un autre prix (droit `reservations.prix`), noté dans le journal | Suite de la décision 62 : les prix appartiennent au gérant | Appliqué |
| 78 | Les dates bloquées sont une table à part, pas de fausses réservations ; les deux rôles peuvent bloquer | Un blocage n'a ni client ni prix et ne doit pas entrer dans le chiffre d'affaires. « Maintenance » reste pour un arrêt sans date de fin | Appliqué |
| 79 | Un jour bloqué n'est pas loué mais reste dans les jours possibles | Le taux d'occupation montre aussi le coût des immobilisations | Appliqué |
| 80 | On garde PHP natif, MySQL et Expo ; pas de migration vers un framework | Le code est testé et fonctionne ; une réécriture n'apporte rien aux agences. Laravel à revoir si l'équipe ou le projet grandit | Appliqué |
| 81 | PHP 8.4 minimum, MySQL 8.4, tests sur PHP 8.4 et 8.5 | PHP 8.1 et MySQL 8.0 ne reçoivent plus de correctifs de sécurité | Appliqué |
| 82 | Emails en ligne par SMTP avec PHPMailer, copié dans `includes/lib/` sans Composer ; un serveur en panne n'est attendu que 8 secondes, une seule fois par page | Moins d'emails en spam, rien à installer sur le serveur, et une réservation n'est jamais bloquée par un email | Appliqué, envoi réel à tester chez l'hébergeur |
| 83 | « Mot de passe oublié » répond toujours en 2 secondes au moins quand SMTP est actif | Suite de la décision 39 : sinon la durée dirait si le compte existe | Appliqué |
| 84 | Bootstrap et les polices sont servis par le site, dans `assets/vendor/` | Le design ne dépend plus d'un autre site, et l'adresse IP des visiteurs n'est plus envoyée à Google | Appliqué |
| 85 | Une seule règle de disponibilité, dans `includes/disponibilite.php` | Cinq requêtes différentes donnaient cinq réponses ; toute nouvelle page utilise celle-ci | Appliqué |
| 86 | La confirmation est refusée tant que la voiture est en retard, même pour des dates lointaines | Suite de la décision 72 : on ne confirme pas une voiture absente. La demande reste en attente | Appliqué |
| 87 | Toujours verrouiller la voiture d'abord, la réservation ensuite | Deux actions au même moment passent l'une après l'autre, sans interblocage | Appliqué |
| 88 | Pas de départ avant la date du contrat. « Avancer le départ » change le contrat : prix convenu + jours ajoutés × prix par jour, retour inchangé | Le contrat, le prix et la disponibilité disent la même chose que la réalité ; le prix négocié est gardé | Appliqué |
| 89 | Une réservation touchée par une maintenance, un retrait ou un retard est signalée, jamais annulée automatiquement | L'agence décide : autre voiture, attente ou annulation | Appliqué |
| 90 | Voiture de remplacement choisie par l'agence, même boîte de vitesses et autant de places au moins, prix inchangé, client prévenu | Le client ne paie pas un problème de l'agence ; un autre prix reste possible pour le gérant | Appliqué |
| 91 | Dates réelles à part (`rendue_at`, `date_entree`, `date_sortie`) ; une date inconnue reste vide | Les dates du contrat sont une preuve. On n'invente pas l'historique ; la méthode est dans `11-sprint21-stabilisation.md` | Appliqué |
| 92 | Occupation réelle (jusqu'à aujourd'hui) et occupation prévue (toute la période) séparées ; jours facturés et jours occupés séparés | Un retour anticipé reste facturé mais libère la voiture ; le taux ne peut plus dépasser 100 % | Appliqué |
| 93 | Chiffre d'affaires du tableau de bord = contrats qui partent dans le mois, comme dans les statistiques | Avant, il était réparti par jour : deux pages donnaient deux chiffres | Appliqué |
| 94 | Montants saisis lus en centimes entiers (`lire_centimes()`) : deux décimales au plus, caution de 0,01 à 1 000 000 MAD | Un nombre à virgule flottante accepte 0,001 et l'enregistre comme 0,00 | Appliqué |
| 95 | Caches du service worker nommés `fleetconnect|dossier|version|type` | Tous les projets de `localhost` partagent la même liste ; `fc-v2` et `fc-v20` se confondaient | Appliqué |
| 96 | Appli : chaque requête appartient à une session ; déconnexion immédiate sur le téléphone, jeton révoqué ensuite, avec de nouveaux essais hors ligne | Une réponse en retard ne peut plus montrer ni déconnecter un autre compte | Appliqué |
| 97 | Aucune adresse d'API dans `eas.json` : une variable EAS par profil, vérifiée avant chaque build | Un faux domaine produisait une application installable mais inutilisable | Appliqué |
