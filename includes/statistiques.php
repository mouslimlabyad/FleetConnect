<?php
/**
 * FleetConnect - Sprint 11: agency statistics.
 * Counted bookings = confirmed or finished ('validee', 'terminee'), dated by their start day.
 * Counter bookings count in revenue and rented days; the requests and the acceptance rate are online only.
 * Rented days are clipped to the period, so a booking across two months counts in both.
 */

const STATS_STATUTS = "('validee','terminee')";
/** SQL: who the client is. An account, or the phone number for a counter booking. */
const STATS_CLIENT = "COALESCE(CONCAT('u', r.id_utilisateur), CONCAT('t', r.client_tel))";
const PLANS_STATISTIQUES = ['Pro', 'Business'];   // offers that include statistics (see plan descriptions)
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

    // Per month: revenue by start month, rented days clipped to each month (computed in PHP below)
    $mois = [];
    for ($m = $debut->modify('first day of this month midnight'); $m <= $fin; $m = $m->modify('first day of next month')) {
        $mois[$m->format('Y-m')] = ['date' => $m, 'ca' => 0.0, 'locations' => 0, 'jours' => 0];
    }
    $r = $pdo->prepare("SELECT r.id_vehicule, r.date_debut, r.date_fin, r.prix_total FROM reservations r
                        WHERE r.id_agence = :agence AND r.statut_reservation IN " . STATS_STATUTS . "
                          AND r.date_debut <= :fin AND r.date_fin >= :debut");
    $r->execute($p);
    $parVehiculeJours = [];
    $joursLoues = 0;
    foreach ($r->fetchAll() as $b) {
        $cle = substr($b['date_debut'], 0, 7);
        if (isset($mois[$cle]) && $b['date_debut'] >= $p[':debut']) {
            $mois[$cle]['ca'] += (float)$b['prix_total'];
            $mois[$cle]['locations']++;
        }
        $a = max(new DateTimeImmutable($b['date_debut']), $debut);
        $z = min(new DateTimeImmutable($b['date_fin']), $fin);
        for ($j = $a; $j <= $z; $j = $j->modify('+1 day')) {
            $mois[$j->format('Y-m')]['jours']++;
            $joursLoues++;
            $parVehiculeJours[(int)$b['id_vehicule']] = ($parVehiculeJours[(int)$b['id_vehicule']] ?? 0) + 1;
        }
    }

    // Per car (every car not archived, even with no booking)
    $v = $pdo->prepare("SELECT v.id, v.marque, v.modele, v.immatriculation, v.statut,
                               COUNT(r.id) AS locations, COALESCE(SUM(r.prix_total), 0) AS ca
                        FROM vehicules v
                        LEFT JOIN reservations r ON r.id_vehicule = v.id AND r.statut_reservation IN " . STATS_STATUTS . "
                             AND r.date_debut BETWEEN :debut AND :fin
                        WHERE v.id_agence = :agence AND v.statut <> 'archive'
                        GROUP BY v.id ORDER BY ca DESC, v.marque, v.modele");
    $v->execute($p);
    $nbJoursPeriode = (int)round(((new DateTime($fin->format('Y-m-d'), new DateTimeZone('UTC')))->getTimestamp()
                                   - (new DateTime($debut->format('Y-m-d'), new DateTimeZone('UTC')))->getTimestamp()) / 86400) + 1;
    $vehicules = array_map(function ($x) use ($parVehiculeJours, $nbJoursPeriode) {
        $x['jours'] = $parVehiculeJours[(int)$x['id']] ?? 0;
        $x['occupation'] = $nbJoursPeriode ? $x['jours'] / $nbJoursPeriode : 0;
        return $x;
    }, $v->fetchAll());

    $capacite = count($vehicules) * $nbJoursPeriode;
    $traitees = $dem['acceptees'] + $dem['refusees'];
    return [
        'ca'            => (float)$tot['ca'],
        'ca_a_venir'    => (float)$tot['ca_a_venir'],
        'locations'     => (int)$tot['locations'],
        'panier'        => $tot['locations'] ? (float)$tot['ca'] / (int)$tot['locations'] : 0.0,
        'duree'         => $tot['locations'] ? (int)$tot['jours_factures'] / (int)$tot['locations'] : 0.0,
        'jours_loues'   => $joursLoues,
        'occupation'    => $capacite ? $joursLoues / $capacite : 0.0,
        'acceptation'   => $traitees ? $dem['acceptees'] / $traitees : null,
        'demandes'      => $dem,
        'clients'       => (int)$tot['clients'],
        'fideles'       => $fideles,
        'mois'          => array_values($mois),
        'vehicules'     => $vehicules,
        'nb_jours'      => $nbJoursPeriode,
    ];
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
                                  r.date_debut, r.date_fin, r.nb_jours, r.prix_total, r.statut_reservation
                           FROM reservations r LEFT JOIN utilisateurs u ON u.id = r.id_utilisateur JOIN vehicules v ON v.id = r.id_vehicule
                           WHERE r.id_agence = :agence AND r.date_debut BETWEEN :debut AND :fin ORDER BY r.date_debut, r.id");
    $stmt->execute([':agence' => $idAgence, ':debut' => $debut->format('Y-m-d'), ':fin' => $fin->format('Y-m-d')]);
    $fichier = 'reservations-' . slugifier($nomAgence) . '-' . $debut->format('Ymd') . '-' . $fin->format('Ymd') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $fichier . '"');
    header('Cache-Control: no-store');
    $out = fopen('php://output', 'w');
    fwrite($out, "\u{FEFF}");
    $lignes = [['N°', 'Client', 'Téléphone', 'Voiture', 'Immatriculation', 'Début', 'Fin', 'Jours', 'Montant (MAD)', 'Statut', 'Origine']];
    foreach ($stmt as $r) {
        $lignes[] = [(string)$r['id'], $r['client'], (string)$r['telephone'], $r['voiture'], $r['immatriculation'],
                     date('d/m/Y', strtotime($r['date_debut'])), date('d/m/Y', strtotime($r['date_fin'])), (string)$r['nb_jours'],
                     number_format((float)$r['prix_total'], 2, ',', ''), STATUTS_AGENCE[$r['statut_reservation']] ?? $r['statut_reservation'],
                     $r['origine'] === 'comptoir' ? 'Comptoir' : 'En ligne'];
    }
    foreach ($lignes as $l) {
        fwrite($out, implode(';', array_map('csv_cellule', $l)) . "\r\n");
    }
    fclose($out);
}
