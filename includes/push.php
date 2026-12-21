<?php
/**
 * FleetConnect - Sprint 17: push notifications to the mobile app, through the Expo push service (free).
 * Settings (config/config.local.php, key 'push'):
 *   'actif'       => true            false = nothing is sent (default in dev)
 *   'jeton_acces' => ''              Expo access token, if "Enhanced security for push" is on in expo.dev
 *   'url'         => Expo's address  (only changed for tests)
 * A push never blocks the action that triggered it: errors are only logged.
 */

const PUSH_FORMAT_JETON = '/^Expo(nent)?PushToken\[[A-Za-z0-9_-]{10,180}\]$/';

/** Save (or move) this phone's push token, tied to the app sign-in that sent it. */
function push_enregistrer(PDO $pdo, int $idUtilisateur, int $idApiJeton, string $jeton, string $plateforme): bool
{
    if (!preg_match(PUSH_FORMAT_JETON, $jeton) || !in_array($plateforme, ['ios', 'android'], true)) {
        return false;
    }
    // A phone that changes account keeps one row: the token belongs to the last account signed in on it
    $pdo->prepare('INSERT INTO push_jetons (id_utilisateur, id_api_jeton, jeton_expo, plateforme) VALUES (?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE id_utilisateur = VALUES(id_utilisateur), id_api_jeton = VALUES(id_api_jeton), plateforme = VALUES(plateforme)')
        ->execute([$idUtilisateur, $idApiJeton, $jeton, $plateforme]);
    return true;
}

function push_supprimer(PDO $pdo, int $idUtilisateur, string $jeton): void
{
    $pdo->prepare('DELETE FROM push_jetons WHERE id_utilisateur = ? AND jeton_expo = ?')->execute([$idUtilisateur, $jeton]);
}

/** Send one notification to every phone of a user that is still signed in. */
function envoyer_push(PDO $pdo, int $idUtilisateur, string $message, ?string $lien): void
{
    $cfg = PUSH_CONFIG;
    if (empty($cfg['actif']) || !function_exists('curl_init')) {
        return;
    }
    try {
        $stmt = $pdo->prepare('SELECT p.id, p.jeton_expo FROM push_jetons p JOIN api_jetons j ON j.id = p.id_api_jeton
                               WHERE p.id_utilisateur = ? AND j.revoque_at IS NULL AND j.expire_at > NOW()');
        $stmt->execute([$idUtilisateur]);
        $jetons = $stmt->fetchAll();
        if (!$jetons) {
            return;
        }
        $reservation = $lien !== null && preg_match('/resa-(\d+)/', $lien, $m) ? (int)$m[1] : null;
        $messages = array_map(fn($j) => [
            'to' => $j['jeton_expo'],
            'title' => APP_NAME,
            'body' => mb_substr($message, 0, 178),
            'sound' => 'default',
            'channelId' => 'reservations',
            'data' => ['reservation_id' => $reservation],
        ], $jetons);

        $entetes = ['Content-Type: application/json', 'Accept: application/json', 'Accept-Encoding: gzip, deflate'];
        if (!empty($cfg['jeton_acces'])) {
            $entetes[] = 'Authorization: Bearer ' . $cfg['jeton_acces'];
        }
        $ch = curl_init($cfg['url']);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($messages, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $entetes,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
        ]);
        $reponse = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($reponse === false || $code !== 200) {
            error_log("FleetConnect push: Expo answered HTTP $code");
            return;
        }
        // One ticket per message, same order. A phone that uninstalled the app answers DeviceNotRegistered: forget it.
        $tickets = json_decode((string)$reponse, true)['data'] ?? [];
        foreach ($tickets as $i => $t) {
            if (($t['status'] ?? '') === 'error' && (($t['details']['error'] ?? '') === 'DeviceNotRegistered') && isset($jetons[$i])) {
                $pdo->prepare('DELETE FROM push_jetons WHERE id = ?')->execute([$jetons[$i]['id']]);
            } elseif (($t['status'] ?? '') === 'error') {
                error_log('FleetConnect push: ' . ($t['message'] ?? 'error'));
            }
        }
    } catch (Throwable $e) {
        error_log('envoyer_push: ' . $e->getMessage());
    }
}
