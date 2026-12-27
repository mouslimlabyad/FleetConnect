# 11. Sprint 21 : stabilisation

Ce guide décrit les règles métier fixées au Sprint 21, la façon de compter des statistiques, et ce que le propriétaire du projet doit encore faire. Les raisons des choix sont dans `06-decisions.md` (85 à 97).

## 1. Les anomalies corrigées

| N° | Gravité | Ce qui se passait | Cause | Correction |
|---|---|---|---|---|
| BUG 01 | P0 | Deux clients pouvaient partir avec la même voiture | La confirmation et le départ ne vérifiaient pas si la voiture était rentrée, et ne verrouillaient rien | Verrou sur la voiture, puis contrôle de tous les obstacles, à la confirmation et au départ |
| BUG 02 | P0 | Départ enregistré avant la date du contrat, voiture encore proposée aux autres | Aucun contrôle de date ; la disponibilité ne lisait que les dates prévues | Départ refusé avant la date ; « Avancer le départ » change le contrat ; une voiture partie est toujours comptée comme prise |
| BUG 03 | P0 | Voiture en maintenance ou retirée du parc remise à un client | Le statut n'était lu qu'à la réservation | Statut relu à la confirmation et au départ ; réservations touchées signalées |
| BUG 04 | P1 | Occupation au-dessus de 100 % (166 % dans le test) | On additionnait les jours des contrats, même rendus plus tôt | On compte les jours où la voiture est vraiment prise, une fois par jour |
| BUG 05 | P1 | Une voiture retirée changeait les statistiques des années passées | Seules les voitures encore dans le parc étaient comptées | Dates d'entrée et de sortie du parc |
| BUG 06 | P1 | Catalogue, fiche, API et tableau de bord en désaccord | Une requête différente à chaque endroit | Une seule règle, `includes/disponibilite.php` |
| BUG 07 | P2 | Caution de 0,001 enregistrée comme 0,00 | Contrôle avant l'arrondi | Montants lus en centimes entiers |
| BUG 08 | P1 | Réponse en retard d'un ancien compte affichée au nouveau | Les réponses n'étaient liées à aucune session | Chaque requête appartient à une session, `mobile/src/lib/session-store.ts` |
| BUG 09 | P2 | Le service worker effaçait les caches d'autres sites de `localhost` | Suppression de tout ce qui ne commençait pas par `fc-v2` | Noms propres à FleetConnect et à son dossier |

## 2. Disponibilité : une seule règle

`includes/disponibilite.php` répond à toutes les questions « cette voiture est-elle libre ? » : catalogue, page d'agence, fiche, réservation en ligne, API, comptoir, blocage, confirmation, départ, planning, tableau de bord. **On n'écrit jamais une autre requête de disponibilité ailleurs.**

Une voiture est prise un jour donné si l'un de ces cas est vrai :
1. une réservation `en_attente` ou `validee` couvre ce jour (`date_fin` est incluse) ;
2. elle est partie (état des lieux de départ) et pas rendue, depuis le départ réel jusqu'au retour prévu ;
3. elle est en retard : partie, pas rendue, retour prévu dépassé. Alors **tous** les jours sont pris, car personne ne connaît sa date de retour ;
4. l'agence a bloqué ce jour.

Une voiture en `maintenance` ou `archive` n'est jamais proposée.

Écrire sans risque : `avec_reservation_verrouillee()` ou `verrouiller_vehicule()` dans une transaction. **La voiture est toujours verrouillée en premier, la réservation ensuite** : deux personnes au même moment passent l'une après l'autre, sans se bloquer. Un refus est une `ConflitException` : un message pour l'agence et, si possible, un lien vers le dossier en cause. Ces messages ne sont jamais montrés à un client.

## 3. Vie d'une réservation

```
en_attente ──accepter──> validee ──départ──> (chez le client) ──retour──> terminee
    │                       │
    ├──refuser──> refusee   └──annuler (avant le départ)──> annulee
    └──annuler──> annulee
```
« Chez le client », « en retard » et « départ à faire » ne sont pas des statuts : ils sont calculés (`situation_reservation()`).

| Action | Conditions |
|---|---|
| Accepter | Demande `en_attente`, dates pas passées, voiture active, pas en retard, aucune autre réservation confirmée ni aucun blocage sur ces dates |
| Avancer le départ | Réservation confirmée, pas partie ; les jours ajoutés sont libres ; l'agence a vu le nouveau prix |
| Enregistrer le départ | Réservation confirmée, date de départ atteinte, voiture active, rentrée, pas bloquée aujourd'hui ; un seul départ |
| Enregistrer le retour | Voiture partie ; un seul retour ; possible même si la voiture est en maintenance |
| Annuler | Avant le départ seulement |
| Changer de voiture | Réservation `en_attente` ou confirmée, pas partie ; nouvelle voiture de la même agence, active et libre |

Un retour anticipé libère tout de suite les jours restants. Les dates et le prix du contrat ne changent pas : la date réelle est dans `reservations.rendue_at`.

**Avancer le départ** : le retour prévu reste le même. Nouveau prix = prix convenu + jours ajoutés × prix par jour de la voiture. Le client est prévenu.

