<?php
/** Sprint 21: one availability rule. For each situation of a car, every screen must give the same answer. Started by tests/run.sh. */
require __DIR__ . '/decor21.php';

$a = $agence('Dispo');
$loc = $client('Locataire');
$cli = $client('Chercheur');
$gerant = $nav($a['email']);
$public = $nav();
$api = $nav();
$jeton = $api->api('POST', '/auth/connexion', ['email' => slugifier("$cle Chercheur") . '@test.ma', 'password' => MDP])['data']['jeton'] ?? '';

/** Is the car offered between two days? Asks every screen; returns 'oui', 'non', or the list when they disagree. */
$offerte = function (int $v, int $debut, int $fin) use ($public, $api, $a, $jour, $pdo): string {
    $q = "debut={$jour($debut)}&fin={$jour($fin)}";
    $dansCatalogue = function (string $chemin) use ($public, $v): bool {
        for ($p = 1; $p <= 5; $p++) {
            if (preg_match("/vehicule\\.php\\?id=$v\\b/", $public->get("$chemin&page=$p")->corps)) return true;
        }
        return false;
    };
    $dansApi = function (string $chemin) use ($api, $v): bool {
        for ($p = 1; $p <= 5; $p++) {
            $d = $api->api('GET', "$chemin&page=$p")['data'] ?? [];
            if (in_array($v, array_column($d['vehicules'] ?? $d, 'id'), true)) return true;
        }
        return false;
    };
    $r = [
        'page agence'    => $dansCatalogue("agence.php?a={$a['slug']}&$q"),
        'accueil'        => $dansCatalogue("index.php?ville=Agadir&$q"),
        'API liste'      => $dansApi("/vehicules?ville=Agadir&$q"),
        'fiche'          => !$public->get("vehicule.php?id=$v&$q")->contient('Pas libre à ces dates'),
        'API fiche'      => $api->api('GET', "/vehicules/$v?$q")['data']['periode']['disponible'] ?? null,
        'fonction'       => vehicule_disponible($pdo, $v, $jour($debut), $jour($fin)),
    ];
    if ($debut === 0 && $fin === 0) {
        $r['page agence sans dates'] = $dansCatalogue("agence.php?a={$a['slug']}");
        $r['accueil sans dates']     = $dansCatalogue('index.php?ville=Agadir');
        $r['API sans dates']         = $dansApi('/vehicules?ville=Agadir');
        $r['API agence']             = $dansApi("/agences/{$a['slug']}?x=1");
    }
    $oui = array_keys(array_filter($r));
    return !$oui ? 'non' : (count($oui) === count($r) ? 'oui' : 'désaccord, offerte sur : ' . implode(', ', $oui));
};
$attendre = function (string $cas, string $attendu, int $v, int $debut, int $fin) use ($offerte): void {
    $r = $offerte($v, $debut, $fin);
    verifier($cas, $r === $attendu, $r);
};

titre('Même réponse sur le site, l\'API et dans l\'agence');
$v = $voiture($a['id']);
$attendre('voiture sans réservation, aujourd\'hui', 'oui', $v, 0, 0);
$resa($v, $loc, 0, 1, 'en_attente');
$attendre('demande en attente aujourd\'hui', 'non', $v, 0, 0);
$attendre('demande en attente : libre après', 'oui', $v, 2, 3);
$v = $voiture($a['id']);
$resa($v, $loc, 2, 5, 'validee');
$attendre('confirmée plus tard : libre aujourd\'hui', 'oui', $v, 0, 0);
$attendre('chevauchement partiel, au début', 'non', $v, 1, 2);
$attendre('chevauchement partiel, à la fin', 'non', $v, 5, 7);
$attendre('chevauchement total, dedans', 'non', $v, 3, 4);
$attendre('chevauchement total, autour', 'non', $v, 1, 8);
$attendre('juste avant', 'oui', $v, 0, 1);
$attendre('juste après', 'oui', $v, 6, 8);
foreach (['refusee', 'annulee', 'terminee'] as $s) {
    $v = $voiture($a['id']);
    $resa($v, $loc, 0, 3, $s);
    $attendre("réservation $s : libre", 'oui', $v, 0, 0);
}

