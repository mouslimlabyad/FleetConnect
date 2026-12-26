<?php
/**
 * Fake SMTP server for tests/emails.php. Usage: php smtp_faux.php <port> <folder> <mode>
 * Writes one JSON line per event to <folder>/smtp.log. Modes: normal, muet (accepts and never answers).
 * It never offers STARTTLS and refuses the address refuse@test.ma.
 */
if (PHP_SAPI !== 'cli') exit;
[, $port, $dossier, $mode] = $argv;
$serveur = stream_socket_server("tcp://127.0.0.1:$port", $no, $msg) ?: exit("smtp_faux: $msg\n");
$noter = fn(string $type, string $valeur = '') => file_put_contents("$dossier/smtp.log", json_encode([$type, $valeur]) . "\n", FILE_APPEND | LOCK_EX);
$noter('pret');
$ouvertes = [];
while (true) {
    $c = @stream_socket_accept($serveur, 60);
    if (!$c) exit;
    $noter('connexion');
    if ($mode === 'muet') {
        $ouvertes[] = $c;
        continue;
    }
    $dire = fn(string $l) => fwrite($c, "$l\r\n");
    $dire('220 faux');
    while (($l = fgets($c)) !== false) {
        $l = rtrim($l, "\r\n");
        $cmd = strtoupper(strtok($l, ' ') ?: '');
        if ($cmd === 'EHLO') {
            $noter('ehlo', substr($l, 5));
            fwrite($c, "250-faux\r\n250 AUTH PLAIN\r\n");
        } elseif ($cmd === 'AUTH') {
            $noter('auth', $l);
            if (count(explode(' ', $l)) < 3) {         // AUTH PLAIN on two lines
                $dire('334 ');
                $noter('secret', (string)base64_decode(rtrim((string)fgets($c), "\r\n")));
            }
            $dire('235 ok');
        } elseif ($cmd === 'RCPT') {
            $refus = str_contains($l, 'refuse@test.ma');
            $noter('rcpt', $l);
            $dire($refus ? '550 inconnu' : '250 ok');
        } elseif ($cmd === 'DATA') {
            $dire('354 go');
            $m = '';
            while (($x = fgets($c)) !== false && rtrim($x, "\r\n") !== '.') $m .= $x;
            $noter('message', $m);
            $dire('250 ok');
        } elseif ($cmd === 'QUIT') {
            $dire('221 bye');
            break;
        } else {
            if ($cmd === 'MAIL') $noter('mail', $l);
            $dire('250 ok');
        }
    }
    fclose($c);
}
