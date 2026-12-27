<?php
/** One reservation: driver, deposit, check-in / check-out reports with photos, link to the contract. */
require_once __DIR__ . '/../config/config.php';
$idAgence = require_admin_agence($pdo, 'contrats.gerer');
$racine   = dirname(__DIR__);

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$r  = $id ? reservation_agence($pdo, $idAgence, $id) : null;
if (!$r) {
    flash('warning', 'Réservation introuvable.');
    redirect('admin/reservations.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['section'] ?? '') === 'prix' && !peut($pdo, 'reservations.prix')) {
        flash('danger', 'Seul le gérant peut changer le prix.');
        redirect('admin/reservation.php?id=' . (int)$r['id']);
    }
    $section = (string)($_POST['section'] ?? '');
    $erreur  = match ($section) {
        'prix'       => maj_prix_comptoir($pdo, $idAgence, $r, (string)($_POST['prix_total'] ?? '')),
        'conducteur' => maj_conducteur($pdo, $idAgence, (int)$r['id'], $_POST),
        'caution'    => maj_caution($pdo, $idAgence, $r, (string)($_POST['action'] ?? ''), $_POST),
        'avancer'    => avancer_depart($pdo, $idAgence, (int)$r['id'], (string)($_POST['prix_vu'] ?? '')),
        'voiture'    => changer_voiture($pdo, $idAgence, (int)$r['id'], (int)($_POST['id_vehicule'] ?? 0)),
        'depart', 'retour' => enregistrer_etat($pdo, $idAgence, (int)current_user()['id'], $r, $section, $_POST,
                                               fichiers_multiples($_FILES['photos'] ?? null), $racine),
        default      => 'Action inconnue.',
    };
    $succes = [
        'prix'       => 'Prix de la location mis à jour.',
        'conducteur' => 'Conducteur enregistré sur le contrat.',
        'caution'    => 'Caution mise à jour.',
        'avancer'    => 'Départ avancé à aujourd\'hui. Faites maintenant l\'état des lieux de départ.',
        'voiture'    => 'Voiture remplacée. Les dates et le prix ne changent pas.',
        'depart'     => 'État des lieux de départ enregistré.',
        'retour'     => 'État des lieux de retour enregistré. La location est terminée.',
    ];
    if ($erreur instanceof ConflitException) {
        flash('danger', $erreur->getMessage(), $erreur->lien);
    } else {
        flash($erreur ? 'danger' : 'success', $erreur ?? $succes[$section]);
    }
    redirect('admin/reservation.php?id=' . (int)$r['id'] . '#' . ($section === 'avancer' ? 'depart' : $section));
}

$etats    = etats_reservation($pdo, (int)$r['id']);
$confirme = in_array($r['statut_reservation'], ['validee', 'terminee'], true);
$numero   = contrat_numero($r);
$r['voiture_partie'] = $etats['depart'] !== null;
$situation = situation_reservation($r);
$conflit   = conflits_agence($pdo, $idAgence, (int)$r['id'])[0] ?? null;
$remplacantes = $conflit ? voitures_de_remplacement($pdo, $idAgence, $r) : [];

$pageTitle = 'Réservation ' . $numero;
$adminPage = 'reservations';
require __DIR__ . '/../includes/admin_header.php';

$formEtat = function (string $type, int $kmMin) use ($r): void { ?>
    <form method="post" enctype="multipart/form-data" class="row g-3">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="<?= $type ?>">
        <div class="col-6 col-md-3">
            <label class="form-label" for="km-<?= $type ?>">Kilométrage</label>
            <input class="form-control" id="km-<?= $type ?>" name="kilometrage" inputmode="numeric" required placeholder="<?= $kmMin ?>">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label" for="carb-<?= $type ?>">Carburant</label>
            <select class="form-select" id="carb-<?= $type ?>" name="carburant" required>
                <?php for ($i = 8; $i >= 0; $i--): ?><option value="<?= $i ?>"><?= e(carburant_libelle($i)) ?></option><?php endfor; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="prop-<?= $type ?>">Propreté</label>
            <select class="form-select" id="prop-<?= $type ?>" name="proprete">
                <?php foreach (PROPRETE as $val => $label): ?><option value="<?= $val ?>"><?= e($label) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="ph-<?= $type ?>">Photos (<?= ETAT_PHOTOS_MAX ?> max)</label>
            <input class="form-control" id="ph-<?= $type ?>" type="file" name="photos[]" multiple accept="image/jpeg,image/png,image/webp">
        </div>
        <div class="col-12">
            <label class="form-label" for="rem-<?= $type ?>">Remarques (rayures, chocs, accessoires...)</label>
            <textarea class="form-control" id="rem-<?= $type ?>" name="remarques" rows="2" maxlength="2000"></textarea>
        </div>
        <div class="col-12">
            <button class="btn btn-primary" type="submit"><?= $type === 'depart' ? 'Enregistrer le départ' : 'Enregistrer le retour' ?></button>
        </div>
    </form>
<?php };

