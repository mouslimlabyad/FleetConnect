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
 * A vehicle is busy if a pending or validated reservation overlaps.
 */
function vehicule_disponible(PDO $pdo, int $idVehicule, string $debut, string $fin): bool
{
    $sql = "SELECT COUNT(*) FROM reservations
            WHERE id_vehicule = :id
              AND statut_reservation IN ('en_attente','validee')
              AND date_debut <= :fin
              AND date_fin   >= :debut";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idVehicule, ':debut' => $debut, ':fin' => $fin]);
    return (int)$stmt->fetchColumn() === 0;
}
