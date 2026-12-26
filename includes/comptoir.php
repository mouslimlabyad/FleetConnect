<?php
/**
 * FleetConnect - Sprint 20: bookings typed at the counter and blocked dates.
 * Both lock the vehicle row like creer_reservation(), so an online request and a counter booking
 * made at the same moment are handled one after the other.
 */

const MOTIFS_BLOCAGE = [
    'entretien'     => 'Entretien',
    'reparation'    => 'Réparation',
    'usage_agence'  => 'Usage de l\'agence',
    'loue_ailleurs' => 'Louée hors FleetConnect',
    'autre'         => 'Autre',
];

const PRIX_TOTAL_MAX = 1000000;

/** Refusal shown to the agency, with the internal page (without BASE_URL) of what is in the way, or null. */
final class ConflitException extends RuntimeException
{
    public function __construct(string $message, public readonly ?string $lien = null)
    {
        parent::__construct($message);
    }
}

/** "du 28/12/2026 au 30/12/2026" */
function periode_libelle(string $debut, string $fin): string
{
    return 'du ' . date('d/m/Y', strtotime($debut)) . ' au ' . date('d/m/Y', strtotime($fin));
}

/** Phone without separators, Moroccan numbers as 06...: the same client typed twice is recognised. Null if invalid. */
function normaliser_telephone(string $tel): ?string
{
    $tel = preg_replace('/[\s.\-()]+/', '', $tel);
    $tel = preg_replace('/^(?:\+|00)2120?/', '0', $tel);
    $tel = preg_replace('/^00/', '+', $tel);
    return preg_match('/^\+?\d{8,15}$/', $tel) ? $tel : null;
}

/** Lock a car of this agency inside a transaction. Returns the row, or null (unknown, other agency, archived). */
function verrouiller_vehicule(PDO $pdo, int $idAgence, int $idVehicule): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM vehicules WHERE id = ? AND id_agence = ? AND statut <> 'archive' FOR UPDATE");
    $stmt->execute([$idVehicule, $idAgence]);
    return $stmt->fetch() ?: null;
}

