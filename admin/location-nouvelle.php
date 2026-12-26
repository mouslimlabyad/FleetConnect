<?php
/** Counter booking: a client without an account, confirmed at once. */
require_once __DIR__ . '/../config/config.php';
$idAgence  = require_admin_agence($pdo, 'reservations.gerer');
$prixLibre = peut($pdo, 'reservations.prix');

$d       = comptoir_valeurs_url($_GET) + ['client_nom' => '', 'client_tel' => '', 'prix_total' => ''];
$conflit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($d as $k => $_) {
        $d[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    }
    try {
        $id = creer_location_comptoir($pdo, $idAgence, $d, $prixLibre);
        flash('success', 'Location enregistrée et confirmée. Complétez le conducteur, la caution et l\'état des lieux.');
        redirect('admin/reservation.php?id=' . $id);
    } catch (ConflitException $e) {
        $conflit = $e;
    }
}

$vehicules = array_filter(vehicules_agence($pdo, $idAgence), fn(array $v) => $v['statut'] === 'actif');
$today     = date('Y-m-d');

$pageTitle = 'Nouvelle location';
$adminPage = 'reservations';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="admin-head">
    <div>
        <h1>Nouvelle location</h1>
        <p>Pour un client au comptoir ou au téléphone. La location est confirmée tout de suite.</p>
    </div>
    <a class="btn btn-outline-light" href="<?= BASE_URL ?>/admin/blocage.php?<?= e(http_build_query(['vehicule' => (int)$d['id_vehicule'], 'debut' => $d['debut']])) ?>">Bloquer des dates</a>
</div>

<?php if ($conflit): ?>
    <div class="alert alert-danger" role="alert"><?= e($conflit->getMessage()) ?><?php if ($conflit->lien): ?> <a class="alert-link" href="<?= e(BASE_URL . '/' . $conflit->lien) ?>">Voir</a><?php endif; ?></div>
<?php endif; ?>

<div class="glass glass-pad">
    <?php if (!$vehicules): ?>
        <p class="empty mb-0">Aucune voiture en location dans la flotte.</p>
    <?php else: ?>
    <form method="post" class="row g-3" id="form-comptoir">
        <?= csrf_field() ?>
        <div class="col-md-6">
            <label class="form-label" for="id_vehicule">Voiture</label>
            <select class="form-select" id="id_vehicule" name="id_vehicule" required>
                <option value="">Choisir</option>
                <?php foreach ($vehicules as $v): ?>
                    <option value="<?= (int)$v['id'] ?>" data-prix="<?= e($v['prix_jour']) ?>" <?= (int)$v['id'] === (int)$d['id_vehicule'] ? 'selected' : '' ?>><?= e($v['marque'] . ' ' . $v['modele'] . ', ' . $v['immatriculation'] . ', ' . money((float)$v['prix_jour']) . ' par jour') ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="debut">Départ</label>
            <input class="form-control" type="date" id="debut" name="debut" min="<?= $today ?>" value="<?= e($d['debut']) ?>" required>
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="fin">Retour</label>
            <input class="form-control" type="date" id="fin" name="fin" min="<?= $today ?>" value="<?= e($d['fin']) ?>" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="client_nom">Nom du client</label>
            <input class="form-control" id="client_nom" name="client_nom" maxlength="120" required autocomplete="off" value="<?= e($d['client_nom']) ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="client_tel">Téléphone</label>
            <input class="form-control" id="client_tel" name="client_tel" type="tel" maxlength="30" required autocomplete="off" placeholder="06 12 34 56 78" value="<?= e($d['client_tel']) ?>">
        </div>
        <div class="col-md-6">
            <p class="form-label mb-1">Prix calculé</p>
            <p class="kpi-value mb-0" id="prix-calcule" aria-live="polite">Choisissez la voiture et les dates</p>
        </div>
        <?php if ($prixLibre): ?>
        <div class="col-md-6">
            <label class="form-label" for="prix_total">Autre prix total en MAD (facultatif)</label>
            <input class="form-control" id="prix_total" name="prix_total" inputmode="decimal" autocomplete="off" value="<?= e($d['prix_total']) ?>" aria-describedby="aide-prix">
            <div class="form-text" id="aide-prix">Laissez vide pour garder le prix calculé.</div>
        </div>
        <?php endif; ?>
        <div class="col-12"><button class="btn btn-primary" type="submit">Enregistrer la location</button></div>
    </form>
    <?php endif; ?>
</div>
<script src="<?= BASE_URL ?>/assets/js/dates.js" defer></script>
<script src="<?= BASE_URL ?>/assets/js/comptoir.js" defer></script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
