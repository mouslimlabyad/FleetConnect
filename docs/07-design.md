# 7. Design : analyse et système visuel

## 1. Ce qu'on a analysé

| Référence | Ce qu'elle fait bien | Ce qu'on reprend | Ce qu'on ne reprend pas |
|---|---|---|---|
| **Higgsfield** (higgsfield.ai, outil de création vidéo IA) | Thème sombre (`theme-color #030304`), une **barre d'action centrale** (le « prompt ») qui est le cœur de la page, grilles **média d'abord** (la vignette domine la carte), badges courts (« New », « Trending »), un seul bouton principal par écran | La recherche comme élément central de la page d'accueil ; des cartes où la photo de la voiture domine ; des badges courts et utiles ; un thème sombre réservé au back-office | Les titres tout en majuscules, la densité « réseau social », les compteurs et promotions agressives : nos clients veulent de la confiance, pas de l'urgence |
| **Getaround** (location entre particuliers) | Formulaire réduit à l'essentiel (lieu, départ, retour, « Rechercher »), confiance affichée (note, assurance incluse), catégories simples | Formulaire court, textes d'action directs, éléments de confiance (agence vérifiée, caution annoncée) | Le vocabulaire « débloquer la voiture avec l'app » : nos agences remettent les clés en main propre |

Constat : les sites de location se ressemblent tous (fond blanc, bleu, cartes identiques). Pour se distinguer **sans perdre la confiance**, on garde une page claire et lisible, et on met toute l'audace dans **un seul élément : la barre de recherche « route »**.

## 2. Idée directrice : la route

Le sujet, c'est la voiture et la route marocaine. Le hero est une bande d'**asphalte** traversée par une **ligne de marquage jaune** ; la barre de recherche est posée dessus comme le « prompt » d'Higgsfield, et ses champs sont séparés par des **tirets de marquage au sol**. Tout le reste de la page reste calme.

## 3. Jetons de design (variables dans `assets/css/style.css`)

| Nom | Valeur | Rôle |
|---|---|---|
| Asphalte | `#1E2227` | Hero, pied de page, texte fort, futur back-office |
| Bitume | `#2B3038` | Surfaces sombres secondaires |
| Marquage | `#F5C518` | Accent unique : bouton principal, lignes de route, focus |
| Brume | `#F4F6F8` | Fond des pages publiques |
| Libre | `#0F7B5F` | Disponible |
| Occupé | `#B93815` | Déjà réservé, erreurs |

**Typographie** : une seule famille, **Archivo** (Google Fonts, police variable avec un axe de largeur). Titres en largeur élargie (`wdth 112`, graisse 800) pour l'allure « plaque, panneau, carrosserie » ; texte courant en largeur normale. Chiffres tabulaires pour les prix. Pas de majuscules forcées.

**Formes** : barre de recherche 18 px de rayon, cartes 14 px, badges en pilule. Bordures fines plutôt que des ombres partout ; une ombre seulement au survol d'une carte.

## 4. Règles

- Une page = une action principale en jaune Marquage. Le reste en bouton discret.
- La photo du véhicule domine la carte ; sans photo, une silhouette de voiture neutre.
- Pas de petits titres en majuscules, pas de points médians « A · B », pas de flèches ajoutées aux boutons.
- Textes d'action précis : « Voir les voitures libres », « Réserver cette voiture », « Confirmer la réservation ».
- Accessibilité : focus visible (contour jaune), contraste AA, animations désactivées si `prefers-reduced-motion`.
- Mobile d'abord : sur téléphone, les filtres sont repliés sous les résultats (« Affiner la recherche »).

## 5. Back-office (Sprint 4)

Même famille et mêmes jetons, en sombre : fond Asphalte, cartes Bitume légèrement transparentes (effet verre), accent Marquage pour l'action et cyan `#2EC5D3` réservé aux données. Le site public reste clair.
