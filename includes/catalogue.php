<?php
/**
 * FleetConnect - catalogue: filter validation and vehicle search.
 * Every value coming from the URL is checked against a whitelist or a strict format.
 */

const CATALOGUE_PAR_PAGE = 9;
const RESERVATION_MAX_JOURS = 90;

const BOITES      = ['manuelle' => 'Manuelle', 'automatique' => 'Automatique'];
const CARBURANTS  = ['diesel' => 'Diesel', 'essence' => 'Essence', 'hybride' => 'Hybride', 'electrique' => 'Électrique'];
const TRIS        = [
    'prix_asc'  => ['Prix croissant',   'v.prix_jour ASC, v.id ASC'],
    'prix_desc' => ['Prix décroissant', 'v.prix_jour DESC, v.id ASC'],
    'recent'    => ['Plus récents',     'v.annee DESC, v.id DESC'],
];

/** Strict Y-m-d date, or null. */
function parse_date(?string $value): ?DateTimeImmutable
{
    if ($value === null || $value === '') {
        return null;
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return ($d && $d->format('Y-m-d') === $value) ? $d : null;
}

/**
 * Check a rental period. Returns [debut, fin, erreur].
 * Both dates empty = no period (not an error).
 */
function valider_periode(?string $debut, ?string $fin): array
{
    $debut = trim((string)$debut);
    $fin   = trim((string)$fin);
    if ($debut === '' && $fin === '') {
        return [null, null, null];
    }
    $d1 = parse_date($debut);
    $d2 = parse_date($fin);
    if (!$d1 || !$d2) {
        return [null, null, 'Choisissez une date de début et une date de fin valides.'];
    }
    $today = new DateTimeImmutable('today');
    if ($d1 < $today) {
        return [null, null, 'La date de début ne peut pas être dans le passé.'];
    }
    if ($d2 < $d1) {
        return [null, null, 'La date de fin doit être après la date de début.'];
    }
    if (nb_jours($debut, $fin) > RESERVATION_MAX_JOURS) {
        return [null, null, 'La durée maximale est de ' . RESERVATION_MAX_JOURS . ' jours.'];
    }
    return [$debut, $fin, null];
}

/** Cities of agencies that are visible in the public catalogue. */
function villes_disponibles(PDO $pdo): array
{
    $sql = "SELECT DISTINCT a.ville FROM agences a
            JOIN vehicules v ON v.id_agence = a.id AND v.statut = 'actif'
            WHERE a.actif = 1 AND " . sql_abonnement_en_cours('a') . "
            ORDER BY a.ville";
    return $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Read and validate the catalogue filters from $_GET.
 * Unknown or invalid values are ignored; date problems are reported.
 */
function lire_filtres(array $get, array $villes): array
{
    $f = [
        'ville'     => null,
        'boite'     => null,
        'carburant' => null,
        'places'    => null,
        'prix_max'  => null,
        'debut'     => null,
        'fin'       => null,
        'tri'       => 'prix_asc',
        'page'      => 1,
        'erreur'    => null,
    ];

    $ville = (string)($get['ville'] ?? '');
    if (in_array($ville, $villes, true)) {
        $f['ville'] = $ville;
    }
    $boite = (string)($get['boite'] ?? '');
    if (isset(BOITES[$boite])) {
        $f['boite'] = $boite;
    }
    $carburant = (string)($get['carburant'] ?? '');
    if (isset(CARBURANTS[$carburant])) {
        $f['carburant'] = $carburant;
    }
    $places = filter_var($get['places'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2, 'max_range' => 9]]);
    if ($places !== false && $places !== null) {
        $f['places'] = $places;
    }
    $prix = filter_var($get['prix_max'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
    if ($prix !== false && $prix !== null) {
        $f['prix_max'] = $prix;
    }
    $tri = (string)($get['tri'] ?? '');
    if (isset(TRIS[$tri])) {
        $f['tri'] = $tri;
    }
    $page = filter_var($get['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
    $f['page'] = $page ?: 1;

    [$f['debut'], $f['fin'], $f['erreur']] = valider_periode($get['debut'] ?? null, $get['fin'] ?? null);
    return $f;
}

/**
 * SQL condition: the car has left the agency (departure report done) and has not come back:
 * the booking is still confirmed (not marked as returned) and has no return report.
 * With $enRetard, only when its planned return date is already past.
 * $alias is the vehicles table alias, $param a placeholder bound to today's date (Y-m-d).
 */
function sql_voiture_sortie(string $alias, string $param, bool $enRetard = false): string
{
    $retard = $enRetard ? " AND rs.date_fin < $param" : '';
    return "EXISTS (
        SELECT 1 FROM reservations rs
        JOIN etats_des_lieux dep ON dep.id_reservation = rs.id AND dep.type = 'depart'
        WHERE rs.id_vehicule = $alias.id
          AND rs.statut_reservation = 'validee'
          AND NOT EXISTS (SELECT 1 FROM etats_des_lieux ret WHERE ret.id_reservation = rs.id AND ret.type = 'retour')$retard)";
}

/**
 * SQL condition: the agency blocked this car on a day between $debut and $fin (placeholders, each used once).
 * $alias is the vehicles table alias.
 */
function sql_voiture_bloquee(string $alias, string $debut, string $fin): string
{
    return "EXISTS (SELECT 1 FROM vehicule_blocages vb
        WHERE vb.id_vehicule = $alias.id AND vb.date_debut <= $fin AND vb.date_fin >= $debut)";
}

/** SQL condition: this confirmed booking's car left, its return date is past and it is not back. $param = today, used once. */
function sql_reservation_en_retard(string $alias, string $param): string
{
    return "($alias.statut_reservation = 'validee' AND $alias.date_fin < $param
        AND EXISTS (SELECT 1 FROM etats_des_lieux dep WHERE dep.id_reservation = $alias.id AND dep.type = 'depart')
        AND NOT EXISTS (SELECT 1 FROM etats_des_lieux ret WHERE ret.id_reservation = $alias.id AND ret.type = 'retour'))";
}

/**
 * SQL condition: the car is rented right now, either a confirmed booking covers today
 * or it has left and has not been checked back in yet (late return).
 * $param is used once, bound to today's date (Y-m-d).
 */
function sql_voiture_louee_maintenant(string $alias, string $param): string
{
    return "(EXISTS (
        SELECT 1 FROM reservations rl
        WHERE rl.id_vehicule = $alias.id
          AND rl.statut_reservation = 'validee'
          AND $param BETWEEN rl.date_debut AND rl.date_fin)
        OR " . sql_voiture_sortie($alias, $param) . ')';
}

/**
 * Search active vehicles of visible agencies.
 * With a period: only vehicles with no pending/validated reservation and no blocked date overlapping it.
 * Returns ['vehicules' => [...], 'total' => int, 'pages' => int, 'page' => int].
 */
function rechercher_vehicules(PDO $pdo, array $f): array
{
    $where  = ["v.statut = 'actif'", 'a.actif = 1', sql_abonnement_en_cours('a')];
    $params = [];

    if (($f['agence'] ?? null) !== null) { $where[] = 'a.id = :agence';   $params[':agence'] = (int)$f['agence']; }
    if ($f['ville'] !== null)     { $where[] = 'a.ville = :ville';             $params[':ville'] = $f['ville']; }
    if ($f['boite'] !== null)     { $where[] = 'v.boite_vitesse = :boite';     $params[':boite'] = $f['boite']; }
    if ($f['carburant'] !== null) { $where[] = 'v.carburant = :carburant';     $params[':carburant'] = $f['carburant']; }
    if ($f['places'] !== null)    { $where[] = 'v.nb_places >= :places';       $params[':places'] = $f['places']; }
    if ($f['prix_max'] !== null)  { $where[] = 'v.prix_jour <= :prix_max';     $params[':prix_max'] = $f['prix_max']; }
    if ($f['debut'] !== null) {
        // Same overlap rule as vehicule_disponible()
        $where[] = "NOT EXISTS (
            SELECT 1 FROM reservations r
            WHERE r.id_vehicule = v.id
              AND r.statut_reservation IN ('en_attente','validee')
              AND r.date_debut <= :fin
              AND r.date_fin   >= :debut)";
        $params[':debut'] = $f['debut'];
        $params[':fin']   = $f['fin'];
        $where[] = 'NOT ' . sql_voiture_bloquee('v', ':bloc_debut', ':bloc_fin');
        $params[':bloc_debut'] = $f['debut'];
        $params[':bloc_fin']   = $f['fin'];
        // A car that left and is late coming back: its return date is unknown
        $where[] = 'NOT ' . sql_voiture_sortie('v', ':auj_retard', true);
        $params[':auj_retard'] = date('Y-m-d');
    } else {
        // No dates: the catalogue shows what can be taken now, so a car rented or blocked today is hidden
        $where[] = 'NOT ' . sql_voiture_louee_maintenant('v', ':auj');
        $params[':auj'] = date('Y-m-d');
        $where[] = 'NOT ' . sql_voiture_bloquee('v', ':bloc_debut', ':bloc_fin');
        $params[':bloc_debut'] = $params[':bloc_fin'] = date('Y-m-d');
    }

    $from = 'FROM vehicules v JOIN agences a ON a.id = v.id_agence WHERE ' . implode(' AND ', $where);

    $count = $pdo->prepare("SELECT COUNT(*) $from");
    $count->execute($params);
    $total = (int)$count->fetchColumn();

    $pages  = max(1, (int)ceil($total / CATALOGUE_PAR_PAGE));
    $page   = min($f['page'], $pages);
    $offset = ($page - 1) * CATALOGUE_PAR_PAGE;
    $order  = TRIS[$f['tri']][1];                      // from the whitelist, never from the URL

    $stmt = $pdo->prepare(
        "SELECT v.*, a.nom AS agence_nom, a.ville, a.slug AS agence_slug $from
         ORDER BY $order LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $k => $val) {
        $stmt->bindValue($k, $val, is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', CATALOGUE_PAR_PAGE, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['vehicules' => $stmt->fetchAll(), 'total' => $total, 'pages' => $pages, 'page' => $page];
}

/** One public vehicle (active, visible agency) or null. */
function trouver_vehicule_public(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        "SELECT v.*, a.nom AS agence_nom, a.ville, a.adresse, a.telephone, a.whatsapp, a.slug AS agence_slug
         FROM vehicules v JOIN agences a ON a.id = v.id_agence
         WHERE v.id = ? AND v.statut = 'actif' AND a.actif = 1
           AND " . sql_abonnement_en_cours('a')
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** Query string that keeps the current filters, with some values changed. */
function catalogue_url(array $f, array $changes = []): string
{
    $keep = [];
    foreach (['ville', 'boite', 'carburant', 'places', 'prix_max', 'debut', 'fin', 'tri', 'page'] as $k) {
        $v = array_key_exists($k, $changes) ? $changes[$k] : ($f[$k] ?? null);
        if ($v !== null && $v !== '' && !($k === 'page' && (int)$v === 1) && !($k === 'tri' && $v === 'prix_asc')) {
            $keep[$k] = $v;
        }
    }
    return BASE_URL . '/index.php' . ($keep ? '?' . http_build_query($keep) : '');
}

/** Link to a vehicle page or to the booking page, keeping the chosen dates. */
function vehicule_url(string $page, int $id, ?string $debut, ?string $fin): string
{
    $q = ['id' => $id];
    if ($debut !== null && $fin !== null) {
        $q['debut'] = $debut;
        $q['fin']   = $fin;
    }
    return BASE_URL . '/' . $page . '?' . http_build_query($q);
}

/** WhatsApp link (digits only), or null. */
function whatsapp_url(?string $numero, string $message): ?string
{
    $digits = preg_replace('/^00/', '', preg_replace('/\D+/', '', (string)$numero));   // 00212... -> 212...
    if (preg_match('/^0[5-7]\d{8}$/', $digits)) {
        $digits = '212' . substr($digits, 1);          // Moroccan local number 06... -> 2126...
    }
    return strlen($digits) >= 8 ? 'https://wa.me/' . $digits . '?text=' . rawurlencode($message) : null;
}

/** Neutral car silhouette, shown until the agency uploads a photo. */
function car_silhouette(): string
{
    return '<div class="car-silhouette" aria-hidden="true"><svg viewBox="0 0 240 90" xmlns="http://www.w3.org/2000/svg">'
         . '<path d="M18 62c0-7 4-12 11-14l30-7 22-19c5-4 11-6 18-6h46c8 0 15 3 21 8l24 19 25 4c9 2 15 8 15 17v6c0 4-3 7-7 7h-12a24 24 0 0 0-47 0H85a24 24 0 0 0-47 0H25c-4 0-7-3-7-7v-8zm77-41-18 17h56V17H105c-4 0-7 1-10 4zm46-4v21h52l-18-15c-3-4-8-6-13-6h-21z"/>'
         . '<circle cx="61" cy="74" r="15"/><circle cx="185" cy="74" r="15"/></svg></div>';
}

/** Photo of a vehicle, or the silhouette. */
function vehicule_media(array $v): string
{
    if (!empty($v['image_url'])) {
        return '<img src="' . e(BASE_URL . '/' . $v['image_url']) . '" alt="' . e($v['marque'] . ' ' . $v['modele']) . '" loading="lazy">';
    }
    return car_silhouette();
}

/** A public agency (active, subscription in force) by its slug, with its number of cars, or null. */
function trouver_agence_publique(PDO $pdo, string $slug): ?array
{
    if (!preg_match('/^[a-z0-9-]{2,140}$/', $slug)) {
        return null;
    }
    $stmt = $pdo->prepare(
        "SELECT a.*, (SELECT COUNT(*) FROM vehicules v WHERE v.id_agence = a.id AND v.statut = 'actif') AS nb_vehicules
         FROM agences a WHERE a.slug = ? AND a.actif = 1 AND " . sql_abonnement_en_cours('a')
    );
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

/** Link to the public page of an agency. */
function agence_url(string $slug): string
{
    return BASE_URL . '/agence.php?a=' . rawurlencode($slug);
}

/** Absolute URL of the current site (for sharing). */
function url_absolue(string $chemin): string
{
    $https  = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $hote   = preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return ($https ? 'https' : 'http') . '://' . $hote . $chemin;
}

