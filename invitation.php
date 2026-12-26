<?php
/** Accept a team invitation (?jeton=...): the invited person chooses their own password. */
require_once __DIR__ . '/config/config.php';
header('Referrer-Policy: no-referrer');   // the token never leaves in a Referer header

$jeton = (string)($_POST['jeton'] ?? $_GET['jeton'] ?? '');
$erreur = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $erreur = reinitialiser_mot_de_passe($pdo, $jeton, (string)($_POST['nouveau'] ?? ''), (string)($_POST['confirmation'] ?? ''), 'invitation') ?? '';
    if ($erreur === '') {
        if (is_logged_in()) logout_user();
        if (session_status() === PHP_SESSION_NONE) session_start();
        flash('success', 'Votre compte est prêt. Connectez-vous avec votre email et votre mot de passe.');
        redirect('login.php');
    }
}
$compte = jeton_valide($pdo, $jeton, 'invitation');

$pageTitle = 'Rejoindre une agence';
require __DIR__ . '/includes/header.php';
?>
<div class="container pt-5">
    <div class="auth-card">
        <div class="panel">
            <div class="p-4">
                <h1 class="h3 mb-3">Rejoindre une agence</h1>
                <?php if (!$compte): ?>
                    <div class="alert alert-danger">Cette invitation n'est plus valable : elle a déjà servi, elle a été remplacée ou elle a expiré (<?= INVITATION_DUREE_H ?> heures).</div>
                    <p class="text-muted">Demandez au gérant de l'agence de vous renvoyer une invitation.</p>
                    <a class="btn btn-primary w-100" href="<?= BASE_URL ?>/login.php">Se connecter</a>
                <?php else: ?>
                    <p class="text-muted">Bonjour <?= e($compte['nom']) ?>. Choisissez le mot de passe de votre compte <strong><?= e($compte['email']) ?></strong>.</p>
                    <?php if ($erreur): ?><div class="alert alert-danger"><?= e($erreur) ?></div><?php endif; ?>
                    <form method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="jeton" value="<?= e($jeton) ?>">
                        <input type="email" class="d-none" autocomplete="username" value="<?= e($compte['email']) ?>" tabindex="-1" aria-hidden="true">
                        <div class="mb-3">
                            <label class="form-label" for="nouveau">Mot de passe <small class="text-muted">(8 caractères minimum)</small></label>
                            <input class="form-control" type="password" id="nouveau" name="nouveau" minlength="8" maxlength="72" required autocomplete="new-password">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="confirmation">Confirmer</label>
                            <input class="form-control" type="password" id="confirmation" name="confirmation" required autocomplete="new-password">
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Créer mon accès</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
