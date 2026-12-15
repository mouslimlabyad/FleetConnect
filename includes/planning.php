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
 * Cars of the agency (not archived) and their bookings that overlap the window.
 * Returns ['vehicules' => [...], 'jours' => [DateTimeImmutable...], 'cases' => [idVehicule => [Y-m-d => booking|null]]].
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

    $r = $pdo->prepare("SELECT r.id, r.id_vehicule, r.date_debut, r.date_fin, r.statut_reservation, u.nom AS client_nom
                        FROM reservations r JOIN utilisateurs u ON u.id = r.id_utilisateur
                        WHERE r.id_agence = :agence AND r.statut_reservation IN ('en_attente','validee','terminee')
                          AND r.date_debut <= :fin AND r.date_fin >= :debut
                        ORDER BY r.date_debut");
    $r->execute([':agence' => $idAgence, ':fin' => $fin->format('Y-m-d'), ':debut' => $debut->format('Y-m-d')]);

    $cases = [];
    foreach ($vehicules as $veh) {
        $cases[(int)$veh['id']] = array_fill_keys(array_map(fn($j) => $j->format('Y-m-d'), $jours), null);
    }
    foreach ($r->fetchAll() as $b) {
        $id = (int)$b['id_vehicule'];
        if (!isset($cases[$id])) continue;
        foreach ($cases[$id] as $jour => $deja) {
            if ($jour >= $b['date_debut'] && $jour <= $b['date_fin'] && $deja === null) {
                $cases[$id][$jour] = $b;
            }
        }
    }
    return ['vehicules' => $vehicules, 'jours' => $jours, 'cases' => $cases];
}

/**
 * Group consecutive days of the same booking into one bar: [[booking|null, length], ...].
 */
function planning_segments(array $ligne): array
{
    $segments = [];
    foreach ($ligne as $jour => $b) {
        $cle = $b['id'] ?? null;
        $dernier = count($segments) - 1;
        if ($dernier >= 0 && ($segments[$dernier][0]['id'] ?? null) === $cle && $cle !== null) {
            $segments[$dernier][1]++;
        } else {
            $segments[] = [$b, 1];
        }
    }
    return $segments;
}
