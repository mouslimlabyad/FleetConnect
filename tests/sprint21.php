<?php
/** Sprint 21: confirmations, handovers, maintenance, conflicts, and what happens when two people act at the same moment. Started by tests/run.sh. */
require __DIR__ . '/decor21.php';

$a = $agence('Un');
$autre = $agence('Deux');
$ca = $client('Client A');
$cb = $client('Client B');
$g = $nav($a['email']);
$agir = fn(int $r, string $action) => $g->post('admin/reservations.php', ['id' => $r, 'action' => $action]);
$dossier = fn(int $r, array $champs) => $g->post("admin/reservation.php?id=$r", $champs);
$depart = fn(int $r) => $dossier($r, ['section' => 'depart'] + $fiche);
$retour = fn(int $r) => $dossier($r, ['section' => 'retour'] + $fiche);
/** Does the page reached after the last action show this text? */
$dit = fn(string $texte) => $g->get($g->vers)->contient($texte);
$notifs = fn(int $c, string $texte) => (int)$un('SELECT COUNT(*) FROM notifications WHERE id_utilisateur = ? AND message LIKE ?', [$c, "%$texte%"]);

titre('Location normale');
$v = $voiture($a['id']);
$r = $resa($v, $ca, 0, 2, 'en_attente');
$agir($r, 'accepter');
verifier('confirmée', $statut($r) === 'validee');
$depart($r);
verifier('départ enregistré', $etats($r, 'depart') === 1);
$depart($r);
verifier('pas de double départ', $etats($r, 'depart') === 1);
$agir($r, 'annuler');
verifier('pas d\'annulation après le départ', $statut($r) === 'validee');
verifier('situation affichée', $g->get("admin/reservation.php?id=$r")->contient('Voiture sortie'));
$retour($r);
verifier('retour enregistré', $statut($r) === 'terminee' && $etats($r, 'retour') === 1);
$retour($r);
verifier('pas de double retour', $etats($r, 'retour') === 1);
$r2 = $resa($v, $cb, 0, 1, 'en_attente');
$agir($r2, 'accepter');
$depart($r2);
verifier('relouée le jour du retour effectif', $sorties($v) === 1 && $etats($r2, 'depart') === 1);

titre('BUG 01 : voiture en retard, réservation suivante');
$v = $voiture($a['id']);
$A = $resa($v, $ca, -5, -1, 'validee');
$etat($A, 'depart', -5);
$B = $resa($v, $cb, 0, 3, 'en_attente');
$C = $resa($v, $cb, 5, 6, 'validee');
$agir($B, 'accepter');
verifier('confirmation refusée', $statut($B) === 'en_attente', (string)$statut($B));
verifier('l\'agence sait pourquoi', $dit('toujours chez le locataire précédent') && str_contains($g->corps, "reservation.php?id=$A#retour"));
$faire("UPDATE reservations SET statut_reservation = 'validee' WHERE id = ?", [$B]);   // confirmed before the car was late
$depart($B);
verifier('deuxième départ impossible', $etats($B, 'depart') === 0 && $sorties($v) === 1, (string)$sorties($v));
verifier('conflit au tableau de bord', $g->get('admin/index.php')->contient('pas encore rendue par le locataire précédent') && str_contains($g->corps, "reservation.php?id=$B#voiture"));
verifier('planning : la voiture en retard est visible aujourd\'hui', str_contains($g->get('admin/planning.php')->corps, 'class="bar bar-retard" href="/admin/reservation.php?id=' . $A . '"'));
verifier('dossier : pas de formulaire de départ inutile', !$g->get("admin/reservation.php?id=$B")->contient('Enregistrer le départ') && $g->contient('le problème réglé'));
$g->get('admin/index.php');
verifier('pas d\'alerte pour une location lointaine', !str_contains($g->corps, "reservation.php?id=$C#voiture"));
$retour($A);
$depart($B);
verifier('possible après le retour', $etats($B, 'depart') === 1 && $sorties($v) === 1);

