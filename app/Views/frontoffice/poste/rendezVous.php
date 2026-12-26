<?php
$intro = t('poste.rdv.intro');
require __DIR__ . '/page-heading.php';
?>
<div class="poste-espace">
    <?php if ($message !== ''): ?>
        <p class="poste-message succes" role="status"><?= e($message) ?></p>
    <?php endif; ?>
    <?php if ($erreur !== ''): ?>
        <p class="poste-message erreur" role="alert"><?= e($erreur) ?></p>
    <?php endif; ?>

    <section class="poste-panneau">
        <h2><?= e(t('poste.rdv.planning')) ?></h2>
        <p><?= e(t('poste.rdv.horaire')) ?></p>
        <?php if (!$bureaux): ?>
            <p><?= e(t('poste.rdv.aucun_bureau')) ?></p>
        <?php else: ?>
            <form method="get" action="index.php" class="stack">
                <input type="hidden" name="page" value="rendez-vous-poste">
                <input type="hidden" name="lang" value="<?= e($language) ?>">
                <div class="poste-champs">
                    <div>
                        <label for="id_bureau"><?= e(t('poste.rdv.bureau')) ?></label>
                        <select class="form-select" id="id_bureau" name="id_bureau" required>
                            <option value=""><?= e(t('poste.rdv.choisir')) ?></option>
                            <?php foreach ($bureaux as $bureau): ?>
                                <option value="<?= (int) $bureau['id_bureau'] ?>" <?= $idBureau === (int) $bureau['id_bureau'] ? 'selected' : '' ?>>
                                    <?= e($bureau['nom'] . ' — ' . $bureau['ville']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="date_rdv"><?= e(t('poste.rdv.date')) ?></label>
                        <input class="form-control" type="date" name="date_rdv" id="date_rdv"
                               min="<?= e(substr($maintenant, 0, 10)) ?>" max="9999-12-31" value="<?= e($date) ?>" required data-validate="required|futureDate">
                    </div>
                </div>
                <div class="poste-actions">
                    <button type="submit" class="button button-dark"><?= e(t('poste.rdv.disponibilites')) ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>

    <?php if ($bureauChoisi && $creneaux): ?>
        <section class="poste-panneau">
            <h2><bdi><?= e($bureauChoisi['nom']) ?></bdi> · <bdi><?= e(date('d/m/Y', strtotime($date))) ?></bdi></h2>
            <p><bdi><?= e($bureauChoisi['adresse'] . ' — ' . $bureauChoisi['ville']) ?></bdi></p>
            <form method="post" action="<?= e(frontUrl('rendez-vous-poste')) ?>" class="stack">
                <input type="hidden" name="csrf" value="<?= e($jeton) ?>">
                <input type="hidden" name="action" value="reserver">
                <input type="hidden" name="id_bureau" value="<?= (int) $idBureau ?>">
                <input type="hidden" name="date_rdv" value="<?= e($date) ?>">
                <fieldset>
                    <legend><?= e(t('poste.rdv.creneau')) ?></legend>
                    <div class="poste-creneaux">
                        <?php foreach ($creneaux as $i => $heure): ?>
                            <label for="heure-<?= (int) $i ?>">
                                <input type="radio" name="heure" id="heure-<?= (int) $i ?>" value="<?= e($heure) ?>" required>
                                <span dir="ltr"><?= e($heure) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <div class="poste-actions">
                    <button class="button button-dark" type="submit"><?= e(t('poste.rdv.reserver')) ?></button>
                </div>
            </form>
        </section>
    <?php elseif ($bureauChoisi && $erreur === ''): ?>
        <p class="poste-message alerte" role="status"><?= e(t('poste.rdv.complet')) ?></p>
    <?php endif; ?>

    <section class="poste-panneau">
        <h2><?= e(t('poste.rdv.mes_rdv')) ?></h2>
        <?php if (!$liste): ?>
            <p><?= e(t('poste.rdv.aucun')) ?></p>
        <?php else: ?>
            <p><?= e(t('poste.rdv.presentez')) ?></p>
            <div class="poste-table" tabindex="0" role="region" aria-label="<?= e(t('poste.rdv.mes_rdv')) ?>">
                <table class="table">
                    <thead><tr>
                        <th scope="col"><?= e(t('poste.rdv.reference')) ?></th>
                        <th scope="col"><?= e(t('poste.rdv.bureau')) ?></th>
                        <th scope="col"><?= e(t('poste.rdv.quand')) ?></th>
                        <th scope="col"><?= e(t('poste.rdv.etat')) ?></th>
                        <th scope="col"><?= e(t('poste.rdv.actions')) ?></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($liste as $rdv): ?>
                        <tr>
                            <th scope="row"><bdi><?= e($rdv['reference']) ?></bdi></th>
                            <td><bdi><?= e($rdv['bureau']) ?></bdi><br>
                                <small><bdi><?= e($rdv['adresse'] . ' — ' . $rdv['ville']) ?></bdi></small></td>
                            <td><bdi><?= e(date('d/m/Y', strtotime($rdv['date_rdv']))) ?> · <?= e(substr($rdv['heure'], 0, 5)) ?></bdi></td>
                            <td><span class="poste-etiquette"><?= e(t('poste.rdv.statut_' . $rdv['statut'])) ?></span></td>
                            <td>
                                <?php if ($rdv['statut'] === 'confirme' && $rdv['date_rdv'] . ' ' . $rdv['heure'] > $maintenant): ?>
                                    <form method="post" action="<?= e(frontUrl('rendez-vous-poste')) ?>">
                                        <input type="hidden" name="csrf" value="<?= e($jeton) ?>">
                                        <input type="hidden" name="action" value="annuler">
                                        <input type="hidden" name="id" value="<?= (int) $rdv['id_rdv'] ?>">
                                        <button class="button button-light" type="submit"
                                            aria-label="<?= e(t('poste.rdv.annuler_rdv') . ' ' . $rdv['reference']) ?>"><?= e(t('poste.rdv.annuler')) ?></button>
                                    </form>
                                <?php else: ?>—<?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