/** Throws a ConflitException naming the first booking or block that overlaps the period. */
function refuser_si_occupee(PDO $pdo, int $idVehicule, string $debut, string $fin): void
{
    $stmt = $pdo->prepare("SELECT id, date_debut, date_fin, statut_reservation FROM reservations
                           WHERE id_vehicule = ? AND statut_reservation IN ('en_attente','validee') AND date_debut <= ? AND date_fin >= ?
                           ORDER BY date_debut LIMIT 1");
    $stmt->execute([$idVehicule, $fin, $debut]);
    if ($r = $stmt->fetch()) {
        $periode = periode_libelle($r['date_debut'], $r['date_fin']);
        if ($r['statut_reservation'] === 'en_attente') {
            throw new ConflitException("Une demande en ligne occupe déjà cette voiture $periode. Répondez-y d'abord.",
                                       'admin/reservations.php?statut=en_attente#resa-' . $r['id']);
        }
        throw new ConflitException("Cette voiture est déjà réservée $periode.", 'admin/reservation.php?id=' . $r['id']);
    }
    $stmt = $pdo->prepare('SELECT id, date_debut, date_fin, motif FROM vehicule_blocages
                           WHERE id_vehicule = ? AND date_debut <= ? AND date_fin >= ? ORDER BY date_debut LIMIT 1');
    $stmt->execute([$idVehicule, $fin, $debut]);
    if ($b = $stmt->fetch()) {
        throw new ConflitException('Cette voiture est bloquée ' . periode_libelle($b['date_debut'], $b['date_fin']) . ' (' . MOTIFS_BLOCAGE[$b['motif']] . ').',
                                   'admin/blocage.php?id=' . $b['id']);
    }
}

/** Check a total price typed by the manager. Returns the amount, or throws. */
function lire_prix_total(string $valeur): float
{
    $valeur = str_replace([' ', "\u{00A0}", "\u{202F}", ','], ['', '', '', '.'], trim($valeur));
    if (!preg_match('/^\d{1,7}(\.\d{1,2})?$/', $valeur) || (float)$valeur <= 0 || (float)$valeur > PRIX_TOTAL_MAX) {
        throw new ConflitException('Prix total invalide.');
    }
    return round((float)$valeur, 2);
}

/**
 * Create a confirmed booking for a client without an account.
 * $in: id_vehicule, debut, fin, client_nom, client_tel, prix_total (empty = computed price).
 * $prixLibre: may this member grant another price (right 'reservations.prix')?
 *
 * @return int new reservation id
 * @throws ConflitException with a message for the agency
 */
function creer_location_comptoir(PDO $pdo, int $idAgence, array $in, bool $prixLibre): int
{
    $nom = trim((string)($in['client_nom'] ?? ''));
    $tel = normaliser_telephone((string)($in['client_tel'] ?? ''));
    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 120) {
        throw new ConflitException('Nom du client : 2 à 120 caractères.');
    }
    if ($tel === null) {
        throw new ConflitException('Numéro de téléphone du client invalide.');
    }
    [$debut, $fin, $erreur] = valider_periode((string)($in['debut'] ?? ''), (string)($in['fin'] ?? ''));
    if ($erreur !== null || $debut === null) {
        throw new ConflitException($erreur ?? 'Choisissez les dates de la location.');
    }
    $saisi = trim((string)($in['prix_total'] ?? ''));
    if ($saisi !== '' && !$prixLibre) {
        throw new ConflitException('Seul le gérant peut changer le prix.');
    }
    $accorde = $saisi !== '' ? lire_prix_total($saisi) : null;

    $pdo->beginTransaction();
    try {
        $v = verrouiller_vehicule($pdo, $idAgence, (int)($in['id_vehicule'] ?? 0));
        if (!$v) {
            throw new ConflitException('Choisissez une voiture de votre flotte.');
        }
        if ($v['statut'] !== 'actif') {
            throw new ConflitException('Cette voiture est en maintenance. Remettez-la en location dans la flotte.');
        }
        refuser_si_occupee($pdo, (int)$v['id'], $debut, $fin);
        if (!vehicule_disponible($pdo, (int)$v['id'], $debut, $fin)) {
            throw new ConflitException('Cette voiture est en retard : enregistrez son retour avant de la louer de nouveau.', 'admin/planning.php');
        }
        $nbJours = nb_jours($debut, $fin);
        $calcule = round((float)$v['prix_jour'] * $nbJours, 2);
        $total   = $accorde ?? $calcule;
        $pdo->prepare("INSERT INTO reservations (id_vehicule, id_agence, id_utilisateur, origine, client_nom, client_tel, date_debut, date_fin, nb_jours, prix_total, statut_reservation)
                       VALUES (?, ?, NULL, 'comptoir', ?, ?, ?, ?, ?, ?, 'validee')")
            ->execute([(int)$v['id'], $idAgence, $nom, $tel, $debut, $fin, $nbJours, $total]);
        $id = (int)$pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    journaliser($pdo, 'reservation.comptoir', $idAgence, 'reservation', $id,
                $v['marque'] . ' ' . $v['modele'] . ', ' . $v['immatriculation'] . ', ' . periode_libelle($debut, $fin));
    if ($total !== $calcule) {
        journaliser($pdo, 'reservation.prix', $idAgence, 'reservation', $id, 'prix calculé ' . money($calcule) . ', prix accordé ' . money($total));
    }
    return $id;
}

/** Change the total of a counter booking that is not finished (manager only, checked by the page). Error message or null. */
function maj_prix_comptoir(PDO $pdo, int $idAgence, array $r, string $valeur): ?string
{
    try {
        $total = lire_prix_total($valeur);
    } catch (ConflitException $e) {
        return $e->getMessage();
    }
    if ($total === (float)$r['prix_total']) {
        return null;
    }
    $stmt = $pdo->prepare("UPDATE reservations SET prix_total = ? WHERE id = ? AND id_agence = ? AND origine = 'comptoir' AND statut_reservation = 'validee'");
    $stmt->execute([$total, (int)$r['id'], $idAgence]);
    if ($stmt->rowCount() !== 1) {
        return 'Le prix ne peut être changé que sur une location au comptoir confirmée et pas terminée.';
    }
    journaliser($pdo, 'reservation.prix', $idAgence, 'reservation', (int)$r['id'], 'de ' . money((float)$r['prix_total']) . ' à ' . money($total));
    return null;
}

/* ---------- Blocked dates ---------- */

/**
 * Block a car from the first to the last day, both included. A car that is late can be blocked for later dates.
 * $in: id_vehicule, debut, fin, motif.
 *
 * @throws ConflitException with a message for the agency
 */
function bloquer_dates(PDO $pdo, int $idAgence, int $idAuteur, array $in): int
{
    $motif = (string)($in['motif'] ?? '');
    if (!isset(MOTIFS_BLOCAGE[$motif])) {
        throw new ConflitException('Choisissez un motif.');
    }
    [$debut, $fin, $erreur] = valider_periode((string)($in['debut'] ?? ''), (string)($in['fin'] ?? ''));
    if ($erreur !== null || $debut === null) {
        throw new ConflitException($erreur ?? 'Choisissez les dates à bloquer.');
    }
    $pdo->beginTransaction();
    try {
        $v = verrouiller_vehicule($pdo, $idAgence, (int)($in['id_vehicule'] ?? 0));
        if (!$v) {
            throw new ConflitException('Choisissez une voiture de votre flotte.');
        }
        refuser_si_occupee($pdo, (int)$v['id'], $debut, $fin);
        $pdo->prepare('INSERT INTO vehicule_blocages (id_agence, id_vehicule, date_debut, date_fin, motif, id_auteur) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$idAgence, (int)$v['id'], $debut, $fin, $motif, $idAuteur]);
        $id = (int)$pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
    journaliser($pdo, 'planning.bloquer', $idAgence, 'vehicule', (int)$v['id'],
                $v['marque'] . ' ' . $v['modele'] . ', ' . $v['immatriculation'] . ', ' . periode_libelle($debut, $fin) . ', ' . MOTIFS_BLOCAGE[$motif]);
    return $id;
}

/** One block of this agency with its car and author, or null. */
function blocage_agence(PDO $pdo, int $idAgence, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT b.*, v.marque, v.modele, v.immatriculation, u.nom AS auteur
                           FROM vehicule_blocages b JOIN vehicules v ON v.id = b.id_vehicule LEFT JOIN utilisateurs u ON u.id = b.id_auteur
                           WHERE b.id = ? AND b.id_agence = ?');
    $stmt->execute([$id, $idAgence]);
    return $stmt->fetch() ?: null;
}

/** Remove a block: the dates are free again. */
function debloquer_dates(PDO $pdo, int $idAgence, array $b): bool
{
    $stmt = $pdo->prepare('DELETE FROM vehicule_blocages WHERE id = ? AND id_agence = ?');
    $stmt->execute([(int)$b['id'], $idAgence]);
    if ($stmt->rowCount() !== 1) {
        return false;
    }
    journaliser($pdo, 'planning.debloquer', $idAgence, 'vehicule', (int)$b['id_vehicule'],
                $b['marque'] . ' ' . $b['modele'] . ', ' . $b['immatriculation'] . ', ' . periode_libelle($b['date_debut'], $b['date_fin']) . ', ' . MOTIFS_BLOCAGE[$b['motif']]);
    return true;
}

/** Starting values of the counter and block forms, from the planning link (?vehicule= and ?debut=). */
function comptoir_valeurs_url(array $get): array
{
    $debut = parse_date(is_string($get['debut'] ?? null) ? $get['debut'] : null)?->format('Y-m-d') ?? '';
    return ['id_vehicule' => (int)filter_var($get['vehicule'] ?? 0, FILTER_VALIDATE_INT), 'debut' => $debut, 'fin' => $debut];
}
