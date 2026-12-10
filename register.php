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
    $password         = $_POST['password'] ?? '';
    $confirm          = $_POST['password_confirm'] ?? '';

    if (mb_strlen($old['nom']) < 2 || mb_strlen($old['nom']) > 120) {
        $errors[] = 'Le nom doit contenir entre 2 et 120 caractères.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
        $errors[] = 'Adresse email invalide.';
    }
    if ($old['telephone'] !== '' && !preg_match('/^\+?[0-9 ]{8,20}$/', $old['telephone'])) {
        $errors[] = 'Numéro de téléphone invalide (chiffres, espaces et + uniquement).';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif (strlen($password) > 72) {
        $errors[] = 'Le mot de passe ne doit pas dépasser 72 caractères.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Les deux mots de passe ne correspondent pas.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM utilisateurs WHERE email = ?');
        $stmt->execute([$old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'Cette adresse email est déjà utilisée.';
        }
    }

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO utilisateurs (nom, email, telephone, mot_de_passe, role)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $old['nom'],
                $old['email'],
                $old['telephone'] !== '' ? $old['telephone'] : null,
                password_hash($password, PASSWORD_DEFAULT),
                ROLE_CLIENT,
            ]);
            flash('success', 'Compte créé avec succès. Vous pouvez maintenant vous connecter.');
            redirect('login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {            // unique email race condition
                $errors[] = 'Cette adresse email est déjà utilisée.';
            } else {
                error_log('Register error: ' . $e->getMessage());
                $errors[] = 'Une erreur est survenue. Veuillez réessayer.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-12 col-md-8 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Créer un compte</h1>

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
                    <button class="btn btn-primary w-100" type="submit">S'inscrire</button>
                </form>
                <p class="text-center text-muted mt-3 mb-0">
                    Déjà inscrit ? <a href="<?= BASE_URL ?>/login.php">Se connecter</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
