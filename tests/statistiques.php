<?php
/** Sprint 21: occupancy, capacity and revenue. Fixed dates in the past, so the results are the same every day. Started by tests/run.sh. */
require __DIR__ . '/decor21.php';

$n = 0;
$nouvelle = function () use ($agence, &$n): int { $n++; return $agence("Stats $n")['id']; };
$c = $client('Client');
$c2 = $client('Client Deux');
$entree = fn(int $v, string $le) => $faire('UPDATE vehicules SET date_entree = ? WHERE id = ?', [$le, $v]);
$rendue = fn(int $r, string $le) => $faire("UPDATE reservations SET statut_reservation = 'terminee', rendue_at = ? WHERE id = ?", ["$le 18:00:00", $r]);
$stats = fn(int $ag, string $du, string $au) => statistiques_agence($pdo, $ag, new DateTimeImmutable($du), new DateTimeImmutable($au));
/** The totals must be the sum of the months and of the cars, and no rate can pass 100 %. */
$coherent = function (string $cas, array $s): void {
    foreach (['jours_factures', 'jours_occupes', 'capacite', 'jours_prevus', 'capacite_totale'] as $k) {
        verifier("$cas : $k, total = mois = voitures", $s[$k] === array_sum(array_column($s['mois'], $k)) && $s[$k] === array_sum(array_column($s['vehicules'], $k)),
            $s[$k] . ' / ' . array_sum(array_column($s['mois'], $k)) . ' / ' . array_sum(array_column($s['vehicules'], $k)));
    }
    verifier("$cas : CA, total = mois = voitures", $s['ca'] === (float)array_sum(array_column($s['mois'], 'ca')) && $s['ca'] === (float)array_sum(array_column($s['vehicules'], 'ca')));
    foreach (array_merge([$s], $s['mois'], $s['vehicules']) as $x) {
        if (($x['occupation'] ?? 0) > 1 || ($x['occupation_prevue'] ?? 0) > 1) verifier("$cas : jamais plus de 100 %", false, json_encode($x['occupation']));
    }
};

titre('Migration 010 : seulement ce qui était enregistré');
verifier('entrée = création de la fiche, sortie = date du journal, sinon vide',
    $un("SELECT GROUP_CONCAT(CONCAT_WS('/', date_entree, COALESCE(date_sortie, '?')) ORDER BY immatriculation) FROM vehicules WHERE immatriculation LIKE 'MIG-%'") === '2025-02-01/2025-09-30,2025-03-01/?');
verifier('retour réel = état des lieux, sinon vide',
    $un("SELECT GROUP_CONCAT(COALESCE(DATE(r.rendue_at), '?') ORDER BY r.date_debut) FROM reservations r JOIN vehicules v ON v.id = r.id_vehicule WHERE v.immatriculation = 'MIG-1'") === '2025-04-03,?');

titre('BUG 04 : retour anticipé puis nouvelle location');
$ag = $nouvelle();
$v = $voiture($ag);
$entree($v, '2025-01-01');
$r1 = $resa($v, $c, '2025-03-10', '2025-03-12', 'validee');
$etat($r1, 'depart', '2025-03-10');
$etat($r1, 'retour', '2025-03-10');
$rendue($r1, '2025-03-10');
$rendue($resa($v, $c2, '2025-03-11', '2025-03-12', 'validee'), '2025-03-12');
$s = $stats($ag, '2025-03-10', '2025-03-12');
verifier('occupation de 100 %, pas 166 %', $s['occupation'] === 1, (string)$s['occupation']);
verifier('3 jours occupés sur 3, 5 jours facturés', $s['jours_occupes'] === 3 && $s['capacite'] === 3 && $s['jours_factures'] === 5);
verifier('le CA des contrats reste entier', $s['ca'] === 1500.0, (string)$s['ca']);
$coherent('retour anticipé', $s);
$ag = $nouvelle();
$v = $voiture($ag);
$entree($v, '2025-01-01');
$rendue($resa($v, $c, '2025-03-10', '2025-03-12', 'validee'), '2025-03-11');
$rendue($resa($v, $c2, '2025-03-11', '2025-03-13', 'validee'), '2025-03-13');
$s = $stats($ag, '2025-03-10', '2025-03-13');
verifier('rendue et relouée le même jour : ce jour compte une fois', $s['jours_occupes'] === 4 && $s['occupation'] === 1, (string)$s['jours_occupes']);

