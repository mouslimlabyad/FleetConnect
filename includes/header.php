<?php
/** Public header. Set $pageTitle before including. Pages put their content in a .container. */
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="fr" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#141415">
    <link rel="manifest" href="<?= BASE_URL ?>/manifest.webmanifest">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= BASE_URL ?>/assets/icons/favicon-32.png">
    <link rel="apple-touch-icon" href="<?= BASE_URL ?>/assets/icons/apple-touch-icon.png">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="FleetConnect">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <?php if (!empty($metaDescription)): ?>
        <meta name="description" content="<?= e($metaDescription) ?>">
        <meta property="og:title" content="<?= e($pageTitle) ?>">
        <meta property="og:description" content="<?= e($metaDescription) ?>">
        <meta property="og:type" content="website">
        <?php if (!empty($metaImage)): ?><meta property="og:image" content="<?= e($metaImage) ?>"><?php endif; ?>
    <?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<a class="visually-hidden-focusable btn btn-primary position-absolute m-2" href="#contenu">Aller au contenu</a>
<nav class="navbar navbar-expand-lg navbar-dark fc-nav">
    <div class="container">
        <a class="navbar-brand fc-brand" href="<?= BASE_URL ?>/index.php"><span class="fc-brand-mark" aria-hidden="true"></span><?= e(APP_NAME) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-controls="nav" aria-expanded="false" aria-label="Ouvrir le menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php">Voitures</a></li>
                <?php if (is_logged_in()): ?>
                    <?php if (has_role(ROLE_CLIENT)): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/mes-reservations.php">Mes réservations</a></li>
                        <?php $nbNotif = notifications_non_lues($pdo, (int)current_user()['id']); ?>
                        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/notifications.php">Notifications<?php if ($nbNotif): ?> <span class="badge-count" aria-label="<?= $nbNotif ?> non lues"><?= $nbNotif ?></span><?php endif; ?></a></li>
                    <?php endif; ?>
                    <?php if (has_role(ROLE_AGENCE, ROLE_SUPER)): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/<?= home_for_role(current_user()['role']) ?>"><?= has_role(ROLE_SUPER) ? 'Plateforme' : 'Espace agence' ?></a></li>
                    <?php endif; ?>
                    <li class="nav-item"><a class="nav-link fc-user px-lg-2" href="<?= BASE_URL ?>/profil.php" title="Mon compte"><?= e(current_user()['nom']) ?></a></li>
                    <li class="nav-item">
                        <form method="post" action="<?= BASE_URL ?>/logout.php" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-light btn-sm">Se déconnecter</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/login.php">Se connecter</a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/register.php">Créer un compte</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main id="contenu" class="pb-5">
<?php $flash = flash_render(); if ($flash !== ''): ?>
    <div class="container pt-3"><?= $flash ?></div>
<?php endif; ?>
