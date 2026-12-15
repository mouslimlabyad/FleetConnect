<?php
/**
 * Development mailbox: the emails written to storage/emails when the transport is 'fichier'.
 * Only in dev mode AND only from this computer (they contain password links): 404 otherwise.
 */
require_once __DIR__ . '/config/config.php';
$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
if (APP_ENV !== 'dev' || !$local) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}
$emails = emails_dev();
$pageTitle = 'Boîte mail de développement';
require __DIR__ . '/includes/header.php';
?>
<div class="container pt-4 pb-5">
    <h1 class="mb-1">Boîte mail de développement</h1>
    <p class="text-muted">Les emails ne partent pas en local : ils sont écrits dans <code>storage/emails/</code>. Cette page n'existe qu'en mode dev, depuis cet ordinateur.</p>
    <?php if (!$emails): ?>
        <p class="empty">Aucun email pour l'instant.</p>
    <?php endif; ?>
    <?php foreach ($emails as $m): ?>
        <article class="panel p-3 mb-3">
            <pre class="mb-0" style="white-space:pre-wrap;font-family:inherit"><?=
                preg_replace('~(https?://[^\s<]+)~', '<a href="$1">$1</a>', e($m['contenu']))
            ?></pre>
        </article>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
