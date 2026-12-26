<?php
/** Emails through SMTP, with a fake server: content, password, refused address, server down or silent. Started by tests/run.sh. */
if (PHP_SAPI !== 'cli') exit;
[, $base, $site] = $argv;
require __DIR__ . '/outils.php';
require $site . '/config/db.php';          // the test database, never the real one
date_default_timezone_set('Africa/Casablanca');

const MDP = 'motdepasse-test';
$dossier = "$site/storage/smtp-test";
mkdir($dossier, 0775, true);
$local = "$site/config/config.local.php";
$avant = file_get_contents($local);
$libre = function (): int { $s = stream_socket_server('tcp://127.0.0.1:0'); $p = (int)substr(strrchr(stream_socket_get_name($s, false), ':'), 1); fclose($s); return $p; };
$faux = null;
$arreter = function () use (&$faux): void { if ($faux) { proc_terminate($faux); proc_close($faux); $faux = null; } };
$demarrer = function (string $mode) use (&$faux, $arreter, $libre, $dossier): int {
    $arreter();
    @unlink("$dossier/smtp.log");
    $port = $libre();
    $faux = proc_open([PHP_BINARY, __DIR__ . '/smtp_faux.php', (string)$port, $dossier, $mode], [], $tubes);
    for ($i = 0; $i < 50 && !is_file("$dossier/smtp.log"); $i++) usleep(100000);
    return $port;
};
/** The site (its temporary copy) now sends its emails with these SMTP settings. */
$regler = function (array $smtp) use ($local, $base): void {
    file_put_contents($local, '<?php return ' . var_export(['base_url' => '', 'env' => 'dev', 'site_url' => $base, 'mail' => [
        'transport' => 'smtp', 'from' => 'no-reply@fleet.test', 'from_nom' => 'FleetConnect Équipe', 'smtp' => $smtp]], true) . ';');
};
register_shutdown_function(function () use ($arreter, $local, $avant): void { $arreter(); file_put_contents($local, $avant); });
$recus = function (string $type) use ($dossier): array {
    $l = array_map(fn($x) => json_decode($x, true), file("$dossier/smtp.log", FILE_IGNORE_NEW_LINES) ?: []);
    return array_values(array_map(fn($x) => $x[1], array_filter($l, fn($x) => $x[0] === $type)));
};
/** Send emails from one process, as one page does. Returns [results, seconds, log]. */
$envoyer = function (array $emails) use ($site): array {
    $code = 'define("FC_API", 1); require $argv[1] . "/config/config.php"; $r = []; foreach (json_decode($argv[2], true) as $e) $r[] = envoyer_email(...$e); echo json_encode($r);';
    $t = microtime(true);
    $p = proc_open([PHP_BINARY, '-d', 'display_errors=0', '-d', 'log_errors=1', '-d', 'error_log=', '-r', $code, $site, json_encode($emails)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $tubes);
    $sortie = stream_get_contents($tubes[1]);
    $journal = stream_get_contents($tubes[2]);
    proc_close($p);
    return [json_decode($sortie, true), microtime(true) - $t, $journal];
};
$smtp = fn(int $port, string $chiffrement = 'aucun') => ['serveur' => '127.0.0.1', 'port' => $port, 'chiffrement' => $chiffrement, 'utilisateur' => 'no-reply@fleet.test', 'mot_de_passe' => 'secret-boite'];

$pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES ('Client Email', 'smtp@test.ma', ?, 'client')")->execute([password_hash(MDP, PASSWORD_DEFAULT)]);

titre('Page du site : mot de passe oublié');
$regler($smtp($demarrer('normal')));
$pdo->exec('DELETE FROM mot_de_passe_jetons');   // the other tests already used part of the limit of this IP
$n = (new Navigateur($base))->post('mot-de-passe-oublie.php', ['email' => 'smtp@test.ma']);
$m = quoted_printable_decode($recus('message')[0] ?? '');
verifier('email reçu par le serveur SMTP', count($recus('message')) === 1, "HTTP $n->code");
verifier('bon destinataire', str_contains($recus('rcpt')[0] ?? '', 'smtp@test.ma'));
verifier('expéditeur', str_contains($recus('mail')[0] ?? '', 'no-reply@fleet.test'));
verifier('lien complet dans le texte', (bool)preg_match('#' . preg_quote($base) . '/reinitialiser-mot-de-passe\.php\?jeton=[a-f0-9]{64}#', $m));
verifier('accents conservés', str_contains($m, 'ne pas y répondre'));
verifier('identifiants transmis au serveur', str_contains($recus('secret')[0] ?? '', 'secret-boite'));
verifier('nom de machine tiré de l\'expéditeur, pas du navigateur', ($recus('ehlo')[0] ?? '') === 'fleet.test' && (bool)preg_match('/^Message-ID: <[^>]+@fleet\.test>/mi', $recus('message')[0] ?? ''));
verifier('vrais retours à la ligne', !str_contains($recus('message')[0] ?? '=0A', '=0A'));
$duree = function (string $email) use ($base): float { $n = new Navigateur($base); $t = microtime(true); $n->post('mot-de-passe-oublie.php', ['email' => $email]); return microtime(true) - $t; };
[$connu, $inconnu] = [$duree('smtp@test.ma'), $duree('inconnu@test.ma')];
verifier('la durée ne dit pas si le compte existe', min($connu, $inconnu) >= 2 && abs($connu - $inconnu) < 0.5, round($connu, 2) . ' s / ' . round($inconnu, 2) . ' s');

titre('Plusieurs emails dans une page');
$regler($smtp($demarrer('normal')));
[$r] = $envoyer([['a@test.ma', 'Un', 'texte'], ['refuse@test.ma', 'Deux', 'texte'], ['b@test.ma', "Trois\r\nBcc: pirate@test.ma", "é\n.\nfin"]]);
verifier('une adresse refusée ne bloque pas les suivantes', $r === [true, false, true], json_encode($r));
verifier('pas d\'en-tête injecté par le sujet', !str_contains(implode('', $recus('rcpt')), 'pirate') && !preg_match('/^Bcc:/mi', $recus('message')[1] ?? ''));
verifier('un point seul ne coupe pas le texte', str_contains($recus('message')[1] ?? '', 'fin'));
verifier('un seul destinataire par email', count($recus('rcpt')) === 3);

titre('Le mot de passe ne part jamais en clair');
$regler($smtp($demarrer('normal'), 'tls'));
[$r, , $journal] = $envoyer([['a@test.ma', 'Un', 'texte']]);
verifier('serveur sans chiffrement : rien n\'est envoyé', $r === [false] && !$recus('auth') && !$recus('message'));
verifier('mot de passe absent du journal d\'erreurs', $journal !== '' && !str_contains($journal, 'secret-boite'));
$regler(['serveur' => 'mail.exemple.test'] + $smtp(25));
[$r] = $envoyer([['a@test.ma', 'Un', 'texte']]);
verifier('« aucun » refusé pour un serveur distant', $r === [false]);

titre('Serveur en panne ou muet');
$arreter();
$regler($smtp($libre()));
$pdo->exec('DELETE FROM mot_de_passe_jetons');
$n = (new Navigateur($base))->post('mot-de-passe-oublie.php', ['email' => 'smtp@test.ma']);
verifier('la page répond quand même', in_array($n->code, [200, 302], true) && !$n->contient('PHPMailer'), "HTTP $n->code");
verifier('la demande est enregistrée', (int)$pdo->query('SELECT COUNT(*) FROM mot_de_passe_jetons')->fetchColumn() === 1);
$regler($smtp($demarrer('muet')));
[$r, $duree] = $envoyer([['a@test.ma', 'Un', 'texte'], ['b@test.ma', 'Deux', 'texte'], ['c@test.ma', 'Trois', 'texte']]);
verifier('serveur muet : une seule attente, puis la page continue', $r === [false, false, false] && $duree < 15, round($duree, 1) . ' s');

bilan();
