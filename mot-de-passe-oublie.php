<?php
/** Forgotten password: ask for a reset link by email. Same answer whether or not the account exists. */
require_once __DIR__ . '/config/config.php';
if (is_logged_in()) {
    redirect('profil.php');
}

$envoye = false;
$erreur = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $attente = reset_attente($pdo);
    if ($attente > 0) {
        http_response_code(429);
        header('Retry-After: ' . ($attente * 60));
        $erreur = "Trop de demandes depuis cette connexion. Réessayez dans $attente minute(s).";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Entrez une adresse email valide.';
    } else {
        $debut = microtime(true);
        demander_reinitialisation($pdo, $email);
        egaliser_duree($debut);
        $envoye = true;
    }
}

$pageTitle = 'Mot de passe oublié';
require __DIR__ . '/includes/header.php';
?>
<div class="container pt-5">
    <div class="auth-card">
        <div class="panel">
            <div class="p-4">
                <h1 class="h3 mb-3">Mot de passe oublié</h1>
                <?php if ($envoye): ?>
                    <div class="alert alert-success" role="status">
                        Si un compte existe avec <strong><?= e($email) ?></strong>, un email avec un lien vient de partir.
                        Le lien est valable 1 heure. Pensez à regarder dans les spams.
                    </div>
                    <p class="mb-0"><a href="<?= BASE_URL ?>/login.php">Retour à la connexion</a></p>
                <?php else: ?>
                    <p class="text-muted">Entrez l'email de votre compte : nous vous envoyons un lien pour choisir un nouveau mot de passe.</p>
                    <?php if ($erreur): ?><div class="alert alert-danger"><?= e($erreur) ?></div><?php endif; ?>
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <div class="mb-3">
                            <label class="form-label" for="email">Email</label>
                            <input class="form-control" type="email" id="email" name="email" required autocomplete="email" value="<?= e($email) ?>">
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Recevoir le lien</button>
                    </form>
                    <p class="text-center text-muted mt-3 mb-0"><a href="<?= BASE_URL ?>/login.php">Retour à la connexion</a></p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