titre('BUG 02 : départ avant la date prévue');
$v = $voiture($a['id']);
$r = $resa($v, $ca, 1, 3, 'validee');
$depart($r);
verifier('refusé', $etats($r, 'depart') === 0);
verifier('la date prévue est donnée', $dit('Le départ est prévu pour le ' . date('d/m/Y', strtotime('1 day'))));
verifier('formulaire de départ caché, « avancer » proposé', !$g->contient('Enregistrer le départ') && $g->contient('Avancer le départ à aujourd\'hui'));
$dossier($r, ['section' => 'avancer', 'prix_vu' => '900.00']);
verifier('nouveau prix non vu : refusé', $un('SELECT date_debut FROM reservations WHERE id = ?', [$r]) === $jour(1));
$dossier($r, ['section' => 'avancer', 'prix_vu' => '1200.00']);
$l = $pdo->query("SELECT * FROM reservations WHERE id = $r")->fetch();
verifier('contrat avancé : dates, jours et prix', $l['date_debut'] === $jour(0) && $l['date_fin'] === $jour(3) && (int)$l['nb_jours'] === 4 && $l['prix_total'] === '1200.00', json_encode($l));
verifier('client prévenu et action notée', $notifs($ca, 'Départ avancé') === 1 && (int)$un("SELECT COUNT(*) FROM journal WHERE action = 'reservation.avancer' AND objet_id = ?", [$r]) === 1);
$depart($r);
verifier('départ possible ensuite', $etats($r, 'depart') === 1);
$v = $voiture($a['id']);
$r = $resa($v, $ca, 2, 3, 'validee');
$faire("INSERT INTO vehicule_blocages (id_agence, id_vehicule, date_debut, date_fin, motif) VALUES (?, ?, ?, ?, 'entretien')", [$a['id'], $v, $jour(0), $jour(0)]);
$dossier($r, ['section' => 'avancer', 'prix_vu' => '1200.00']);
verifier('jour bloqué : départ pas avancé', $un('SELECT date_debut FROM reservations WHERE id = ?', [$r]) === $jour(2) && $dit('est bloquée'));
$v = $voiture($a['id']);
$r = $resa($v, $ca, 2, 3, 'validee');
$resa($v, $cb, 1, 1, 'validee');
$dossier($r, ['section' => 'avancer', 'prix_vu' => '1200.00']);
verifier('autre réservation avant : départ pas avancé', $un('SELECT date_debut FROM reservations WHERE id = ?', [$r]) === $jour(2) && $dit('Une autre réservation occupe déjà cette période'));
$v = $voiture($a['id']);
$r = $resa($v, $ca, 0, 2, 'validee');
$faire("INSERT INTO vehicule_blocages (id_agence, id_vehicule, date_debut, date_fin, motif) VALUES (?, ?, ?, ?, 'reparation')", [$a['id'], $v, $jour(0), $jour(1)]);
$depart($r);
verifier('départ refusé un jour bloqué', $etats($r, 'depart') === 0 && $dit('est bloquée'));

