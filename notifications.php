<?php
/** Notifications of the logged-in user (client: public layout; agency: back-office layout). */
require_once __DIR__ . '/config/config.php';
require_login('Connectez-vous pour voir vos notifications.');
$idUser  = (int)current_user()['id'];
$estAdmin = has_role(ROLE_AGENCE, ROLE_SUPER);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    marquer_notifications_lues($pdo, $idUser);
    redirect('notifications.php');
}

$liste = notifications_utilisateur($pdo, $idUser);
$pageTitle = 'Notifications';

/** Only internal links are rendered (they are written by the app, this is a second guard). */
$lienSur = fn(?string $l) => ($l && !str_contains($l, '://') && !str_starts_with($l, '/') && !str_starts_with($l, '\\')) ? BASE_URL . '/' . $l : null;

if ($estAdmin) {
    $adminPage = 'notifications';
    if (has_role(ROLE_AGENCE)) require_admin_agence($pdo, null);
    require __DIR__ . '/includes/admin_header.php';
    echo '<div class="admin-head"><div><h1>Notifications</h1></div>';
} else {
    require __DIR__ . '/includes/header.php';
    echo '<div class="container pt-4"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4"><h1 class="mb-0">Notifications</h1>';
}
if (array_filter($liste, fn($n) => !$n['lu'])): ?>
    <form method="post"><?= csrf_field() ?><button class="btn btn-sm <?= $estAdmin ? 'btn-outline-light' : 'btn-ghost' ?>" type="submit">Tout marquer comme lu</button></form>
<?php endif; ?>
</div>
<div class="<?= $estAdmin ? 'glass glass-pad' : '' ?>">
    <?php if (!$liste): ?>
        <p class="<?= $estAdmin ? 'empty' : 'text-muted' ?> mb-0">Aucune notification pour le moment.</p>
    <?php else: ?>
        <ul class="notif-list">
            <?php foreach ($liste as $n): $href = $lienSur($n['lien']); ?>
                <li class="<?= $n['lu'] ? '' : 'unread' ?>">
                    <?php if ($href): ?><a href="<?= e($href) ?>"><?= e($n['message']) ?></a><?php else: ?><?= e($n['message']) ?><?php endif; ?>
                    <span class="notif-date num"><?= e(date('d/m/Y H:i', strtotime($n['created_at']))) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php
if ($estAdmin) {
    require __DIR__ . '/includes/admin_footer.php';
} else {
    echo '</div>';
    require __DIR__ . '/includes/footer.php';
}
