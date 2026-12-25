# 5. Définition de « terminé »

Un sprint est terminé quand **tout** ce qui suit est vrai.

## Code
- [ ] Toutes les fonctionnalités du sprint marchent dans le navigateur
- [ ] `php -l` ne signale aucune erreur de syntaxe
- [ ] Aucune erreur ni avertissement PHP affiché
- [ ] Le code respecte `01-regles-de-codage.md`

## Sécurité
- [ ] La checklist de `03-securite.md` est passée pour chaque page ajoutée
- [ ] Test d'accès : un visiteur et un client ne peuvent pas ouvrir une page admin
- [ ] Test multi-agences : l'agence A ne voit rien de l'agence B

## Tests
- [ ] `bash tests/run.sh` passe, avec les tests du nouveau sprint
- [ ] Les scénarios de `tests-manuels.md` sont rejoués, et ceux du nouveau sprint ajoutés
- [ ] Test sur téléphone (ou fenêtre étroite du navigateur)

## Git et documentation
- [ ] Pull request fusionnée dans `develop`
- [ ] `README.md`, `CHANGELOG.md` et `06-decisions.md` à jour
- [ ] `develop` fusionné dans `main`, avec un tag de version
- [ ] Le dossier du projet s'installe à partir de zéro avec `bash database/install.sh`
