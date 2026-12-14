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
| `super_admin` ouvre `/admin/index.php` | Page affichée |
| Ouvrir `/logout.php` directement | Pas de déconnexion |
| Bouton Déconnexion | Déconnecté, message d'information |
| Nom contenant `<script>` | Affiché comme du texte, non exécuté |
| Mot de passe en base | Commence par `$2y$`, jamais en clair |

## Sprint 2 et suivants
À compléter au fur et à mesure.
