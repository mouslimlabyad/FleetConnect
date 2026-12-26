<?php
/** Small test tools: assertions and a browser with cookies. Used by the scripts of tests/. */

$GLOBALS['ok'] = 0;
$GLOBALS['ko'] = 0;

function verifier(string $nom, bool $condition, string $info = ''): void
{
    if ($condition) {
        $GLOBALS['ok']++;
        return;
    }
    $GLOBALS['ko']++;
    echo "  FAIL  $nom" . ($info !== '' ? " ($info)" : '') . "\n";
}

function titre(string $t): void
{
    echo "- $t\n";
}

function bilan(): never
{
    echo "\n{$GLOBALS['ok']} passed, {$GLOBALS['ko']} failed\n";
    exit($GLOBALS['ko'] ? 1 : 0);
}

/** One visitor: keeps its cookies, never follows redirects (tests check them). */
class Navigateur
{
    public int $code = 0;
    public string $corps = '';
    public string $vers = '';
    private array $cookies = [];

    public function __construct(private string $base) {}

    public function get(string $chemin): static
    {
        return $this->appel($chemin, null);
    }

    /** POST with the CSRF token of $page (or of the target page). */
    public function post(string $chemin, array $champs, ?string $page = null): static
    {
        $this->get($page ?? $chemin);
        preg_match('/name="csrf" value="([a-f0-9]+)"/', $this->corps, $m);
        return $this->appel($chemin, $champs + ['csrf' => $m[1] ?? '']);
    }

    /** POST with no CSRF token. */
    public function postSansJeton(string $chemin, array $champs): static
    {
        return $this->appel($chemin, $champs);
    }

    public function connexion(string $email, string $mdp): static
    {
        return $this->post('login.php', ['email' => $email, 'password' => $mdp]);
    }

    /** Call the JSON API. Returns the decoded answer; the HTTP code is in $code. */
    public function api(string $methode, string $chemin, ?array $corps = null, ?string $jeton = null): array
    {
        $c = curl_init($this->base . '/api/v1/index.php' . $chemin);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $methode,
            CURLOPT_HTTPHEADER => array_merge(['Content-Type: application/json'], $jeton ? ["Authorization: Bearer $jeton"] : [])]);
        if ($corps !== null) curl_setopt($c, CURLOPT_POSTFIELDS, json_encode($corps));
        $this->corps = (string)curl_exec($c);
        $this->code = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        return json_decode($this->corps, true) ?? [];
    }

    public function contient(string $texte): bool
    {
        return str_contains(html_entity_decode($this->corps, ENT_QUOTES), $texte);
    }

    private function appel(string $chemin, ?array $post): static
    {
        $c = curl_init($this->base . '/' . $chemin);
        $entetes = [];
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_COOKIE => implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($this->cookies), $this->cookies)),
            CURLOPT_HEADERFUNCTION => function ($c, string $l) use (&$entetes): int {
                if (str_contains($l, ':')) {
                    [$k, $v] = explode(':', $l, 2);
                    $entetes[] = [strtolower($k), trim($v)];
                }
                return strlen($l);
            }]);
        if ($post !== null) {
            curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)]);
        }
        $this->corps = (string)curl_exec($c);
        $this->code = (int)curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $this->vers = '';
        foreach ($entetes as [$k, $v]) {
            if ($k === 'location') $this->vers = ltrim($v, '/');
            if ($k === 'set-cookie' && preg_match('/^([^=]+)=([^;]*)/', $v, $m)) $this->cookies[$m[1]] = $m[2];
        }
        return $this;
    }
}