### Conflits
Une réservation « ne peut plus partir en l'état » quand sa voiture est en maintenance, retirée du parc, bloquée ou pas rentrée. Elle apparaît dans « Conflits à régler » sur le tableau de bord, et le dossier propose : une autre voiture libre (même boîte de vitesses, autant de places au moins, prix inchangé, client prévenu), le planning, ou l'annulation. **Rien n'est annulé automatiquement.** Pour un retard, l'alerte commence 3 jours avant le départ suivant (`RETARD_ALERTE_JOURS`).

## 4. Statistiques

| Mot | Sens |
|---|---|
| Jours facturés | Jours des contrats |
| Jours occupés | Jours où la voiture était prise, chacun compté une seule fois : du départ réel au retour réel |
| Jours possibles | Jours où la voiture était dans le parc, entre `date_entree` et `date_sortie` |
| Occupation réelle | Jours occupés ÷ jours possibles, jusqu'à aujourd'hui |
| Occupation prévue | La même chose sur toute la période, avec les réservations confirmées |
| Chiffre d'affaires | Montant des contrats, au mois du départ. Les paiements ne sont pas suivis |

Le taux ne peut pas dépasser 100 % **par construction**, sans être coupé.

Dates inconnues (données d'avant le Sprint 21) :
- départ sans état des lieux : date du contrat ;
- retour sans date : retour prévu ;
- « Marquer comme rendue » cliqué en retard, sans état des lieux de départ : pas plus que le contrat ;
- voiture retirée du parc sans date : comptée jusqu'à sa dernière location, et la page le signale ;
- location plus ancienne que l'entrée dans le parc : la voiture était forcément là, l'entrée est avancée.

Limite connue : une mise en maintenance n'a pas de dates, donc ses jours restent dans les jours possibles. Pour un arrêt avec des dates, utiliser « Bloquer des dates ».

## 5. Migration 010

`010_sprint21_dates_reelles.sql` ajoute trois colonnes et ne supprime rien. Les anciennes lignes sont remplies seulement avec ce qui a été enregistré à l'époque (états des lieux, journal, date de création). Une date inconnue reste vide.

Sauvegarder la base, puis, dans Git Bash :
```bash
bash database/migrate.sh
```
Le site affiche « Base de données à mettre à jour » tant que ce n'est pas fait. Revenir à l'ancien code reste possible : il ignore ces colonnes.

## 6. WampServer : passer à PHP 8.4

L'audit indique PHP 8.3.28 actif et PHP 8.4.15 déjà installé. FleetConnect demande PHP 8.4.
**Attention : la version d'Apache est commune à tous les projets de Wamp.** Vérifie d'abord que tes autres projets l'acceptent.

1. Clic gauche sur l'icône Wamp → PHP → Version → **8.4.15**. Wamp redémarre Apache.
2. Clic gauche → PHP → Extensions : coche `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`.
3. Vérifie Apache : `http://localhost/?phpinfo=1` affiche « PHP Version 8.4.15 ».
4. Vérifie la ligne de commande, dans PowerShell, une ligne après l'autre :
   ```powershell
   C:\wamp64\bin\php\php8.4.15\php.exe -v
   C:\wamp64\bin\php\php8.4.15\php.exe -m
   ```
   La liste doit contenir les cinq extensions. La ligne de commande a son propre `php.ini`, dans le dossier `php8.4.15`.
5. Tests, dans Git Bash (pas PowerShell) : `bash tests/run.sh`. Le script prend tout seul la version de PHP la plus récente de Wamp.

Revenir en arrière : le même menu, version 8.3.28.

## 7. Tests

```bash
bash tests/run.sh                      # tout, sur une copie du site et une base séparée
bash tests/run.sh sprint21 cautions    # seulement ces scénarios
node --test tests/sw.test.mjs          # service worker
```
Dans `mobile/` : `npm run typecheck`, `npm run lint`, `npm test`.

| Fichier | Contenu |
|---|---|
| `tests/disponibilite.php` | La même réponse sur le site, l'API et l'espace agence, pour chaque situation |
| `tests/sprint21.php` | Départs, avance, maintenance, conflits, et deux personnes au même moment (vrais processus parallèles) |
| `tests/cautions.php` | Montants acceptés et refusés, encaisser, retenir, rendre |
| `tests/statistiques.php` | Occupation, archivage, années bissextiles, changement d'heure, exports, migration 010 |
| `tests/sw.test.mjs` | Installation, mise à jour, nettoyage des caches, hors ligne |
| `mobile/tests/session.test.mjs` | Changement de compte, réponses en retard, hors ligne, stockage en panne |
| `mobile/tests/config.test.mjs` | Adresse de l'API avant un build |

## 8. Ce que seul le propriétaire peut faire

- [ ] Choisir le nom de domaine et l'hébergement (HTTPS).
- [ ] Créer la boîte email d'envoi et remplir `mail` dans `config/config.local.php`.
- [ ] `npx eas-cli init` avec son compte Expo : écrit le `projectId` dans `mobile/app.json`.
- [ ] Créer `EXPO_PUBLIC_API_URL` pour `preview` et `production` (`10-publication.md`, étape 0).
- [ ] Firebase (Android) et compte Apple Developer (iPhone) pour les notifications.
- [ ] Contact et numéro CNDP de la politique de confidentialité, durées de conservation.
- [ ] Passer Wamp à PHP 8.4 sur son PC.
