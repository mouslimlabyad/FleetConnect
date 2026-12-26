<?php
/**
 * FleetConnect - reservations: creation (anti double booking), listing, cancellation.
 */

const RESA_MAX_EN_ATTENTE = 3;      // pending requests a client may have at the same time

const STATUTS_RESERVATION = [
    'en_attente' => 'En attente de l\'agence',
    'validee'    => 'Confirmée',
    'refusee'    => 'Refusée',
    'annulee'    => 'Annulée',
    'terminee'   => 'Terminée',
];

final class ReservationException extends RuntimeException {}

/**
 * Create a pending reservation.
 * The vehicle row is locked (SELECT ... FOR UPDATE) so two clients booking the same
 * car at the same moment are handled one after the other: the second one sees the first
 * booking and is refused. The price is always recomputed from the database.
 *
 * @return int new reservation id
 * @throws ReservationException with a message for the user
 */
function creer_reservation(PDO $pdo, int $idClient, int $idVehicule, string $debut, string $fin): int
{
    [$debut, $fin, $erreur] = valider_periode($debut, $fin);
    if ($erreur !== null || $debut === null) {
        throw new ReservationException($erreur ?? 'Choisissez vos dates.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "SELECT v.id, v.id_agence, v.prix_jour
             FROM vehicules v JOIN agences a ON a.id = v.id_agence
             WHERE v.id = ? AND v.statut = 'actif' AND a.actif = 1
               AND " . sql_abonnement_en_cours('a') . "
             FOR UPDATE"
        );
        $stmt->execute([$idVehicule]);
        $v = $stmt->fetch();
        if (!$v) {
            throw new ReservationException("Cette voiture n'est plus proposée.");
        }

        // A request the agency never answered stops counting once its dates are over
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE id_utilisateur = ? AND statut_reservation = 'en_attente' AND date_fin >= ?");
        $stmt->execute([$idClient, date('Y-m-d')]);
        if ((int)$stmt->fetchColumn() >= RESA_MAX_EN_ATTENTE) {
            throw new ReservationException('Vous avez déjà ' . RESA_MAX_EN_ATTENTE . ' demandes en attente. Attendez la réponse des agences ou annulez une demande.');
        }

        if (!vehicule_disponible($pdo, (int)$v['id'], $debut, $fin)) {
            throw new ReservationException('Cette voiture n\'est plus libre sur ces dates. Choisissez une autre période ou une autre voiture.');
        }

        $nbJours = nb_jours($debut, $fin);
        $total   = round((float)$v['prix_jour'] * $nbJours, 2);

        $stmt = $pdo->prepare(
            "INSERT INTO reservations (id_vehicule, id_agence, id_utilisateur, date_debut, date_fin, nb_jours, prix_total, statut_reservation)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente')"
        );
        $stmt->execute([(int)$v['id'], (int)$v['id_agence'], $idClient, $debut, $fin, $nbJours, $total]);
        $id = (int)$pdo->lastInsertId();

        $pdo->commit();
        if ($r = reservation_pour_notif($pdo, $id)) {
            notifier_agence($pdo, (int)$r['id_agence'], 'Nouvelle demande : ' . resume_reservation($r) . '.',
                            'admin/reservations.php?statut=en_attente#resa-' . $id);
        }
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** All reservations of a client, most recent trip first. */
function reservations_client(PDO $pdo, int $idClient): array
{
    $stmt = $pdo->prepare(
        "SELECT r.*, v.marque, v.modele, v.image_url, v.caution, a.nom AS agence_nom, a.ville, a.whatsapp, a.telephone,
                EXISTS (SELECT 1 FROM etats_des_lieux dep WHERE dep.id_reservation = r.id AND dep.type = 'depart') AS voiture_partie
         FROM reservations r
         JOIN vehicules v ON v.id = r.id_vehicule
         JOIN agences a   ON a.id = r.id_agence
         WHERE r.id_utilisateur = ?
         ORDER BY r.date_debut DESC, r.id DESC"
    );
    $stmt->execute([$idClient]);
    return $stmt->fetchAll();
}

/**
 * A client may cancel a request at any time (even one the agency never answered), and a confirmed booking
 * before its first day, unless the car was already handed over.
 */
function reservation_annulable(array $r): bool
{
    return $r['statut_reservation'] === 'en_attente'
        || ($r['statut_reservation'] === 'validee' && $r['date_debut'] > date('Y-m-d') && !$r['voiture_partie']);
}

/**
 * Cancel a reservation of this client. Ownership, status and date are checked in the
 * UPDATE itself, so another client's id or a started trip can never be cancelled.
 */
function annuler_reservation(PDO $pdo, int $idClient, int $idReservation): bool
{
    $stmt = $pdo->prepare(
        "UPDATE reservations SET statut_reservation = 'annulee'
         WHERE id = ? AND id_utilisateur = ?
           AND (statut_reservation = 'en_attente'
                OR (statut_reservation = 'validee' AND date_debut > ?
                    AND NOT EXISTS (SELECT 1 FROM etats_des_lieux dep WHERE dep.id_reservation = reservations.id AND dep.type = 'depart')))"
    );
    $stmt->execute([$idReservation, $idClient, date('Y-m-d')]);   // PHP date: same timezone as the rest of the app
    $ok = $stmt->rowCount() === 1;
    if ($ok && $r = reservation_pour_notif($pdo, $idReservation)) {
        notifier_agence($pdo, (int)$r['id_agence'], 'Le client a annulé : ' . resume_reservation($r) . '.',
                        'admin/reservation.php?id=' . $idReservation);
    }
    return $ok;
}
