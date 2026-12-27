# FleetConnect mobile (client)

Application React Native (Expo SDK 58, Expo Router, TypeScript) pour les clients : chercher une voiture libre à ses dates, voir le prix total, contacter l'agence. Elle utilise l'API `api/v1` du site (voir `../docs/09-api.md`).

## Lancer l'application sur ton téléphone (Expo Go)

1. Installe **Node.js LTS** sur le PC et **Expo Go** sur le téléphone (Play Store / App Store).
2. Le téléphone et le PC doivent être sur le **même Wi-Fi**.
3. WampServer doit accepter les connexions du réseau local (par défaut il n'accepte que le PC lui-même) :
   - clic gauche sur l'icône Wamp → Apache → `httpd-vhosts.conf` ;
   - dans le bloc `<VirtualHost *:80>` de `localhost`, remplace `Require local` par `Require all granted` ;
   - redémarre Wamp, et autorise Apache dans le pare-feu Windows si Windows le demande.
4. Dans Git Bash :
   ```bash
   cd mobile
   npm install
   npx expo start
   ```
5. Scanne le QR code avec l'appareil photo (iPhone) ou avec Expo Go (Android).

L'application trouve l'API toute seule : elle prend l'adresse IP du PC qui lance `npx expo start` et appelle `http://<IP>/fleetconnect/api/v1`.
Pour une autre adresse (site en ligne), copie `.env.example` en `.env` et remplis `EXPO_PUBLIC_API_URL`.

Les photos des voitures sont envoyées par le serveur avec l'adresse de `site_url`. En local, l'application remplace `http://localhost` par l'adresse du PC.

## Commandes

| Commande | Rôle |
|---|---|
| `npx expo start` | Serveur de développement (QR code pour Expo Go) |
| `npm run typecheck` | Vérifie les types TypeScript |
| `npm run lint` | Vérifie le code avec ESLint (règles d'Expo) |
| `npm test` | Tests de la session et de la configuration des builds |
| `npm run verifier -- production` | Vérifie l'adresse de l'API d'un profil |
| `npm run web` | Version navigateur (utile pour tester vite) |
| `npx expo install <paquet>` | Ajoute un paquet compatible avec le SDK |

## Organisation

```
src/
  app/                 écrans (Expo Router : un fichier = un écran)
    _layout.tsx        polices Playfair Display et Manrope, barre de navigation, écran de démarrage
    (onglets)/         les 4 onglets : index (catalogue), reservations, notifications, compte
    connexion.tsx, inscription.tsx, mot-de-passe-oublie.tsx
    reserver/[id].tsx  confirmation avant d'envoyer la demande
    reservation/[id].tsx  détail d'une réservation, annulation
    vehicule/[id].tsx  fiche : prix total, disponibilité, appeler / WhatsApp, réserver
    agence/[slug].tsx  page d'une agence et ses voitures
  components/          carte voiture, calendrier de dates, boutons et états (chargement, erreur, vide)
  lib/                 client de l'API, session (`session-store.ts` : la logique, testée sans téléphone ; `session.tsx` : le lien avec React), formats (MAD, dates), couleurs, liens, navigation
```

## Ce que fait l'application (Sprint 16)

- **4 onglets** : Voitures, Réservations, Alertes (pastille du nombre de non lues), Compte.
- **Connexion / inscription / mot de passe oublié** : le même compte que sur le site. Le jeton de connexion est gardé dans le stockage sécurisé du téléphone (`expo-secure-store` : Keychain sur iPhone, Keystore sur Android), jamais le mot de passe. Si le jeton est refusé (mot de passe changé ailleurs, appareil déconnecté depuis le compte), l'application revient proprement à l'écran de connexion.
- **Réserver** : écran de confirmation (dates, prix, caution, ce qui se passe ensuite), puis la demande part à l'agence ; le prix est toujours celui du serveur.
- **Réservations** : à venir / passées, statut en couleur, détail, motif de refus de l'agence, appeler ou WhatsApp, annulation avec confirmation.
- **Alertes** : réponses des agences ; les nouvelles sont mises en avant, puis marquées comme lues ; toucher une alerte ouvre la réservation.
- **Compte** : nom et téléphone, mot de passe (les autres appareils sont déconnectés), appareils connectés, déconnexion, suppression du compte (exigée par l'App Store).

## Notifications push (Sprint 17)

- L'application demande l'autorisation juste après la **première demande de réservation**, pas au lancement.
- Quand l'agence répond, le téléphone reçoit une notification ; la toucher ouvre la réservation. Application ouverte : bannière, et la pastille « Alertes » se met à jour.
- Se déconnecter, changer de mot de passe ou supprimer son compte arrête les notifications sur le téléphone.
- **Expo Go ne reçoit pas les notifications push** (retiré par Expo depuis le SDK 53) : dans Expo Go tout le reste marche, les alertes arrivent dans l'onglet et par email. Pour tester les notifications : development build (`eas build --profile development`), voir `../docs/10-publication.md`.
- Il faut avoir lancé `eas init` (identifiant du projet Expo dans `app.json`) et configuré les identifiants Google / Apple.

## Builds (EAS)

| Profil | Pour quoi | Commande |
|---|---|---|
| `development` | Tester sur ton téléphone avec les notifications, branché sur ton PC | `eas build --profile development --platform android` |
| `preview` | APK à envoyer à des testeurs, branché sur le site en ligne | `eas build --profile preview --platform android` |
| `production` | Envoi aux stores | `eas build --profile production --platform all` puis `eas submit` |

L'adresse de l'API de `preview` et `production` est une variable EAS (`eas env:create`), vérifiée avant chaque build : rien à écrire dans `eas.json`.

Le guide complet (comptes, Firebase, fiches des stores, questionnaires de confidentialité, revue Apple) : `../docs/10-publication.md`.
