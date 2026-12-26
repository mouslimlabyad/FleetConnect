<?php
/** Business rules: availability, late returns, requests never answered, account deletion, sessions. Started by tests/run.sh. */
if (PHP_SAPI !== 'cli') exit;
[, $base, $site] = $argv;
require __DIR__ . '/outils.php';
require $site . '/config/db.php';          // the test database, never the real one
date_default_timezone_set('Africa/Casablanca');
$pdo->exec("SET time_zone = '" . date('P') . "'");   // same clock as the site

const MDP = 'motdepasse-test';
$un = function (string $sql, array $p = []) use ($pdo): mixed { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); };
$faire = function (string $sql, array $p = []) use ($pdo): int { $pdo->prepare($sql)->execute($p); return (int)$pdo->lastInsertId(); };
$jour = fn(int $n) => date('Y-m-d', strtotime("$n days"));
$nav = function (?string $email = null) use ($base): Navigateur {
    $n = new Navigateur($base);
    if ($email !== null) $n->connexion($email, MDP);
    return $n;
};
$hash = password_hash(MDP, PASSWORD_DEFAULT);
$client = fn(string $nom, string $email) => $faire("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (?, ?, ?, 'client')", [$nom, $email, $hash]);

$ag = $faire("INSERT INTO agences (nom, slug, ville, id_plan, statut_abonnement) VALUES ('Agence R', 'agence-r', 'Tanger', 2, 'actif')");
$g = $faire("INSERT INTO utilisateurs (id_agence, nom, email, mot_de_passe, role) VALUES (?, 'Gérant R', 'gerantr@test.ma', ?, 'agence_admin')", [$ag, $hash]);
$faire("INSERT INTO agence_membres (id_agence, id_utilisateur, role, accepte_at) VALUES (?, ?, 'gerant', NOW())", [$ag, $g]);
$numero = 0;
$voiture = function () use ($faire, $ag, &$numero): int {
    $numero++;
    return $faire("INSERT INTO vehicules (id_agence, marque, modele, immatriculation, prix_jour, caution) VALUES (?, 'Renault', ?, ?, 300, 3000)", [$ag, "Clio $numero", "9000$numero-R-1"]);
};
$resa = fn(int $v, int $c, int $debut, int $fin, string $statut) => $faire('INSERT INTO reservations (id_vehicule, id_agence, id_utilisateur, date_debut, date_fin, nb_jours, prix_total, statut_reservation)
    VALUES (?, ?, ?, ?, ?, ?, 900, ?)', [$v, $ag, $c, $jour($debut), $jour($fin), $fin - $debut + 1, $statut]);
$etat = fn(int $r, string $type) => $faire('INSERT INTO etats_des_lieux (id_reservation, type, kilometrage, carburant) VALUES (?, ?, 1000, 8)', [$r, $type]);
$statut = fn(int $r) => $un('SELECT statut_reservation FROM reservations WHERE id = ?', [$r]);
$jeton = fn(Navigateur $n, string $email) => $n->api('POST', '/auth/connexion', ['email' => $email, 'password' => MDP])['data']['jeton'] ?? '';

$retardataire = $client('Client Retard', 'retard@test.ma');
$autre = $client('Client Autre', 'autre@test.ma');
$va = $voiture();
$enRetard = $resa($va, $retardataire, -5, -2, 'validee');
$faire("UPDATE reservations SET conducteur_nom = 'Conducteur Secret', conducteur_piece = 'BK112233', conducteur_permis = 'P445566' WHERE id = ?", [$enRetard]);
$etat($enRetard, 'depart');
$gerant = $nav('gerantr@test.ma');
$api = $nav();
$jAutre = $jeton($api, 'autre@test.ma');
$jRetard = $jeton($api, 'retard@test.ma');

titre('Voiture en retard : pas réservable');
$demande = ['id_vehicule' => $va, 'debut' => $jour(3), 'fin' => $jour(4)];
$api->api('POST', '/reservations', $demande, $jAutre);
verifier('API : demande refusée', $api->code === 409, (string)$api->code);
verifier('API : indisponible sur la fiche', ($api->api('GET', "/vehicules/$va?debut={$jour(3)}&fin={$jour(4)}")['data']['periode']['disponible'] ?? null) === false);
$c = $nav('autre@test.ma');
$c->post("reserver.php?id=$va", ['debut' => $jour(3), 'fin' => $jour(4)], "profil.php");
verifier('site : demande refusée', $c->contient('plus libre sur ces dates'));
verifier('aucune réservation créée', (int)$un('SELECT COUNT(*) FROM reservations WHERE id_utilisateur = ?', [$autre]) === 0);

titre('Voiture en retard : visible pour l\'agence');
verifier('planning : barre « en retard »', substr_count($gerant->get('admin/planning.php')->corps, 'class="bar bar-retard" href') === 1);
verifier('planning : période suivante aussi', substr_count($gerant->get('admin/planning.php?debut=' . $jour(14))->corps, 'class="bar bar-retard" href') === 1);
verifier('tableau de bord : en retard', $gerant->get('admin/index.php')->contient('En retard') && $gerant->contient('Client Retard'));
verifier('tableau de bord : comptée comme louée', (bool)preg_match('/louées aujourd&#039;hui|louées aujourd\'hui/', $gerant->corps) && (bool)preg_match('/kpi-value">1 <small>\/ 1</', $gerant->corps));
$gerant->post('admin/vehicules.php', ['id' => $va, 'action' => 'retirer']);
verifier('ne peut pas être retirée du parc', $un('SELECT statut FROM vehicules WHERE id = ?', [$va]) === 'actif');
$gerant->post('admin/reservations.php', ['id' => $enRetard, 'action' => 'annuler']);
verifier('ne peut pas être annulée après le départ', $statut($enRetard) === 'validee');

titre('Suppression du compte');
$api->api('DELETE', '/moi', ['password' => MDP], $jRetard);
verifier('refusée avec une voiture non rendue', $api->code === 409 && $api->contient('pas encore rendue'), (string)$api->code);
$gerant->post('admin/reservations.php', ['id' => $enRetard, 'action' => 'terminer']);
verifier('retour enregistré', $statut($enRetard) === 'terminee');
$api->api('POST', '/reservations', $demande, $jAutre);
verifier('la voiture rendue est de nouveau réservable', $api->code === 201, (string)$api->code);
$ouvert = $nav('retard@test.ma');
$oubliee = $resa($voiture(), $retardataire, -9, -8, 'en_attente');
$api->api('DELETE', '/moi', ['password' => MDP], $jRetard);
verifier('acceptée après le retour', $api->code === 204, (string)$api->code);
verifier('conducteur, CIN et permis effacés', (int)$un('SELECT COUNT(*) FROM reservations WHERE id_utilisateur = ? AND COALESCE(conducteur_nom, conducteur_piece, conducteur_permis) IS NOT NULL', [$retardataire]) === 0);
verifier('la réservation reste pour l\'agence', (int)$un('SELECT COUNT(*) FROM reservations WHERE id = ?', [$enRetard]) === 1);
verifier('demande jamais traitée annulée', $statut($oubliee) === 'annulee');
verifier('navigateur resté ouvert déconnecté', $ouvert->get('profil.php')->vers === 'login.php', $ouvert->vers);

titre('Demandes jamais traitées par l\'agence');
$oublie = $client('Client Oublié', 'oublie@test.ma');
$v2 = $voiture();
$vieilles = [$resa($v2, $oublie, -9, -8, 'en_attente'), $resa($v2, $oublie, -7, -6, 'en_attente'), $resa($v2, $oublie, -5, -4, 'en_attente')];
$jOublie = $jeton($api, 'oublie@test.ma');
$api->api('POST', '/reservations', ['id_vehicule' => $v2, 'debut' => $jour(1), 'fin' => $jour(2)], $jOublie);
verifier('ne bloquent pas une nouvelle demande', $api->code === 201, (string)$api->code);
$gerant->post('admin/reservations.php', ['id' => $vieilles[0], 'action' => 'accepter']);
verifier('ne peuvent plus être confirmées', $statut($vieilles[0]) === 'en_attente');
$api->api('POST', "/reservations/{$vieilles[1]}/annulation", null, $jOublie);
verifier('peuvent être annulées par le client', $api->code === 200 && $statut($vieilles[1]) === 'annulee', (string)$api->code);

titre('Annulation après la remise des clés');
$v3 = $voiture();
$avance = $resa($v3, $oublie, 1, 3, 'validee');
$etat($avance, 'depart');
$api->api('POST', "/reservations/$avance/annulation", null, $jOublie);
verifier('refusée au client', $api->code === 409 && $statut($avance) === 'validee', (string)$api->code);
$gerant->post("admin/reservation.php?id=$avance", ['section' => 'retour', 'kilometrage' => 1100, 'carburant' => 8, 'proprete' => 'propre']);
verifier('un retour avant la date prévue termine la location', $statut($avance) === 'terminee', (string)$statut($avance));

titre('Planning : voiture rendue plus tôt puis relouée');
$v4 = $voiture();
$resa($v4, $oublie, -2, 5, 'terminee');
$relouee = $resa($v4, $autre, 1, 3, 'validee');
verifier('la nouvelle location est visible', (bool)preg_match('/bar-validee" href="[^"]*id=' . $relouee . '"/', $gerant->get('admin/planning.php')->corps));

titre('Plus de 200 réservations');
$v5 = $voiture();
$pdo->beginTransaction();
for ($i = 0; $i < 201; $i++) $resa($v5, $autre, -1000 + $i, -1000 + $i, 'terminee');
$pdo->commit();
$recente = $resa($v5, $autre, 30, 31, 'validee');
verifier('les plus récentes restent dans la liste', str_contains($gerant->get('admin/reservations.php')->corps, "id=\"resa-$recente\""));

titre('Sessions du site');
$un1 = $nav('autre@test.ma');
$un2 = $nav('autre@test.ma');
$un1->post('profil.php', ['section' => 'mot_de_passe', 'actuel' => MDP, 'nouveau' => MDP . '2', 'confirmation' => MDP . '2']);
verifier('ce navigateur reste connecté', $un1->get('profil.php')->code === 200, (string)$un1->code);
verifier('l\'autre navigateur est déconnecté', $un2->get('profil.php')->vers === 'login.php', $un2->vers);

titre('Adresses mal formées');
$v = $nav();
foreach (['index.php?debut[]=x&ville[]=y', "vehicule.php?id=$va&fin[]=x", 'agence.php?a[]=x', 'login.php?x[]=1'] as $p) {
    verifier("pas d'erreur serveur sur $p", $v->get($p)->code < 500 && !$v->contient('Fatal error') && !$v->contient('Warning'), (string)$v->code);
}
verifier('connexion avec une liste', $v->postSansJeton('login.php', ['email' => ['x']])->code === 403, (string)$v->code);

bilan();
