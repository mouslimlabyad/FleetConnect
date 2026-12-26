# 3. Sécurité : checklist

À relire pour **chaque nouvelle page ou fonctionnalité**. Une page n'est pas terminée tant que toutes les cases applicables ne sont pas cochées.

## Pour chaque page
- [ ] Requêtes SQL uniquement avec `prepare()` / `execute()`
- [ ] Toute sortie HTML passée par `e()`
- [ ] Formulaires POST : `csrf_field()` + `csrf_verify()`
- [ ] Aucune modification de données par une requête GET
- [ ] Page protégée : `require_login()` ou `require_role()` en haut du fichier
- [ ] Back-office : filtre `id_agence` de la **session** sur chaque requête
- [ ] Modification ou suppression : propriété de la ligne vérifiée (appartient à mon agence ou à moi)
- [ ] Entrées validées côté serveur (type, longueur, format, valeurs autorisées)
- [ ] Erreurs techniques dans `error_log()`, message générique pour l'utilisateur

## Authentification et sessions (Sprint 1, fait)
- [x] Mots de passe : `password_hash()` / `password_verify()`, 8 à 72 caractères
- [x] `session_regenerate_id(true)` à la connexion
- [x] Cookies de session HttpOnly + SameSite
- [x] Même message d'erreur si l'email est inconnu ou si le mot de passe est faux
- [x] Déconnexion par POST + CSRF
- [x] Comptes admin jamais créés par un formulaire public : super admin par script (`create_admin.sh`), membres d'agence par invitation (Sprint 19)
- [x] Limitation des tentatives de connexion (Sprint 6) : 5 échecs par email et IP, 20 par IP, fenêtre de 15 minutes, réponse 429
- [ ] Mot de passe oublié (plus tard)

## Réservations (Sprint 3, fait)
- [x] Création dans une transaction avec verrou de ligne sur le véhicule
- [x] Prix recalculé côté serveur
- [x] Annulation limitée au propriétaire, avant le départ, vérifiée dans la requête SQL
- [x] Formulaires de réservation et d'annulation en POST + CSRF

## Espace agence (Sprint 4, fait)
- [x] Agence lue dans la session, jamais dans l'URL ; chaque UPDATE vérifie `id_agence`
- [x] Changements de statut limités aux transitions autorisées, vérifiées dans la requête SQL
- [x] Retrait d'une voiture = archivage (pas de suppression d'historique)

## Fichiers envoyés (photos de véhicules, Sprint 4, fait)
- [x] Types autorisés : JPG, PNG, WEBP uniquement
- [x] Type MIME vérifié côté serveur (`finfo` + `getimagesize`), pas seulement l'extension
- [x] Taille maximale (2 Mo)
- [x] Fichier **renommé** avec un nom aléatoire, jamais le nom d'origine
- [x] Dossier `uploads/` sans exécution de PHP (fichier `.htaccess`)

## Base de données
- [ ] L'application utilise un utilisateur dédié (`fleet_app`), **pas `root`**, avec seulement `SELECT, INSERT, UPDATE, DELETE`
- [ ] Sauvegarde automatique de la base avant chaque mise en production

## Production
- [ ] `APP_ENV = 'prod'` (erreurs masquées)
- [ ] HTTPS partout, cookie de session avec l'option `secure`
- [ ] `config/db.php` hors du dépôt Git, mots de passe uniques et forts
- [ ] Dépôt GitHub privé

## Contrat et état des lieux (Sprint 5, fait)
- [x] Dossier, contrat et actions filtrés par l'agence de la session
- [x] Transitions de caution vérifiées dans la requête SQL
- [x] Photos d'état des lieux : mêmes contrôles que les photos de véhicules ; tout est annulé si une photo est refusée

## Données personnelles
On ne collecte que le nécessaire (nom, email, téléphone ; n° de CIN/passeport et de permis du conducteur, saisis par l'agence pour le contrat). Pas de copie scannée des pièces d'identité. Conformité à la loi 09-08 (CNDP) : à faire valider par un professionnel avant le lancement.

## Équipe, rôles et journal (Sprint 19, fait)
- [x] Chaque page de `admin/` nomme son droit : `require_admin_agence($pdo, 'flotte.modifier')` ; cacher un bouton ne suffit pas
- [x] Rôle et compte actif relus dans la base à chaque page (`verifier_session_staff()`)
- [x] Invitations : jeton de 32 octets haché en base, 72 heures, une seule fois, distinct des liens de réinitialisation ; 20 par heure et par agence
- [x] Dernier gérant et nombre de comptes vérifiés avec un verrou sur l'agence
- [x] Super admin : consultation d'une agence en lecture seule, notée dans le journal
- [x] Aucune donnée de client dans le journal
