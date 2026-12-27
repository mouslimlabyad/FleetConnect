# Publier l'application (notifications push, Play Store, App Store)

Ce guide part du dossier `mobile/` à jour (Sprint 17). Les commandes se lancent dans Git Bash, dans `mobile/`.
Les builds se font sur les serveurs d'Expo (EAS) : pas besoin de Mac ni d'Android Studio.

## 0. Avant tout : le site en ligne

L'application appelle l'API du site. Avant de publier :
1. Le site est en ligne en **HTTPS** (guide `08-deploiement.md`), migrations à jour (`bash database/migrate.sh`, jusqu'à la dernière).
2. Dans `config/config.local.php` du serveur :
   ```php
   'site_url' => 'https://ton-domaine.ma',
   'push'     => ['actif' => true, 'jeton_acces' => ''],
   'confidentialite' => ['contact' => 'contact@ton-domaine.ma', 'cndp' => 'numéro de déclaration CNDP'],
   ```
3. `https://ton-domaine.ma/politique-confidentialite.php` s'ouvre et affiche ton contact : les deux stores exigent cette adresse.
4. Après l'étape 1, donne l'adresse de ton API à chaque profil (rien à écrire dans `eas.json`) :
   ```bash
   eas env:create --environment preview --name EXPO_PUBLIC_API_URL --value https://ton-domaine.ma/api/v1 --visibility plaintext
   eas env:create --environment production --name EXPO_PUBLIC_API_URL --value https://ton-domaine.ma/api/v1 --visibility plaintext
   ```
   `preview` peut viser un site de test. Avant chaque build, `scripts/verifier-config.mjs` arrête tout si l'adresse manque, n'est pas en HTTPS, est locale ou ne finit pas par `/api/v1`. `development` n'a besoin d'aucune adresse : l'appli prend celle du PC.

## 1. Compte Expo et projet EAS (gratuit)

```bash
npm install -g eas-cli
eas login                 # compte créé sur expo.dev
eas init                  # crée le projet et écrit son identifiant dans app.json (extra.eas.projectId)
```
Sans `projectId`, l'application fonctionne mais ne demande pas les notifications.

## 2. Notifications push

Les notifications passent par le service push d'Expo (gratuit), qui transmet à Google (Android) et Apple (iPhone).
Depuis le SDK 53, **Expo Go ne reçoit plus les notifications push** : on teste avec une *development build* (étape 3).

- **Android** : crée un projet Firebase (console.firebase.google.com), ajoute une application Android avec le nom de paquet `ma.fluxcorelabs.fleetconnect`, puis suis le guide Expo « Add Android FCM V1 credentials » : la clé de compte de service se téléverse avec `eas credentials` (Android → Google Service Account → FCM V1). Le fichier `google-services.json` n'est pas nécessaire pour les notifications Expo.
- **iPhone** : il faut le compte Apple Developer (99 $ par an). Au premier `eas build -p ios`, EAS propose de créer la clé de notifications push : réponds oui.
- Facultatif : sur expo.dev → projet → Credentials, active « Enhanced security for push notifications », crée un jeton d'accès et mets-le dans `'push' => ['jeton_acces' => '…']`.

Quand l'application demande l'autorisation : juste après la **première demande de réservation** (« être prévenu quand l'agence répond »), pas au premier lancement. Les refus sont respectés ; les alertes restent dans l'application et par email.

## 3. Tester sur ton téléphone avec les notifications

```bash
eas build --profile development --platform android     # environ 15 minutes, donne un lien vers l'APK
```
Installe l'APK sur ton téléphone Android, lance `npx expo start` sur le PC (même Wi-Fi), ouvre l'application installée : elle se connecte au PC comme Expo Go, mais avec les notifications.

Test complet : réserve depuis l'application, accepte les notifications, ferme l'application, confirme la demande dans l'espace agence du site → la notification arrive ; la toucher ouvre la réservation.

Pour faire tester à d'autres (amis, agences) sans les stores :
```bash
eas build --profile preview --platform android          # APK branché sur le site en ligne
```

## 4. Comptes développeur

| Store | Coût | Délai |
|---|---|---|
| Google Play Console | 25 $ une seule fois | vérification d'identité, quelques jours ; un compte personnel récent doit d'abord faire un test fermé avec des testeurs pendant 14 jours avant la production (vérifier les règles en vigueur au moment de publier) |
| Apple Developer Program | 99 $ par an | 1 à 2 jours |

Un compte « organisation » au nom de FluxCore Labs demande un numéro D-U-N-S (gratuit, quelques jours) ; sinon publie avec ton compte personnel.

## 5. Builds de production et envoi

```bash
eas build --profile production --platform android      # fichier .aab pour Google Play
eas build --profile production --platform ios          # fichier .ipa pour l'App Store
eas submit -p android --latest
eas submit -p ios --latest
```
Le numéro de build augmente tout seul (`autoIncrement`). Pour une nouvelle version visible, change `version` dans `app.json` (1.0.0 → 1.1.0).

## 6. Fiches des stores (textes prêts)

**Nom** : FleetConnect, location de voitures
**Sous-titre (iOS, 30 caractères)** : Voitures libres à vos dates
**Description courte (Android, 80 caractères)** : Trouvez une voiture libre à vos dates auprès d'agences vérifiées au Maroc.

**Description** :
> FleetConnect réunit les agences de location de voitures du Maroc dans une seule application.
>
> Choisissez votre ville et vos dates : seules les voitures vraiment libres s'affichent, avec le prix total. Envoyez votre demande en deux gestes, l'agence vous répond, vous êtes prévenu.
>
> • Voitures libres à vos dates, prix total affiché, caution indiquée
> • Agences vérifiées : Casablanca, Marrakech et d'autres villes à venir
> • Demande envoyée directement à l'agence, réponse dans l'application
> • Suivi de vos réservations, annulation gratuite avant le départ
> • Appel ou WhatsApp à l'agence en un geste
> • Paiement à l'agence, au départ : rien n'est payé dans l'application
>
> Le même compte marche sur le site FleetConnect.

**Catégorie** : Voyages (Travel & Local sur Google Play)
**Mots-clés (iOS)** : location,voiture,maroc,casablanca,marrakech,agence,louer,auto
**Contact / site** : ton email de contact, `https://ton-domaine.ma`
**Politique de confidentialité** : `https://ton-domaine.ma/politique-confidentialite.php`
**Suppression de compte (Google Play)** : `https://ton-domaine.ma/politique-confidentialite.php#suppression`

**Captures d'écran** (téléphone, 3 à 5) : catalogue avec dates, fiche voiture « Libre à ces dates », confirmation de la demande, « Mes réservations », alertes.
Fais-les sur ton téléphone avec la build `preview` branchée sur le site en ligne et de vraies voitures (photos réelles des agences).

## 7. Questionnaires de confidentialité

Réponses conformes à ce que fait le code (à revoir si l'application change) :

| Donnée | Collectée | Pourquoi | Partagée |
|---|---|---|---|
| Nom, email, téléphone | Oui, liée au compte | Compte, réservation | Avec l'agence choisie (fonctionnement du service) |
| Réservations | Oui, liée au compte | Fonctionnement | Avec l'agence concernée |
| Identifiant de notifications | Oui, si accepté | Alertes de réservation | Non (transmis à Google / Apple pour l'acheminement) |
| Localisation, contacts, photos, données de santé, paiement | Non | | |
| Publicité, suivi, analytics | Non | | |

- Chiffrement en transit : oui (HTTPS). Suppression de compte : oui, dans l'application et sur le site.
- Google Play, « Sécurité des données » : données chiffrées en transit, l'utilisateur peut demander la suppression.
- App Store, « Confidentialité de l'app » : données liées à l'identité (coordonnées, contenu utilisateur), aucune donnée utilisée pour le suivi.
- Chiffrement (App Store) : `ITSAppUsesNonExemptEncryption` est déjà à `false` dans `app.json` (seulement HTTPS standard).

## 8. Revue Apple : compte de démonstration

Apple teste l'application avant de la publier. Dans App Store Connect → « Informations pour la revue » :
- crée un compte client de démonstration sur le site (`demo.apple@ton-domaine.ma`) et donne son mot de passe ;
- explique : « Choisir des dates, toucher une voiture, Réserver. Une agence de démonstration (Atlas Auto Location) répond aux demandes. »
- garde au moins une agence active avec des voitures et des photos ce jour-là.

Motifs de refus fréquents à éviter : lien de confidentialité cassé, application vide (aucune voiture), suppression de compte introuvable, captures qui ne montrent pas l'application réelle.

## 9. Après la publication

- Chaque nouvelle version : tests manuels (`tests-manuels.md`), `version` dans `app.json`, `eas build`, `eas submit`, notes de version en français.
- L'API est versionnée (`/api/v1`) : ne jamais casser une route utilisée par une version déjà installée ; ajouter plutôt de nouveaux champs ou une `/api/v2`.
