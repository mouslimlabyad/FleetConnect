<?php
/** Platform (super admin): the team of one agency, for example to resend the invitation of its manager. */
require_once __DIR__ . '/../config/config.php';
require_plateforme();

$id     = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$agence = $id ? agence_abonnement($pdo, $id) : null;
if (!$agence) {
    flash('warning', 'Agence introuvable.');
    redirect('plateforme/index.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    traiter_equipe($pdo, $id, 'plateforme/equipe.php?id=' . $id);
}

$pageTitle = 'Équipe de ' . $agence['nom'];
$adminPage = 'agences';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1><?= e($pageTitle) ?></h1>
        <p><a href="<?= BASE_URL ?>/plateforme/index.php#agence-<?= $id ?>">Retour aux agences</a></p>
    </div>
</div>
<?php
$idAgence = $id;
require __DIR__ . '/../includes/partials/equipe.php';
require __DIR__ . '/../includes/admin_footer.php';
