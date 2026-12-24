<?php
/** Back-office header (dark). Set $pageTitle and $adminPage before including. */
$pageTitle   = $pageTitle ?? 'Espace agence';
$adminPage   = $adminPage ?? '';
$agenceCour  = agence_courante($pdo);
$agencesList = has_role(ROLE_SUPER) ? agences_admin($pdo) : [];
$liens = [
    'dashboard'    => ['index.php', 'Tableau de bord'],
    'reservations' => ['reservations.php', 'Réservations'],
    'planning'     => ['planning.php', 'Planning'],
    'vehicules'    => ['vehicules.php', 'Flotte'],
    'statistiques' => ['statistiques.php', 'Statistiques'],
    'abonnement'   => ['abonnement.php', 'Abonnement'],
    'page'         => ['page-agence.php', 'Ma page publique'],
];
if (has_role(ROLE_SUPER)) {
    $liens['abonnements'] = ['abonnements.php', 'Toutes les agences'];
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
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?> agence</title>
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
        <a class="admin-brand" href="<?= BASE_URL ?>/admin/index.php"><span class="fc-brand-mark" aria-hidden="true"></span><?= e(APP_NAME) ?></a>
        <?php if ($agencesList): ?>
            <form method="post" action="<?= BASE_URL ?>/admin/agence.php" class="admin-agency">
                <?= csrf_field() ?>
                <label class="form-label" for="agence">Agence</label>
                <select class="form-select form-select-sm" id="agence" name="agence" onchange="this.form.submit()">
                    <?php foreach ($agencesList as $a): ?>
                        <option value="<?= (int)$a['id'] ?>" <?= (int)$a['id'] === (int)($agenceCour['id'] ?? 0) ? 'selected' : '' ?>><?= e($a['nom']) ?>, <?= e($a['ville']) ?></option>
                    <?php endforeach; ?>
                </select>
                <noscript><button class="btn btn-sm btn-outline-light mt-2" type="submit">Changer</button></noscript>
            </form>
        <?php elseif ($agenceCour): ?>
            <p class="admin-agency-name"><?= e($agenceCour['nom']) ?><span><?= e($agenceCour['ville']) ?></span></p>
        <?php endif; ?>
        <nav class="admin-nav" aria-label="Espace agence">
            <?php foreach ($liens as $cle => [$href, $label]): ?>
                <a href="<?= BASE_URL ?>/admin/<?= $href ?>" <?= $adminPage === $cle ? 'aria-current="page" class="active"' : '' ?>><?= e($label) ?></a>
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
        <?= flash_render() ?>
        <?php if ($abonnementHeader && $adminPage !== 'abonnement'): $et = $abonnementHeader['etat']; ?>
            <?php if (!$et['en_cours']): ?>
                <div class="alert alert-danger">Abonnement <?= e(strtolower($et['libelle'])) ?> : l'espace est en lecture seule et vos voitures ne sont plus proposées. <a href="<?= BASE_URL ?>/admin/abonnement.php">Voir l'abonnement</a></div>
            <?php elseif ($et['bientot']): ?>
                <div class="alert alert-warning"><?= $et['statut'] === 'essai' ? 'Votre essai' : 'Votre abonnement' ?> se termine dans <?= (int)$et['jours'] ?> jour<?= $et['jours'] > 1 ? 's' : '' ?>. <a href="<?= BASE_URL ?>/admin/abonnement.php">Voir l'abonnement</a></div>
            <?php endif; ?>
        <?php endif; ?>
