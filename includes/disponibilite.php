<?php
/**
 * FleetConnect - Sprint 21: one place for "is this car free?".
 * The catalogue, the car page, the API, the counter, the confirmation and the handover all use these rules.
 *
 * A car is taken on a day when:
 *   - a pending or confirmed booking covers that day;
 *   - it left (departure report) and is not back: from the day it really left to its planned return,
 *     and for every later day once it is late (its return date is then unknown);
 *   - the agency blocked that day.
 * The manual status (maintenance, archive) is checked apart, on the locked row, before any commitment.
 *
 * Lock order, everywhere: the car first, then the booking. The first query of the transaction is the lock,
 * so everything read afterwards is up to date.
 */

/** Refusal shown to the agency, with the internal page (without BASE_URL) of what is in the way, or null. */
final class ConflitException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $lien = null)
    {
        parent::__construct($message);
    }
}

/** Days before the start of a booking when a car that is late becomes a conflict to solve. */
const RETARD_ALERTE_JOURS = 3;

/* ---------- SQL conditions ---------- */

/** SQL condition: the car of this confirmed booking left and is not back (no return report). */
function sql_reservation_sortie(string $alias): string
{
    return "($alias.statut_reservation = 'validee'
        AND EXISTS (SELECT 1 FROM etats_des_lieux dep WHERE dep.id_reservation = $alias.id AND dep.type = 'depart')
        AND NOT EXISTS (SELECT 1 FROM etats_des_lieux ret WHERE ret.id_reservation = $alias.id AND ret.type = 'retour'))";
}

/** SQL condition: same, and the planned return date is past. $param = today, used once. */
function sql_reservation_en_retard(string $alias, string $param): string
{
    return "($alias.date_fin < $param AND " . sql_reservation_sortie($alias) . ')';
}

/** SQL condition: the car is out of the agency right now. $alias is the vehicles table alias. */
function sql_voiture_sortie(string $alias): string
{
    return "EXISTS (SELECT 1 FROM reservations rs WHERE rs.id_vehicule = $alias.id AND " . sql_reservation_sortie('rs') . ')';
}

/**
 * SQL condition: the car is rented today, either a confirmed booking covers today or it is out of the agency.
 * $param is used once, bound to today's date (Y-m-d).
 */
function sql_voiture_louee_maintenant(string $alias, string $param): string
{
    return "(EXISTS (
        SELECT 1 FROM reservations rl
        WHERE rl.id_vehicule = $alias.id
          AND rl.statut_reservation = 'validee'
          AND $param BETWEEN rl.date_debut AND rl.date_fin)
        OR " . sql_voiture_sortie($alias) . ')';
}

/**
 * SQL condition: the car is taken on at least one day between $debut and $fin (both included, Y-m-d).
 * Returns [sql, parameters]. $alias is the vehicles table alias, $prefixe starts the placeholder names,
 * $sauf is a booking to ignore (the one being confirmed, handed over or changed).
 */
function condition_occupee(string $alias, string $debut, string $fin, string $prefixe = 'occ', ?int $sauf = null): array
{
    $p = [":{$prefixe}_fin1" => $fin, ":{$prefixe}_debut1" => $debut, ":{$prefixe}_fin2" => $fin, ":{$prefixe}_debut2" => $debut,
          ":{$prefixe}_auj" => date('Y-m-d'), ":{$prefixe}_fin3" => $fin, ":{$prefixe}_debut3" => $debut];
    $autre = '';
    if ($sauf !== null) {
        $autre = " AND ro.id <> :{$prefixe}_sauf";
        $p[":{$prefixe}_sauf"] = $sauf;
    }
    return ["(EXISTS (
            SELECT 1 FROM reservations ro
            WHERE ro.id_vehicule = $alias.id AND ro.statut_reservation IN ('en_attente','validee')$autre
              AND ((ro.date_debut <= :{$prefixe}_fin1 AND ro.date_fin >= :{$prefixe}_debut1)
                   OR (EXISTS (SELECT 1 FROM etats_des_lieux de WHERE de.id_reservation = ro.id AND de.type = 'depart' AND DATE(de.created_at) <= :{$prefixe}_fin2)
                       AND " . sql_reservation_sortie('ro') . "
                       AND (ro.date_fin >= :{$prefixe}_debut2 OR ro.date_fin < :{$prefixe}_auj))))
        OR EXISTS (
            SELECT 1 FROM vehicule_blocages vb
            WHERE vb.id_vehicule = $alias.id AND vb.date_debut <= :{$prefixe}_fin3 AND vb.date_fin >= :{$prefixe}_debut3))", $p];
}

