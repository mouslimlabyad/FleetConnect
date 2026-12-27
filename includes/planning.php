<?php
/**
 * FleetConnect - Sprint 9: fleet calendar (one row per car, one column per day).
 */

const PLANNING_JOURS = 14;

/** First day shown: the ?debut= date if valid, else today. Never more than a year away. */
function planning_debut(?string $valeur): DateTimeImmutable
{
    $d = parse_date($valeur);
    $min = new DateTimeImmutable('today -1 year');
    $max = new DateTimeImmutable('today +1 year');
    return ($d && $d >= $min && $d <= $max) ? $d : new DateTimeImmutable('today');
}

/**
 * Cars of the agency (not archived), their bookings and blocked dates that overlap the window.
 * Returns ['vehicules' => [...], 'jours' => [DateTimeImmutable...], 'cases' => [idVehicule => [Y-m-d => booking|block|null]]].
 */
function planning_agence(PDO $pdo, int $idAgence, DateTimeImmutable $debut, int $nbJours = PLANNING_JOURS): array
{
    $fin = $debut->modify('+' . ($nbJours - 1) . ' days');
    $jours = [];
    for ($i = 0; $i < $nbJours; $i++) {
        $jours[] = $debut->modify("+$i days");
    }

    $v = $pdo->prepare("SELECT id, marque, modele, immatriculation, statut FROM vehicules
                        WHERE id_agence = ? AND statut <> 'archive' ORDER BY statut = 'actif' DESC, marque, modele");
    $v->execute([$idAgence]);
    $vehicules = $v->fetchAll();

    // Finished bookings come last: a car returned early can be rented again on the days left.
    // 'du' and 'au' are the days shown: the real departure when it was earlier, the real return when it is known.
    $r = $pdo->prepare("SELECT * FROM (
            SELECT r.id, r.id_vehicule, r.date_debut, r.date_fin, COALESCE(u.nom, r.client_nom) AS client_nom,
                   IF(" . sql_reservation_sortie('r') . ", 'en_cours', r.statut_reservation) AS statut_reservation,
                   LEAST(r.date_debut, COALESCE(DATE(dep.created_at), r.date_debut)) AS du,
                   IF(r.statut_reservation = 'terminee' AND r.rendue_at IS NOT NULL,
                      GREATEST(r.date_debut, IF(dep.id IS NULL, LEAST(r.date_fin, DATE(r.rendue_at)), DATE(r.rendue_at))), r.date_fin) AS au
            FROM reservations r LEFT JOIN utilisateurs u ON u.id = r.id_utilisateur
            LEFT JOIN etats_des_lieux dep ON dep.id_reservation = r.id AND dep.type = 'depart'
            WHERE r.id_agence = :agence AND r.statut_reservation IN ('en_attente','validee','terminee')) x
        WHERE x.du <= :fin AND x.au >= :debut
        ORDER BY FIELD(x.statut_reservation, 'en_cours', 'validee', 'en_attente', 'terminee'), x.du");
    $r->execute([':agence' => $idAgence, ':fin' => $fin->format('Y-m-d'), ':debut' => $debut->format('Y-m-d')]);

    $cases = [];
    foreach ($vehicules as $veh) {
        $cases[(int)$veh['id']] = array_fill_keys(array_map(fn($j) => $j->format('Y-m-d'), $jours), null);
    }
    foreach ($r->fetchAll() as $b) {
        $id = (int)$b['id_vehicule'];
        if (!isset($cases[$id])) continue;
        foreach ($cases[$id] as $jour => $deja) {
            if ($jour >= $b['du'] && $jour <= $b['au'] && $deja === null) {
                $cases[$id][$jour] = $b;
            }
        }
    }
    // Blocked dates, shown over a finished booking (car returned early) but never over another one
    $bloc = $pdo->prepare("SELECT id, id_vehicule, date_debut, date_fin, motif, 'blocage' AS statut_reservation FROM vehicule_blocages
                           WHERE id_agence = ? AND date_debut <= ? AND date_fin >= ?");
    $bloc->execute([$idAgence, $fin->format('Y-m-d'), $debut->format('Y-m-d')]);
    foreach ($bloc->fetchAll() as $b) {
        foreach ($cases[(int)$b['id_vehicule']] ?? [] as $jour => $deja) {
            if ($jour >= $b['date_debut'] && $jour <= $b['date_fin'] && ($deja === null || $deja['statut_reservation'] === 'terminee')) {
                $cases[(int)$b['id_vehicule']][$jour] = $b;
            }
        }
    }
    // Late returns: the car stays taken after its planned return (its real return date is unknown).
    // Up to today it hides the next booking, which cannot have left; after today, that booking stays visible
    $retards = $pdo->prepare("SELECT r.id, r.id_vehicule, r.date_debut, r.date_fin, 'retard' AS statut_reservation, COALESCE(u.nom, r.client_nom) AS client_nom
                              FROM reservations r LEFT JOIN utilisateurs u ON u.id = r.id_utilisateur
                              WHERE r.id_agence = :agence AND " . sql_reservation_en_retard('r', ':auj') . " ORDER BY r.date_fin DESC");
    $retards->execute([':agence' => $idAgence, ':auj' => date('Y-m-d')]);
    foreach ($retards->fetchAll() as $b) {
        foreach ($cases[(int)$b['id_vehicule']] ?? [] as $jour => $deja) {
            if ($jour > $b['date_fin'] && ($jour <= date('Y-m-d') || $deja === null || $deja['statut_reservation'] === 'terminee')) {
                $cases[(int)$b['id_vehicule']][$jour] = $b;
            }
        }
    }
    return ['vehicules' => $vehicules, 'jours' => $jours, 'cases' => $cases];
}

/** Status names in the calendar: the agency's names, plus what is computed. */
const STATUTS_PLANNING = STATUTS_AGENCE + ['en_cours' => 'Voiture chez le client', 'retard' => 'En retard, pas encore rendue'];

/**
 * Group consecutive days of the same booking into one bar: [[booking|null, length], ...].
 */
function planning_segments(array $ligne): array
{
    $segments = [];
    foreach ($ligne as $jour => $b) {
        $cle = $b !== null ? $b['id'] . $b['statut_reservation'] : null;
        $dernier = count($segments) - 1;
        if ($dernier >= 0 && $cle !== null && $segments[$dernier][0] !== null
            && $segments[$dernier][0]['id'] . $segments[$dernier][0]['statut_reservation'] === $cle) {
            $segments[$dernier][1]++;
        } else {
            $segments[] = [$b, 1];
        }
    }
    return $segments;
}