$afficherEtat = function (array $e): void { ?>
    <dl class="row mb-2">
        <dt class="col-6 col-md-3 text-secondary fw-normal">Kilométrage</dt><dd class="col-6 col-md-3 num"><?= number_format((int)$e['kilometrage'], 0, ',', "\u{202F}") ?> km</dd>
        <dt class="col-6 col-md-3 text-secondary fw-normal">Carburant</dt><dd class="col-6 col-md-3"><?= e(carburant_libelle((int)$e['carburant'])) ?></dd>
        <dt class="col-6 col-md-3 text-secondary fw-normal">Propreté</dt><dd class="col-6 col-md-3"><?= e(PROPRETE[$e['proprete']] ?? $e['proprete']) ?></dd>
        <dt class="col-6 col-md-3 text-secondary fw-normal">Enregistré le</dt><dd class="col-6 col-md-3 num"><?= e(date('d/m/Y H:i', strtotime($e['created_at']))) ?></dd>
    </dl>
    <?php if ($e['remarques']): ?><p class="mb-2"><?= nl2br(e($e['remarques'])) ?></p><?php endif; ?>
    <?php if ($e['photos']): ?>
        <div class="photo-grid">
            <?php foreach ($e['photos'] as $p): ?>
                <a href="<?= e(BASE_URL . '/' . $p['chemin']) ?>" target="_blank" rel="noopener"><img src="<?= e(BASE_URL . '/' . $p['chemin']) ?>" alt="Photo de l'état des lieux" loading="lazy"></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php };
?>
<div class="admin-head">
    <div>
        <h1>Réservation <?= e($numero) ?></h1>
        <p><a href="<?= BASE_URL ?>/admin/reservations.php">Retour aux réservations</a></p>
    </div>
    <?php if ($confirme): ?>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/contrat.php?id=<?= (int)$r['id'] ?>" target="_blank" rel="noopener">Ouvrir le contrat</a>
    <?php endif; ?>
</div>

<?php if ($conflit): ?>
<section class="glass glass-pad conflit mb-4" id="voiture">
    <h2 class="glass-title">Cette location ne peut pas partir en l'état</h2>
    <p><strong><?= e(RAISONS_CONFLIT[$conflit['raison']]) ?>.</strong>
        <?= e(match ($conflit['raison']) {
            'maintenance' => 'Remettez la voiture en location quand elle est prête, donnez une autre voiture au client, ou annulez.',
            'retard'      => 'Enregistrez le retour de la voiture dès qu\'elle rentre, ou donnez une autre voiture au client.',
            'bloquee'     => 'Retirez le blocage dans le planning, donnez une autre voiture au client, ou annulez.',
            default       => 'Donnez une autre voiture au client, ou annulez.',
        }) ?> Rien n'est annulé automatiquement.</p>
    <?php if ($remplacantes): ?>
        <form method="post" class="d-flex flex-wrap gap-2 align-items-end mb-3" onsubmit="return confirm('Remplacer la voiture de cette réservation ? Le client sera prévenu.');">
            <?= csrf_field() ?>
            <input type="hidden" name="section" value="voiture">
            <div><label class="form-label" for="remplacante">Voiture libre à ces dates</label>
                <select class="form-select" id="remplacante" name="id_vehicule" required>
                    <?php foreach ($remplacantes as $v): ?><option value="<?= (int)$v['id'] ?>"><?= e($v['marque'] . ' ' . $v['modele'] . ', ' . $v['immatriculation'] . ', ' . money((float)$v['prix_jour']) . ' par jour') ?></option><?php endforeach; ?>
                </select></div>
            <button class="btn btn-primary" type="submit">Remplacer la voiture</button>
        </form>
        <p class="cell-sub">Même boîte de vitesse, au moins autant de places. Le prix du contrat ne change pas. Demandez d'abord l'accord du client.</p>
    <?php else: ?>
        <p class="cell-sub">Aucune autre voiture comparable n'est libre à ces dates.</p>
    <?php endif; ?>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/admin/<?= $conflit['raison'] === 'maintenance' ? 'vehicules.php' : 'planning.php?debut=' . e($r['date_debut']) ?>"><?= $conflit['raison'] === 'maintenance' ? 'Ouvrir la flotte' : 'Ouvrir le planning' ?></a>
        <a class="btn btn-sm btn-outline-light" href="<?= BASE_URL ?>/admin/reservations.php?statut=<?= e($r['statut_reservation']) ?>#resa-<?= (int)$r['id'] ?>"><?= $r['statut_reservation'] === 'en_attente' ? 'Répondre à la demande' : 'Annuler la réservation' ?></a>
    </div>
