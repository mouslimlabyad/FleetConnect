<?php
require_once __DIR__ . '/config/config.php';
http_response_code(404);
$pageTitle = 'Page introuvable';
require __DIR__ . '/includes/header.php';
?>
<div class="container pt-5">
    <div class="empty-state text-center p-5">
        <h1 class="h3 mb-2">Cette page n'existe pas.</h1>
        <p class="text-muted mb-3">Le lien est peut-être incomplet ou la page a été retirée.</p>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php">Voir les voitures</a>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
