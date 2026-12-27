# 4. Base de données

## Conventions
- Moteur InnoDB, encodage `utf8mb4`
- Tables et colonnes en `snake_case`, noms métier en français, **pluriel** pour les tables
- Clé primaire `id` (`INT UNSIGNED AUTO_INCREMENT`), clés étrangères `id_<table_singulier>`
- Montants en `DECIMAL(10,2)`, jamais `FLOAT`
- Chaque table a `created_at`
- Clés étrangères et index déclarés dès la création

## Migrations (à partir du Sprint 2)
- `database/schema.sql` est la **base de départ (version 1)**. On ne le modifie plus une fois que de vraies données existent.
- Toute évolution = un nouveau fichier dans `database/migrations/`, numéroté : `002_add_vehicules_ville.sql`.
- Une migration déjà appliquée **ne se modifie jamais** : on en crée une nouvelle.
- Avant d'appliquer une migration : sauvegarde (`mysqldump`).
- Appliquer les migrations : `bash database/migrate.sh`. Chaque fichier est appliqué une seule fois et noté dans la table `schema_migrations`.
- Si le code contient une migration pas encore appliquée, le site s'arrête avec une page « Base de données à mettre à jour » qui liste les migrations manquantes (`config/schema_check.php`), au lieu d'une erreur SQL.
- Les données de démonstration n'entrent jamais dans une migration : elles vont dans `database/seeds/`.
- Le script `install.sh --reset` efface tout : réservé au développement.

## Règle multi-agences
Toute table qui contient des données d'une agence porte `id_agence` : `vehicules`, `reservations`, `vehicule_blocages`, `utilisateurs` (admins). Toute requête du back-office filtre dessus (voir `01-regles-de-codage.md`).

## Valeurs des statuts
**`utilisateurs.role`**
| Valeur | Signification |
|---|---|
| `client` | utilisateur qui réserve |
| `agence_admin` | compte d'une agence (`id_agence` obligatoire) ; son rôle, gérant ou réception, est dans `agence_membres` |
| `super_admin` | administrateur de la plateforme FluxCore Labs |

**`agence_membres`** (Sprint 19) : une ligne par compte d'agence.
| État | `actif` | `accepte_at` |
|---|---|---|
| Invité | 1 | vide |
| Actif | 1 | rempli |
| Désactivé | 0 | rempli |

**`journal`** (Sprint 19) : une ligne par action (`journaliser()`). Jamais de CIN, de permis, de nom de client ni de texte libre dans `details`.

**`vehicules.statut`** : `actif` (visible et réservable), `maintenance` (masqué), `archive` (retiré). « Loué » n'existe pas : c'est calculé à partir des réservations.

**`reservations.statut_reservation`**
| Valeur | Bloque le véhicule ? |
|---|---|
| `en_attente` | oui |
| `validee` | oui |
| `refusee`, `annulee`, `terminee` | non |

**`reservations.origine`** (Sprint 20) : `en_ligne` (`id_utilisateur` rempli) ou `comptoir` (`id_utilisateur` vide, `client_nom` et `client_tel` saisis par l'agence). Une requête du back-office fait donc un `LEFT JOIN utilisateurs` avec `COALESCE(u.nom, r.client_nom)`.

**`vehicule_blocages`** (Sprint 20) : dates où une voiture n'est pas louable, `date_fin` incluse. Retirer un blocage supprime la ligne ; le journal garde la trace.

**`agences.statut_abonnement`** : `essai`, `actif`, `suspendu`, `expire`. Seules les agences `essai` ou `actif` apparaissent dans le catalogue public.

**Dates réelles** (Sprint 21)
| Colonne | Sens | Vide |
|---|---|---|
| `reservations.rendue_at` | Retour réel. `date_debut` et `date_fin` restent celles du contrat | Pas rendue, ou date jamais enregistrée |
| `vehicules.date_entree` | Premier jour dans le parc | Jamais, sauf insertion à la main : on prend `created_at` |
| `vehicules.date_sortie` | Dernier jour dans le parc | Encore dans le parc, ou retirée avant l'existence du journal |

Disponibilité : jamais de requête à la main, toujours `includes/disponibilite.php`. Verrou : la voiture d'abord, la réservation ensuite (`11-sprint21-stabilisation.md`).

## Données de démonstration
Les données de démo (agence Atlas, 4 véhicules) servent **uniquement en développement**. On ne les importe jamais en production.