titre('Voiture sortie');
$v = $voiture($a['id']);
$tot = $resa($v, $loc, 1, 3, 'validee');
$etat($tot, 'depart');                       // old data: left one day before the contract
$attendre('partie avant la date prévue : prise aujourd\'hui', 'non', $v, 0, 0);
$attendre('partie avant la date prévue : libre après le retour prévu', 'oui', $v, 4, 5);
verifier('planning : prise dès le départ réel', (bool)preg_match('/colspan="4" class="has-bar">\s*<a class="bar bar-en_cours" href="[^"]*id=' . $tot . '"/', $gerant->get('admin/planning.php')->corps));
$gerant->post('admin/location-nouvelle.php', ['id_vehicule' => $v, 'debut' => $jour(0), 'fin' => $jour(0), 'client_nom' => 'Client Comptoir', 'client_tel' => '0612345678']);
verifier('comptoir : refusée le jour même', $gerant->contient('chez un locataire') && (int)$un('SELECT COUNT(*) FROM reservations WHERE id_vehicule = ?', [$v]) === 1);
$gerant->post('admin/blocage.php', ['id_vehicule' => $v, 'debut' => $jour(0), 'fin' => $jour(0), 'motif' => 'entretien']);
verifier('blocage : refusé quand la voiture est dehors', (int)$un('SELECT COUNT(*) FROM vehicule_blocages WHERE id_vehicule = ?', [$v]) === 0);
$v = $voiture($a['id']);
$ret = $resa($v, $loc, -4, -1, 'validee');
$etat($ret, 'depart', -4);
$attendre('en retard : prise aujourd\'hui', 'non', $v, 0, 0);
$attendre('en retard : prise plus tard aussi', 'non', $v, 20, 22);
$gerant->post("admin/reservation.php?id=$ret", ['section' => 'retour'] + $fiche);
$attendre('rendue : libre tout de suite', 'oui', $v, 0, 0);
$v = $voiture($a['id']);
$parti = $resa($v, $loc, 0, 5, 'validee');
$etat($parti, 'depart');
$gerant->post("admin/reservation.php?id=$parti", ['section' => 'retour'] + $fiche);
$attendre('rendue plus tôt : les jours restants sont libres', 'oui', $v, 1, 5);
verifier('rendue plus tôt : les dates du contrat ne changent pas', $un('SELECT date_fin FROM reservations WHERE id = ?', [$parti]) === $jour(5));
verifier('rendue plus tôt : le retour réel est noté', $un('SELECT DATE(rendue_at) FROM reservations WHERE id = ?', [$parti]) === $jour(0));

titre('Blocages et maintenance');
$v = $voiture($a['id']);
$gerant->post('admin/blocage.php', ['id_vehicule' => $v, 'debut' => $jour(0), 'fin' => $jour(2), 'motif' => 'entretien']);
$attendre('bloquée aujourd\'hui', 'non', $v, 0, 0);
$attendre('bloquée : libre après', 'oui', $v, 3, 4);
$gerant->post('admin/blocage.php?id=' . $un('SELECT id FROM vehicule_blocages WHERE id_vehicule = ?', [$v]), []);
$attendre('blocage retiré', 'oui', $v, 0, 0);
foreach (['maintenance', 'archive'] as $s) {
    $v = $voiture($a['id'], ['statut' => $s]);
    verifier("$s : fiche introuvable", $public->get("vehicule.php?id=$v")->code === 404);
    $api->api('POST', '/reservations', ['id_vehicule' => $v, 'debut' => $jour(1), 'fin' => $jour(2)], $jeton);
    verifier("$s : demande refusée", $api->code === 409, (string)$api->code);
}

titre('Ce que le client lit');
$v = $voiture($a['id']);
$resa($v, $loc, 1, 2, 'validee');
$api->api('POST', '/reservations', ['id_vehicule' => $v, 'debut' => $jour(1), 'fin' => $jour(2)], $jeton);
verifier('refus sans donnée d\'un autre client', $api->code === 409 && !$api->contient('Locataire') && !$api->contient('0611223344'), $api->corps);

bilan();