</section>
<?php endif; ?>

<div class="row g-4">
    <div class="col-xl-4">
        <section class="glass glass-pad mb-4" id="prix">
            <h2 class="glass-title">Location</h2>
            <p class="mb-1"><span class="status status-<?= e($r['statut_reservation']) ?>"><?= e(STATUTS_AGENCE[$r['statut_reservation']]) ?></span><?php if ($r['origine'] === 'comptoir'): ?> <span class="tag-comptoir">Comptoir</span><?php endif; ?></p>
            <?php if ($situation): ?><p class="cell-sub mb-0"><?= e($situation) ?></p><?php endif; ?>
            <p class="h5 mt-3 mb-0"><?= e($r['marque'] . ' ' . $r['modele']) ?></p>
            <p class="text-secondary"><?= e($r['immatriculation']) ?></p>
            <p class="num mb-1">Du <?= e(date('d/m/Y', strtotime($r['date_debut']))) ?> au <?= e(date('d/m/Y', strtotime($r['date_fin']))) ?> (<?= (int)$r['nb_jours'] ?>&nbsp;j)</p>
            <?php if ($etats['depart']): ?><p class="cell-sub num mb-1">Départ réel : <?= e(date_fr($etats['depart']['created_at'])) ?><?= $r['rendue_at'] ? ', retour réel : ' . e(date_fr($r['rendue_at'])) : '' ?></p><?php endif; ?>
            <p class="kpi-value mb-0"><?= e(money((float)$r['prix_total'])) ?></p>
            <?php if ($r['origine'] === 'comptoir' && $r['statut_reservation'] === 'validee' && peut($pdo, 'reservations.prix')): ?>
                <form method="post" class="d-flex flex-wrap gap-2 align-items-end mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="prix">
                    <div><label class="form-label" for="prix_total">Prix total (MAD)</label><input class="form-control" id="prix_total" name="prix_total" inputmode="decimal" size="8" required value="<?= e(prix_champ($r['prix_total'])) ?>"></div>
                    <button class="btn btn-outline-light" type="submit">Changer le prix</button>
                </form>
            <?php endif; ?>
        </section>
        <section class="glass glass-pad">
            <h2 class="glass-title">Client</h2>
            <p class="mb-1"><?= e($r['client_nom']) ?></p>
            <p class="text-secondary mb-0"><?= implode('<br>', array_map('e', array_filter([$r['client_email'], $r['client_tel']]))) ?></p>
        </section>
    </div>

    <div class="col-xl-8">
        <?php if (!$confirme): ?>
            <div class="glass glass-pad"><p class="empty mb-0">Le contrat, la caution et l'état des lieux sont disponibles une fois la réservation confirmée.</p></div>
        <?php else: ?>
        <section class="glass glass-pad mb-4" id="conducteur">
            <h2 class="glass-title">Conducteur (pour le contrat)</h2>
            <form method="post" class="row g-3">
                <?= csrf_field() ?>
                <input type="hidden" name="section" value="conducteur">
                <div class="col-md-4">
                    <label class="form-label" for="conducteur_nom">Nom complet</label>
                    <input class="form-control" id="conducteur_nom" name="conducteur_nom" maxlength="120" required value="<?= e($r['conducteur_nom'] ?? $r['client_nom']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="conducteur_piece">N° CIN ou passeport</label>
                    <input class="form-control" id="conducteur_piece" name="conducteur_piece" maxlength="40" required value="<?= e($r['conducteur_piece'] ?? '') ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="conducteur_permis">N° de permis</label>
                    <input class="form-control" id="conducteur_permis" name="conducteur_permis" maxlength="40" required value="<?= e($r['conducteur_permis'] ?? '') ?>">
                </div>
                <div class="col-12"><button class="btn btn-outline-light" type="submit">Enregistrer le conducteur</button></div>
            </form>
        </section>

        <?php endif; ?>
        <?php if ($confirme || $r['caution_statut'] !== 'non_versee'): // a cancelled booking may still hold a deposit to give back ?>
        <section class="glass glass-pad mb-4" id="caution">
            <h2 class="glass-title">Caution</h2>
            <p>
                <span class="status status-caution-<?= e($r['caution_statut']) ?>"><?= e(CAUTION_STATUTS[$r['caution_statut']]) ?></span>
                <?php if ($r['caution_montant'] !== null): ?><span class="ms-2 num">Encaissé : <?= e(money((float)$r['caution_montant'])) ?></span><?php endif; ?>
                <?php if ($r['caution_statut'] === 'retenue'): ?>
                    <span class="d-block mt-2 num">Retenu : <?= e(money((float)$r['caution_retenue'])) ?>, rendu : <?= e(money((float)$r['caution_montant'] - (float)$r['caution_retenue'])) ?>. Motif : <?= e($r['caution_motif']) ?></span>
                <?php endif; ?>
            </p>
            <?php if ($r['caution_statut'] === 'non_versee'): ?>
                <form method="post" class="d-flex flex-wrap gap-2 align-items-end">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="caution"><input type="hidden" name="action" value="encaisser">
                    <div><label class="form-label" for="montant">Montant reçu (MAD)</label><input class="form-control" id="montant" name="montant" inputmode="decimal" value="<?= e(prix_champ($r['v_caution'])) ?>"></div>
                    <button class="btn btn-outline-light" type="submit">Caution encaissée</button>
                </form>
            <?php elseif ($r['caution_statut'] === 'encaissee'): ?>
                <div class="d-flex flex-wrap gap-3 align-items-end">
                    <form method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section" value="caution"><input type="hidden" name="action" value="restituer">
                        <button class="btn btn-accept" type="submit">Caution rendue en entier</button>
                    </form>
                    <form method="post" class="d-flex flex-wrap gap-2 align-items-end">
                        <?= csrf_field() ?>
                        <input type="hidden" name="section" value="caution"><input type="hidden" name="action" value="retenir">
                        <div><label class="form-label" for="retenu">Montant retenu</label><input class="form-control" id="retenu" name="montant" inputmode="decimal" size="8"></div>
                        <div><label class="form-label" for="motif">Motif</label><input class="form-control" id="motif" name="motif" maxlength="255" placeholder="Rayure portière arrière"></div>
                        <button class="btn btn-refuse" type="submit">Retenir une partie</button>
                    </form>
                </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

        <?php if ($confirme): ?>
        <section class="glass glass-pad mb-4" id="depart">
            <h2 class="glass-title">État des lieux de départ</h2>
            <?php if ($etats['depart']): $afficherEtat($etats['depart']); ?>
            <?php elseif ($r['statut_reservation'] === 'validee' && $r['date_debut'] > date('Y-m-d')): $avance = depart_avance($r, $r['prix_jour']); ?>
                <p>Le départ est prévu pour le <strong class="num"><?= e(date_fr($r['date_debut'])) ?></strong>. L'état des lieux se fera ce jour-là.</p>
                <form method="post" onsubmit="return confirm('Changer le contrat : départ aujourd\'hui ?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section" value="avancer">
                    <input type="hidden" name="prix_vu" value="<?= e($avance['prix_total']) ?>">
                    <button class="btn btn-outline-light" type="submit">Avancer le départ à aujourd'hui</button>
                    <p class="cell-sub mt-2 mb-0">Nouveau contrat : <?= $avance['nb_jours'] ?> jours au lieu de <?= (int)$r['nb_jours'] ?>, total <?= e(money((float)$avance['prix_total'])) ?> au lieu de <?= e(money((float)$r['prix_total'])) ?>. Refusé si la voiture est prise entre-temps.</p>
                </form>
            <?php elseif ($r['statut_reservation'] === 'validee' && $conflit): ?>
                <p class="mb-0"><?= e(RAISONS_CONFLIT[$conflit['raison']]) ?> : le départ sera possible une fois <a href="#voiture">le problème réglé</a>.</p>
            <?php elseif ($r['statut_reservation'] === 'validee'): $formEtat('depart', (int)($r['v_kilometrage'] ?? 0)); ?>
            <?php else: ?><p class="empty mb-0">Pas d'état des lieux de départ.</p><?php endif; ?>
        </section>

        <section class="glass glass-pad" id="retour">
            <h2 class="glass-title">État des lieux de retour</h2>
            <?php if ($etats['retour']): $afficherEtat($etats['retour']); ?>
                <?php $parcourus = (int)$etats['retour']['kilometrage'] - (int)$etats['depart']['kilometrage']; ?>
                <p class="mb-0 text-secondary num">Distance parcourue : <?= number_format($parcourus, 0, ',', "\u{202F}") ?> km. Carburant : <?= e(carburant_libelle((int)$etats['depart']['carburant'])) ?> au départ, <?= e(carburant_libelle((int)$etats['retour']['carburant'])) ?> au retour.</p>
            <?php elseif ($etats['depart']): $formEtat('retour', (int)$etats['depart']['kilometrage']); ?>
            <?php else: ?><p class="empty mb-0">Disponible après l'état des lieux de départ.</p><?php endif; ?>
        </section>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