/* ---------- Checks on one car ---------- */

/** Is the car free on the whole period? Same rule as the catalogue. $sauf: booking to ignore. */
function vehicule_disponible(PDO $pdo, int $idVehicule, string $debut, string $fin, ?int $sauf = null): bool
{
    [$occupee, $p] = condition_occupee('v', $debut, $fin, 'occ', $sauf);
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM vehicules v WHERE v.id = :id AND $occupee");
    $stmt->execute([':id' => $idVehicule] + $p);
    return (int)$stmt->fetchColumn() === 0;
}

/**
 * What takes the car during the period, explained to the agency with the page to open, or null when it is free.
 * $sauf: booking to ignore. $demandes = false ignores the requests not answered yet.
 * $retards = false ignores a late car outside its planned dates (blocking later dates stays possible).
 * Never shown to clients: they only read "not free on these dates".
 */
function obstacle_periode(PDO $pdo, int $idVehicule, string $debut, string $fin, ?int $sauf = null, bool $demandes = true, bool $retards = true): ?ConflitException
{
    $today = date('Y-m-d');
    $stmt = $pdo->prepare("SELECT r.id, r.date_debut, r.date_fin, r.statut_reservation, DATE(dep.created_at) AS partie_le
                           FROM reservations r LEFT JOIN etats_des_lieux dep ON dep.id_reservation = r.id AND dep.type = 'depart'
                           WHERE r.id_vehicule = ? AND r.statut_reservation IN ('en_attente','validee') AND r.id <> ?
                             AND (r.date_fin >= ? OR dep.id IS NOT NULL) AND (r.date_debut <= ? OR dep.id IS NOT NULL)
                           ORDER BY dep.id IS NULL, r.date_debut, r.id");
    $stmt->execute([$idVehicule, $sauf ?? 0, $debut, $fin]);
    foreach ($stmt->fetchAll() as $r) {
        $periode = periode_libelle($r['date_debut'], $r['date_fin']);
        $dossier = 'admin/reservation.php?id=' . $r['id'];
        if ($r['partie_le'] !== null) {
            if ($r['date_fin'] < $today) {
                if ($retards || ($r['date_debut'] <= $fin && $r['date_fin'] >= $debut)) {
                    return new ConflitException('Cette voiture est en retard : elle est toujours chez le locataire précédent (retour prévu le '
                        . date_fr($r['date_fin']) . '). Enregistrez d\'abord son retour.', $dossier . '#retour');
                }
            } elseif (min($r['partie_le'], $r['date_debut']) <= $fin && $r['date_fin'] >= $debut) {
                return new ConflitException('Cette voiture est chez un locataire jusqu\'au ' . date_fr($r['date_fin']) . '. Attendez son retour ou choisissez une autre voiture.', $dossier);
            }
        } elseif ($r['statut_reservation'] === 'validee') {
            return new ConflitException("Une autre réservation occupe déjà cette période : la voiture est déjà réservée $periode.", $dossier);
        } elseif ($demandes) {
            return new ConflitException("Une demande en ligne occupe déjà cette voiture $periode. Répondez-y d'abord.",
                                        'admin/reservations.php?statut=en_attente#resa-' . $r['id']);
        }
    }
    $stmt = $pdo->prepare('SELECT id, date_debut, date_fin, motif FROM vehicule_blocages
                           WHERE id_vehicule = ? AND date_debut <= ? AND date_fin >= ? ORDER BY date_debut LIMIT 1');
    $stmt->execute([$idVehicule, $fin, $debut]);
    if ($b = $stmt->fetch()) {
        return new ConflitException('Cette voiture est bloquée ' . periode_libelle($b['date_debut'], $b['date_fin']) . ' (' . MOTIFS_BLOCAGE[$b['motif']]
            . '). Retirez le blocage ou choisissez une autre voiture.', 'admin/blocage.php?id=' . $b['id']);
    }
    return null;
}

/** Throws when the car is taken during the period (see obstacle_periode()). */
function refuser_si_occupee(PDO $pdo, int $idVehicule, string $debut, string $fin, ?int $sauf = null, bool $demandes = true, bool $retards = true): void
{
    if ($obstacle = obstacle_periode($pdo, $idVehicule, $debut, $fin, $sauf, $demandes, $retards)) {
        throw $obstacle;
    }
}

/** Throws when the car cannot be rented at all: in maintenance or taken out of the fleet. $v = the locked row. */
function refuser_si_immobilisee(array $v): void
{
    if ($v['statut'] === 'maintenance') {
        throw new ConflitException('Cette voiture est actuellement en maintenance. Remettez-la en location dans la flotte, ou choisissez une autre voiture.', 'admin/vehicules.php');
    }
    if ($v['statut'] !== 'actif') {
        throw new ConflitException('Cette voiture a été retirée du parc. Choisissez une autre voiture.');
    }
}

/* ---------- Locks ---------- */

/** Lock a car of this agency inside a transaction. Returns the row, or null (unknown, other agency, or archived unless $archive). */
function verrouiller_vehicule(PDO $pdo, int $idAgence, int $idVehicule, bool $archive = false): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM vehicules WHERE id = ? AND id_agence = ?' . ($archive ? '' : " AND statut <> 'archive'") . ' FOR UPDATE');
    $stmt->execute([$idVehicule, $idAgence]);
    return $stmt->fetch() ?: null;
}

/** Run $action in a transaction, rolled back on any error. */
function en_transaction(PDO $pdo, callable $action): mixed
{
    $pdo->beginTransaction();
    try {
        $resultat = $action();
        $pdo->commit();
        return $resultat;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/**
 * Run $action(car, booking) in a transaction, both rows locked and read again. $autreVoiture is locked too
 * (lowest id first, so two changes at the same moment cannot wait for each other).
 *
 * @throws ConflitException unknown booking, or changed by someone else in the meantime
 */
function avec_reservation_verrouillee(PDO $pdo, int $idAgence, int $idResa, callable $action, ?int $autreVoiture = null): mixed
{
    // Read before the transaction: inside, it would freeze what the next queries see
    $q = $pdo->prepare('SELECT id_vehicule FROM reservations WHERE id = ? AND id_agence = ?');
    $q->execute([$idResa, $idAgence]);
    $idVehicule = $q->fetchColumn();
    if ($idVehicule === false) {
        throw new ConflitException('Réservation introuvable.');
    }
    return en_transaction($pdo, function () use ($pdo, $idAgence, $idResa, $idVehicule, $action, $autreVoiture) {
        $ids = array_unique(array_filter([(int)$idVehicule, $autreVoiture]));
        sort($ids);
        $voitures = [];
        foreach ($ids as $id) {
            $voitures[$id] = verrouiller_vehicule($pdo, $idAgence, $id, true);
        }
        $q = $pdo->prepare('SELECT * FROM reservations WHERE id = ? AND id_agence = ? FOR UPDATE');
        $q->execute([$idResa, $idAgence]);
        $r = $q->fetch();
        if (!$r || (int)$r['id_vehicule'] !== (int)$idVehicule || !$voitures[(int)$idVehicule]) {
            throw new ConflitException('Cette réservation vient d\'être modifiée. Rechargez la page et réessayez.');
        }
        return $action($voitures[(int)$idVehicule], $r, $autreVoiture !== null ? $voitures[$autreVoiture] : null);
    });
}

/* ---------- Where a booking stands (computed, never stored) ---------- */

/** Text for the agency, from the status, the dates and the departure report ($r['voiture_partie']), or null. */
function situation_reservation(array $r): ?string
{
    $today = date('Y-m-d');
    if ($r['statut_reservation'] === 'terminee') {
        return 'Retour enregistré';
    }
    if ($r['statut_reservation'] !== 'validee') {
        return null;
    }
    if (!$r['voiture_partie']) {
        return $r['date_debut'] > $today ? 'Départ prévu' : 'Départ à enregistrer';
    }
    return match (true) {
        $r['date_fin'] < $today   => 'Retour en retard',
        $r['date_fin'] === $today => 'Retour attendu aujourd\'hui',
        default                   => 'Voiture sortie',
    };
}

/* ---------- Conflicts: bookings whose car cannot be handed over as things stand ---------- */

const RAISONS_CONFLIT = [
    'archive'     => 'Voiture retirée du parc',
    'maintenance' => 'Voiture en maintenance',
    'retard'      => 'Voiture pas encore rendue par le locataire précédent',
    'bloquee'     => 'Dates bloquées',
    'double'      => 'Une autre location occupe ces dates',
];

/**
 * Pending and confirmed bookings, not started, that cannot go ahead; the nearest first, with 'raison' (RAISONS_CONFLIT).
 * $idResa: only this booking, and a late car is then reported whatever the start date.
 */
function conflits_agence(PDO $pdo, int $idAgence, ?int $idResa = null): array
{
    $p = [':agence' => $idAgence, ':auj1' => date('Y-m-d'), ':auj2' => date('Y-m-d'),
          ':bientot' => $idResa !== null ? '9999-12-31' : date('Y-m-d', strtotime('+' . RETARD_ALERTE_JOURS . ' days'))];
    $une = '';
    if ($idResa !== null) {
        $une = ' AND r.id = :resa';
        $p[':resa'] = $idResa;
    }
    $stmt = $pdo->prepare("SELECT * FROM (
        SELECT r.id, r.id_vehicule, r.date_debut, r.date_fin, r.statut_reservation, v.marque, v.modele, v.immatriculation, COALESCE(u.nom, r.client_nom) AS client_nom,
            CASE
                WHEN v.statut = 'archive' THEN 'archive'
                WHEN v.statut = 'maintenance' THEN 'maintenance'
                WHEN r.date_debut <= :bientot AND EXISTS (SELECT 1 FROM reservations a WHERE a.id_vehicule = v.id AND a.id <> r.id AND " . sql_reservation_en_retard('a', ':auj1') . ") THEN 'retard'
                WHEN EXISTS (SELECT 1 FROM vehicule_blocages b WHERE b.id_vehicule = v.id AND b.date_debut <= r.date_fin AND b.date_fin >= r.date_debut) THEN 'bloquee'
                WHEN EXISTS (SELECT 1 FROM reservations a WHERE a.id_vehicule = v.id AND a.id <> r.id AND a.statut_reservation = 'validee'
                             AND a.date_debut <= r.date_fin AND a.date_fin >= r.date_debut) THEN 'double'
            END AS raison
        FROM reservations r JOIN vehicules v ON v.id = r.id_vehicule LEFT JOIN utilisateurs u ON u.id = r.id_utilisateur
        WHERE r.id_agence = :agence AND r.statut_reservation IN ('en_attente','validee') AND r.date_fin >= :auj2$une
          AND NOT EXISTS (SELECT 1 FROM etats_des_lieux d WHERE d.id_reservation = r.id AND d.type = 'depart')) x
        WHERE x.raison IS NOT NULL ORDER BY x.date_debut, x.id");
    $stmt->execute($p);
    return $stmt->fetchAll();
}

/** After a car changed: tell the agency how many bookings are now in trouble, with a link to the list. Nothing is cancelled. */
function signaler_conflits(PDO $pdo, int $idAgence, int $idVehicule): void
{
    $n = count(array_filter(conflits_agence($pdo, $idAgence), fn(array $c) => (int)$c['id_vehicule'] === $idVehicule));
    if ($n > 0) {
        flash('warning', $n === 1 ? '1 réservation est concernée : rien n\'a été annulé, choisissez une solution.'
                                  : "$n réservations sont concernées : rien n'a été annulé, choisissez une solution pour chacune.", 'admin/index.php#conflits');
    }
}

/**
 * Cars of the agency that could replace the one of this booking: free on its dates, same gearbox, at least as many seats.
 * The nearest price first.
 */
function voitures_de_remplacement(PDO $pdo, int $idAgence, array $r, int $limite = 10): array
{
    [$occupee, $p] = condition_occupee('v', max($r['date_debut'], date('Y-m-d')), $r['date_fin'], 'occ', (int)$r['id']);
    $stmt = $pdo->prepare("SELECT v.id, v.marque, v.modele, v.immatriculation, v.prix_jour, v.nb_places FROM vehicules v JOIN vehicules actuelle ON actuelle.id = :actuelle
                           WHERE v.id_agence = :agence AND v.id <> actuelle.id AND v.statut = 'actif'
                             AND v.boite_vitesse = actuelle.boite_vitesse AND v.nb_places >= actuelle.nb_places AND NOT $occupee
                           ORDER BY ABS(v.prix_jour - actuelle.prix_jour), v.id LIMIT " . (int)$limite);
    $stmt->execute([':actuelle' => (int)$r['id_vehicule'], ':agence' => $idAgence] + $p);
    return $stmt->fetchAll();
}
