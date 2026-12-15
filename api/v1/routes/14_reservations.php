<?php
/** Sprint 14 - the client's bookings and notifications. Token required. */

function api_reservation(array $r): array
{
    return [
        'id'             => (int)$r['id'],
        'statut'         => $r['statut_reservation'],
        'statut_libelle' => STATUTS_RESERVATION[$r['statut_reservation']] ?? $r['statut_reservation'],
        'debut'          => $r['date_debut'],
        'fin'            => $r['date_fin'],
        'jours'          => (int)$r['nb_jours'],
        'prix_total'     => (float)$r['prix_total'],
        'caution'        => (float)$r['caution'],
        'motif_agence'   => $r['statut_reservation'] === 'refusee' ? ($r['note_agence'] ?: null) : null,
        'annulable'      => reservation_annulable($r),
        'cree_le'        => date(DATE_ATOM, strtotime($r['created_at'])),
        'vehicule'       => ['id' => (int)$r['id_vehicule'], 'marque' => $r['marque'], 'modele' => $r['modele'], 'image' => api_url_fichier($r['image_url'] ?? null)],
        'agence'         => ['nom' => $r['agence_nom'], 'ville' => $r['ville'], 'telephone' => $r['telephone'], 'whatsapp' => $r['whatsapp']],
    ];
}

/** One booking of this client, or 404 (another client's booking looks exactly like a missing one). */
function api_reservation_du_client(PDO $pdo, int $idClient, int $id): array
{
    foreach (reservations_client($pdo, $idClient) as $r) {
        if ((int)$r['id'] === $id) return $r;
    }
    api_erreur(404, 'introuvable', 'Réservation introuvable.');
}

/** GET /reservations?periode=a_venir|passees -> the client's bookings, most recent trip first */
route('GET', '/reservations', function () use ($pdo) {
    $u = api_client($pdo);
    $liste = reservations_client($pdo, (int)$u['id']);
    $aujourdhui = date('Y-m-d');
    $periode = $_GET['periode'] ?? '';
    if ($periode === 'a_venir') {
        $liste = array_filter($liste, fn($r) => $r['date_fin'] >= $aujourdhui && in_array($r['statut_reservation'], ['en_attente', 'validee'], true));
    } elseif ($periode === 'passees') {
        $liste = array_filter($liste, fn($r) => !($r['date_fin'] >= $aujourdhui && in_array($r['statut_reservation'], ['en_attente', 'validee'], true)));
    }
    api_json(array_values(array_map('api_reservation', $liste)), 200, ['total' => count($liste)]);
});

/** POST /reservations {id_vehicule, debut, fin} -> 201 the new pending request (the agency is notified) */
route('POST', '/reservations', function () use ($pdo) {
    $u = api_client($pdo);
    $d = api_corps();
    $idVehicule = filter_var($d['id_vehicule'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$idVehicule) {
        api_erreur(422, 'validation', 'Choisissez une voiture.', ['id_vehicule' => 'Obligatoire.']);
    }
    try {
        $id = creer_reservation($pdo, (int)$u['id'], (int)$idVehicule, api_texte($d, 'debut'), api_texte($d, 'fin'));
    } catch (ReservationException $e) {
        api_erreur(409, 'reservation_impossible', $e->getMessage());
    }
    api_json(api_reservation(api_reservation_du_client($pdo, (int)$u['id'], $id)), 201);
});

/** GET /reservations/{id} */
route('GET', '/reservations/(?<id>[0-9]{1,10})', function (array $p) use ($pdo) {
    $u = api_client($pdo);
    api_json(api_reservation(api_reservation_du_client($pdo, (int)$u['id'], (int)$p['id'])));
});

/** POST /reservations/{id}/annulation -> the cancelled booking (only pending or confirmed, before the first day) */
route('POST', '/reservations/(?<id>[0-9]{1,10})/annulation', function (array $p) use ($pdo) {
    $u = api_client($pdo);
    api_reservation_du_client($pdo, (int)$u['id'], (int)$p['id']);
    if (!annuler_reservation($pdo, (int)$u['id'], (int)$p['id'])) {
        api_erreur(409, 'non_annulable', 'Cette réservation ne peut plus être annulée (déjà commencée, terminée, refusée ou annulée).');
    }
    api_json(api_reservation(api_reservation_du_client($pdo, (int)$u['id'], (int)$p['id'])));
});

/** GET /notifications?limite=50 -> newest first; meta.non_lues */
route('GET', '/notifications', function () use ($pdo) {
    $u = api_client($pdo);
    $limite = filter_var($_GET['limite'] ?? 50, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]) ?: 50;
    $liste = array_map(fn($n) => [
        'id'             => (int)$n['id'],
        'message'        => $n['message'],
        'lu'             => (bool)$n['lu'],
        'cree_le'        => date(DATE_ATOM, strtotime($n['created_at'])),
        // The app opens the booking; the web link stays for the website
        'reservation_id' => preg_match('/resa-(\d+)/', (string)$n['lien'], $m) ? (int)$m[1] : null,
    ], notifications_utilisateur($pdo, (int)$u['id'], $limite));
    api_json($liste, 200, ['non_lues' => notifications_non_lues($pdo, (int)$u['id'])]);
});

/** POST /notifications/lues -> 204, every notification marked as read */
route('POST', '/notifications/lues', function () use ($pdo) {
    $u = api_client($pdo);
    marquer_notifications_lues($pdo, (int)$u['id']);
    api_json(null, 204);
});
