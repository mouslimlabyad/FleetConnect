<?php
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, 'reservations.gerer');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $idResa = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = (string)($_POST['action'] ?? '');
    $messages = [
        'accepter' => 'Réservation confirmée. Le client la voit dans « Mes réservations ».',
        'refuser'  => 'Demande refusée. La voiture est de nouveau libre sur ces dates.',
        'terminer' => 'Location terminée.',
        'annuler'  => 'Réservation annulée. La voiture est de nouveau libre.',
    ];
    try {
        if ($idResa && isset($messages[$action]) && changer_statut_reservation($pdo, $idAgence, $idResa, $action, $_POST['note'] ?? null)) {
            flash('success', $messages[$action]);
        } else {
            flash('warning', "Action impossible sur cette réservation (déjà traitée, dates passées ou voiture déjà partie).");
        }
    } catch (ConflitException $e) {
        flash('danger', 'Réservation pas confirmée. ' . $e->getMessage(), $e->lien);
    }
    $retour = in_array($_POST['statut'] ?? '', FILTRES_RESA, true) ? '?statut=' . $_POST['statut'] : '';
    redirect('admin/reservations.php' . $retour);
}

$statut = in_array($_GET['statut'] ?? '', FILTRES_RESA, true) ? $_GET['statut'] : null;
$liste  = reservations_agence($pdo, $idAgence, $statut);
$today  = date('Y-m-d');

$pageTitle = 'Réservations';
$adminPage = 'reservations';
require __DIR__ . '/../includes/admin_header.php';

/** Small POST form for one action. */
$bouton = function (array $r, string $action, string $label, string $classe, ?string $statut, bool $avecNote = false): void { ?>
    <form method="post" class="d-inline-flex gap-1 align-items-center" <?= $action === 'annuler' ? "onsubmit=\"return confirm('Annuler cette réservation confirmée ?');\"" : '' ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <input type="hidden" name="action" value="<?= $action ?>">
        <?php if ($statut): ?><input type="hidden" name="statut" value="<?= e($statut) ?>"><?php endif; ?>
        <?php if ($avecNote): ?>
            <input class="form-control form-control-sm" name="note" maxlength="255" placeholder="Motif (facultatif)" aria-label="Motif du refus">
        <?php endif; ?>
        <button class="btn btn-sm <?= $classe ?>" type="submit"><?= e($label) ?></button>
    </form>
<?php };
?>
<div class="admin-head">
    <div>
        <h1>Réservations</h1>
        <p>Acceptez ou refusez les demandes, puis suivez les locations.</p>
    </div>
    <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/location-nouvelle.php">Nouvelle location</a>
</div>

<nav class="tabs" aria-label="Filtrer par statut">
    <a href="<?= BASE_URL ?>/admin/reservations.php" <?= $statut === null ? 'aria-current="page"' : '' ?>>Toutes</a>
    <?php foreach (FILTRES_RESA as $s): ?>
        <a href="<?= BASE_URL ?>/admin/reservations.php?statut=<?= $s ?>" <?= $statut === $s ? 'aria-current="page"' : '' ?>><?= e(STATUTS_AGENCE[$s]) ?></a>
    <?php endforeach; ?>
</nav>

<div class="glass glass-pad">
    <?php if (!$liste): ?>
        <p class="empty mb-0">Aucune réservation<?= $statut ? ' avec ce statut' : '' ?>.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead><tr><th>N°</th><th>Client</th><th>Voiture</th><th>Dates</th><th class="text-end">Total</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($liste as $r): ?>
                    <tr id="resa-<?= (int)$r['id'] ?>">
                        <td class="num"><a href="<?= BASE_URL ?>/admin/reservation.php?id=<?= (int)$r['id'] ?>"><?= (int)$r['id'] ?></a></td>
                        <td><?= e($r['client_nom']) ?><?php if ($r['origine'] === 'comptoir'): ?> <span class="tag-comptoir">Comptoir</span><?php endif; ?><span class="cell-sub"><?= e($r['client_tel'] ?: $r['client_email']) ?></span></td>
                        <td><?= e($r['marque'] . ' ' . $r['modele']) ?><span class="cell-sub"><?= e($r['immatriculation']) ?></span></td>
                        <td class="num"><?= e(date('d/m/Y', strtotime($r['date_debut']))) ?><span class="cell-sub">au <?= e(date('d/m/Y', strtotime($r['date_fin']))) ?>, <?= (int)$r['nb_jours'] ?> j</span></td>
                        <td class="text-end"><?= e(money((float)$r['prix_total'])) ?></td>
                        <td>
                            <span class="status status-<?= e($r['statut_reservation']) ?>"><?= e(STATUTS_AGENCE[$r['statut_reservation']] ?? $r['statut_reservation']) ?></span>
                            <?php if (($situation = situation_reservation($r)) !== null && $r['statut_reservation'] === 'validee'): ?><span class="cell-sub <?= $situation === 'Retour en retard' ? 'doc-expired' : '' ?>"><?= e($situation) ?></span><?php endif; ?>
                            <?php if ($r['note_agence']): ?><span class="cell-sub"><?= e($r['note_agence']) ?></span><?php endif; ?>
                        </td>
                        <td class="text-end">
                            <div class="d-inline-flex flex-wrap gap-2 justify-content-end">
                            <?php if ($r['statut_reservation'] === 'en_attente'): ?>
                                <?php if ($r['date_fin'] >= $today) $bouton($r, 'accepter', 'Accepter', 'btn-accept', $statut); ?>
                                <?php $bouton($r, 'refuser', 'Refuser', 'btn-refuse', $statut, true); ?>
                            <?php elseif ($r['statut_reservation'] === 'validee'): ?>
                                <?php if ($r['date_debut'] <= $today || $r['voiture_partie']): ?>
                                    <?php $bouton($r, 'terminer', 'Marquer comme rendue', 'btn-outline-light', $statut); ?>
                                <?php endif; ?>
                                <?php // Until the car leaves: client who never came, car that cannot leave, booking typed by mistake ?>
                                <?php if (!$r['voiture_partie']): ?>
                                    <?php $bouton($r, 'annuler', 'Annuler', 'btn-refuse', $statut); ?>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if (in_array($r['statut_reservation'], ['en_attente', 'validee', 'terminee'], true)): ?>
                                <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/admin/reservation.php?id=<?= (int)$r['id'] ?>">Dossier</a>
                            <?php endif; ?>
                            <?php
                            $msgClient = match ($r['statut_reservation']) {
                                'validee' => "Bonjour {$r['client_nom']}, votre réservation de la {$r['marque']} {$r['modele']} du " . date('d/m', strtotime($r['date_debut'])) . ' au ' . date('d/m', strtotime($r['date_fin'])) . ' est confirmée. À bientôt !',
                                'refusee' => "Bonjour {$r['client_nom']}, la {$r['marque']} {$r['modele']} n'est pas disponible du " . date('d/m', strtotime($r['date_debut'])) . ' au ' . date('d/m', strtotime($r['date_fin'])) . '. Nous pouvons vous proposer une autre voiture.',
                                default   => null,
                            };
                            $waClient = $msgClient ? whatsapp_url($r['client_tel'], $msgClient) : null;
                            ?>
                            <?php if ($waClient): ?>
                                <a class="btn btn-sm btn-outline-light" href="<?= e($waClient) ?>" target="_blank" rel="noopener">Prévenir sur WhatsApp</a>
                            <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
