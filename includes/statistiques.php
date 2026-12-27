<?php
/**
 * FleetConnect - Sprint 11: agency statistics.
 * Counted bookings = confirmed or finished ('validee', 'terminee'), dated by their start day.
 * Counter bookings count in revenue and rented days; the requests and the acceptance rate are online only.
 * Days are clipped to the period, so a booking across two months counts in both.
 *
 * Sprint 21, three different things (docs/11-sprint21-stabilisation.md):
 * - billed days   : the days of the contract, even when the car came back early;
 * - occupied days : the days a car was really taken. One car on one day counts once, whatever the bookings;
 * - capacity      : the days each car was really in the fleet, archived cars included.
 * Real occupancy stops today; the forecast covers the whole period with the bookings already confirmed.
 */

const STATS_STATUTS = "('validee','terminee')";
/** SQL: who the client is. An account, or the phone number for a counter booking. */
const STATS_CLIENT = "COALESCE(CONCAT('u', r.id_utilisateur), CONCAT('t', r.client_tel))";
const PLANS_STATISTIQUES = ['Pro', 'Business'];   // offers that include statistics (see plan descriptions)
const STATUTS_VEHICULE = ['actif' => 'En location', 'maintenance' => 'Maintenance', 'archive' => 'Retirée du parc'];
const MOIS_COURTS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

/** Does this agency's offer include statistics? The super admin always sees them. */
function stats_autorisees(?array $abonnement): bool
{
    return has_role(ROLE_SUPER) || in_array($abonnement['plan_nom'] ?? '', PLANS_STATISTIQUES, true);
}

/**
 * Period from ?periode=: '12m' (default: the 12 months ending with the current month) or a year 'YYYY'
 * between 2020 and next year. Returns [key, label, first day, last day].
 */
function stats_periode(?string $valeur): array
{
    $annee = (int)date('Y');
    if ($valeur !== null && preg_match('/^\d{4}$/', $valeur) && (int)$valeur >= 2020 && (int)$valeur <= $annee + 1) {
        return [$valeur, "Année $valeur", new DateTimeImmutable("$valeur-01-01"), new DateTimeImmutable("$valeur-12-31")];
    }
    // Always midnight: a time of day would shift the day count (Morocco changes its clock during Ramadan)
    $fin = new DateTimeImmutable('last day of this month midnight');
    $debut = (new DateTimeImmutable('first day of this month midnight'))->modify('-11 months');
    return ['12m', '12 derniers mois', $debut, $fin];
}

/** Choices for the period menu: 12 months, then this year and the 2 previous ones. */
function stats_choix_periodes(): array
{
    $a = (int)date('Y');
    return ['12m' => '12 derniers mois', (string)$a => "Année $a", (string)($a - 1) => 'Année ' . ($a - 1), (string)($a - 2) => 'Année ' . ($a - 2)];
}

/** Day number of a Y-m-d date: plain whole numbers, so a clock change (Ramadan) can never add or lose a day. */
function jour_numero(string $date): int
{
    return intdiv(gmmktime(0, 0, 0, (int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4)), 86400);
}

/**
 * First and last day a counted booking really takes its car, as day numbers.
 * - from the first day of the contract (the car is kept for the client), or the real departure if it was earlier;
 * - to the real return when known. Without a departure report, never after the planned return;
 * - car still out: to the planned return, or today if it is late;
 * - finished, return date never recorded: the planned return, but not in the future.
 * $b: date_debut, date_fin, statut_reservation, partie_le, rendue_le (Y-m-d or null).
 */
function stats_jours_occupes(array $b, int $auj): array
{
    $debut = jour_numero($b['date_debut']);
    $fin   = jour_numero($b['date_fin']);
    if ($b['partie_le'] !== null) {
        $debut = min($debut, jour_numero($b['partie_le']));
    }
    if ($b['statut_reservation'] === 'terminee') {
        $retour = $b['rendue_le'] !== null ? jour_numero($b['rendue_le']) : min($fin, $auj);
        $fin = $b['partie_le'] !== null ? $retour : min($fin, $retour);
    } elseif ($b['partie_le'] !== null) {
        $fin = max($fin, $auj);
    }
    return [$debut, max($debut, $fin)];
}