titre('BUG 03 : maintenance après la réservation');
$v = $voiture($a['id'], ['modele' => 'Panne']);
$dehors = $resa($v, $ca, -3, -1, 'validee');
$etat($dehors, 'depart', -3);
$attente = $resa($v, $cb, 1, 2, 'en_attente');
$confirmee = $resa($v, $cb, 4, 5, 'validee');
$g->post('admin/vehicules.php', ['id' => $v, 'action' => 'maintenance']);
verifier('réservations concernées signalées', $dit('2 réservations sont concernées') && str_contains($g->corps, 'admin/index.php#conflits'));
verifier('rien n\'est annulé', $statut($attente) === 'en_attente' && $statut($confirmee) === 'validee');
$g->get('admin/index.php');
verifier('les deux sont dans les conflits', str_contains($g->corps, "id=$attente#voiture") && str_contains($g->corps, "id=$confirmee#voiture"));
$retour($dehors);
verifier('le retour en cours reste possible', $statut($dehors) === 'terminee');
$agir($attente, 'accepter');
verifier('confirmation refusée', $statut($attente) === 'en_attente' && $dit('actuellement en maintenance'));
$faire('UPDATE reservations SET date_debut = ?, date_fin = ? WHERE id = ?', [$jour(0), $jour(0), $confirmee]);
$depart($confirmee);
verifier('départ refusé', $etats($confirmee, 'depart') === 0 && $dit('actuellement en maintenance'));
$g->post('admin/vehicules.php', ['id' => $v, 'action' => 'activer']);
$depart($confirmee);
verifier('possible après la remise en location', $etats($confirmee, 'depart') === 1);
$v = $voiture($a['id'], ['statut' => 'archive']);
$r = $resa($v, $ca, 0, 1, 'en_attente');
$agir($r, 'accepter');
verifier('voiture retirée du parc : confirmation refusée', $statut($r) === 'en_attente');
$faire("UPDATE reservations SET statut_reservation = 'validee' WHERE id = ?", [$r]);
$depart($r);
verifier('voiture retirée du parc : départ refusé', $etats($r, 'depart') === 0);
$formulaire = $voiture($a['id']);
$resa($formulaire, $ca, 2, 3, 'validee');
$g->post("admin/vehicule.php?id=$formulaire", ['marque' => 'Dacia', 'modele' => 'Formulaire', 'immatriculation' => 'FORM-21', 'carburant' => 'diesel', 'boite_vitesse' => 'manuelle',
    'nb_places' => '5', 'prix_jour' => '300', 'caution' => '3000', 'statut' => 'maintenance']);
verifier('signalé aussi depuis la fiche de la voiture', $dit('1 réservation est concernée'), $g->vers);

titre('Remplacer la voiture');
$panne = $voiture($a['id'], ['statut' => 'maintenance', 'nb_places' => 7]);
$r = $resa($panne, $ca, 1, 3, 'validee');
$bonne = $voiture($a['id'], ['modele' => 'Remplacante', 'nb_places' => 7]);
$prise = $voiture($a['id'], ['modele' => 'Prise', 'nb_places' => 7]);
$resa($prise, $cb, 2, 2, 'en_attente');
$petite = $voiture($a['id'], ['modele' => 'Petite', 'nb_places' => 5]);
$etrangere = $voiture($autre['id'], ['nb_places' => 7]);
$g->get("admin/reservation.php?id=$r");
verifier('propose seulement une voiture comparable et libre', str_contains($g->corps, "<option value=\"$bonne\"") && !str_contains($g->corps, "<option value=\"$prise\"")
    && !str_contains($g->corps, "<option value=\"$petite\"") && !str_contains($g->corps, "<option value=\"$etrangere\""));
$actuelle = fn() => (int)$un('SELECT id_vehicule FROM reservations WHERE id = ?', [$r]);
$dossier($r, ['section' => 'voiture', 'id_vehicule' => $prise]);
verifier('voiture prise refusée', $actuelle() === $panne);
$dossier($r, ['section' => 'voiture', 'id_vehicule' => $etrangere]);
verifier('voiture d\'une autre agence refusée', $actuelle() === $panne);
$dossier($r, ['section' => 'voiture', 'id_vehicule' => $bonne]);
verifier('remplacée au même prix', $actuelle() === $bonne && $un('SELECT prix_total FROM reservations WHERE id = ?', [$r]) === '900.00');
verifier('client prévenu et décision notée', $notifs($ca, 'a changé la voiture') === 1 && str_contains((string)$un("SELECT details FROM journal WHERE action = 'reservation.voiture' AND objet_id = ?", [$r]), 'remplacée par Dacia Remplacante'));
verifier('plus de conflit', !$g->get("admin/reservation.php?id=$r")->contient('ne peut pas partir en l\'état'));

