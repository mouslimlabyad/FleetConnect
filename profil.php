<?php
/** My account: name, phone, password. Clients get the public layout, agency staff the back-office layout. */
require_once __DIR__ . '/config/config.php';
require_login('Connectez-vous pour gérer votre compte.');
$idUser   = (int)current_user()['id'];
$estAdmin = has_role(ROLE_AGENCE, ROLE_SUPER);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $section = (string)($_POST['section'] ?? '');
    if ($section === 'suppression' && !$estAdmin) {
        $erreur = supprimer_compte_client($pdo, $idUser, (string)($_POST['mot_de_passe_suppression'] ?? ''));
        if ($erreur === null) {
            logout_user();
            session_start();
            flash('success', 'Votre compte a été supprimé. Merci d\'avoir utilisé ' . APP_NAME . '.');
            redirect('index.php');
        }
        flash('danger', $erreur);
        redirect('profil.php#supprimer');
    }
    $erreur = match ($section) {
        'profil'       => maj_profil($pdo, $idUser, $_POST),
        'mot_de_passe' => changer_mot_de_passe($pdo, $idUser, $_POST),
        default        => 'Action inconnue.',
    };
    $ok = ['profil' => 'Informations mises à jour.', 'mot_de_passe' => 'Mot de passe changé.'];
    flash($erreur ? 'danger' : 'success', $erreur ?? $ok[$section]);
    redirect('profil.php');
}

$stmt = $pdo->prepare('SELECT nom, email, telephone, role, created_at FROM utilisateurs WHERE id = ?');
$stmt->execute([$idUser]);
$u = $stmt->fetch();

$pageTitle = 'Mon compte';
if ($estAdmin) {
    $adminPage = 'profil';
    if (has_role(ROLE_AGENCE)) require_admin_agence($pdo, null);
    require __DIR__ . '/includes/admin_header.php';
    $carte = 'glass glass-pad mb-4';
    $bouton = 'btn btn-primary';
    echo '<div class="admin-head"><div><h1>Mon compte</h1></div></div>';
} else {
    require __DIR__ . '/includes/header.php';
    $carte = 'panel p-4 mb-4';
    $bouton = 'btn btn-primary';
    echo '<div class="container pt-4"><h1 class="mb-4">Mon compte</h1><div class="row"><div class="col-lg-8">';
}
?>
<section class="<?= $carte ?>">
    <h2 class="<?= $estAdmin ? 'glass-title' : 'panel-title' ?>">Mes informations</h2>
    <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="profil">
        <div class="col-md-6">
            <label class="form-label" for="nom">Nom complet</label>
            <input class="form-control" id="nom" name="nom" maxlength="120" required autocomplete="name" value="<?= e($u['nom']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="telephone">Téléphone</label>
            <input class="form-control" id="telephone" name="telephone" type="tel" maxlength="20" autocomplete="tel" value="<?= e($u['telephone'] ?? '') ?>">
        </div>
        <div class="col-12">
            <label class="form-label" for="email">Email de connexion</label>
            <input class="form-control" id="email" value="<?= e($u['email']) ?>" readonly aria-describedby="email-aide">
            <div class="form-text" id="email-aide">Pour changer d'email, contactez <?= e(APP_VENDOR) ?>.</div>
        </div>
        <div class="col-12"><button class="<?= $bouton ?>" type="submit">Enregistrer</button></div>
    </form>
</section>

<section class="<?= $carte ?>">
    <h2 class="<?= $estAdmin ? 'glass-title' : 'panel-title' ?>">Changer de mot de passe</h2>
    <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="mot_de_passe">
        <div class="col-md-4">
            <label class="form-label" for="actuel">Mot de passe actuel</label>
            <input class="form-control" id="actuel" name="actuel" type="password" required autocomplete="current-password">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="nouveau">Nouveau mot de passe</label>
            <input class="form-control" id="nouveau" name="nouveau" type="password" minlength="8" maxlength="72" required autocomplete="new-password">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="confirmation">Confirmer</label>
            <input class="form-control" id="confirmation" name="confirmation" type="password" required autocomplete="new-password">
        </div>
        <div class="col-12"><button class="<?= $estAdmin ? 'btn btn-outline-light' : 'btn btn-ghost' ?>" type="submit">Changer le mot de passe</button></div>
    </form>
</section>
<?php if (!$estAdmin): ?>
<section class="<?= $carte ?> border-danger-subtle" id="supprimer">
    <h2 class="panel-title">Supprimer mon compte</h2>
    <p class="text-muted">Vos informations personnelles sont effacées et vous ne pourrez plus vous connecter. Les agences gardent la trace anonyme de vos anciennes locations, pour leur comptabilité. Impossible tant qu'une demande est en attente ou qu'une location est en cours ou à venir.</p>
    <form method="post" class="row g-3 align-items-end">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="suppression">
        <div class="col-md-6">
            <label class="form-label" for="mot_de_passe_suppression">Votre mot de passe, pour confirmer</label>
            <input class="form-control" id="mot_de_passe_suppression" name="mot_de_passe_suppression" type="password" required autocomplete="current-password">
        </div>
        <div class="col-md-6"><button class="btn btn-outline-danger" type="submit">Supprimer définitivement mon compte</button></div>
    </form>
</section>
<?php endif; ?>
<?php
if ($estAdmin) {
    require __DIR__ . '/includes/admin_footer.php';
} else {
    echo '</div></div></div>';
    require __DIR__ . '/includes/footer.php';
}
