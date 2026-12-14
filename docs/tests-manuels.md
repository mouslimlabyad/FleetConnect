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

## Sprint 4 et suivants
À compléter au fur et à mesure.
