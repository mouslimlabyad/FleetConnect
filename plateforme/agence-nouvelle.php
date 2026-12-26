<?php
/** Platform (super admin): add an agency (with a trial) and invite its manager by email. */
require_once __DIR__ . '/../config/config.php';
require_plateforme();

$plans   = plans_actifs($pdo);
$d       = ['nom' => '', 'ville' => '', 'adresse' => '', 'telephone' => '', 'whatsapp' => '', 'email' => '',
            'id_plan' => $plans[0]['id'] ?? '', 'jours_essai' => 30, 'gerant_nom' => '', 'gerant_email' => ''];
$erreur  = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $d = array_merge($d, array_intersect_key($_POST, $d));
    [$id, $erreur, $emailEnvoye] = creer_agence($pdo, $_POST, (int)current_user()['id']);
    if ($id) {
        if ($emailEnvoye) {
            flash('success', 'Agence créée. Son gérant a reçu une invitation par email, valable ' . INVITATION_DUREE_H . ' heures.');
        } else {
            flash('warning', 'Agence créée, mais l\'email d\'invitation n\'est pas parti. Renvoyez-le depuis cette page.');
        }
        redirect('plateforme/equipe.php?id=' . $id);
    }
}

$pageTitle = 'Ajouter une agence';
$adminPage = 'agences';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1>Ajouter une agence</h1>
        <p><a href="<?= BASE_URL ?>/plateforme/index.php">Retour aux agences</a></p>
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
                    <option value="<?= (int)$p['id'] ?>" <?= (string)$d['id_plan'] === (string)$p['id'] ? 'selected' : '' ?>><?= e($p['nom']) ?>, <?= (int)$p['max_vehicules'] ?> voitures, <?= $p['max_membres'] !== null ? (int)$p['max_membres'] . ' comptes' : 'comptes illimités' ?>, <?= e(money((float)$p['prix_mensuel'])) ?> par mois</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6"><label class="form-label" for="jours_essai">Essai gratuit (jours, 0 = abonnement actif tout de suite)</label><input class="form-control" id="jours_essai" name="jours_essai" type="number" min="0" max="365" value="<?= e((string)$d['jours_essai']) ?>"></div>
    </div>
    <h2 class="glass-title">Compte du gérant</h2>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="gerant_nom">Nom complet</label><input class="form-control" id="gerant_nom" name="gerant_nom" maxlength="120" required value="<?= e((string)$d['gerant_nom']) ?>"></div>
        <div class="col-md-6"><label class="form-label" for="gerant_email">Email de connexion</label><input class="form-control" id="gerant_email" name="gerant_email" type="email" maxlength="150" required value="<?= e((string)$d['gerant_email']) ?>"></div>
    </div>
    <p class="small text-secondary mt-3 mb-0">Le gérant reçoit un email avec un lien valable <?= INVITATION_DUREE_H ?> heures et choisit lui-même son mot de passe.</p>
    <button class="btn btn-primary mt-4" type="submit">Créer l'agence et inviter le gérant</button>
</form>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
