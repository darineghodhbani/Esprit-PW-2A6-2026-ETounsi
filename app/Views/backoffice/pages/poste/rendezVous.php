<div class="page-header">
    <div>
        <h1 class="page-title"><?= e($title) ?></h1>
        <p class="page-subtitle"><?= e(t('poste.rdv.admin_intro')) ?></p>
    </div>
</div>
<form method="get" action="index.php" class="card p-4 mb-4">
    <input type="hidden" name="page" value="admin-rendez-vous-poste">
    <div class="row g-3 align-items-end">
        <div class="col-12 col-lg-5">
            <label for="id_bureau" class="form-label-custom"><?= e(t('poste.rdv.bureau')) ?></label>
            <select id="id_bureau" name="id_bureau" class="form-select-custom">
                <option value=""><?= e(t('poste.rdv.tous')) ?></option>
                <?php foreach ($bureaux as $bureau): ?>
                    <option value="<?= (int) $bureau['id_bureau'] ?>" <?= (int) $bureau['id_bureau'] === $idBureau ? 'selected' : '' ?>>
                        <?= e($bureau['nom'] . ' — ' . $bureau['ville']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-lg-3">
            <label class="form-label-custom" for="date_rdv"><?= e(t('poste.rdv.date')) ?></label>
            <input class="form-control-custom" type="date" name="date_rdv" id="date_rdv" value="<?= e($date) ?>" min="1000-01-01" max="9999-12-31">
        </div>
        <div class="col-12 col-lg-4 d-flex gap-2 flex-wrap">
            <button class="btn-custom btn-custom-primary" type="submit"><?= e(t('poste.rdv.filtrer')) ?></button>
            <a class="btn-custom btn-custom-light text-decoration-none" href="index.php?page=admin-rendez-vous-poste"><?= e(t('poste.rdv.effacer')) ?></a>
        </div>
    </div>
</form>
<?php if ($erreur !== ''): ?>
    <p class="alert alert-danger" role="alert"><?= e($erreur) ?></p>
    <a class="btn-custom btn-custom-light" href="index.php?page=admin-rendez-vous-poste"><?= e(t('poste.rdv.actualiser')) ?></a>
<?php else: ?>
    <section class="table-card-custom" aria-label="<?= e($title) ?>">
        <div class="table-responsive" tabindex="0" role="region" aria-label="<?= e($title) ?>">
            <table class="table-custom">
                <thead><tr>
                    <th scope="col"><?= e(t('poste.rdv.reference')) ?></th>
                    <th scope="col"><?= e(t('poste.rdv.citoyen')) ?></th>
                    <th scope="col"><?= e(t('poste.rdv.bureau')) ?></th>
                    <th scope="col"><?= e(t('poste.rdv.quand')) ?></th>
                    <th scope="col"><?= e(t('poste.rdv.etat')) ?></th>
                    <th scope="col"><?= e(t('poste.rdv.actions')) ?></th>
                </tr></thead>
                <tbody>
                <?php if (!$liste): ?>
                    <tr><td colspan="6" class="text-center py-4"><?= e(t('poste.rdv.aucun_filtre')) ?></td></tr>
                <?php endif; ?>
                <?php foreach ($liste as $rdv): ?>
                    <tr>
                        <th scope="row"><?= e($rdv['reference']) ?></th>
                        <td><?= e($rdv['prenom'] . ' ' . $rdv['nom']) ?></td>
                        <td><?= e($rdv['bureau'] . ' — ' . $rdv['ville']) ?></td>
                        <td><?= e(date('d/m/Y', strtotime($rdv['date_rdv']))) ?><br><?= e(substr($rdv['heure'], 0, 5)) ?></td>
                        <td><?= e(t('poste.rdv.statut_' . $rdv['statut'])) ?></td>
                        <td>
                            <?php if ($rdv['statut'] === 'confirme'): ?>
                                <form class="d-flex flex-wrap gap-2" method="post" action="<?= e(frontUrl('admin-rendez-vous-poste', ['id_bureau' => $idBureau, 'date_rdv' => $date])) ?>">
                                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $rdv['id_rdv'] ?>">
                                    <?php if ($rdv['date_rdv'] . ' ' . $rdv['heure'] <= $maintenant): ?>
                                        <button type="submit" name="action" value="honorer" class="btn-custom btn-custom-primary btn-custom-sm"><?= e(t('poste.rdv.honorer')) ?></button>
                                    <?php endif; ?>
                                    <button type="submit" name="action" value="annuler" class="btn-custom btn-custom-light btn-custom-sm"
                                        aria-label="<?= e(t('poste.rdv.annuler_rdv') . ' ' . $rdv['reference']) ?>"><?= e(t('poste.rdv.annuler')) ?></button>
                                </form>
                            <?php else: ?>—<?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
