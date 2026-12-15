<?php
/**
 * FleetConnect - Sprint 10: emails (plain text, UTF-8).
 * Transport (config/config.local.php, key 'mail'):
 *   'fichier' : written to storage/emails/ (default in dev; read them at dev-emails.php from this computer)
 *   'mail'    : PHP mail() of the host (default in prod)
 *   'aucun'   : nothing is sent
 * An email never blocks the action that triggered it: failures are only logged.
 */

const EMAILS_DOSSIER = __DIR__ . '/../storage/emails';

/** Absolute link for an email, built from SITE_URL (never from the Host header). Null when SITE_URL is not set. */
function lien_email(string $chemin): ?string
{
    if (SITE_URL === '') {
        error_log('FleetConnect: site_url is missing in config/config.local.php, links in emails are disabled.');
        return null;
    }
    return SITE_URL . BASE_URL . '/' . ltrim($chemin, '/');
}

function envoyer_email(string $a, string $sujet, string $texte): bool
{
    $a = trim($a);
    if (!filter_var($a, FILTER_VALIDATE_EMAIL) || preg_match('/[\r\n]/', $a)) {
        return false;
    }
    $sujet = trim(preg_replace('/[\r\n]+/', ' ', $sujet));
    $texte = str_replace(["\r\n", "\r"], "\n", $texte) . "\n\n-- \n" . APP_NAME . ', un produit ' . APP_VENDOR . "\nCet email est automatique, merci de ne pas y répondre.\n";
    $cfg = MAIL_CONFIG;
    $from = filter_var($cfg['from'], FILTER_VALIDATE_EMAIL) ? $cfg['from'] : 'no-reply@localhost';
    $fromNom = mb_encode_mimeheader(preg_replace('/[\r\n"]+/', '', (string)$cfg['from_nom']), 'UTF-8');

    try {
        switch ($cfg['transport']) {
            case 'aucun':
                return true;
            case 'fichier':
                if (!is_dir(EMAILS_DOSSIER) && !mkdir(EMAILS_DOSSIER, 0775, true)) {
                    return false;
                }
                $nom = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.txt';
                $contenu = "A: $a\nDe: {$cfg['from_nom']} <$from>\nDate: " . date('d/m/Y H:i') . "\nSujet: $sujet\n\n$texte";
                return file_put_contents(EMAILS_DOSSIER . '/' . $nom, $contenu) !== false;
            case 'mail':
                $entetes = [
                    'From' => "$fromNom <$from>",
                    'MIME-Version' => '1.0',
                    'Content-Type' => 'text/plain; charset=UTF-8',
                    'Content-Transfer-Encoding' => '8bit',
                    'X-Mailer' => APP_NAME,
                ];
                $ok = mail($a, mb_encode_mimeheader($sujet, 'UTF-8'), $texte, $entetes, '-f' . $from);
                if (!$ok) error_log("FleetConnect: mail() failed for $a");
                return $ok;
        }
    } catch (Throwable $e) {
        error_log('envoyer_email: ' . $e->getMessage());
    }
    return false;
}

/** Same text as the in-app notification, sent to the user's email with the link. */
function email_notification(PDO $pdo, int $idUtilisateur, string $message, ?string $lien): void
{
    try {
        $stmt = $pdo->prepare('SELECT nom, email FROM utilisateurs WHERE id = ?');
        $stmt->execute([$idUtilisateur]);
        $u = $stmt->fetch();
        if (!$u) return;
        $url = $lien !== null ? lien_email($lien) : null;
        $texte = "Bonjour {$u['nom']},\n\n$message\n" . ($url ? "\nVoir le détail : $url\n" : '');
        envoyer_email($u['email'], APP_NAME . ' : ' . mb_strimwidth($message, 0, 70, '…'), $texte);
    } catch (Throwable $e) {
        error_log('email_notification: ' . $e->getMessage());
    }
}

/** Emails written in dev mode, newest first (for dev-emails.php). */
function emails_dev(int $limite = 30): array
{
    $fichiers = glob(EMAILS_DOSSIER . '/*.txt') ?: [];
    rsort($fichiers);
    return array_map(fn($f) => ['nom' => basename($f), 'contenu' => (string)file_get_contents($f)], array_slice($fichiers, 0, $limite));
}