function statistiques_agence(PDO $pdo, int $idAgence, DateTimeImmutable $debut, DateTimeImmutable $fin): array
{
    $p = [':agence' => $idAgence, ':debut' => $debut->format('Y-m-d'), ':fin' => $fin->format('Y-m-d')];

    // Totals (bookings that start in the period)
    $t = $pdo->prepare("SELECT COUNT(*) AS locations, COALESCE(SUM(r.prix_total), 0) AS ca, COALESCE(SUM(r.nb_jours), 0) AS jours_factures,
                               COALESCE(SUM(CASE WHEN r.statut_reservation = 'validee' AND r.date_debut > CURDATE() THEN r.prix_total END), 0) AS ca_a_venir,
                               COUNT(DISTINCT " . STATS_CLIENT . ") AS clients
                        FROM reservations r
                        WHERE r.id_agence = :agence AND r.statut_reservation IN " . STATS_STATUTS . " AND r.date_debut BETWEEN :debut AND :fin");
    $t->execute($p);
    $tot = $t->fetch();

    $d = $pdo->prepare("SELECT SUM(statut_reservation IN ('validee','terminee')) AS acceptees, SUM(statut_reservation = 'refusee') AS refusees,
                               SUM(statut_reservation = 'annulee') AS annulees, SUM(statut_reservation = 'en_attente') AS en_attente
                        FROM reservations WHERE id_agence = :agence AND origine = 'en_ligne' AND date_debut BETWEEN :debut AND :fin");
    $d->execute($p);
    $dem = array_map('intval', $d->fetch());

    $f = $pdo->prepare("SELECT COUNT(*) FROM (SELECT " . STATS_CLIENT . " AS client FROM reservations r
                        WHERE r.id_agence = :agence AND r.statut_reservation IN " . STATS_STATUTS . " AND r.date_debut BETWEEN :debut AND :fin
                        GROUP BY client HAVING COUNT(*) >= 2) x");
    $f->execute($p);
    $fideles = (int)$f->fetchColumn();

    $auj = jour_numero(date('Y-m-d'));
    $d1  = jour_numero($p[':debut']);
    $d2  = jour_numero($p[':fin']);

    // Months of the period, and the month of each day
    $mois = [];
    $moisDuJour = [];
    for ($m = $debut->modify('first day of this month midnight'); $m <= $fin; $m = $m->modify('first day of next month')) {
        $cle = $m->format('Y-m');
        $mois[$cle] = ['date' => $m, 'ca' => 0.0, 'locations' => 0, 'jours_factures' => 0,
                       'jours_occupes' => 0, 'capacite' => 0, 'jours_prevus' => 0, 'capacite_totale' => 0];
        $premier = jour_numero($m->format('Y-m-d'));
        for ($j = max($premier, $d1); $j < $premier + (int)$m->format('t') && $j <= $d2; $j++) {
            $moisDuJour[$j] = $cle;
        }
    }

    // Every counted booking of the agency: the oldest and latest ones also prove when a car was in the fleet
    $r = $pdo->prepare("SELECT r.id_vehicule, r.date_debut, r.date_fin, r.prix_total, r.statut_reservation, DATE(dep.created_at) AS partie_le, DATE(r.rendue_at) AS rendue_le
                        FROM reservations r LEFT JOIN etats_des_lieux dep ON dep.id_reservation = r.id AND dep.type = 'depart'
                        WHERE r.id_agence = ? AND r.statut_reservation IN " . STATS_STATUTS);
    $r->execute([$idAgence]);
    $occupes = $factures = $preuves = [];
    while ($b = $r->fetch()) {
        $id = (int)$b['id_vehicule'];
        [$a, $z] = stats_jours_occupes($b, $auj);
        $preuves[$id] = [min($preuves[$id][0] ?? $a, $a), max($preuves[$id][1] ?? $z, $z)];
        for ($j = max($a, $d1); $j <= min($z, $d2); $j++) {
            $occupes[$id][$j] = true;                        // a set: the same car on the same day counts once
        }
        for ($j = max(jour_numero($b['date_debut']), $d1), $x = min(jour_numero($b['date_fin']), $d2); $j <= $x; $j++) {
            $factures[$id] = ($factures[$id] ?? 0) + 1;
            $mois[$moisDuJour[$j]]['jours_factures']++;
        }
        if ($b['date_debut'] >= $p[':debut'] && $b['date_debut'] <= $p[':fin']) {
            $cle = substr($b['date_debut'], 0, 7);
            $mois[$cle]['ca'] += (float)$b['prix_total'];
            $mois[$cle]['locations']++;
        }
    }

    $bl = $pdo->prepare('SELECT id_vehicule, date_debut, date_fin FROM vehicule_blocages WHERE id_agence = :agence AND date_debut <= :fin AND date_fin >= :debut');
    $bl->execute($p);
    $bloques = [];
    foreach ($bl->fetchAll() as $b) {
        for ($j = max(jour_numero($b['date_debut']), $d1), $x = min(jour_numero($b['date_fin']), $d2, $auj); $j <= $x; $j++) {
            if (!isset($occupes[(int)$b['id_vehicule']][$j])) {
                $bloques[(int)$b['id_vehicule']][$j] = true;
            }
        }
    }

    // Per car: every car that was in the fleet during the period, archived ones included
    $v = $pdo->prepare("SELECT v.id, v.marque, v.modele, v.immatriculation, v.statut, COALESCE(v.date_entree, DATE(v.created_at)) AS entree, v.date_sortie,
                               COUNT(r.id) AS locations, COALESCE(SUM(r.prix_total), 0) AS ca
                        FROM vehicules v
                        LEFT JOIN reservations r ON r.id_vehicule = v.id AND r.statut_reservation IN " . STATS_STATUTS . "
                             AND r.date_debut BETWEEN :debut AND :fin
                        WHERE v.id_agence = :agence
                        GROUP BY v.id ORDER BY ca DESC, v.marque, v.modele, v.id");
    $v->execute($p);
    $vehicules = [];
    $somme = ['jours_factures' => 0, 'jours_occupes' => 0, 'capacite' => 0, 'jours_prevus' => 0, 'capacite_totale' => 0, 'jours_bloques' => 0];
    $sortiesInconnues = 0;
    foreach ($v->fetchAll() as $x) {
        $id = (int)$x['id'];
        // A booking older than the entry date, or later than the exit date, proves the car was there
        $entree = min(jour_numero($x['entree']), $preuves[$id][0] ?? PHP_INT_MAX);
        $sortie = null;
        $x['sortie_inconnue'] = false;
        if ($x['statut'] === 'archive') {
            $x['sortie_inconnue'] = $x['date_sortie'] === null;
            // Exit date never recorded: only the days up to the last known rental are counted, nothing is supposed after it
            $sortie = max($x['date_sortie'] !== null ? jour_numero($x['date_sortie']) : PHP_INT_MIN, $preuves[$id][1] ?? PHP_INT_MIN);
        }
        $x += ['jours_factures' => $factures[$id] ?? 0, 'jours_occupes' => 0, 'capacite' => 0, 'jours_prevus' => 0, 'capacite_totale' => 0,
               'jours_bloques' => count($bloques[$id] ?? [])];
        for ($j = max($entree, $d1), $z = min($sortie ?? $d2, $d2); $j <= $z; $j++) {
            $pris = isset($occupes[$id][$j]) ? 1 : 0;
            $cle  = $moisDuJour[$j];
            foreach ($j <= $auj ? ['jours_prevus' => $pris, 'capacite_totale' => 1, 'jours_occupes' => $pris, 'capacite' => 1]
                                : ['jours_prevus' => $pris, 'capacite_totale' => 1] as $k => $n) {
                $x[$k] += $n;
                $mois[$cle][$k] += $n;
            }
        }
        if ($x['capacite_totale'] === 0 && (int)$x['locations'] === 0) {
            continue;                                        // not in the fleet during this period
        }
        foreach ($somme as $k => $_) {
            $somme[$k] += $x[$k];
        }
        $sortiesInconnues += $x['sortie_inconnue'] ? 1 : 0;
        $vehicules[] = stats_taux($x);
    }

    $traitees = $dem['acceptees'] + $dem['refusees'];
    return stats_taux($somme) + [
        'ca'            => (float)$tot['ca'],
        'ca_a_venir'    => (float)$tot['ca_a_venir'],
        'locations'     => (int)$tot['locations'],
        'panier'        => $tot['locations'] ? (float)$tot['ca'] / (int)$tot['locations'] : 0.0,
        'duree'         => $tot['locations'] ? (int)$tot['jours_factures'] / (int)$tot['locations'] : 0.0,
        'acceptation'   => $traitees ? $dem['acceptees'] / $traitees : null,
        'demandes'      => $dem,
        'clients'       => (int)$tot['clients'],
        'fideles'       => $fideles,
        'mois'          => array_values(array_map('stats_taux', $mois)),
        'vehicules'     => $vehicules,
        'nb_jours'      => $d2 - $d1 + 1,
        'sorties_inconnues' => $sortiesInconnues,
    ];
}

/** Add 'occupation' (real, up to today) and 'occupation_prevue' (whole period); null when there was no car to rent. */
function stats_taux(array $x): array
{
    $x['occupation']        = $x['capacite'] ? $x['jours_occupes'] / $x['capacite'] : null;
    $x['occupation_prevue'] = $x['capacite_totale'] ? $x['jours_prevus'] / $x['capacite_totale'] : null;
    return $x;
}

function pourcent(?float $x): string
{
    return $x === null ? '—' : number_format($x * 100, 0, ',', "\u{202F}") . "\u{00A0}%";
}

/** A CSV cell that a spreadsheet will never run as a formula. */
function csv_cellule(string $v): string
{
    if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false) {
        $v = "'" . $v;
    }
    return '"' . str_replace('"', '""', $v) . '"';
}

/** Download the bookings of the period (all statuses) as CSV for Excel: ';' and UTF-8 with BOM. */
function stats_export_csv(PDO $pdo, int $idAgence, DateTimeImmutable $debut, DateTimeImmutable $fin, string $nomAgence): void
{
    $stmt = $pdo->prepare("SELECT r.id, r.origine, COALESCE(u.nom, r.client_nom) AS client, COALESCE(u.telephone, r.client_tel) AS telephone, CONCAT(v.marque, ' ', v.modele) AS voiture, v.immatriculation,
                                  r.date_debut, r.date_fin, r.nb_jours, r.prix_total, r.statut_reservation, DATE(dep.created_at) AS partie_le, DATE(r.rendue_at) AS rendue_le
                           FROM reservations r LEFT JOIN utilisateurs u ON u.id = r.id_utilisateur JOIN vehicules v ON v.id = r.id_vehicule
                           LEFT JOIN etats_des_lieux dep ON dep.id_reservation = r.id AND dep.type = 'depart'
                           WHERE r.id_agence = :agence AND r.date_debut BETWEEN :debut AND :fin ORDER BY r.date_debut, r.id");
    $stmt->execute([':agence' => $idAgence, ':debut' => $debut->format('Y-m-d'), ':fin' => $fin->format('Y-m-d')]);
    $lignes = [['N°', 'Client', 'Téléphone', 'Voiture', 'Immatriculation', 'Début', 'Fin', 'Jours facturés', 'Montant du contrat (MAD)', 'Statut', 'Origine', 'Départ réel', 'Retour réel']];
    foreach ($stmt as $r) {
        $lignes[] = [(string)$r['id'], $r['client'], (string)$r['telephone'], $r['voiture'], $r['immatriculation'],
                     date_fr($r['date_debut']), date_fr($r['date_fin']), (string)$r['nb_jours'],
                     number_format((float)$r['prix_total'], 2, ',', ''), STATUTS_AGENCE[$r['statut_reservation']] ?? $r['statut_reservation'],
                     $r['origine'] === 'comptoir' ? 'Comptoir' : 'En ligne',
                     $r['partie_le'] !== null ? date_fr($r['partie_le']) : '', $r['rendue_le'] !== null ? date_fr($r['rendue_le']) : ''];
    }
    csv_envoyer('reservations', $lignes, $debut, $fin, $nomAgence);
}

/** Download the days and occupancy of each car, with the same figures as the page. $s = statistiques_agence(). */
function stats_export_occupation(array $s, DateTimeImmutable $debut, DateTimeImmutable $fin, string $nomAgence): void
{
    $taux = fn(?float $x) => $x === null ? '' : number_format($x * 100, 2, ',', '');
    $ligne = fn(string $nom, string $immat, string $statut, array $x) => [$nom, $immat, $statut, (string)$x['locations'], number_format((float)$x['ca'], 2, ',', ''),
        (string)$x['jours_factures'], (string)$x['jours_occupes'], (string)$x['jours_bloques'], (string)$x['capacite'], $taux($x['occupation']),
        (string)$x['jours_prevus'], (string)$x['capacite_totale'], $taux($x['occupation_prevue'])];
    $lignes = [['Voiture', 'Immatriculation', 'Statut', 'Locations', 'CA des contrats (MAD)', 'Jours facturés', 'Jours occupés', 'Jours bloqués', 'Jours possibles',
                'Occupation réelle (%)', 'Jours prévus', 'Jours possibles sur la période', 'Occupation prévue (%)']];
    foreach ($s['vehicules'] as $v) {
        $lignes[] = $ligne($v['marque'] . ' ' . $v['modele'], $v['immatriculation'], STATUTS_VEHICULE[$v['statut']], $v);
    }
    $lignes[] = $ligne('Total', '', '', $s);
    csv_envoyer('occupation', $lignes, $debut, $fin, $nomAgence);
}

/** Send rows as a CSV file for Excel. */
function csv_envoyer(string $type, array $lignes, DateTimeImmutable $debut, DateTimeImmutable $fin, string $nomAgence): void
{
    $fichier = $type . '-' . slugifier($nomAgence) . '-' . $debut->format('Ymd') . '-' . $fin->format('Ymd') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fichier . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\u{FEFF}");
    foreach ($lignes as $l) {
        fwrite($out, implode(';', array_map('csv_cellule', $l)) . "\r\n");
    }
    fclose($out);
}
