<?php
/** super_admin: add an agency (with a trial) and create the account of its manager. */
require_once __DIR__ . '/../config/config.php';
require_role(ROLE_SUPER);

$plans   = plans_actifs($pdo);
$d       = ['nom' => '', 'ville' => '', 'adresse' => '', 'telephone' => '', 'whatsapp' => '', 'email' => '',
            'id_plan' => $plans[0]['id'] ?? '', 'jours_essai' => 30, 'gerant_nom' => '', 'gerant_email' => ''];
$erreur  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $d = array_merge($d, array_intersect_key($_POST, $d));
    [$id, $erreur] = creer_agence($pdo, $_POST, (int)current_user()['id']);
    if ($id) {
        $_SESSION['admin_agence'] = $id;
        flash('success', "Agence créée avec un compte gérant. Communiquez-lui son email et son mot de passe provisoire.");
        redirect('admin/abonnements.php#agence-' . $id);
    }
}

$pageTitle = 'Ajouter une agence';
$adminPage = 'abonnements';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1>Ajouter une agence</h1>
        <p><a href="<?= BASE_URL ?>/admin/abonnements.php">Retour aux agences</a></p>
    </div>
</div>
<?php if ($erreur): ?><div class="alert alert-danger"><?= e($erreur) ?></div><?php endif; ?>

<form class="glass glass-pad" method="post" novalidate autocomplete="off">
    <?= csrf_field() ?>
    <h2 class="glass-title">Agence</h2>
    <div class="row g-3 mb-4">
        <div class="col-md-6"><label class="form-label" for="nom">Nom</label><input class="form-control" id="nom" name="nom" maxlength="120" required value="<?= e((string)$d['nom']) ?>"></div>
        <div class="col-md-6"><label class="form-label" for="ville">Ville</label><input class="form-control" id="ville" name="ville" maxlength="80" required value="<?= e((string)$d['ville']) ?>"></div>
        <div class="col-12"><label class="form-label" for="adresse">Adresse</label><input class="form-control" id="adresse" name="adresse" maxlength="255" value="<?= e((string)$d['adresse']) ?>"></div>
        <div class="col-md-4"><label class="form-label" for="telephone">Téléphone</label><input class="form-control" id="telephone" name="telephone" maxlength="20" value="<?= e((string)$d['telephone']) ?>"></div>
        <div class="col-md-4"><label class="form-label" for="whatsapp">WhatsApp</label><input class="form-control" id="whatsapp" name="whatsapp" maxlength="20" value="<?= e((string)$d['whatsapp']) ?>"></div>
        <div class="col-md-4"><label class="form-label" for="email">Email de l'agence</label><input class="form-control" id="email" name="email" type="email" maxlength="150" value="<?= e((string)$d['email']) ?>"></div>
        <div class="col-md-6">
            <label class="form-label" for="id_plan">Offre</label>
            <select class="form-select" id="id_plan" name="id_plan">
                <?php foreach ($plans as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= (string)$d['id_plan'] === (string)$p['id'] ? 'selected' : '' ?>><?= e($p['nom']) ?>, <?= (int)$p['max_vehicules'] ?> voitures, <?= e(money((float)$p['prix_mensuel'])) ?> par mois</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6"><label class="form-label" for="jours_essai">Essai gratuit (jours, 0 = abonnement actif tout de suite)</label><input class="form-control" id="jours_essai" name="jours_essai" type="number" min="0" max="365" value="<?= e((string)$d['jours_essai']) ?>"></div>
    </div>
    <h2 class="glass-title">Compte du gérant</h2>
    <div class="row g-3">
        <div class="col-md-4"><label class="form-label" for="gerant_nom">Nom complet</label><input class="form-control" id="gerant_nom" name="gerant_nom" maxlength="120" required value="<?= e((string)$d['gerant_nom']) ?>"></div>
        <div class="col-md-4"><label class="form-label" for="gerant_email">Email de connexion</label><input class="form-control" id="gerant_email" name="gerant_email" type="email" maxlength="150" required value="<?= e((string)$d['gerant_email']) ?>"></div>
        <div class="col-md-4"><label class="form-label" for="gerant_password">Mot de passe provisoire (8 caractères min.)</label><input class="form-control" id="gerant_password" name="gerant_password" type="text" minlength="8" maxlength="72" required autocomplete="new-password"></div>
    </div>
    <button class="btn btn-primary mt-4" type="submit">Créer l'agence et le compte</button>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
