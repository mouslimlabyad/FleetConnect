<?php
/** Sprint 20: counter bookings and blocked dates. Started by tests/run.sh. */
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
$agence = fn(string $nom, string $slug) => $faire("INSERT INTO agences (nom, slug, ville, id_plan, statut_abonnement) VALUES (?, ?, 'Fès', 2, 'actif')", [$nom, $slug]);
$membre = function (int $ag, string $email, string $role) use ($faire, $hash): int {
    $id = $faire("INSERT INTO utilisateurs (id_agence, nom, email, mot_de_passe, role) VALUES (?, ?, ?, ?, 'agence_admin')", [$ag, "Membre $role", $email, $hash]);
    $faire('INSERT INTO agence_membres (id_agence, id_utilisateur, role, accepte_at) VALUES (?, ?, ?, NOW())', [$ag, $id, $role]);
    return $id;
};
$numero = 0;
$voiture = function (int $ag) use ($faire, &$numero): int {
    $numero++;
    return $faire("INSERT INTO vehicules (id_agence, marque, modele, immatriculation, prix_jour, caution) VALUES (?, 'Dacia', ?, ?, 250, 3000)", [$ag, "Logan $numero", "7000$numero-S-1"]);
};
$a = $agence('Agence S', 'agence-s');
$b = $agence('Agence T', 'agence-t');
$membre($a, 'gerants@test.ma', 'gerant');
$membre($a, 'receptions@test.ma', 'reception');
$membre($b, 'gerantt@test.ma', 'gerant');
$idClient = $faire("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES ('Client En Ligne', 'enligne@test.ma', ?, 'client')", [$hash]);
$gerant = $nav('gerants@test.ma');
$recep  = $nav('receptions@test.ma');
$autre  = $nav('gerantt@test.ma');
$api = $nav();
$jeton = $api->api('POST', '/auth/connexion', ['email' => 'enligne@test.ma', 'password' => MDP])['data']['jeton'] ?? '';

$louer = fn(Navigateur $n, int $v, int $debut, int $fin, array $plus = []) => $n->post('admin/location-nouvelle.php',
    $plus + ['id_vehicule' => $v, 'debut' => $jour($debut), 'fin' => $jour($fin), 'client_nom' => 'Client Comptoir', 'client_tel' => '06 12 34 56 78']);
$bloquer = fn(Navigateur $n, int $v, int $debut, int $fin, string $motif = 'entretien') => $n->post('admin/blocage.php',
    ['id_vehicule' => $v, 'debut' => $jour($debut), 'fin' => $jour($fin), 'motif' => $motif]);
$nbResa = fn(int $v) => (int)$un('SELECT COUNT(*) FROM reservations WHERE id_vehicule = ?', [$v]);
$nbBloc = fn(int $v) => (int)$un('SELECT COUNT(*) FROM vehicule_blocages WHERE id_vehicule = ?', [$v]);
$demander = function (int $v, int $debut, int $fin) use ($api, $jeton, $jour): int {
    $api->api('POST', '/reservations', ['id_vehicule' => $v, 'debut' => $jour($debut), 'fin' => $jour($fin)], $jeton);
    return $api->code;
};

