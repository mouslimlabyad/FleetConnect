<?php
/** Public header. Set $pageTitle before including. Pages put their content in a .container. */
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1E2227">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..800&display=swap" rel="stylesheet">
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
                    <?php endif; ?>
                    <?php if (has_role(ROLE_AGENCE, ROLE_SUPER)): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/index.php">Espace agence</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><span class="navbar-text fc-user px-lg-2"><?= e(current_user()['nom']) ?></span></li>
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
