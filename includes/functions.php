<?php
/**
 * FleetConnect - shared helper functions.
 */

/** Escape output (XSS protection). Use on EVERY value printed in HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Redirect and stop the script. */
function redirect(string $path): never
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}

/** Redirect to a full internal URL that already contains BASE_URL. */
function redirect_to(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Format a price in Moroccan dirhams. Whole amounts are shown without decimals (250 MAD). */
function money(float $amount): string
{
    $decimals = fmod($amount, 1.0) == 0.0 ? 0 : 2;
    return number_format($amount, $decimals, ',', "\u{202F}") . "\u{00A0}MAD";
}

/* ---------- CSRF protection ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Hidden input to put inside every POST form. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function csrf_verify(): void
{
    // Files above post_max_size: PHP drops the whole form, token included. Say so instead of a CSRF error.
    if (!$_POST && !$_FILES && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0
        && str_starts_with((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/form-data')) {
        http_response_code(413);
        exit('Fichiers trop lourds pour un seul envoi. Revenez en arrière et choisissez moins de photos ou des photos plus légères.');
    }
    $sent     = (string)($_POST['csrf'] ?? '');
    $expected = (string)($_SESSION['csrf'] ?? '');
    // An empty token never matches (a fresh session has no token yet)
    if ($expected === '' || $sent === '' || !hash_equals($expected, $sent)) {
        http_response_code(403);
        exit('Requête invalide (CSRF).');
    }
}

/* ---------- Flash messages ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flash_render(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
               . e($f['message'])
               . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

/* ---------- Business rules ---------- */

/**
 * Number of rental days. date_fin is INCLUSIVE: 10 -> 12 = 3 days.
 */
function nb_jours(string $debut, string $fin): int
{
    $d1 = new DateTimeImmutable($debut);
    $d2 = new DateTimeImmutable($fin);
    return (int)$d1->diff($d2)->days + 1;
}

/**
 * Is the vehicle free for the given dates?
 * A vehicle is busy if a pending or validated reservation overlaps, if the agency blocked one of the dates,
 * or if it left and is late coming back (its return date is unknown). Same rule as rechercher_vehicules().
 */
function vehicule_disponible(PDO $pdo, int $idVehicule, string $debut, string $fin): bool
{
    $sql = "SELECT COUNT(*) FROM vehicules v
            WHERE v.id = :id
              AND (EXISTS (
                    SELECT 1 FROM reservations r
                    WHERE r.id_vehicule = v.id
                      AND r.statut_reservation IN ('en_attente','validee')
                      AND r.date_debut <= :fin
                      AND r.date_fin   >= :debut)
                   OR " . sql_voiture_bloquee('v', ':bloc_debut', ':bloc_fin') . "
                   OR " . sql_voiture_sortie('v', ':auj_retard', true) . ')';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idVehicule, ':debut' => $debut, ':fin' => $fin, ':bloc_debut' => $debut, ':bloc_fin' => $fin, ':auj_retard' => date('Y-m-d')]);
    return (int)$stmt->fetchColumn() === 0;
}
