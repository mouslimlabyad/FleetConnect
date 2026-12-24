<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect('index.php');
}

$pageTitle = 'Inscription';
$errors = [];
$old = ['nom' => '', 'email' => '', 'telephone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $old['nom']       = trim($_POST['nom'] ?? '');
    $old['email']     = strtolower(trim($_POST['email'] ?? ''));
    $old['telephone'] = trim($_POST['telephone'] ?? '');
    $res = inscrire_client($pdo, [
        'nom' => $old['nom'], 'email' => $old['email'], 'telephone' => $old['telephone'],
        'password' => (string)($_POST['password'] ?? ''), 'password_confirm' => (string)($_POST['password_confirm'] ?? ''),
    ]);
    if ($res['id'] !== null) {
        flash('success', 'Compte créé avec succès. Vous pouvez maintenant vous connecter.');
        redirect('login.php');
    }
    $errors = array_values($res['erreurs']);
}

require __DIR__ . '/includes/header.php';
$lienConfidentialite = BASE_URL . '/politique-confidentialite.php';
?>
<div class="container pt-5">
    <div class="auth-card">
        <div class="panel">
            <div class="p-4">
                <h1 class="h3 mb-3">Créer un compte</h1>

                <?php if ($errors): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="nom">Nom complet</label>
                        <input class="form-control" id="nom" name="nom" maxlength="120" required
                               autocomplete="name" value="<?= e($old['nom']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email" maxlength="150" required
                               autocomplete="email" value="<?= e($old['email']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="telephone">Téléphone <small class="text-muted">(facultatif)</small></label>
                        <input class="form-control" type="tel" id="telephone" name="telephone" maxlength="20"
                               autocomplete="tel" value="<?= e($old['telephone']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Mot de passe</label>
                        <input class="form-control" type="password" id="password" name="password" minlength="8" maxlength="72"
                               required autocomplete="new-password">
                        <div class="form-text">8 caractères minimum.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password_confirm">Confirmer le mot de passe</label>
                        <input class="form-control" type="password" id="password_confirm" name="password_confirm"
                               required autocomplete="new-password">
                    </div>
                    <p class="small text-muted">En créant un compte, vous acceptez que vos coordonnées soient transmises aux agences à qui vous envoyez une demande. <a href="<?= $lienConfidentialite ?>">Confidentialité</a></p>
                    <button class="btn btn-primary w-100" type="submit">Créer mon compte</button>
                </form>
                <p class="text-center text-muted mt-3 mb-0">
                    Déjà inscrit ? <a href="<?= BASE_URL ?>/login.php">Se connecter</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
