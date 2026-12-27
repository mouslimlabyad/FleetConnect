# 8. Mise en ligne (production)

Objectif : publier FleetConnect sur un hébergement avec un nom de domaine et HTTPS, pour les premières agences pilotes.

## 1. Ce qu'il faut chez l'hébergeur

| Élément | Minimum |
|---|---|
| PHP | 8.4 ou plus, extensions `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` (emails), `curl` (notifications) |
| Base de données | MySQL 8.4 (la version testée ; MySQL 8.0 n'est plus maintenu) |
| Serveur web | Apache avec `.htaccess` autorisé (`AllowOverride All`), `mod_rewrite` et `mod_headers` |
| HTTPS | Certificat SSL (souvent gratuit avec Let's Encrypt dans le panneau de l'hébergeur) |
| Envoi de fichiers | `upload_max_filesize` et `post_max_size` d'au moins 20 Mo (8 photos d'état des lieux) |

Un hébergement mutualisé avec cPanel ou Plesk suffit pour le pilote. L'accès SSH est pratique mais pas obligatoire.

## 2. Préparer les fichiers (sur ton PC)

```
git checkout main
git pull
bash database/build_prod_sql.sh
```
Le script crée `dist/fleetconnect_prod.sql` : toutes les tables, les offres d'abonnement et toutes les migrations, **sans données de démo**.

Fichiers à envoyer sur le serveur (dans `public_html/` ou le dossier du domaine) : tout le projet **sauf** `.git/`, `dist/`, `config/db.php`, `uploads/vehicules/`, `uploads/etats/`, `uploads/logos/`.

## 3. Base de données

1. Dans le panneau de l'hébergeur, crée une base et un utilisateur MySQL avec un mot de passe fort. Donne-lui seulement les droits `SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX` (les deux derniers servent aux futures migrations).
2. Si l'hébergeur impose un nom de base (par exemple `user_fleet`), ouvre `dist/fleetconnect_prod.sql` et supprime les lignes `CREATE DATABASE …` et `USE fleetconnect;`.
3. Dans phpMyAdmin, sélectionne la base puis **Importer** → `fleetconnect_prod.sql`.

Avec SSH, à la place : `bash database/install.sh --prod` (même résultat).

## 4. Configuration sur le serveur

1. Crée `config/db.php` à partir de `config/db.example.php` avec l'hôte, le port (souvent 3306), le nom de la base, l'utilisateur et le mot de passe.
2. Crée `config/config.local.php` à partir de `config/config.local.example.php` :
   ```php
   return [
       'env'      => 'prod',
       'base_url' => '',
       'site_url' => 'https://ton-domaine.ma',
       'mail'     => [
           'transport' => 'smtp',
           'from'      => 'no-reply@ton-domaine.ma',
           'from_nom'  => 'FleetConnect',
           'smtp'      => [
               'serveur'      => 'mail.ton-domaine.ma',
               'port'         => 587,
               'chiffrement'  => 'tls',
               'utilisateur'  => 'no-reply@ton-domaine.ma',
               'mot_de_passe' => '…',
           ],
       ],
   ];
   ```
   `'prod'` cache les erreurs PHP aux visiteurs ; `''` = site à la racine du domaine.
   `site_url` est **obligatoire** : c'est lui qui construit les liens des emails (mot de passe oublié, notifications). Sans lui, aucun lien n'est envoyé.
   `from` doit être une adresse **de ton domaine** ; crée-la chez l'hébergeur et active SPF/DKIM dans son panneau, sinon les emails finissent en spam.
   `smtp` : le serveur, le port et le mot de passe de cette boîte sont dans la page « Comptes email » de l'hébergeur. Port 587 avec `'tls'`, ou port 465 avec `'ssl'`. Le mot de passe reste dans ce fichier, qui ne va jamais sur GitHub. Si l'hébergeur bloque SMTP, remets `'transport' => 'mail'`.