titre('Retard, départ réel, retour inconnu');
$ag = $nouvelle();
$v = $voiture($ag);
$entree($v, '2025-01-01');
$r = $resa($v, $c, '2025-05-10', '2025-05-12', 'validee');
$etat($r, 'depart', '2025-05-09');
$rendue($r, '2025-05-15');
$s = $stats($ag, '2025-05-01', '2025-05-31');
verifier('parti un jour plus tôt, rendu trois jours en retard : 7 jours occupés, 3 facturés', $s['jours_occupes'] === 7 && $s['jours_factures'] === 3, $s['jours_occupes'] . '/' . $s['jours_factures']);
$r = $resa($v, $c, '2025-05-20', '2025-05-22', 'terminee');
$s = $stats($ag, '2025-05-01', '2025-05-31');
verifier('retour jamais noté (anciennes données) : la date prévue', $s['jours_occupes'] === 10, (string)$s['jours_occupes']);
$rendue($r, '2025-05-28');
$s = $stats($ag, '2025-05-01', '2025-05-31');
verifier('« rendue » cliqué en retard, sans état des lieux : pas plus que le contrat', $s['jours_occupes'] === 10, (string)$s['jours_occupes']);
$coherent('retards', $s);

titre('BUG 05 : voiture retirée du parc');
$ag = $nouvelle();
[$v1, $v2] = [$voiture($ag), $voiture($ag)];
foreach ([$v1, $v2] as $v) {
    $entree($v, '2025-01-01');
    $r = $resa($v, $c, '2025-01-10', '2025-07-28', 'validee');    // 200 days
    $rendue($r, '2025-07-28');
}
$avant = $stats($ag, '2025-01-01', '2025-12-31');
verifier('avant : 400 jours sur 730', $avant['jours_occupes'] === 400 && $avant['capacite'] === 730, $avant['jours_occupes'] . '/' . $avant['capacite']);
retirer_vehicule($pdo, $ag, $v2);
$s = $stats($ag, '2025-01-01', '2025-12-31');
verifier('retirée aujourd\'hui : l\'année 2025 ne change pas', $s['jours_occupes'] === 400 && $s['capacite'] === 730 && $s['ca'] === $avant['ca'] && count($s['vehicules']) === 2, $s['jours_occupes'] . '/' . $s['capacite']);
verifier('date de sortie enregistrée', $un('SELECT date_sortie FROM vehicules WHERE id = ?', [$v2]) === $jour(0));
$faire("UPDATE vehicules SET date_sortie = '2025-08-31' WHERE id = ?", [$v2]);
$s = $stats($ag, '2025-01-01', '2025-12-31');
verifier('retirée le 31 août : 365 + 243 jours possibles', $s['capacite'] === 608, (string)$s['capacite']);
$coherent('archivage', $s);
$faire('UPDATE vehicules SET date_sortie = NULL WHERE id = ?', [$v2]);
$s = $stats($ag, '2025-01-01', '2025-12-31');
verifier('date de sortie inconnue : jusqu\'à la dernière location (209 jours), et signalé', $s['capacite'] === 365 + 209 && $s['sorties_inconnues'] === 1, (string)$s['capacite']);
$s = $stats($ag, '2026-01-01', '2026-01-31');
verifier('plus dans le parc l\'année suivante', $s['capacite'] === 31 && count($s['vehicules']) === 1, (string)$s['capacite']);

titre('Voiture ajoutée en cours d\'année');
$ag = $nouvelle();
$v = $voiture($ag);
$entree($v, '2025-07-01');
$s = $stats($ag, '2025-01-01', '2025-12-31');
verifier('184 jours possibles', $s['capacite'] === 184 && $s['occupation'] === 0, (string)$s['capacite']);
$rendue($resa($v, $c, '2025-06-21', '2025-06-30', 'validee'), '2025-06-30');
$s = $stats($ag, '2025-01-01', '2025-12-31');
verifier('une location plus ancienne prouve qu\'elle était là', $s['capacite'] === 194 && $s['jours_occupes'] === 10, (string)$s['capacite']);
$coherent('ajout', $s);

titre('Changement de mois, d\'année, année bissextile, heure du Maroc');
$ag = $nouvelle();
$v = $voiture($ag);
$entree($v, '2023-01-01');
$rendue($resa($v, $c, '2023-12-30', '2024-01-02', 'validee'), '2024-01-02');
$rendue($resa($v, $c, '2024-02-28', '2024-03-01', 'validee'), '2024-03-01');
$rendue($resa($v, $c, '2024-03-08', '2024-03-12', 'validee'), '2024-03-12');   // clock change of 10 March 2024
$rendue($resa($v, $c, '2024-04-12', '2024-04-16', 'validee'), '2024-04-16');   // clock change of 14 April 2024
$s = $stats($ag, '2024-01-01', '2024-12-31');
$mois = array_map(fn($m) => $m['jours_occupes'], $s['mois']);
verifier('2024 : 366 jours', $s['capacite'] === 366 && $s['nb_jours'] === 366);
verifier('chaque mois a ses jours', array_slice($mois, 0, 4) === [2, 2, 6, 5], json_encode($mois));
verifier('l\'année d\'avant a les siens', $stats($ag, '2023-01-01', '2023-12-31')['jours_occupes'] === 2);
verifier('CA au mois du départ', $stats($ag, '2023-01-01', '2023-12-31')['ca'] === 1200.0 && $s['mois'][0]['ca'] === 0.0);
$coherent('2024', $s);

