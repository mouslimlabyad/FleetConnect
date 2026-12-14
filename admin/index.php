<?php
require_once __DIR__ . '/../config/config.php';
require_role(ROLE_AGENCE, ROLE_SUPER);

$pageTitle = 'Administration';
require __DIR__ . '/../includes/header.php';
$u = current_user();
?>
<div class="container pt-4">
<h1 class="h3">Espace administration</h1>
<p class="text-muted">
    Connecté en tant que <strong><?= e($u['nom']) ?></strong> (<?= e($u['role']) ?>).
</p>
<div class="alert alert-info">Le tableau de bord (dark mode) sera construit au Sprint 4.</div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