titre('Location au comptoir');
$v1 = $voiture($a);
$louer($recep, $v1, 0, 2);
preg_match('/reservation\.php\?id=(\d+)/', $recep->vers, $m);
$r1 = (int)($m[1] ?? 0);
verifier('la réception crée et arrive sur le dossier', $r1 > 0, $recep->code . ' ' . $recep->vers);
$l = $pdo->query("SELECT * FROM reservations WHERE id = $r1")->fetch(PDO::FETCH_ASSOC) ?: [];
verifier('confirmée, sans compte, origine comptoir', ($l['statut_reservation'] ?? '') === 'validee' && $l['id_utilisateur'] === null && $l['origine'] === 'comptoir');
verifier('prix calculé', (float)($l['prix_total'] ?? 0) === 750.0 && (int)$l['nb_jours'] === 3);
verifier('téléphone sans espaces', ($l['client_tel'] ?? '') === '0612345678', (string)($l['client_tel'] ?? ''));
foreach (["admin/reservation.php?id=$r1", 'admin/reservations.php', 'admin/planning.php', 'admin/index.php'] as $p) {
    verifier("client visible sur $p", $recep->get($p)->contient('Client Comptoir'), (string)$recep->code);
}
verifier('étiquette dans la liste', $recep->get('admin/reservations.php')->contient('tag-comptoir'));
verifier('lien WhatsApp', $recep->contient('wa.me/212612345678'));
$recep->post("admin/reservation.php?id=$r1", ['section' => 'conducteur', 'conducteur_nom' => 'Conducteur S', 'conducteur_piece' => 'BE12345', 'conducteur_permis' => 'P98765']);
$recep->get("admin/contrat.php?id=$r1");
verifier('contrat', $recep->code === 200 && $recep->contient('Client Comptoir') && $recep->contient('0612345678') && $recep->contient('BE12345'));

titre('Prix : gérant seulement');
$v2 = $voiture($a);
$louer($recep, $v2, 1, 2, ['prix_total' => '100']);
verifier('la réception ne choisit pas le prix', $nbResa($v2) === 0 && $recep->contient('Seul le gérant peut changer le prix'));
verifier('pas de champ prix pour la réception', !$recep->get('admin/location-nouvelle.php')->contient('name="prix_total"'));
$louer($gerant, $v2, 1, 2, ['prix_total' => '400,50']);
$r2 = (int)$un('SELECT id FROM reservations WHERE id_vehicule = ?', [$v2]);
verifier('prix du gérant', (float)$un('SELECT prix_total FROM reservations WHERE id = ?', [$r2]) === 400.5);
$recep->post("admin/reservation.php?id=$r2", ['section' => 'prix', 'prix_total' => '1']);
verifier('la réception ne change pas le prix après', (float)$un('SELECT prix_total FROM reservations WHERE id = ?', [$r2]) === 400.5);
$gerant->post("admin/reservation.php?id=$r2", ['section' => 'prix', 'prix_total' => '450']);
verifier('le gérant change le prix après', (float)$un('SELECT prix_total FROM reservations WHERE id = ?', [$r2]) === 450.0);
verifier('prix notés dans le journal', (int)$un("SELECT COUNT(*) FROM journal WHERE action = 'reservation.prix' AND objet_id = ?", [$r2]) === 2);
foreach (['0', '-5', 'abc', '1e3', '99999999'] as $p) {
    $gerant->post("admin/reservation.php?id=$r2", ['section' => 'prix', 'prix_total' => $p]);
}
verifier('prix invalides refusés', (float)$un('SELECT prix_total FROM reservations WHERE id = ?', [$r2]) === 450.0);

titre('Saisies refusées');
$v3 = $voiture($a);
foreach (['date passée' => [-1, 1, []], 'dates inversées' => [3, 1, []], 'plus de 90 jours' => [0, 90, []], 'sans nom' => [1, 2, ['client_nom' => ' ']],
          'téléphone invalide' => [1, 2, ['client_tel' => 'abc']], 'nom en liste' => [1, 2, ['client_nom' => ['x']]]] as $cas => [$d, $f, $plus]) {
    $louer($recep, $v3, $d, $f, $plus);
    verifier($cas, $nbResa($v3) === 0 && $recep->code === 200, (string)$recep->code);
}
$faire("UPDATE vehicules SET statut = 'maintenance' WHERE id = ?", [$v3]);
$louer($recep, $v3, 1, 2);
verifier('voiture en maintenance', $nbResa($v3) === 0 && $recep->contient('en maintenance'));
$louer($autre, $v1, 10, 11);
verifier('voiture d\'une autre agence', $nbResa($v1) === 1);

