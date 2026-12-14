<?php
/**
 * One vehicle card (catalogue and agency page).
 * Expects: $v (vehicle row with agence_nom, agence_slug, ville), $f (filters with debut/fin), $avecDates, $nbJours.
 */
?>
                <div class="col-12 col-sm-6 col-xl-4">
                    <article class="vehicle-card">
                        <a class="vehicle-media d-block" href="<?= e(vehicule_url('vehicule.php', (int)$v['id'], $f['debut'], $f['fin'])) ?>" tabindex="-1" aria-hidden="true">
                            <?= vehicule_media($v) ?>
                            <?php if ($avecDates): ?><span class="badge-free">Libre</span><?php endif; ?>
                        </a>
                        <div class="vehicle-body">
                            <h3 class="vehicle-name">
                                <a class="text-reset text-decoration-none" href="<?= e(vehicule_url('vehicule.php', (int)$v['id'], $f['debut'], $f['fin'])) ?>"><?= e($v['marque'] . ' ' . $v['modele']) ?></a>
                            </h3>
                            <p class="vehicle-agency"><a class="text-reset" href="<?= e(agence_url($v['agence_slug'])) ?>"><?= e($v['agence_nom']) ?></a>, <?= e($v['ville']) ?></p>
                            <span class="chip"><?= e(BOITES[$v['boite_vitesse']] ?? $v['boite_vitesse']) ?></span>
                            <span class="chip"><?= e(CARBURANTS[$v['carburant']] ?? $v['carburant']) ?></span>
                            <span class="chip"><?= (int)$v['nb_places'] ?> places</span>
                        </div>
                        <div class="vehicle-foot">
                            <div class="price"><?= money((float)$v['prix_jour']) ?> <span class="price-unit">/ jour</span></div>
                            <?php if ($avecDates): ?>
                                <div class="price-total">Total pour <?= $nbJours ?> jour<?= $nbJours > 1 ? 's' : '' ?> : <strong><?= money((float)$v['prix_jour'] * $nbJours) ?></strong></div>
                            <?php endif; ?>
                            <a class="btn btn-primary" href="<?= e(vehicule_url('reserver.php', (int)$v['id'], $f['debut'], $f['fin'])) ?>">Réserver</a>
                        </div>
                    </article>
                </div>
