<?php
require_once __DIR__ . '/config/config.php';

require_login('Connectez-vous pour voir vos réservations.');
if (!has_role(ROLE_CLIENT)) {
    redirect(home_for_role(current_user()['role']));
}
$idClient = (int)current_user()['id'];

// Cancellation (POST + CSRF; ownership, status and date are checked in the query)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $idResa = filter_var($_POST['annuler'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($idResa && annuler_reservation($pdo, $idClient, $idResa)) {
        flash('success', 'Réservation annulée. La voiture est de nouveau proposée aux autres clients.');
    } else {
        flash('warning', "Cette réservation ne peut pas être annulée (déjà commencée, refusée ou introuvable).");
    }
    redirect('mes-reservations.php');
}

$reservations = reservations_client($pdo, $idClient);
$nouvelle     = filter_var($_GET['nouvelle'] ?? null, FILTER_VALIDATE_INT) ?: null;
$aVenir  = array_filter($reservations, fn($r) => in_array($r['statut_reservation'], ['en_attente', 'validee'], true) && $r['date_fin'] >= date('Y-m-d'));
$passees = array_diff_key($reservations, $aVenir);   // array_filter keeps the keys

$pageTitle = 'Mes réservations';
require __DIR__ . '/includes/header.php';

/** One reservation row. */
$ligne = function (array $r) use ($nouvelle): void {
    $nom = $r['marque'] . ' ' . $r['modele'];
    $wa  = whatsapp_url($r['whatsapp'], "Bonjour, j'ai une réservation n°{$r['id']} pour la $nom du " . date('d/m/Y', strtotime($r['date_debut'])) . '.');
    ?>
    <article class="resa-row p-3 p-md-4 mb-3 <?= (int)$r['id'] === $nouvelle ? 'border-warning' : '' ?>" id="resa-<?= (int)$r['id'] ?>">
        <div class="row g-3 align-items-center">
            <div class="col-md-6">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h2 class="h5 mb-0"><?= e($nom) ?></h2>
                    <span class="status status-<?= e($r['statut_reservation']) ?>"><?= e(STATUTS_RESERVATION[$r['statut_reservation']] ?? $r['statut_reservation']) ?></span>
                </div>
                <p class="text-muted mb-1"><?= e($r['agence_nom']) ?>, <?= e($r['ville']) ?></p>
                <?php if ($r['note_agence'] && in_array($r['statut_reservation'], ['refusee', 'annulee'], true)): ?>
                    <p class="small mb-1">Message de l'agence : <?= e($r['note_agence']) ?></p>
                <?php endif; ?>
                <p class="mb-0 num">
                    du <?= e(date('d/m/Y', strtotime($r['date_debut']))) ?> au <?= e(date('d/m/Y', strtotime($r['date_fin']))) ?>
                    (<?= (int)$r['nb_jours'] ?> jour<?= (int)$r['nb_jours'] > 1 ? 's' : '' ?>)
                </p>
            </div>
            <div class="col-6 col-md-3">
                <div class="price"><?= money((float)$r['prix_total']) ?></div>
                <div class="small text-muted">Caution : <?= money((float)($r['caution_montant'] ?? $r['caution'])) ?><?php
                    if ($r['caution_statut'] === 'restituee') echo ', rendue';
                    elseif ($r['caution_statut'] === 'retenue') echo ', ' . money((float)$r['caution_retenue']) . ' retenus (' . e($r['caution_motif']) . ')';
                ?></div>
                <div class="small text-muted">Réservation n°<?= (int)$r['id'] ?></div>
            </div>
            <div class="col-6 col-md-3 d-grid gap-2">
                <?php if ($wa && in_array($r['statut_reservation'], ['en_attente', 'validee'], true)): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e($wa) ?>" target="_blank" rel="noopener">Écrire à l'agence</a>
                <?php endif; ?>
                <?php if (reservation_annulable($r)): ?>
                    <form method="post" onsubmit="return confirm('Annuler cette réservation ?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="annuler" value="<?= (int)$r['id'] ?>">
                        <button class="btn btn-link btn-sm text-danger w-100" type="submit">Annuler la réservation</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
};
?>
<div class="container pt-4">
    <h1 class="mb-4">Mes réservations</h1>

    <?php if (!$reservations): ?>
        <div class="empty-state text-center p-5">
            <p class="h5 mb-1">Vous n'avez pas encore de réservation.</p>
            <p class="text-muted mb-3">Choisissez vos dates pour voir les voitures libres.</p>
            <a class="btn btn-primary" href="<?= BASE_URL ?>/index.php">Trouver une voiture</a>
        </div>
    <?php else: ?>
        <section class="mb-5" aria-labelledby="a-venir">
            <h2 class="h4 mb-3" id="a-venir">À venir</h2>
            <?php if (!$aVenir): ?>
                <p class="text-muted">Aucune réservation à venir.</p>
            <?php endif; ?>
            <?php foreach ($aVenir as $r) { $ligne($r); } ?>
        </section>

        <?php if ($passees): ?>
            <section aria-labelledby="historique">
                <h2 class="h4 mb-3" id="historique">Historique</h2>
                <?php foreach ($passees as $r) { $ligne($r); } ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
