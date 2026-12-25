<?php
/** Team list and invitation form. Needs $pdo and $idAgence. The page handles the POST with traiter_equipe(). */
$membres = membres_agence($pdo, $idAgence);
$limite  = limite_equipe($pdo, $idAgence);
$plein   = $limite['max'] !== null && $limite['utilises'] >= $limite['max'];
$etats   = ['actif' => ['actif', 'Actif'], 'invite' => ['en_attente', 'Invitation envoyée'],
            'expire' => ['en_attente', 'Invitation expirée'], 'desactive' => ['archive', 'Désactivé']];

/** Small POST form for one action on one member. */
$bouton = function (array $m, string $action, string $label, string $classe, string $confirmer = '', array $champs = []): void { ?>
    <form method="post"<?php if ($confirmer !== ''): ?> data-confirmer="<?= e($confirmer) ?>"<?php endif; ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="id_membre" value="<?= (int)$m['id'] ?>">
        <input type="hidden" name="action" value="<?= e($action) ?>">
        <?php foreach ($champs as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
        <button class="btn btn-sm <?= e($classe) ?>" type="submit"><?= e($label) ?></button>
    </form>
<?php };
?>
<section class="glass glass-pad mb-4">
    <h2 class="glass-title">Membres<?php if ($limite['max'] !== null): ?> (<?= $limite['utilises'] ?> sur <?= $limite['max'] ?> comptes, offre <?= e($limite['plan']) ?>)<?php endif; ?></h2>
    <?php if (!$membres): ?>
        <p class="empty mb-0">Aucun membre. Invitez d'abord un gérant.</p>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Nom</th><th>Rôle</th><th>Accès</th><th class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($membres as $m): [$classe, $etat] = $etats[$m['etat']]; $autre = $m['role'] === 'gerant' ? 'reception' : 'gerant'; ?>
                <tr>
                    <td><?= e($m['nom']) ?><span class="cell-sub"><?= e($m['email']) ?></span></td>
                    <td><?= e(ROLES_AGENCE[$m['role']]) ?></td>
                    <td>
                        <span class="status status-<?= $classe ?>"><?= e($etat) ?></span>
                        <?php if ($m['etat'] === 'invite'): ?><span class="cell-sub num">Lien valable jusqu'au <?= e(date('d/m/Y H:i', strtotime($m['invitation_fin']))) ?></span><?php endif; ?>
                        <?php if ($m['etat'] === 'desactive' && $m['desactive_at']): ?><span class="cell-sub num">Depuis le <?= e(date('d/m/Y', strtotime($m['desactive_at']))) ?></span><?php endif; ?>
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex flex-wrap gap-2 justify-content-end">
                        <?php if ($m['etat'] === 'desactive'): ?>
                            <?php $bouton($m, 'reactiver', 'Réactiver', 'btn-outline-light'); ?>
                        <?php else: ?>
                            <?php if ($m['etat'] !== 'actif') $bouton($m, 'renvoyer', 'Renvoyer l\'invitation', 'btn-outline-light'); ?>
                            <?php $bouton($m, 'role', $autre === 'gerant' ? 'Nommer gérant' : 'Passer en réception', 'btn-outline-light', "Changer le rôle de {$m['nom']} ?", ['role' => $autre]); ?>
                            <?php if ($m['etat'] === 'actif') $bouton($m, 'desactiver', 'Désactiver', 'btn-refuse', "Désactiver {$m['nom']} ? Cette personne sera déconnectée.");
                                  else $bouton($m, 'annuler', 'Annuler l\'invitation', 'btn-refuse', "Annuler l'invitation de {$m['nom']} ?"); ?>
                        <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<section class="glass glass-pad mb-4">
    <h2 class="glass-title">Inviter une personne</h2>
    <?php if ($plein): ?>
        <p class="mb-0">L'offre <?= e($limite['plan']) ?> permet <?= $limite['max'] ?> comptes, tous utilisés. Désactivez un membre ou passez à l'offre supérieure.</p>
    <?php else: ?>
    <form method="post" class="row g-3 align-items-end" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="inviter">
        <div class="col-md-4"><label class="form-label" for="nom">Nom complet</label><input class="form-control" id="nom" name="nom" minlength="2" maxlength="120" required></div>
        <div class="col-md-4"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="150" required></div>
        <div class="col-md-2">
            <label class="form-label" for="role">Rôle</label>
            <select class="form-select" id="role" name="role">
                <option value="reception">Réception</option>
                <option value="gerant">Gérant</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Inviter</button></div>
    </form>
    <p class="small text-secondary mt-3 mb-0">La personne reçoit un email avec un lien valable <?= INVITATION_DUREE_H ?> heures et choisit elle-même son mot de passe.</p>
    <?php endif; ?>
</section>

<section class="glass glass-pad">
    <h2 class="glass-title">Ce que chaque rôle peut faire</h2>
    <p class="mb-2"><strong>Réception</strong> : demandes, planning, contrats, états des lieux et caution. Voit la flotte et les prix, sans pouvoir les modifier.</p>
    <p class="mb-0"><strong>Gérant</strong> : tout cela, plus les voitures et les prix, le chiffre d'affaires, la page publique, l'abonnement, l'équipe et le journal.</p>
</section>
<script>
    document.querySelectorAll('form[data-confirmer]').forEach((f) =>
        f.addEventListener('submit', (ev) => { if (!confirm(f.dataset.confirmer)) ev.preventDefault(); }));
</script>
