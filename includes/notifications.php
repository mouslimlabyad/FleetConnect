<?php
/**
 * FleetConnect - in-app notifications.
 * A notification never blocks the action that created it: errors are only logged.
 */

/** Notify one user, in the app and by email. $lien is an internal path without BASE_URL (e.g. 'mes-reservations.php#resa-3'). */
function notifier(PDO $pdo, int $idUtilisateur, string $message, ?string $lien = null): void
{
    try {
        $pdo->prepare('INSERT INTO notifications (id_utilisateur, message, lien) VALUES (?, ?, ?)')
            ->execute([$idUtilisateur, mb_substr($message, 0, 255), $lien]);
        email_notification($pdo, $idUtilisateur, $message, $lien);   // Sprint 10: same message by email
        envoyer_push($pdo, $idUtilisateur, $message, $lien);         // Sprint 17: and on the phone
    } catch (Throwable $e) {
        error_log('notifier: ' . $e->getMessage());
    }
}

/** Notify every active member of an agency (managers and reception). */
function notifier_agence(PDO $pdo, int $idAgence, string $message, ?string $lien = null): void
{
    try {
        $stmt = $pdo->prepare("SELECT id_utilisateur FROM agence_membres WHERE id_agence = ? AND actif = 1 AND accepte_at IS NOT NULL");
        $stmt->execute([$idAgence]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
            notifier($pdo, (int)$id, $message, $lien);
        }
    } catch (Throwable $e) {
        error_log('notifier_agence: ' . $e->getMessage());
    }
}

function notifications_non_lues(PDO $pdo, int $idUtilisateur): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE id_utilisateur = ? AND lu = 0');
    $stmt->execute([$idUtilisateur]);
    return (int)$stmt->fetchColumn();
}

function notifications_utilisateur(PDO $pdo, int $idUtilisateur, int $limite = 50): array
{
    $stmt = $pdo->prepare('SELECT * FROM notifications WHERE id_utilisateur = :u ORDER BY id DESC LIMIT :n');
    $stmt->bindValue(':u', $idUtilisateur, PDO::PARAM_INT);
    $stmt->bindValue(':n', $limite, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function marquer_notifications_lues(PDO $pdo, int $idUtilisateur): void
{
    $pdo->prepare('UPDATE notifications SET lu = 1 WHERE id_utilisateur = ? AND lu = 0')->execute([$idUtilisateur]);
}

/** Short text for a booking: "Dacia Logan du 20/12 au 22/12". */
function resume_reservation(array $r): string
{
    return $r['marque'] . ' ' . $r['modele'] . ' du ' . date('d/m', strtotime($r['date_debut'])) . ' au ' . date('d/m', strtotime($r['date_fin']));
}

/** Reservation with what the notifications need (vehicle, client, agency). */
function reservation_pour_notif(PDO $pdo, int $idResa): ?array
{
    $stmt = $pdo->prepare('SELECT r.id, r.id_agence, r.id_utilisateur, r.date_debut, r.date_fin, r.note_agence, v.marque, v.modele, a.nom AS agence_nom
                           FROM reservations r JOIN vehicules v ON v.id = r.id_vehicule JOIN agences a ON a.id = r.id_agence WHERE r.id = ?');
    $stmt->execute([$idResa]);
    return $stmt->fetch() ?: null;
}