titre('Agence vide, périodes vides, futur');
$s = $stats($nouvelle(), '2025-01-01', '2025-12-31');
verifier('sans voiture : pas de taux, pas d\'erreur', $s['occupation'] === null && $s['capacite'] === 0 && $s['vehicules'] === [] && $s['ca'] === 0.0);
$ag = $nouvelle();
$v = $voiture($ag);
$entree($v, $jour(-9));
$resa($v, $c, 1, 5, 'validee');
$s = $stats($ag, $jour(-9), $jour(10));
verifier('réservation à venir : dans la prévision, pas dans le réel', $s['jours_occupes'] === 0 && $s['capacite'] === 10 && $s['jours_prevus'] === 5 && $s['capacite_totale'] === 20, json_encode([$s['jours_occupes'], $s['capacite'], $s['jours_prevus'], $s['capacite_totale']]));
$r = $resa($v, $c, -3, -2, 'validee');
$etat($r, 'depart', -3);
verifier('voiture en retard : occupée jusqu\'à aujourd\'hui', $stats($ag, $jour(-9), $jour(0))['jours_occupes'] === 4);
$faire("INSERT INTO vehicule_blocages (id_agence, id_vehicule, date_debut, date_fin, motif) VALUES (?, ?, ?, ?, 'entretien')", [$ag, $v, $jour(-8), $jour(-7)]);
$s = $stats($ag, $jour(-9), $jour(0));
verifier('jours bloqués comptés à part, toujours dans les jours possibles', $s['jours_bloques'] === 2 && $s['capacite'] === 10);
$resa($v, $c, 6, 7, 'annulee');
$resa($v, $c, 6, 7, 'en_attente');
verifier('annulée et en attente : hors statistiques', $stats($ag, $jour(-9), $jour(10))['locations'] === 2);

titre('Page, tableau de bord et exports : mêmes chiffres');
$a = $agence('Export');
$v = $voiture($a['id'], ['modele' => 'Export']);
$annee = (int)date('Y') - 1;
$entree($v, "$annee-01-01");
$r = $resa($v, $c, "$annee-06-10", "$annee-06-14", 'validee');
$etat($r, 'depart', "$annee-06-10");
$rendue($r, "$annee-06-12");
$archive = $voiture($a['id'], ['modele' => 'Archivee']);
$entree($archive, "$annee-01-01");
$rendue($resa($archive, $c, "$annee-02-01", "$annee-02-02", 'validee'), "$annee-02-02");
retirer_vehicule($pdo, $a['id'], $archive);
$g = $nav($a['email']);
$s = $stats($a['id'], "$annee-01-01", "$annee-12-31");
$csv = fn(string $type) => array_map(fn($l) => str_getcsv($l, ';', '"', ''), array_filter(explode("\r\n", substr($g->get("admin/statistiques.php?export=$type&periode=$annee")->corps, 3))));
$resas = $csv('csv');
$montant = array_search('Montant du contrat (MAD)', $resas[0], true);
$total = array_sum(array_map(fn($l) => (float)str_replace(',', '.', $l[$montant]), array_slice($resas, 1)));
verifier('export des réservations : même CA', $total === $s['ca'] && $total === 2100.0, (string)$total);
verifier('export des réservations : départ et retour réels', in_array("12/06/$annee", array_merge(...$resas), true));
$occ = $csv('occupation');
$ligneTotal = array_combine($occ[0], end($occ));
verifier('export de l\'occupation : mêmes jours', (int)$ligneTotal['Jours occupés'] === $s['jours_occupes'] && (int)$ligneTotal['Jours possibles'] === $s['capacite'] && (int)$ligneTotal['Jours facturés'] === $s['jours_factures'], json_encode($ligneTotal));
$page = $g->get("admin/statistiques.php?periode=$annee");
verifier('page : mêmes jours', $page->contient("{$s['jours_occupes']} jours occupés sur {$s['capacite']} possibles"));
verifier('page : la voiture retirée reste visible', $page->contient('Archivee') && $page->contient('retirée du parc'));
$resa($v, $c, date('Y-m-01'), date('Y-m-01'), 'terminee');
$m = $stats($a['id'], date('Y-m-01'), date('Y-m-t'));
verifier('tableau de bord : même CA que les statistiques du mois', $g->get('admin/index.php')->contient(money($m['ca'])) && stats_agence($pdo, $a['id'])['ca_mois'] === $m['ca']);

bilan();
