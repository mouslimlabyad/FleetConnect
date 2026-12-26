<?php
/** Back-office header (dark). Set $pageTitle and $adminPage before including. */
$pageTitle   = $pageTitle ?? 'Espace agence';
$adminPage   = $adminPage ?? '';
$plateforme  = has_role(ROLE_SUPER) && vue_agence() === null;   // platform area; otherwise the space of one agency
$agenceCour  = $plateforme ? null : agence_courante($pdo);
if ($plateforme) {
    $liens = [
        'agences' => ['plateforme/index.php', 'Agences'],
        'journal' => ['plateforme/journal.php', 'Journal'],
    ];
} else {
    // [page, label, right needed or null]
    $liens = array_filter([
        'dashboard'    => ['admin/index.php', 'Tableau de bord', null],
        'reservations' => ['admin/reservations.php', 'Réservations', 'reservations.gerer'],
        'planning'     => ['admin/planning.php', 'Planning', 'planning.voir'],
        'vehicules'    => ['admin/vehicules.php', 'Flotte', 'flotte.voir'],
        'statistiques' => ['admin/statistiques.php', 'Statistiques', 'statistiques.voir'],
        'equipe'       => ['admin/equipe.php', 'Équipe', 'equipe.gerer'],
        'journal'      => ['admin/journal.php', 'Journal', 'journal.voir'],
        'abonnement'   => ['admin/abonnement.php', 'Abonnement', 'abonnement.voir'],
        'page'         => ['admin/page-agence.php', 'Ma page publique', 'page.modifier'],
    ], fn(array $l) => $l[2] === null || peut($pdo, $l[2]));
}
$abonnementHeader = $agenceCour ? agence_abonnement($pdo, (int)$agenceCour['id']) : null;
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#141415">
    <meta name="robots" content="noindex">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= BASE_URL ?>/assets/icons/favicon-32.png">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/icons/apple-touch-icon.png">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?> <?= $plateforme ? 'plateforme' : 'agence' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body class="admin">
<a class="visually-hidden-focusable btn btn-primary position-absolute m-2" href="#contenu">Aller au contenu</a>
<div class="admin-shell">
    <aside class="admin-side">
        <a class="admin-brand" href="<?= BASE_URL ?>/<?= $plateforme ? 'plateforme' : 'admin' ?>/index.php"><span class="fc-brand-mark" aria-hidden="true"></span><?= e(APP_NAME) ?></a>
        <?php if ($plateforme): ?>
            <p class="admin-agency-name">Plateforme<span><?= e(APP_VENDOR) ?></span></p>
        <?php elseif ($agenceCour): ?>
            <p class="admin-agency-name"><?= e($agenceCour['nom']) ?><span><?= e($agenceCour['ville']) ?></span></p>
        <?php endif; ?>
        <nav class="admin-nav" aria-label="<?= $plateforme ? 'Plateforme' : 'Espace agence' ?>">
            <?php foreach ($liens as $cle => [$href, $label]): ?>
                <a href="<?= BASE_URL ?>/<?= $href ?>" <?= $adminPage === $cle ? 'aria-current="page" class="active"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php $nbNotif = notifications_non_lues($pdo, (int)current_user()['id']); ?>
            <a href="<?= BASE_URL ?>/notifications.php" <?= $adminPage === 'notifications' ? 'aria-current="page" class="active"' : '' ?>>Notifications<?php if ($nbNotif): ?> <span class="badge-count"><?= $nbNotif ?></span><?php endif; ?></a>
            <a href="<?= BASE_URL ?>/index.php">Voir le site public</a>
        </nav>
        <div class="admin-user">
            <a class="admin-user-link" href="<?= BASE_URL ?>/profil.php" title="Mon compte"><?= e(current_user()['nom']) ?></a>
            <form method="post" action="<?= BASE_URL ?>/logout.php">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-outline-light w-100">Se déconnecter</button>
            </form>
        </div>
    </aside>
    <main id="contenu" class="admin-main">
        <?php if (vue_agence() !== null): ?>
            <div class="vue-agence" role="status">
                <p><strong>Vous consultez <?= e($agenceCour['nom'] ?? '') ?> en lecture seule.</strong> Cette consultation est notée dans le journal de l'agence.</p>
                <form method="post" action="<?= BASE_URL ?>/plateforme/voir-agence.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="quitter">
                    <button class="btn btn-sm btn-outline-light" type="submit">Quitter</button>
                </form>
            </div>
        <?php endif; ?>
        <?= flash_render() ?>
        <?php if ($abonnementHeader && $adminPage !== 'abonnement'): $et = $abonnementHeader['etat'];
            $lienAbo = peut($pdo, 'abonnement.voir') ? '<a href="' . e(BASE_URL) . '/admin/abonnement.php">Voir l\'abonnement</a>' : 'Prévenez votre gérant.'; ?>
            <?php if (!$et['en_cours']): ?>
                <div class="alert alert-danger">Abonnement <?= e(strtolower($et['libelle'])) ?> : l'espace est en lecture seule et vos voitures ne sont plus proposées. <?= $lienAbo ?></div>
            <?php elseif ($et['bientot']): ?>
                <div class="alert alert-warning"><?= $et['statut'] === 'essai' ? 'Votre essai' : 'Votre abonnement' ?> se termine dans <?= (int)$et['jours'] ?> jour<?= $et['jours'] > 1 ? 's' : '' ?>. <?= $lienAbo ?></div>
            <?php endif; ?>
        <?php endif; ?>