titre('Confirmation : autres obstacles');
$v = $voiture($a['id']);
$r = $resa($v, $ca, 1, 3, 'en_attente');
$resa($v, $cb, 3, 4, 'validee');
$agir($r, 'accepter');
verifier('réservation confirmée sur les mêmes dates', $statut($r) === 'en_attente' && $dit('Une autre réservation occupe déjà cette période'));
$v = $voiture($a['id']);
$r = $resa($v, $ca, 1, 3, 'en_attente');
$faire("INSERT INTO vehicule_blocages (id_agence, id_vehicule, date_debut, date_fin, motif) VALUES (?, ?, ?, ?, 'entretien')", [$a['id'], $v, $jour(2), $jour(2)]);
$agir($r, 'accepter');
verifier('période bloquée', $statut($r) === 'en_attente' && $dit('est bloquée'));
$agir($r, 'refuser');
verifier('une demande en conflit peut être refusée', $statut($r) === 'refusee');
$chez = $nav($autre['email']);
$v = $voiture($a['id']);
$r = $resa($v, $ca, 0, 1, 'en_attente');
$chez->post('admin/reservations.php', ['id' => $r, 'action' => 'accepter']);
verifier('autre agence : rien ne change', $statut($r) === 'en_attente');

titre('Client jamais venu');
$r = $resa($voiture($a['id']), $ca, 0, 1, 'validee');
verifier('la réservation du jour peut être annulée', (bool)preg_match('/name="id" value="' . $r . '">\s*<input type="hidden" name="action" value="annuler"/', $g->get('admin/reservations.php?statut=validee')->corps));
$agir($r, 'annuler');
verifier('annulée, pas « rendue »', $statut($r) === 'annulee' && $un('SELECT rendue_at FROM reservations WHERE id = ?', [$r]) === null);

/* ---------- Two people at the same moment: real parallel processes, held at the same starting line by a lock on the car ---------- */

$ensemble = function (int $v, array $actions) use ($pdo, $site, $a): array {
    $debut = 'require $argv[1] . "/config/config.php"; [$ag, $auteur, $v, $x, $y] = array_map("intval", array_slice($argv, 2)); echo "pret\n"; '
           . '$fiche = ["kilometrage" => 5000, "carburant" => 8, "proprete" => "propre"]; try { $r = ';
    $fin = '; echo $r instanceof ConflitException ? "refus" : ($r === null || $r === true || is_int($r) ? "ok" : "refus"); } catch (ConflitException | ReservationException $e) { echo "refus"; }';
    $pdo->beginTransaction();
    $pdo->query("SELECT id FROM vehicules WHERE id = $v FOR UPDATE")->fetchAll();
    $procs = [];
    foreach ($actions as [$code, $x, $y]) {
        $p = proc_open([PHP_BINARY, '-r', $debut . $code . $fin, $site, (string)$a['id'], (string)$a['gerant'], (string)$v, (string)$x, (string)$y], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $t);
        fgets($t[1]);
        $procs[] = [$p, $t];
    }
    usleep(400000);                         // both are now waiting for the car
    $pdo->commit();
    return array_map(function ($p) {
        $sortie = trim((string)stream_get_contents($p[1][1])) . trim((string)stream_get_contents($p[1][2]));
        proc_close($p[0]);
        return $sortie;
    }, $procs);
};
const F_DEPART    = 'enregistrer_etat($pdo, $ag, $auteur, reservation_agence($pdo, $ag, $x), "depart", $fiche, [], dirname(__DIR__))';
const F_RETOUR    = 'enregistrer_etat($pdo, $ag, $auteur, reservation_agence($pdo, $ag, $x), "retour", $fiche, [], dirname(__DIR__))';
const F_ACCEPTER  = 'changer_statut_reservation($pdo, $ag, $x, "accepter")';
const F_ENLIGNE   = 'creer_reservation($pdo, $x, $v, date("Y-m-d", strtotime("$y days")), date("Y-m-d", strtotime("$y days")))';
const F_COMPTOIR  = 'creer_location_comptoir($pdo, $ag, ["id_vehicule" => $v, "debut" => date("Y-m-d", strtotime("$y days")), "fin" => date("Y-m-d", strtotime("$y days")), "client_nom" => "Client Comptoir", "client_tel" => "0612345678"], false)';
$bilanDe = function (array $r): string { sort($r); return implode(' + ', $r); };

