<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) {
    redirect(home_for_role(current_user()['role']));
}

$pageTitle = 'Connexion';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT id, id_agence, nom, email, mot_de_passe, role FROM utilisateurs WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    // Always run password_verify (even if the email is unknown): same response time
    $hash = $user['mot_de_passe'] ?? DUMMY_HASH;
    $ok   = password_verify($password, $hash) && $user;

    if ($ok) {
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $upd = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?');
            $upd->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        $returnUrl = pull_return_url();          // read before the session id changes
        login_user($user);
        flash('success', 'Bienvenue, ' . $user['nom'] . ' !');
        if ($returnUrl !== null) {
            redirect_to($returnUrl);
        }
        redirect(home_for_role($user['role']));
    }

    // Same message whether the email or the password is wrong
    $error = 'Email ou mot de passe incorrect.';
}

require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Connexion</h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control" type="email" id="email" name="email" required
                               autocomplete="email" value="<?= e($email) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Mot de passe</label>
                        <input class="form-control" type="password" id="password" name="password" required
                               autocomplete="current-password">
                    </div>
                    <button class="btn btn-primary w-100" type="submit">Se connecter</button>
                </form>
                <p class="text-center text-muted mt-3 mb-0">
                    Pas encore de compte ? <a href="<?= BASE_URL ?>/register.php">S'inscrire</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
