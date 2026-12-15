# API JSON v1 (application mobile client)

L'API sert l'application mobile FleetConnect (React Native, Sprints 15-16). Elle réutilise exactement les règles du site : mêmes filtres, mêmes contrôles de disponibilité, mêmes limites de connexion.

- **Adresse** : `https://ton-domaine.ma/api/v1/…` (en local : `http://localhost/fleetconnect/api/v1/…`). Sans réécriture d'URL, `…/api/v1/index.php/vehicules` marche aussi.
- **Format** : JSON UTF-8. Corps des `POST` / `PATCH` / `DELETE` en `Content-Type: application/json` (sinon `415`).
- **Dates** : `AAAA-MM-JJ` (l'application les affiche en jj/mm/aaaa). `fin` est incluse : du 10 au 12 = 3 jours.
- **Montants** : nombres en MAD (`199.0`).
- **Réservé aux clients** : un compte agence reçoit `403 compte_agence` ; les gérants utilisent l'espace agence web.

## Réponses

Succès :
```json
{ "data": { … }, "meta": { "total": 12, "page": 1, "pages": 2, "par_page": 9 } }
```
Erreur :
```json
{ "erreur": { "code": "validation", "message": "Adresse email invalide.", "champs": { "email": "Adresse email invalide." } } }
```

| HTTP | `code` | Quand |
|---|---|---|
| 400 | `json_invalide` | Corps qui n'est pas un objet JSON |
| 401 | `non_connecte`, `jeton_invalide`, `identifiants` | Pas de jeton, jeton expiré ou révoqué, mauvais mot de passe |
| 403 | `compte_agence` | Compte agence dans l'application |
| 404 | `introuvable` | Adresse, voiture ou agence inexistante ou plus visible |
| 405 | `methode` | Méthode non permise (en-tête `Allow`) |
| 415 | `type_contenu` | Corps qui n'est pas en JSON |
| 422 | `validation`, `dates` | Champ invalide (détail dans `champs`) |
| 429 | `trop_de_tentatives` | Trop d'essais (en-tête `Retry-After`, en secondes) |
| 503 | `maintenance` | Base de données en cours de mise à jour |

## Authentification

À l'inscription ou à la connexion, l'API rend un **jeton** à garder dans le stockage sécurisé du téléphone (`expo-secure-store`), puis à envoyer à chaque appel :
```
Authorization: Bearer fc_3b1f…(64 caractères hexadécimaux)
```
- Un jeton par appareil (`appareil` : « iPhone de Yassine »). Seul son hachage SHA-256 est en base.
- Il expire après **90 jours sans utilisation** ; chaque utilisation le prolonge.
- Changer ou réinitialiser son mot de passe (site ou application) **déconnecte les autres appareils**.
- L'API n'utilise ni cookie ni session : pas de CSRF possible.

## Routes du Sprint 13

### Public (sans jeton)

| Méthode | Adresse | Rôle |
|---|---|---|
| GET | `/` | Nom et version de l'API |
| GET | `/villes` | Villes qui ont au moins une agence visible |
| GET | `/vehicules` | Catalogue, 9 par page |
| GET | `/vehicules/{id}` | Une voiture, avec le contact de l'agence |
| GET | `/agences/{slug}` | Une agence et ses voitures |

Filtres de `/vehicules` (tous facultatifs) : `ville`, `debut`, `fin`, `boite` (`manuelle`, `automatique`), `carburant` (`diesel`, `essence`, `hybride`, `electrique`), `places` (2 à 9), `prix_max`, `tri` (`prix_asc`, `prix_desc`, `recent`…), `page`.
Avec `debut` et `fin` : seulement les voitures libres sur toute la période, chacune avec `periode.prix_total`. Une ville sans agence visible rend une liste vide.

```
GET /api/v1/vehicules?ville=Casablanca&debut=2027-01-10&fin=2027-01-12
```
```json
{
  "data": [{
    "id": 1, "marque": "Dacia", "modele": "Logan", "annee": 2023,
    "carburant": "diesel", "boite": "manuelle", "places": 5,
    "prix_jour": 250.0, "caution": 3000.0,
    "image": "https://ton-domaine.ma/uploads/vehicules/ab12….jpg",
    "agence": { "nom": "Atlas Auto Location", "ville": "Casablanca", "slug": "atlas-auto-location" },
    "periode": { "debut": "2027-01-10", "fin": "2027-01-12", "jours": 3, "prix_total": 750.0 }
  }],
  "meta": { "total": 6, "page": 1, "pages": 1, "par_page": 9, "filtres": { "ville": "Casablanca", "debut": "2027-01-10", "fin": "2027-01-12", "tri": "prix_asc" } }
}
```
`GET /vehicules/{id}?debut=…&fin=…` ajoute `agence.adresse`, `agence.telephone`, `agence.whatsapp` et `periode.disponible` (true/false). L'immatriculation n'est jamais envoyée.

### Comptes

| Méthode | Adresse | Corps | Réponse |
|---|---|---|---|
| POST | `/auth/inscription` | `nom, email, telephone?, password, password_confirm, appareil?` | `201` jeton + utilisateur |
| POST | `/auth/connexion` | `email, password, appareil?` | `200` jeton + utilisateur |
| POST | `/auth/deconnexion` | (jeton) | `204`, cet appareil seulement |
| POST | `/auth/mot-de-passe-oublie` | `email` | `202`, même réponse que le compte existe ou non ; le lien ouvre le site |
| GET | `/moi` | (jeton) | le client connecté |

```json
{ "data": { "jeton": "fc_…", "type": "Bearer", "expire_le": "2027-03-15T20:41:00+00:00",
            "utilisateur": { "id": 7, "nom": "Yassine Alaoui", "email": "yassine@exemple.ma", "telephone": "0661234567" } } }
```

Limites : 5 échecs de connexion par email et adresse IP sur 15 minutes (20 par IP), partagés avec le site ; 5 inscriptions par IP sur 15 minutes ; 5 demandes « mot de passe oublié » par IP sur 15 minutes.

## Navigateur (Expo web)

Une application native n'envoie pas d'en-tête `Origin` : rien à configurer. Pour tester dans un navigateur, les origines permises sont dans `config/config.local.php` → `api_cors` (en dev par défaut : `http://localhost:8081` et `http://localhost:19006`).

## Essayer avec curl
```bash
A=http://localhost/fleetconnect/api/v1
curl "$A/vehicules?ville=Casablanca"
T=$(curl -s -X POST "$A/auth/connexion" -H 'Content-Type: application/json' \
     -d '{"email":"nouslimlabyad@gmail.com","password":"…","appareil":"curl"}' | python -c "import json,sys;print(json.load(sys.stdin)['data']['jeton'])")
curl -H "Authorization: Bearer $T" "$A/moi"
```
