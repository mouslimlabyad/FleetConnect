<?php
/**
 * FleetConnect - JSON API helpers (Sprint 13). Used by api/v1/index.php only.
 *
 * Answers: {"data": ..., "meta": {...}} on success, {"erreur": {"code", "message", "champs"?}} on error.
 * Auth: "Authorization: Bearer fc_<64 hex>". Only the SHA-256 of a token is stored (table api_jetons).
 * Only client accounts use the API: agency staff work in the web back office.
 */

const API_VERSION      = '1.0';
const API_JETON_JOURS  = 90;        // a token unused for 90 days expires
const API_CORPS_MAX    = 65536;     // bytes

/* ---------- Answers ---------- */

function api_entetes(): void
{
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Vary: Authorization, Origin');
}

function api_json(mixed $data, int $code = 200, ?array $meta = null): never
{
    http_response_code($code);
    api_entetes();
    if ($code === 204) {
        exit;
    }
    $corps = ['data' => $data];
    if ($meta !== null) {
        $corps['meta'] = $meta;
    }
    echo json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    exit;
}

function api_erreur(int $http, string $code, string $message, array $champs = []): never
{
    http_response_code($http);
    api_entetes();
    $e = ['code' => $code, 'message' => $message];
    if ($champs) {
        $e['champs'] = $champs;
    }
    echo json_encode(['erreur' => $e], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Allowed browser origins (Expo web in development, or what config.local.php lists). Native apps send no Origin. */
function api_cors(): void
{
    $origine = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origine === '') {
        return;
    }
    if (in_array($origine, API_CORS, true)) {
        header('Access-Control-Allow-Origin: ' . $origine);
        header('Access-Control-Allow-Headers: Authorization, Content-Type');
        header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
        header('Access-Control-Max-Age: 600');
    }
}

/** JSON body of a POST/PATCH/DELETE, as an array. */
function api_corps(): array
{
    $type = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
    $brut = file_get_contents('php://input', false, null, 0, API_CORPS_MAX + 1);
    if ($brut === false || $brut === '') {
        return [];
    }
    if ($type !== 'application/json') {
        api_erreur(415, 'type_contenu', 'Envoyez le corps en JSON (Content-Type: application/json).');
    }
    if (strlen($brut) > API_CORPS_MAX) {
        api_erreur(413, 'trop_gros', 'Requête trop volumineuse.');
    }
    $d = json_decode($brut, true);
    if (!is_array($d)) {
        api_erreur(400, 'json_invalide', 'Le corps de la requête n\'est pas un objet JSON valide.');
    }
    return $d;
}

function api_texte(array $d, string $cle): string
{
    return is_scalar($d[$cle] ?? null) ? trim((string)$d[$cle]) : '';
}

/* ---------- Tokens ---------- */

/** Create a token for this device; the clear value is returned once and never stored. */
function api_creer_jeton(PDO $pdo, int $idUtilisateur, string $appareil): array
{
    $jeton = 'fc_' . bin2hex(random_bytes(32));
    $appareil = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $appareil) ?: 'Application', 0, 80);
    $pdo->prepare('INSERT INTO api_jetons (id_utilisateur, jeton_hash, appareil, utilise_at, expire_at)
                   VALUES (?, ?, ?, NOW(), NOW() + INTERVAL ' . API_JETON_JOURS . ' DAY)')
        ->execute([$idUtilisateur, hash('sha256', $jeton), $appareil]);
    $exp = (new DateTimeImmutable('+' . API_JETON_JOURS . ' days'))->format(DATE_ATOM);
    return ['jeton' => $jeton, 'type' => 'Bearer', 'expire_le' => $exp];
}

function api_jeton_recu(): ?string
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if ($h === '' && function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $k => $v) {
            if (strcasecmp($k, 'Authorization') === 0) $h = $v;
        }
    }
    return preg_match('/^Bearer\s+(fc_[a-f0-9]{64})$/', trim($h), $m) ? $m[1] : null;
}

/**
 * The client behind the Bearer token, or a 401 answer.
 * A used token stays valid 90 more days (refreshed at most once an hour, not on every request).
 */
function api_client(PDO $pdo): array
{
    $jeton = api_jeton_recu();
    if ($jeton === null) {
        api_erreur(401, 'non_connecte', 'Connectez-vous pour continuer.');
    }
    $stmt = $pdo->prepare("SELECT j.id AS id_jeton, j.utilise_at, u.id, u.nom, u.email, u.telephone, u.role, u.created_at
                           FROM api_jetons j JOIN utilisateurs u ON u.id = j.id_utilisateur
                           WHERE j.jeton_hash = ? AND j.revoque_at IS NULL AND j.expire_at > NOW()");
    $stmt->execute([hash('sha256', $jeton)]);
    $u = $stmt->fetch();
    if (!$u || $u['role'] !== ROLE_CLIENT) {
        api_erreur(401, 'jeton_invalide', 'Session expirée. Reconnectez-vous.');
    }
    if (strtotime($u['utilise_at']) < time() - 3600) {
        $pdo->prepare('UPDATE api_jetons SET utilise_at = NOW(), expire_at = NOW() + INTERVAL ' . API_JETON_JOURS . ' DAY WHERE id = ?')
            ->execute([$u['id_jeton']]);
    }
    return $u;
}

/** Revoke every token of a user (password changed or reset, account deleted), except one if given. */
function api_revoquer_jetons(PDO $pdo, int $idUtilisateur, ?int $saufIdJeton = null): void
{
    $sql = 'UPDATE api_jetons SET revoque_at = NOW() WHERE id_utilisateur = ? AND revoque_at IS NULL';
    $p = [$idUtilisateur];
    if ($saufIdJeton !== null) {
        $sql .= ' AND id <> ?';
        $p[] = $saufIdJeton;
    }
    $pdo->prepare($sql)->execute($p);
}

/* ---------- Shapes sent to the app ---------- */

/** Absolute URL of an uploaded file (the app is not on the same site). */
function api_url_fichier(?string $chemin): ?string
{
    if ($chemin === null || $chemin === '') return null;
    return (SITE_URL !== '' ? SITE_URL : '') . BASE_URL . '/' . ltrim($chemin, '/');
}

function api_utilisateur(array $u): array
{
    return ['id' => (int)$u['id'], 'nom' => $u['nom'], 'email' => $u['email'], 'telephone' => $u['telephone'] ?? null];
}

function api_vehicule(array $v, ?string $debut = null, ?string $fin = null, bool $detail = false): array
{
    $out = [
        'id'          => (int)$v['id'],
        'marque'      => $v['marque'],
        'modele'      => $v['modele'],
        'annee'       => $v['annee'] !== null ? (int)$v['annee'] : null,
        'carburant'   => $v['carburant'],
        'boite'       => $v['boite_vitesse'],
        'places'      => (int)$v['nb_places'],
        'prix_jour'   => (float)$v['prix_jour'],
        'caution'     => (float)$v['caution'],
        'image'       => api_url_fichier($v['image_url'] ?? null),
        'agence'      => ['nom' => $v['agence_nom'], 'ville' => $v['ville'], 'slug' => $v['agence_slug']],
    ];
    if ($detail) {
        $out['agence'] += ['adresse' => $v['adresse'] ?? null, 'telephone' => $v['telephone'] ?? null, 'whatsapp' => $v['whatsapp'] ?? null];
    }
    if ($debut !== null && $fin !== null) {
        $jours = nb_jours($debut, $fin);
        $out['periode'] = ['debut' => $debut, 'fin' => $fin, 'jours' => $jours, 'prix_total' => round((float)$v['prix_jour'] * $jours, 2)];
    }
    return $out;
}
