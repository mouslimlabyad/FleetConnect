<?php
/** Sprint 21: amounts of money typed in forms, and the deposit from receipt to return. Started by tests/run.sh. */
require __DIR__ . '/decor21.php';

$a = $agence('Caution');
$c = $client('Client');
$g = $nav($a['email']);
$v = $voiture($a['id']);
$nouvelle = fn(string $s = 'validee') => $resa($v, $c, -20, -19, $s);
$agir = fn(int $r, string $action, array $plus = []) => $g->post("admin/reservation.php?id=$r", ['section' => 'caution', 'action' => $action] + $plus);
$ligne = fn(int $r) => $pdo->query("SELECT caution_statut AS s, caution_montant AS m, caution_retenue AS k FROM reservations WHERE id = $r")->fetch();

titre('BUG 07 : montants refusés');
$r = $nouvelle();
foreach (['0', '-1', '0,001', '0.001', '0,00', '', ' ', 'abc', '1e3', '0x10', '+5', '1500,505', '1,500.50', '1 50', '1000000,01', '99999999999999999999', 'INF', '１２'] as $m) {
    $agir($r, 'encaisser', ['montant' => $m]);
    verifier("« $m » refusé", $ligne($r)['s'] === 'non_versee' && $ligne($r)['m'] === null, json_encode($ligne($r)));
}
verifier('message clair', $g->get("admin/reservation.php?id=$r")->contient('doit être supérieur à zéro'));

titre('Montants acceptés');
foreach (['0,01' => '0.01', '1000' => '1000.00', '1500,50' => '1500.50', '1500.50' => '1500.50', '1500,5' => '1500.50', '1 500,50' => '1500.50', "2\u{202F}000" => '2000.00', '1000000' => '1000000.00'] as $m => $attendu) {
    $r = $nouvelle();
    $agir($r, 'encaisser', ['montant' => (string)$m]);
    verifier("« $m »", $ligne($r)['s'] === 'encaissee' && $ligne($r)['m'] === $attendu, json_encode($ligne($r)));
}

titre('Encaisser, retenir, rendre');
$r = $nouvelle();
$agir($r, 'retenir', ['montant' => '10', 'motif' => 'Rayure']);
$agir($r, 'restituer');
verifier('rien à rendre avant l\'encaissement', $ligne($r)['s'] === 'non_versee');
$agir($r, 'encaisser', ['montant' => '1500,50']);
$agir($r, 'encaisser', ['montant' => '9000']);
verifier('encaissée une seule fois', $ligne($r)['m'] === '1500.50');
foreach (['1500,51', '2000', '0', '0,001', '-5', ''] as $m) {
    $agir($r, 'retenir', ['montant' => $m, 'motif' => 'Rayure']);
    verifier("retenue « $m » refusée", $ligne($r)['s'] === 'encaissee' && $ligne($r)['k'] === null);
}
$agir($r, 'retenir', ['montant' => '100']);
verifier('motif obligatoire', $ligne($r)['s'] === 'encaissee');
$perime = reservation_agence($pdo, $a['id'], $r);
$perime['caution_montant'] = '5000.00';     // a page opened before the amount was known
verifier('vérifiée dans la base au moment d\'écrire', maj_caution($pdo, $a['id'], $perime, 'retenir', ['montant' => '4000', 'motif' => 'Rayure']) !== null && $ligne($r)['s'] === 'encaissee');
$agir($r, 'retenir', ['montant' => '1500,50', 'motif' => 'Choc avant']);
verifier('retenue égale à la caution acceptée', $ligne($r)['s'] === 'retenue' && $ligne($r)['k'] === '1500.50');
$agir($r, 'restituer');
verifier('pas rendue après la retenue', $ligne($r)['s'] === 'retenue');
verifier('historique : une ligne par opération réussie', (int)$un("SELECT COUNT(*) FROM journal WHERE objet_id = ? AND action LIKE 'caution.%'", [$r]) === 2);

titre('Caution d\'une réservation annulée');
$r = $resa($v, $c, 30, 31, 'validee');
$agir($r, 'encaisser', ['montant' => '500']);
$g->post('admin/reservations.php', ['id' => $r, 'action' => 'annuler']);
verifier('signalée au tableau de bord', $g->get('admin/index.php')->contient('Cautions à rendre') && str_contains($g->corps, "id=$r#caution"));
$agir($r, 'restituer');
verifier('peut être rendue', $ligne($r)['s'] === 'restituee');

titre('Prix et caution d\'une voiture');
$champs = ['marque' => 'Kia', 'modele' => 'Rio', 'carburant' => 'diesel', 'boite_vitesse' => 'manuelle', 'nb_places' => '5', 'statut' => 'actif'];
foreach ([['0,001', '0'], ['1e3', '0'], ['0', '0'], ['300', '-1'], ['300', '0,001'], ['100001', '0']] as $i => [$prix, $caution]) {
    $g->post('admin/vehicule.php', $champs + ['immatriculation' => "PRIX-$i", 'prix_jour' => $prix, 'caution' => $caution]);
    verifier("prix « $prix », caution « $caution » refusés", (int)$un('SELECT COUNT(*) FROM vehicules WHERE immatriculation = ?', ["PRIX-$i"]) === 0);
}
$g->post('admin/vehicule.php', $champs + ['immatriculation' => 'PRIX-OK', 'prix_jour' => '249,50', 'caution' => '']);
verifier('249,50 et caution vide acceptés', $un("SELECT CONCAT(prix_jour, '/', caution, '/', date_entree) FROM vehicules WHERE immatriculation = 'PRIX-OK'") === '249.50/0.00/' . $jour(0));

bilan();
