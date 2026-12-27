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

/** $lien: internal page (without BASE_URL) that helps to solve the problem, shown as « Voir ». */
function flash(string $type, string $message, ?string $lien = null): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message, 'lien' => $lien];
}

function flash_render(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $html .= '<div class="alert alert-' . e($f['type']) . ' alert-dismissible fade show" role="alert">'
               . e($f['message'])
               . (isset($f['lien']) ? ' <a class="alert-link" href="' . e(BASE_URL . '/' . $f['lien']) . '">Voir</a>' : '')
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

/** "2026-12-28" -> "28/12/2026" */
function date_fr(string $date): string
{
    return date('d/m/Y', strtotime($date));
}

/**
 * Read an amount typed in a form ("1500", "1 500,50", "1500.50") as whole centimes.
 * Null when it is not a plain amount: negative, more than 2 decimals, "1e3", empty, or above $maxMad.
 */
function lire_centimes(string $valeur, int $maxMad): ?int
{
    if (!preg_match('/^(\d{1,9}|\d{1,3}(?:[ \x{00A0}\x{202F}]\d{3})+)(?:[.,](\d{1,2}))?$/u', trim($valeur), $m)) {
        return null;
    }
    $entier = preg_replace('/\D+/', '', $m[1]);
    if (strlen($entier) > 9) {
        return null;
    }
    $centimes = (int)$entier * 100 + (int)str_pad($m[2] ?? '', 2, '0');
    return $centimes <= $maxMad * 100 ? $centimes : null;
}

/** An amount stored in the database ("1500.50") as whole centimes. */
function en_centimes(string|float|null $montant): int
{
    return (int)round((float)$montant * 100);
}

/** Centimes as a DECIMAL(10,2) value: 150050 -> "1500.50". */
function montant_sql(int $centimes): string
{
    return sprintf('%d.%02d', intdiv($centimes, 100), $centimes % 100);
}