titre('Une seule disponibilité');
$v4 = $voiture($a);
verifier('demande en ligne acceptée', $demander($v4, 5, 7) === 201, (string)$api->code);
$louer($recep, $v4, 7, 8);
verifier('le comptoir renvoie vers la demande en ligne', $nbResa($v4) === 1 && $recep->contient('Une demande en ligne occupe déjà') && str_contains($recep->corps, 'statut=en_attente#resa-'));
$louer($recep, $v4, 8, 9);
verifier('le lendemain est libre', $nbResa($v4) === 2);
verifier('le comptoir bloque la demande en ligne', $demander($v4, 9, 10) === 409, (string)$api->code);
$retard = $voiture($a);
$rr = $faire("INSERT INTO reservations (id_vehicule, id_agence, id_utilisateur, date_debut, date_fin, nb_jours, prix_total, statut_reservation) VALUES (?, ?, ?, ?, ?, 2, 500, 'validee')",
             [$retard, $a, $idClient, $jour(-4), $jour(-3)]);
$faire("INSERT INTO etats_des_lieux (id_reservation, type, kilometrage, carburant) VALUES (?, 'depart', 1000, 8)", [$rr]);
$louer($recep, $retard, 5, 6);
verifier('voiture en retard refusée au comptoir', $nbResa($retard) === 1 && $recep->contient('en retard'));
$bloquer($recep, $retard, 5, 6, 'reparation');
verifier('voiture en retard : dates futures bloquées', $nbBloc($retard) === 1);
$planning = $recep->get('admin/planning.php')->corps;
verifier('retard et blocage visibles ensemble', str_contains($planning, 'bar-retard') && str_contains($planning, 'bar-blocage'));

titre('Deux saisies au même moment');
$v5 = $voiture($a);
$code = 'require $argv[1]; $pdo->beginTransaction(); $pdo->query("SELECT id FROM vehicules WHERE id = $argv[2] FOR UPDATE")->fetchAll(); echo "pret\n";
    usleep(1500000); $pdo->exec("INSERT INTO reservations (id_vehicule, id_agence, id_utilisateur, date_debut, date_fin, nb_jours, prix_total, statut_reservation) VALUES ($argv[2], $argv[3], $argv[4], \"$argv[5]\", \"$argv[5]\", 1, 250, \"en_attente\")"); $pdo->commit();';
$proc = proc_open([PHP_BINARY, '-r', $code, $site . '/config/db.php', (string)$v5, (string)$a, (string)$idClient, $jour(3)], [1 => ['pipe', 'w']], $tuyaux);
fgets($tuyaux[1]);                         // the other booking holds the car now
$louer($recep, $v5, 3, 4);
proc_close($proc);
verifier('la seconde attend et est refusée', $nbResa($v5) === 1 && $recep->contient('occupe déjà'), (string)$nbResa($v5));

titre('Dates bloquées');
$v6 = $voiture($a);
$bloquer($recep, $v6, 0, 3, 'usage_agence');
$b6 = (int)$un('SELECT id FROM vehicule_blocages WHERE id_vehicule = ?', [$v6]);
verifier('la réception bloque', $b6 > 0, $recep->vers);
verifier('fiche voiture : occupée', $nav()->get("vehicule.php?id=$v6&debut={$jour(3)}&fin={$jour(4)}")->contient('Pas libre à ces dates'));
verifier('API : demande refusée', $demander($v6, 3, 4) === 409, (string)$api->code);
$public = $nav();
verifier('catalogue avec dates : masquée', !str_contains($public->get("agence.php?a=agence-s&debut={$jour(2)}&fin={$jour(3)}")->corps, "vehicule.php?id=$v6"));
verifier('catalogue sans dates : masquée', !str_contains($public->get('agence.php?a=agence-s')->corps, "vehicule.php?id=$v6"));
verifier('catalogue après le blocage : visible', str_contains($public->get("agence.php?a=agence-s&debut={$jour(4)}&fin={$jour(5)}")->corps, "vehicule.php?id=$v6"));
verifier('motif jamais public', !$public->get("vehicule.php?id=$v6&debut={$jour(0)}&fin={$jour(1)}")->contient('Usage de l\'agence'));
verifier('motif au planning', $recep->get('admin/planning.php')->contient('Usage de l\'agence'));
$louer($recep, $v6, 3, 5);
verifier('comptoir refusé avec un lien', $nbResa($v6) === 0 && str_contains($recep->corps, "blocage.php?id=$b6"));
$bloquer($recep, $v6, 3, 5);
verifier('pas deux blocages sur les mêmes dates', $nbBloc($v6) === 1);
$bloquer($recep, $v4, 6, 6);
verifier('blocage refusé sur une réservation', $nbBloc($v4) === 0);
$bloquer($recep, $v4, 20, 21, 'pirate');
verifier('motif inconnu refusé', $nbBloc($v4) === 0);
verifier('autre agence : blocage introuvable', $autre->get("admin/blocage.php?id=$b6")->vers === 'admin/planning.php', $autre->vers);
$autre->post("admin/blocage.php?id=$b6", [], 'admin/blocage.php');
$bloquer($autre, $v6, 20, 21);
verifier('autre agence : rien ne change', $nbBloc($v6) === 1);
$recep->post("admin/blocage.php?id=$b6", []);
verifier('retiré, dates de nouveau libres', $nbBloc($v6) === 0 && $demander($v6, 3, 4) === 201, (string)$api->code);
verifier('visiteur et client refusés', $nav()->get('admin/blocage.php')->code !== 200 && $nav('enligne@test.ma')->get('admin/location-nouvelle.php')->code !== 200);

