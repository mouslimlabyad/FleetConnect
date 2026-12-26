<?php
/**
 * FleetConnect - back-office: agency scope, fleet, reservations, statistics, photo upload.
 * Rule: every query filters on the agency taken from the SESSION, never from the URL or a form.
 */

const PHOTO_MAX_OCTETS = 2 * 1024 * 1024;
const PHOTO_TYPES      = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const PHOTO_DOSSIER    = 'uploads/vehicules';

/**
 * The agency the back-office is working on.
 * Agency staff: always their own agency (membership read from the database).
 * super_admin : the agency being viewed ("voir comme cette agence"), or null.
 */
function agence_courante(PDO $pdo): ?array
{
    $id = has_role(ROLE_SUPER) ? vue_agence() : (current_user()['id_agence'] ?? null);
    if ($id === null) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, nom, ville FROM agences WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/**
 * Page guard for the back-office: staff account, right, agency, subscription. Returns the agency id.
 * $droit has no default on purpose: every page must name the right it needs (null = any member of the agency).
 * The super admin only gets here while viewing an agency, and can never write.
 * $memeExpire = true lets this POST through without a subscription in force (deactivating a member is a safety action).
 */
function require_admin_agence(PDO $pdo, ?string $droit, bool $memeExpire = false): int
{
    require_role(ROLE_AGENCE, ROLE_SUPER);
    $a = agence_courante($pdo);
    if ($a === null && has_role(ROLE_SUPER)) {
        unset($_SESSION['vue_agence']);
        flash('info', 'Choisissez une agence, puis « Voir comme cette agence ».');
        redirect('plateforme/index.php');
    }
    if ($a === null) {
        http_response_code(403);
        exit('Aucune agence rattachée à ce compte.');
    }
    if ($droit !== null && !peut($pdo, $droit)) {
        refuser_acces($pdo);
    }
    if (has_role(ROLE_SUPER) && $_SERVER['REQUEST_METHOD'] !== 'GET' && $_SERVER['REQUEST_METHOD'] !== 'HEAD') {
        flash('warning', 'Vous consultez cette agence en lecture seule : rien n\'a été modifié.');
        redirect('admin/index.php');
    }
    if (!$memeExpire) {
        exiger_abonnement_pour_ecrire($pdo, (int)$a['id']);
    }
    return (int)$a['id'];
}

/** 403 page inside the back-office, for a member whose role does not have the right. */
function refuser_acces(PDO $pdo): never
{
    http_response_code(403);
    $pageTitle = 'Accès réservé au gérant';
    $adminPage = '';
    require __DIR__ . '/admin_header.php';
    echo '<div class="admin-head"><div><h1>Accès réservé au gérant</h1></div></div>'
       . '<div class="glass glass-pad"><p>Votre rôle ne permet pas d\'ouvrir cette page ou de faire cette action. Demandez au gérant de votre agence.</p>'
       . '<a class="btn btn-primary" href="' . e(BASE_URL) . '/admin/index.php">Retour au tableau de bord</a></div>';
    require __DIR__ . '/admin_footer.php';
    exit;
}

/** Page guard for the platform area: super admin only, and not while viewing an agency. */
function require_plateforme(): void
{
    require_role(ROLE_SUPER);
    if (vue_agence() !== null) {
        flash('info', 'Quittez d\'abord la consultation de cette agence.');
        redirect('admin/index.php');
    }
}

/* ---------------- Statistics ---------------- */

function stats_agence(PDO $pdo, int $idAgence): array
{
    $today      = date('Y-m-d');
    $debutMois  = date('Y-m-01');
    $finMois    = date('Y-m-t');
    $joursMois  = (int)date('t');

    $q = $pdo->prepare("SELECT
            SUM(statut = 'actif') AS actifs,
            SUM(statut = 'maintenance') AS maintenance
        FROM vehicules WHERE id_agence = ?");
    $q->execute([$idAgence]);
    $flotte = $q->fetch();

    $q = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE id_agence = ? AND statut_reservation = 'en_attente'");
    $q->execute([$idAgence]);
    $enAttente = (int)$q->fetchColumn();

    // Late returns included: the car is still out
    $q = $pdo->prepare("SELECT COUNT(*) FROM vehicules v WHERE v.id_agence = :agence AND " . sql_voiture_louee_maintenant('v', ':auj'));
    $q->execute([':agence' => $idAgence, ':auj' => $today]);
    $enCours = (int)$q->fetchColumn();

    // Revenue and rented days of this month (part of each booking inside the month)
    $q = $pdo->prepare("SELECT
            COALESCE(SUM(prix_total / nb_jours * (DATEDIFF(LEAST(date_fin, :fin1), GREATEST(date_debut, :debut1)) + 1)), 0) AS ca,
            COALESCE(SUM(DATEDIFF(LEAST(date_fin, :fin2), GREATEST(date_debut, :debut2)) + 1), 0) AS jours
        FROM reservations
        WHERE id_agence = :agence AND statut_reservation IN ('validee','terminee')
          AND date_debut <= :fin3 AND date_fin >= :debut3");
    $q->execute([':fin1' => $finMois, ':debut1' => $debutMois, ':fin2' => $finMois, ':debut2' => $debutMois,
                 ':agence' => $idAgence, ':fin3' => $finMois, ':debut3' => $debutMois]);
    $mois = $q->fetch();

    $actifs = (int)$flotte['actifs'];
    $capacite = $actifs * $joursMois;

    return [
        'actifs'      => $actifs,
        'maintenance' => (int)$flotte['maintenance'],
        'en_attente'  => $enAttente,
        'en_cours'    => $enCours,
        'ca_mois'     => round((float)$mois['ca'], 2),
        'occupation'  => $capacite > 0 ? (int)round(100 * (int)$mois['jours'] / $capacite) : 0,
    ];
}

/* ---------------- Reservations ---------------- */

const FILTRES_RESA = ['en_attente', 'validee', 'refusee', 'annulee', 'terminee'];

/** Status names seen by the agency (the client sees STATUTS_RESERVATION). */
const STATUTS_AGENCE = [
    'en_attente' => 'À traiter',
    'validee'    => 'Confirmée',
    'refusee'    => 'Refusée',
    'annulee'    => 'Annulée',
    'terminee'   => 'Terminée',
];

/** A stored price for an input field: 250.00 -> 250, 249.50 -> 249.50. */
function prix_champ(string|float|null $v): string
{
    if ($v === null || $v === '' || !is_numeric($v)) {
        return (string)$v;
    }
    return fmod((float)$v, 1.0) == 0.0 ? (string)(int)$v : number_format((float)$v, 2, '.', '');
}

/**
 * Bookings of the agency, requests to answer first. A single status to work on (requests, confirmed) starts with
 * the oldest dates; the other lists start with the newest, so the limit only hides old history.
 */
function reservations_agence(PDO $pdo, int $idAgence, ?string $statut = null, int $limite = 200): array
{
    $sql = "SELECT r.*, v.marque, v.modele, v.immatriculation, COALESCE(u.nom, r.client_nom) AS client_nom, u.email AS client_email, COALESCE(u.telephone, r.client_tel) AS client_tel,
                   EXISTS (SELECT 1 FROM etats_des_lieux dep WHERE dep.id_reservation = r.id AND dep.type = 'depart') AS voiture_partie
            FROM reservations r
            JOIN vehicules v ON v.id = r.id_vehicule
            LEFT JOIN utilisateurs u ON u.id = r.id_utilisateur
            WHERE r.id_agence = :agence";
    $params = [':agence' => $idAgence];
    if ($statut !== null) {
        $sql .= ' AND r.statut_reservation = :statut';
        $params[':statut'] = $statut;
    }
    $sens = in_array($statut, ['en_attente', 'validee'], true) ? 'ASC' : 'DESC';
    $sql .= " ORDER BY (r.statut_reservation = 'en_attente') DESC, r.date_debut $sens, r.id DESC LIMIT :limite";
    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/** Dashboard: late returns first, then trips under way or coming. 'en_retard' = 1 when the car should be back already. */
function prochains_mouvements(PDO $pdo, int $idAgence, int $limite = 6): array
{
    $retard = sql_reservation_en_retard('r', ':auj1');
    $stmt = $pdo->prepare("SELECT * FROM (
            SELECT r.id, r.date_debut, r.date_fin, v.marque, v.modele, COALESCE(u.nom, r.client_nom) AS client_nom, $retard AS en_retard
            FROM reservations r JOIN vehicules v ON v.id = r.id_vehicule LEFT JOIN utilisateurs u ON u.id = r.id_utilisateur
            WHERE r.id_agence = :agence AND r.statut_reservation = 'validee') x
        WHERE x.en_retard = 1 OR x.date_fin >= :auj2
        ORDER BY x.en_retard DESC, x.date_debut, x.id LIMIT :n");
    $stmt->bindValue(':agence', $idAgence, PDO::PARAM_INT);
    $stmt->bindValue(':auj1', date('Y-m-d'));
    $stmt->bindValue(':auj2', date('Y-m-d'));
    $stmt->bindValue(':n', $limite, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

/**
 * Change the status of a reservation of THIS agency.
 * Allowed: en_attente -> validee | refusee ; validee -> terminee (car returned) | annulee.
 * A request whose dates are over cannot be confirmed; a booking whose car has left cannot be cancelled.
 * The agency, the current status and the dates are checked in the UPDATE itself.
 */
function changer_statut_reservation(PDO $pdo, int $idAgence, int $idResa, string $action, ?string $note = null): bool
{
    $note = $note !== null ? mb_substr(trim($note), 0, 255) : null;
    $regles = [
        'accepter'  => ["'en_attente'", 'validee', ' AND date_fin >= :today'],
        'refuser'   => ["'en_attente'", 'refusee', ''],
        'terminer'  => ["'validee'",    'terminee', ' AND date_debut <= :today'],
        'annuler'   => ["'validee'",    'annulee', " AND NOT EXISTS (SELECT 1 FROM etats_des_lieux dep WHERE dep.id_reservation = reservations.id AND dep.type = 'depart')"],
    ];
    if (!isset($regles[$action])) {
        return false;
    }
    [$depuis, $vers, $condition] = $regles[$action];
    $sql = "UPDATE reservations SET statut_reservation = :vers, note_agence = COALESCE(:note, note_agence)
            WHERE id = :id AND id_agence = :agence AND statut_reservation IN ($depuis)$condition";
    $stmt = $pdo->prepare($sql);
    $params = [':vers' => $vers, ':note' => $note !== '' ? $note : null, ':id' => $idResa, ':agence' => $idAgence];
    if (str_contains($condition, ':today')) {
        $params[':today'] = date('Y-m-d');
    }
    $stmt->execute($params);
    $ok = $stmt->rowCount() === 1;
    if ($ok) {
        journaliser($pdo, 'reservation.' . $action, $idAgence, 'reservation', $idResa);
    }
    // A counter booking has no account to notify
    if ($ok && in_array($action, ['accepter', 'refuser', 'annuler'], true) && ($r = reservation_pour_notif($pdo, $idResa)) && $r['id_utilisateur'] !== null) {
        $textes = [
            'accepter' => 'Réservation confirmée par ' . $r['agence_nom'] . ' : ' . resume_reservation($r) . '.',
            'refuser'  => 'Demande refusée par ' . $r['agence_nom'] . ' : ' . resume_reservation($r) . ($r['note_agence'] ? ' (' . $r['note_agence'] . ')' : '') . '.',
            'annuler'  => 'Réservation annulée par ' . $r['agence_nom'] . ' : ' . resume_reservation($r) . '.',
        ];
        notifier($pdo, (int)$r['id_utilisateur'], $textes[$action], 'mes-reservations.php#resa-' . $idResa);
    }
    return $ok;
}

/* ---------------- Fleet ---------------- */

function vehicules_agence(PDO $pdo, int $idAgence): array
{
    $stmt = $pdo->prepare(
        "SELECT v.*,
            (SELECT COUNT(*) FROM reservations r WHERE r.id_vehicule = v.id AND r.statut_reservation IN ('en_attente','validee') AND r.date_fin >= ?) AS resa_a_venir
         FROM vehicules v WHERE v.id_agence = ? AND v.statut <> 'archive'
         ORDER BY v.statut = 'actif' DESC, v.marque, v.modele"
    );
    $stmt->execute([date('Y-m-d'), $idAgence]);
    return $stmt->fetchAll();
}

function vehicule_agence(PDO $pdo, int $idAgence, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM vehicules WHERE id = ? AND id_agence = ?');
    $stmt->execute([$id, $idAgence]);
    return $stmt->fetch() ?: null;
}

/** Vehicles allowed by the agency's plan (null = no limit known). */
function limite_flotte(PDO $pdo, int $idAgence): array
{
    $stmt = $pdo->prepare("SELECT p.nom, p.max_vehicules,
            (SELECT COUNT(*) FROM vehicules v WHERE v.id_agence = a.id AND v.statut <> 'archive') AS utilises
        FROM agences a LEFT JOIN plans p ON p.id = a.id_plan WHERE a.id = ?");
    $stmt->execute([$idAgence]);
    $r = $stmt->fetch() ?: ['nom' => null, 'max_vehicules' => null, 'utilises' => 0];
    return ['plan' => $r['nom'], 'max' => $r['max_vehicules'] !== null ? (int)$r['max_vehicules'] : null, 'utilises' => (int)$r['utilises']];
}

/** Validate the vehicle form. Returns [clean data, errors]. */
function valider_vehicule(array $in): array
{
    $d = [
        'marque'          => trim((string)($in['marque'] ?? '')),
        'modele'          => trim((string)($in['modele'] ?? '')),
        'immatriculation' => strtoupper(trim((string)($in['immatriculation'] ?? ''))),
        'annee'           => trim((string)($in['annee'] ?? '')),
        'carburant'       => (string)($in['carburant'] ?? ''),
        'boite_vitesse'   => (string)($in['boite_vitesse'] ?? ''),
        'nb_places'       => (string)($in['nb_places'] ?? ''),
        'prix_jour'       => str_replace(',', '.', trim((string)($in['prix_jour'] ?? ''))),
        'caution'         => str_replace(',', '.', trim((string)($in['caution'] ?? '0'))),
        'statut'          => (string)($in['statut'] ?? 'actif'),
        'kilometrage'          => trim((string)($in['kilometrage'] ?? '')),
        'assurance_fin'        => trim((string)($in['assurance_fin'] ?? '')),
        'visite_technique_fin' => trim((string)($in['visite_technique_fin'] ?? '')),
        'vignette_annee'       => trim((string)($in['vignette_annee'] ?? '')),
    ];
    $e = [];
    foreach (['marque' => 'La marque', 'modele' => 'Le modèle'] as $k => $label) {
        if (mb_strlen($d[$k]) < 1 || mb_strlen($d[$k]) > 60) $e[$k] = "$label est obligatoire (60 caractères maximum).";
    }
    if (!preg_match('/^[A-Z0-9\- ]{4,30}$/u', $d['immatriculation'])) {
        $e['immatriculation'] = 'Immatriculation invalide (ex. 12345-A-6).';
    }
    $anneeMax = (int)date('Y') + 1;
    if ($d['annee'] !== '' && filter_var($d['annee'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1990, 'max_range' => $anneeMax]]) === false) {
        $e['annee'] = "Année entre 1990 et $anneeMax.";
    }
    if (!isset(CARBURANTS[$d['carburant']]))   $e['carburant'] = 'Choisissez un carburant.';
    if (!isset(BOITES[$d['boite_vitesse']]))    $e['boite_vitesse'] = 'Choisissez une boîte de vitesse.';
    if (filter_var($d['nb_places'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 2, 'max_range' => 9]]) === false) {
        $e['nb_places'] = 'Entre 2 et 9 places.';
    }
    if (!is_numeric($d['prix_jour']) || (float)$d['prix_jour'] <= 0 || (float)$d['prix_jour'] > 100000) {
        $e['prix_jour'] = 'Prix par jour invalide.';
    }
    if (!is_numeric($d['caution']) || (float)$d['caution'] < 0 || (float)$d['caution'] > 1000000) {
        $e['caution'] = 'Caution invalide.';
    }
    if (!in_array($d['statut'], ['actif', 'maintenance'], true)) $e['statut'] = 'Statut invalide.';
    if ($d['kilometrage'] !== '' && filter_var($d['kilometrage'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2000000]]) === false) {
        $e['kilometrage'] = 'Kilométrage invalide.';
    }
    foreach (['assurance_fin' => "Date de fin d'assurance", 'visite_technique_fin' => 'Date de visite technique'] as $k => $label) {
        if ($d[$k] !== '' && parse_date($d[$k]) === null) $e[$k] = "$label invalide.";
    }
    if ($d['vignette_annee'] !== '' && filter_var($d['vignette_annee'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => (int)date('Y') + 1]]) === false) {
        $e['vignette_annee'] = 'Année de vignette invalide.';
    }
    return [$d, $e];
}

/**
 * Check and store an uploaded photo. Returns [relative path or null, error or null].
 * Checks: upload error, size, real MIME type (finfo) and that it is a decodable image.
 * The file gets a random name; the original name is never used.
 */
function enregistrer_photo(array $file, string $racine, string $sousDossier = PHOTO_DOSSIER): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return [null, 'Photo trop lourde (2 Mo maximum).'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, "L'envoi de la photo a échoué. Réessayez."];
    }
    if ($file['size'] > PHOTO_MAX_OCTETS) {
        return [null, 'Photo trop lourde (2 Mo maximum).'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(PHOTO_TYPES[$mime]) || @getimagesize($file['tmp_name']) === false) {
        return [null, 'Format refusé : JPG, PNG ou WEBP uniquement.'];
    }
    $dossier = rtrim($racine, '/') . '/' . $sousDossier;
    if (!is_dir($dossier) && !mkdir($dossier, 0755, true)) {
        return [null, "Impossible d'enregistrer la photo."];
    }
    $nom = bin2hex(random_bytes(16)) . '.' . PHOTO_TYPES[$mime];
    $ok  = is_uploaded_file($file['tmp_name'])
        ? move_uploaded_file($file['tmp_name'], "$dossier/$nom")
        : false;
    return $ok ? [$sousDossier . '/' . $nom, null] : [null, "Impossible d'enregistrer la photo."];
}

/** Delete a stored photo (only inside the uploads folder). */
function supprimer_photo(?string $chemin, string $racine): void
{
    if ($chemin && preg_match('#^uploads/(vehicules|etats|logos)/[a-f0-9]{32}\.(jpg|png|webp)$#', $chemin)) {
        @unlink(rtrim($racine, '/') . '/' . $chemin);
    }
}
