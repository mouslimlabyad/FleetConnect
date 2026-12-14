# 6. Journal des décisions

| # | Décision | Raison | Statut |
|---|---|---|---|
| 1 | Premier produit de FluxCore Labs : plateforme de location de voitures, abonnement pour les agences | Projet personnel du fondateur, marché en croissance | Confirmé |
| 2 | Stack : PHP 8 natif, MySQL (WampServer, port 3309), PDO, Bootstrap 5, Git/GitHub | Choix initial du projet, maîtrisé | Confirmé |
| 3 | On vend d'abord un outil aux agences (SaaS), puis on ouvre la recherche aux clients | Évite le problème de l'œuf et de la poule d'un marketplace | Recommandé, à valider avec les agences |
| 4 | Base multi-agences dès la version 1 | Ajouter plus tard serait coûteux | Appliqué |
| 5 | `date_fin` inclusive | Évite les ambiguïtés de calcul | Appliqué |
| 6 | La disponibilité est calculée, pas stockée | Pas de statut « loué » à mettre à jour à la main | Appliqué |
| 7 | Les comptes admin ne se créent que par script | Pas d'inscription admin publique | Appliqué |
| 8 | Interface en français d'abord, arabe et anglais plus tard | Marché cible | Hypothèse à confirmer |
| 9 | Design public clair, back-office dark glassmorphism, styles centralisés pour pouvoir changer le design facilement | Demande du fondateur | Confirmé |
| 10 | Prix des abonnements (199 / 399 / 799 MAD) | Valeurs provisoires | À fixer après entretiens avec des agences |
| 11 | Dépôt GitHub privé | Protéger le code et l'idée | Recommandé |
| 12 | Nom « FleetConnect » : plusieurs produits portent déjà ce nom | Risque de confusion, de référencement et de marque | À vérifier (domaine, OMPIC) avant le lancement |
| 13 | Le client paie et dépose la caution à l'agence, au retrait de la voiture (pas de paiement en ligne dans la v1) | Pratique actuelle des agences ; le paiement en ligne (CMI) demande un contrat bancaire | Appliqué, à revoir |
| 14 | Une réservation commence « en attente » et l'agence la confirme | L'agence garde la main sur sa flotte (Sprint 4) | Appliqué |
| 15 | 3 demandes en attente maximum par client | Éviter qu'un client bloque plusieurs voitures | Appliqué |
| 16 | Design public « la route » : asphalte, marquage jaune, police Archivo | Se distinguer des sites de location bleus et blancs, inspiré de la barre centrale d'Higgsfield | Appliqué |
| 17 | Retirer une voiture = l'archiver, jamais la supprimer | Garder l'historique des réservations et du chiffre d'affaires | Appliqué |
| 18 | Le nombre de voitures est limité par l'offre (plans.max_vehicules) | Base du modèle par abonnement | Appliqué, prix à valider |
| 19 | Back-office sombre « verre », jaune = action, cyan = données | Plan de design initial du projet | Appliqué |
| 20 | Contrat en HTML imprimable, PDF via le navigateur | Aucune bibliothèque à installer sur le serveur ; rendu identique | Appliqué |
| 21 | Les conditions générales du contrat sont un modèle | Elles doivent être relues par un juriste avant toute utilisation réelle | À faire avant le pilote |
| 22 | On stocke les numéros de CIN et de permis, pas les scans | Moins de données sensibles (loi 09-08) | Appliqué |
| 23 | Enregistrer l'état de retour termine la location | Une seule action pour l'agence au retour des clés | Appliqué |
