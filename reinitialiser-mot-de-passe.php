<?php
/** Choose a new password from the emailed link (?jeton=...). */
require_once __DIR__ . '/config/config.php';
header('Referrer-Policy: no-referrer');   // the token never leaves in a Referer header

$jeton = (string)($_POST['jeton'] ?? $_GET['jeton'] ?? '');
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $erreur = reinitialiser_mot_de_passe($pdo, $jeton, (string)($_POST['nouveau'] ?? ''), (string)($_POST['confirmation'] ?? '')) ?? '';
    if ($erreur === '') {
        if (is_logged_in()) logout_user();
        if (session_status() === PHP_SESSION_NONE) session_start();
        flash('success', 'Mot de passe changé. Connectez-vous avec le nouveau.');
        redirect('login.php');
    }
}
$compte = jeton_valide($pdo, $jeton);

$pageTitle = 'Nouveau mot de passe';
require __DIR__ . '/includes/header.php';
?>
<div class="container pt-5">
    <div class="auth-card">
        <div class="panel">
            <div class="p-4">
                <h1 class="h3 mb-3">Nouveau mot de passe</h1>
                <?php if (!$compte): ?>
                    <div class="alert alert-danger">Ce lien n'est plus valable : il a déjà servi, il a expiré (1 heure) ou il est incomplet.</div>
                    <a class="btn btn-primary w-100" href="<?= BASE_URL ?>/mot-de-passe-oublie.php">Demander un nouveau lien</a>
                <?php else: ?>
                    <p class="text-muted">Compte : <strong><?= e($compte['email']) ?></strong></p>
                    <?php if ($erreur): ?><div class="alert alert-danger"><?= e($erreur) ?></div><?php endif; ?>
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
                        <input type="email" class="d-none" autocomplete="username" value="<?= e($compte['email']) ?>" tabindex="-1" aria-hidden="true">
                        <div class="mb-3">
                            <label class="form-label" for="nouveau">Nouveau mot de passe <small class="text-muted">(8 caractères minimum)</small></label>
                            <input class="form-control" type="password" id="nouveau" name="nouveau" minlength="8" maxlength="72" required autocomplete="new-password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="confirmation">Confirmer</label>
                            <input class="form-control" type="password" id="confirmation" name="confirmation" required autocomplete="new-password">
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Enregistrer le mot de passe</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