titre('Au même moment (processus parallèles, MySQL)');
for ($tour = 1; $tour <= 3; $tour++) {
    $v = $voiture($a['id']);
    $x = $resa($v, $ca, -1, 0, 'validee');
    $y = $resa($v, $cb, 0, 1, 'validee');     // old data: both confirmed for today
    $s = $ensemble($v, [[F_DEPART, $x, 0], [F_DEPART, $y, 0]]);
    verifier("deux départs de la même voiture : jamais deux ($tour)", $sorties($v) <= 1, $bilanDe($s));
}
$v = $voiture($a['id']);
$x = $resa($v, $ca, 0, 1, 'validee');
$s = $ensemble($v, [[F_DEPART, $x, 0], [F_DEPART, $x, 0]]);
verifier('double clic sur le départ : un seul', $bilanDe($s) === 'ok + refus' && $etats($x, 'depart') === 1, $bilanDe($s));
$s = $ensemble($v, [[F_RETOUR, $x, 0], [F_RETOUR, $x, 0]]);
verifier('double clic sur le retour : un seul', $bilanDe($s) === 'ok + refus' && $etats($x, 'retour') === 1, $bilanDe($s));
$v = $voiture($a['id']);
$x = $resa($v, $ca, 1, 3, 'en_attente');
$y = $resa($v, $cb, 2, 4, 'en_attente');
$s = $ensemble($v, [[F_ACCEPTER, $x, 0], [F_ACCEPTER, $y, 0]]);
verifier('deux confirmations qui se chevauchent : une seule', $bilanDe($s) === 'ok + refus' && (int)$un("SELECT COUNT(*) FROM reservations WHERE id_vehicule = ? AND statut_reservation = 'validee'", [$v]) === 1, $bilanDe($s));
$v = $voiture($a['id']);
$s = $ensemble($v, [[F_ENLIGNE, $ca, 40], [F_ENLIGNE, $cb, 40]]);
verifier('deux clients en ligne : un seul', $bilanDe($s) === 'ok + refus', $bilanDe($s));
$v = $voiture($a['id']);
$s = $ensemble($v, [[F_ENLIGNE, $ca, 41], [F_COMPTOIR, 0, 41]]);
verifier('en ligne et au comptoir : un seul', $bilanDe($s) === 'ok + refus', $bilanDe($s));
$v = $voiture($a['id']);
$x = $resa($v, $ca, 0, 1, 'validee');
$pdo->beginTransaction();                    // the manager puts the car in maintenance while reception hands it over
$pdo->query("SELECT id FROM vehicules WHERE id = $v FOR UPDATE")->fetchAll();
$p = proc_open([PHP_BINARY, '-r', 'require $argv[1] . "/config/config.php"; $r = reservation_agence($pdo, (int)$argv[2], (int)$argv[4]); echo "pret\n"; usleep(200000);
    $e = enregistrer_etat($pdo, (int)$argv[2], (int)$argv[3], $r, "depart", ["kilometrage" => 5000, "carburant" => 8, "proprete" => "propre"], [], "/tmp"); echo $e instanceof ConflitException ? $e->getMessage() : $e;',
    $site, (string)$a['id'], (string)$a['gerant'], (string)$x], [1 => ['pipe', 'w']], $t);
fgets($t[1]);
usleep(600000);
$pdo->exec("UPDATE vehicules SET statut = 'maintenance' WHERE id = $v");
$pdo->commit();
$reponse = (string)stream_get_contents($t[1]);
proc_close($p);
verifier('mise en maintenance pendant un départ : départ refusé', $sorties($v) === 0 && str_contains($reponse, 'maintenance'), $reponse);

titre('Pages sans erreur');
foreach (['admin/index.php', 'admin/planning.php', 'admin/reservations.php', 'admin/vehicules.php', 'admin/statistiques.php'] as $p) {
    verifier($p, $g->get($p)->code === 200 && !$g->contient('Fatal error') && !$g->contient('Warning:'), (string)$g->code);
}

bilan();
