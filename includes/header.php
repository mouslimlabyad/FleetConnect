<?php
/** Public header. Set $pageTitle before including. */
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/index.php"><?= e(APP_NAME) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-lg-center">
                <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php">Catalogue</a></li>
                <?php if (is_logged_in()): ?>
                    <?php if (has_role(ROLE_AGENCE, ROLE_SUPER)): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/admin/index.php">Administration</a></li>
                    <?php endif; ?>
                    <li class="nav-item"><span class="navbar-text px-lg-2"><?= e(current_user()['nom']) ?></span></li>
                    <li class="nav-item">
                        <form method="post" action="<?= BASE_URL ?>/logout.php" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-light btn-sm">Déconnexion</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/login.php">Connexion</a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm" href="<?= BASE_URL ?>/register.php">Inscription</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<main class="container py-4">
<?= flash_render() ?>
