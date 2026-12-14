# 2. Workflow Git

## Branches
| Branche | Rôle |
|---|---|
| `main` | Version stable et testée. On n'y travaille jamais directement |
| `develop` | Intégration des fonctionnalités terminées |
| `feature/<nom>` | Une fonctionnalité (`feature/catalogue-filtres`) |
| `fix/<nom>` | Correction d'un bug |

## Cycle d'une fonctionnalité
```
git checkout develop
git pull
git checkout -b feature/<nom>
# ... travail, commits ...
git push -u origin feature/<nom>
# Pull Request feature/<nom> -> develop sur GitHub, puis Merge
git checkout develop && git pull
git branch -d feature/<nom>
```

## Versions
- On fusionne `develop` dans `main` **seulement quand un sprint est terminé et testé** (voir `05-definition-of-done.md`).
- Chaque fusion dans `main` reçoit un tag de version : `v0.1.0`, `v0.2.0`...
  ```
  git checkout main && git pull
  git merge develop
  git tag -a v0.2.0 -m "Sprint 2 : catalogue, filtres, disponibilité"
  git push && git push --tags
  ```
- Une correction urgente sur `main` donne une version `v0.2.1`.

## Messages de commit
Format : `type(zone): description courte à l'impératif`
| Type | Usage |
|---|---|
| `feat` | nouvelle fonctionnalité |
| `fix` | correction de bug |
| `docs` | documentation |
| `refactor` | réécriture sans changer le comportement |
| `chore` | maintenance, configuration |
| `test` | tests |

Exemple : `feat(catalogue): add price and gearbox filters`. Un commit = une idée, petit et lisible.

## Avant chaque commit
1. `git branch` : je suis sur la bonne branche (attention aux fautes de frappe)
2. `git status` : je lis la liste des fichiers
3. Je ne vois **pas** `config/db.php`, de `.zip`, de dossier `uploads/`, de mot de passe
4. Seulement alors : `git add .` puis `git commit`

## Interdits
- Commiter des secrets (`db.php`, clés, mots de passe), des archives ou des fichiers envoyés par les utilisateurs
- Pousser directement sur `main`
- `git push --force` sur `main` ou `develop`
- Fusionner une branche dont les tests manuels ne sont pas passés

## Dépôt
Le dépôt reste **privé** tant que le produit n'est pas lancé.
