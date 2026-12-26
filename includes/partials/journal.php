<?php
/** Journal table with a member filter and pages. Needs $pdo, $idAgence (null = every agency) and $urlJournal. */
$page     = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]) ?: 1;
$auteur   = $idAgence !== null ? (filter_var($_GET['membre'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null) : null;
$membres  = $idAgence !== null ? membres_agence($pdo, $idAgence) : [];
[$lignes, $suite] = journal_lire($pdo, $idAgence, $page, $auteur);
$lienPage = fn(int $p) => BASE_URL . '/' . $urlJournal . '?' . http_build_query(array_filter(['membre' => $auteur, 'page' => $p > 1 ? $p : null]));
?>
<?php if ($membres): ?>
<form method="get" class="d-flex flex-wrap gap-2 align-items-end mb-3">
    <div>
        <label class="form-label" for="membre">Membre</label>
        <select class="form-select" id="membre" name="membre">
            <option value="">Tous</option>
            <?php foreach ($membres as $m): ?>
                <option value="<?= (int)$m['id_utilisateur'] ?>" <?= (int)$m['id_utilisateur'] === $auteur ? 'selected' : '' ?>><?= e($m['nom']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn btn-outline-light" type="submit">Filtrer</button>
</form>
<?php endif; ?>
<div class="glass glass-pad">
    <?php if (!$lignes): ?>
        <p class="empty mb-0">Aucune action enregistrée<?= $page > 1 || $auteur ? ' pour cette sélection' : ' pour le moment' ?>.</p>
    <?php else: ?>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Date</th><?php if ($idAgence === null): ?><th>Agence</th><?php endif; ?><th>Par</th><th>Action</th><th>Détail</th></tr></thead>
            <tbody>
            <?php foreach ($lignes as $l): ?>
                <tr>
                    <td class="num"><?= e(date('d/m/Y H:i', strtotime($l['created_at']))) ?></td>
                    <?php if ($idAgence === null): ?><td><?= e($l['agence_nom'] ?? '') ?></td><?php endif; ?>
                    <td><?= e($l['auteur_nom'] ?? 'Compte supprimé') ?><?php if ($l['auteur_role'] === ROLE_SUPER): ?><span class="cell-sub"><?= e(APP_VENDOR) ?></span><?php endif; ?></td>
                    <td><?= e(JOURNAL_ACTIONS[$l['action']] ?? $l['action']) ?></td>
                    <td><?php if ($l['objet_type'] === 'reservation'): ?>Réservation n° <?= (int)$l['objet_id'] ?><?= $l['details'] ? ', ' : '' ?><?php endif; ?><?= e($l['details'] ?? '') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php if ($page > 1 || $suite): ?>
<nav class="d-flex gap-2 mt-3" aria-label="Pages du journal">
    <?php if ($page > 1): ?><a class="btn btn-sm btn-outline-light" href="<?= e($lienPage($page - 1)) ?>">Plus récent</a><?php endif; ?>
    <?php if ($suite): ?><a class="btn btn-sm btn-outline-light" href="<?= e($lienPage($page + 1)) ?>">Plus ancien</a><?php endif; ?>
</nav>
<?php endif; ?>