3. Dans `.htaccess` à la racine :
   - remplace `/fleetconnect/404.php` par `/404.php` sur les deux lignes `ErrorDocument` ;
   - décommente le bloc « force HTTPS » une fois le certificat installé.
4. Vérifie que les dossiers `uploads/` et `storage/` sont accessibles en écriture par PHP (droits 755, ou 775 selon l'hébergeur).

## 5. Premier compte super admin

Avec SSH : `bash database/create_admin.sh`, rôle 1.

Sans SSH : sur ton PC, lance
```
bash database/create_admin.sh --sql
```
Le script affiche une ligne `INSERT INTO utilisateurs …` avec le mot de passe déjà chiffré. Colle-la dans l'onglet **SQL** de phpMyAdmin. Le mot de passe en clair n'apparaît nulle part.

Connecte-toi, puis **Agences → Ajouter une agence** : l'agence est créée avec son essai gratuit, et son gérant reçoit un email d'invitation (valable 72 heures) pour choisir son mot de passe. L'envoi d'emails et `site_url` doivent donc être réglés avant.

## 6. Vérifications après la mise en ligne

| Test | Attendu |
|---|---|
| `https://ton-domaine/` | Catalogue (vide tant qu'aucune agence n'a de voiture) |
| `https://ton-domaine/database/schema.sql`, `/config/db.php`, `/docs/`, `/includes/header.php`, `/.git/config` | Page 404, jamais le contenu |
| Une page qui provoque une erreur | Aucun message PHP visible (mode prod) |
| Cookie de session (outils du navigateur) | Attributs `Secure`, `HttpOnly`, `SameSite=Lax` |
| Ajout d'une voiture avec photo | La photo s'affiche ; un fichier `.php` envoyé dans `uploads/` ne s'exécute pas |
| `bash database/migrate.sh` (SSH) ou page « Base de données à mettre à jour » absente | Base à jour |

Notifications de l'application : ajoute `'push' => ['actif' => true]` dans `config/config.local.php` ; l'extension PHP **cURL** doit être active (c'est le cas chez presque tous les hébergeurs). Publication de l'application : `10-publication.md`.

Confidentialité : remplis `'confidentialite' => ['contact' => '…', 'cndp' => '…']` et vérifie `politique-confidentialite.php`.

Application : le site doit être en **HTTPS**, sinon le téléphone refuse de l'installer. Ouvre le site sur ton téléphone : le bandeau « Installer » doit apparaître.

Emails : fais « Mot de passe oublié » avec ton propre compte ; l'email doit arriver (regarde les spams) et le lien doit commencer par ton domaine. S'il n'arrive pas, cherche « SMTP email not sent » dans le journal d'erreurs PHP de l'hébergeur.

## 7. Mises à jour suivantes

1. Sur ton PC : fusionner dans `main`, créer un tag (`v1.1.0`).
2. Envoyer les fichiers modifiés (jamais `config/db.php`, `config/config.local.php` ni `uploads/`).
3. S'il y a une nouvelle migration : `bash database/migrate.sh` en SSH, ou importer le fichier `database/migrations/NNN_….sql` dans phpMyAdmin puis exécuter `INSERT INTO schema_migrations (version) VALUES ('NNN_…');`. Tant que ce n'est pas fait, le site affiche « Base de données à mettre à jour » au lieu de planter.

Sprint 21 : migration `010`, qui ajoute trois colonnes sans rien supprimer. Le service worker change de version : les visiteurs reçoivent le nouveau design à leur visite suivante.

## 8. Sauvegardes

- Base : export quotidien automatique (la plupart des hébergeurs le proposent) + un export manuel avant chaque mise à jour.
- Fichiers : le dossier `uploads/` (photos des voitures, états des lieux, logos) au moins une fois par semaine.
- Garder les sauvegardes 30 jours. Elles contiennent des données personnelles : stockage privé uniquement.

## 9. Avant les vraies agences

- Faire relire les conditions du contrat par un juriste (décision 21).
- Déclaration à la CNDP pour les données personnelles (loi 09-08).
- Vérifier le nom et le domaine (décision 12).