titre('Annuler une saisie du jour');
$recep->post('admin/reservations.php', ['id' => $r1, 'action' => 'annuler']);
verifier('possible avant le départ, sans notification ni erreur', $un('SELECT statut_reservation FROM reservations WHERE id = ?', [$r1]) === 'annulee');

titre('Statistiques et export');
$c = $agence('Agence U', 'agence-u');
$membre($c, 'gerantu@test.ma', 'gerant');
$u = $nav('gerantu@test.ma');
$v7 = $voiture($c);
$louer($u, $v7, 0, 0);
$louer($u, $v7, 1, 1, ['client_tel' => '+212 6 12 34 56 78']);
$r7 = (int)$un('SELECT MIN(id) FROM reservations WHERE id_vehicule = ?', [$v7]);
$faire("INSERT INTO reservations (id_vehicule, id_agence, id_utilisateur, date_debut, date_fin, nb_jours, prix_total, statut_reservation) VALUES (?, ?, ?, ?, ?, 1, 250, 'refusee')", [$v7, $c, $idClient, $jour(0), $jour(0)]);
// A year view holds both days, except on 31 December when the second one is next year
$corps = preg_replace('/\s+/', ' ', $u->get('admin/statistiques.php?periode=' . date('Y'))->corps);
$memeAnnee = date('Y', strtotime('1 day')) === date('Y');
verifier('clients comptés par téléphone', (bool)preg_match('/Clients différents<\/dt><dd class="num">1</', $corps));
verifier('client fidèle', !$memeAnnee || (bool)preg_match('/Revenus au moins 2 fois<\/dt><dd class="num">1</', $corps));
verifier('acceptation : demandes en ligne seulement', (bool)preg_match('/Confirmées ou terminées<\/dt><dd class="num">0</', $corps));
$csv = $u->get('admin/statistiques.php?export=csv&periode=' . date('Y'))->corps;
verifier('export : client et origine', str_contains($csv, 'Client Comptoir') && str_contains($csv, 'Origine') && str_contains($csv, '"Comptoir"'), substr($csv, 0, 80));

titre('Journal sans donnée de client');
verifier('actions notées', (int)$un("SELECT COUNT(DISTINCT action) FROM journal WHERE id_agence = ? AND action IN ('reservation.comptoir','reservation.prix','planning.bloquer','planning.debloquer')", [$a]) === 4);
verifier('ni nom ni téléphone', (int)$un("SELECT COUNT(*) FROM journal WHERE details LIKE '%Client Comptoir%' OR details LIKE '%612345678%'") === 0);
verifier('lisible par le gérant', $gerant->get('admin/journal.php')->contient('Location au comptoir enregistrée'));

bilan();
