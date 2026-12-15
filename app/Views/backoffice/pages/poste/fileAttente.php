<div class="page-header">
    <div>
        <h1 class="page-title"><?= e($title) ?></h1>
        <p class="page-subtitle"><?= e(t('poste.file.admin_intro')) ?></p>
    </div>
</div>

<?php if ($erreur !== ''): ?>
    <p class="alert alert-danger" role="alert"><?= e($erreur) ?></p>
<?php endif; ?>
<?php if (!$bureaux): ?>
    <p class="alert alert-info"><?= e(t('poste.file.aucun')) ?></p>
<?php else: ?>
    <form method="get" action="index.php" class="card p-4 mb-4">
        <input type="hidden" name="page" value="admin-file-poste">
        <div class="row g-3 align-items-end">
            <div class="col-12 col-md-8">
                <label for="id_bureau" class="form-label-custom"><?= e(t('poste.file.bureau')) ?></label>
                <select class="form-select-custom" name="id_bureau" id="id_bureau" required>
                    <option value=""><?= e(t('poste.file.selection')) ?></option>
                    <?php foreach ($bureaux as $bureau): ?>
                        <option value="<?= (int) $bureau['id_bureau'] ?>" <?= $idBureau === (int) $bureau['id_bureau'] ? 'selected' : '' ?>>
                            <?= e($bureau['ville'] . ' — ' . $bureau['nom']) ?> · <?= (int) $bureau['nb_actifs'] ?> <?= e(t((int) $bureau['nb_actifs'] === 1 ? 'poste.file.actif' : 'poste.file.actifs')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <button class="btn-custom btn-custom-light" type="submit"><?= e(t('poste.file.afficher')) ?></button>
            </div>
        </div>
    </form>

    <?php if (!$file && $idBureau): ?>
        <p class="alert alert-info"><?= e(t('poste.file.vide')) ?></p>
    <?php elseif ($file): ?>
        <?php $enCours = $file[0]['statut'] === 'appele'; ?>
        <div class="card p-4 mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <p class="mb-1"><bdi><?= e($nomBureau) ?></bdi> · <?= e(t($enCours ? 'poste.file.actuel' : 'poste.file.suivant')) ?></p>
                    <strong class="fs-3" dir="ltr">N° <?= (int) $file[0]['numero'] ?></strong>
                </div>
                <form method="post" action="index.php?page=admin-file-poste" data-poste-save>
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="<?= $enCours ? 'terminer' : 'appeler' ?>">
                    <input type="hidden" name="id_bureau" value="<?= (int) $idBureau ?>">
                    <input type="hidden" name="id_ticket" value="<?= (int) $file[0]['id_ticket'] ?>">
                    <button class="btn-custom btn-custom-primary" type="submit">
                        <?= e(t($enCours ? 'poste.file.terminer' : 'poste.file.traiter')) ?>
                    </button>
                </form>
            </div>
        </div>

        <section class="table-card-custom" aria-label="<?= e(t('poste.file.liste')) ?>">
            <div class="table-responsive" tabindex="0" role="region" aria-label="<?= e(t('poste.file.liste')) ?>">
                <table class="table-custom">
                    <caption class="visually-hidden"><?= e(t('poste.file.liste')) ?></caption>
                    <thead>
                        <tr>
                            <th scope="col"><?= e(t('poste.file.numero')) ?></th>
                            <th scope="col"><?= e(t('poste.file.heure')) ?></th>
                            <th scope="col"><?= e(t('poste.file.etat')) ?></th>
                            <th scope="col"><?= e(t('poste.file.heure_appel')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($file as $ticket): ?>
                            <tr>
                                <th scope="row" dir="ltr">N° <?= (int) $ticket['numero'] ?></th>
                                <td><?= e(substr($ticket['date_prise'], 11, 5)) ?></td>
                                <td><span class="badge-table <?= $ticket['statut'] === 'appele' ? 'success' : 'pending' ?>">
                                    <?= e(t('poste.file.' . $ticket['statut'])) ?>
                                </span></td>
                                <td><?= $ticket['date_appel'] ? e(substr($ticket['date_appel'], 11, 5)) : '—' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>
