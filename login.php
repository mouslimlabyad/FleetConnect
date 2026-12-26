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

    // Too many recent failures: refuse before touching the password (blocked tries are not counted)
    $attente = login_attente($pdo, $email);
    if ($attente > 0) {
        http_response_code(429);
        header('Retry-After: ' . $attente);
        $error = 'Trop de tentatives. Réessayez dans ' . max(1, (int)ceil($attente / 60)) . ' minute(s).';
        $user = null;
        $ok = false;
    } else {
        $stmt = $pdo->prepare('SELECT id, id_agence, nom, email, mot_de_passe, role FROM utilisateurs WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Always run password_verify (even if the email is unknown): same response time
        $hash = $user['mot_de_passe'] ?? DUMMY_HASH;
        $ok   = password_verify($password, $hash) && $user;
    }

    // Right password, but the manager deactivated this account (Sprint 19)
    $desactive = $ok && $user['role'] === ROLE_AGENCE && membre_actif($pdo, (int)$user['id']) === null;
    if ($desactive) {
        login_reussi($pdo, $email);
        $error = 'Ce compte n\'est plus actif. Contactez le gérant de votre agence.';
    }

    if ($ok && !$desactive) {
        login_reussi($pdo, $email);
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $upd = $pdo->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?');
            $user['mot_de_passe'] = password_hash($password, PASSWORD_DEFAULT);
            $upd->execute([$user['mot_de_passe'], $user['id']]);
        }
        $returnUrl = pull_return_url();          // read before the session id changes
        login_user($user);
        flash('success', 'Bienvenue, ' . $user['nom'] . ' !');
        if ($returnUrl !== null) {
            redirect_to($returnUrl);
        }
        redirect(home_for_role($user['role']));
    }

    if ($error === '') {
        // Same message whether the email or the password is wrong
        login_echec($pdo, $email);
        $error = 'Email ou mot de passe incorrect.';
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="container pt-5">
    <div class="auth-card">
        <div class="panel">
            <div class="p-4">
                <h1 class="h3 mb-3">Se connecter</h1>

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
                    <p class="text-end small mb-3"><a href="<?= BASE_URL ?>/mot-de-passe-oublie.php">Mot de passe oublié ?</a></p>
                    <button class="btn btn-primary w-100" type="submit">Se connecter</button>
                </form>
                <p class="text-center text-muted mt-3 mb-0">
                    Pas encore de compte ? <a href="<?= BASE_URL ?>/register.php">Créer un compte</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
