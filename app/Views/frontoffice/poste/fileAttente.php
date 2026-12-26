<?php
require_once __DIR__ . '/../includes/icons.php';
$intro = t('poste.file.intro');
require __DIR__ . '/page-heading.php';
?>
<div class="poste-espace">
    <?php if ($erreur !== ''): ?>
        <p class="poste-message erreur" role="alert"><?= e($erreur) ?></p>
    <?php elseif ($message !== ''): ?>
        <p class="poste-message succes" role="status"><?= e($message) ?></p>
    <?php endif; ?>

    <?php if ($ticket): ?>
        <section class="poste-panneau" id="file-ticket" aria-labelledby="file-bureau"
                 data-ticket="<?= (int) $ticket['id_ticket'] ?>"
                 data-url="<?= e(frontUrl('file-poste-etat')) ?>"
                 data-fin="<?= e(t('poste.file.ferme')) ?>" data-erreur="<?= e(t('poste.file.reseau')) ?>">
            <h2 id="file-bureau"><bdi><?= e($ticket['bureau']) ?></bdi></h2>
            <p><bdi><?= e($ticket['adresse'] . ' · ' . $ticket['ville']) ?></bdi></p>
            <p role="status" aria-live="polite" aria-atomic="true" id="file-alerte"
               class="poste-message <?= $ticket['statut'] === 'appele' ? 'succes' : 'alerte' ?>"><?= e($ticket['alerte']) ?></p>
            <div id="file-suivi">
                <div class="poste-indicateurs">
                    <div><?= e(t('poste.file.numero')) ?><strong dir="ltr">N° <?= (int) $ticket['numero'] ?></strong></div>
                    <div><?= e(t('poste.file.position')) ?><strong id="file-position"><?= (int) $ticket['position'] ?></strong></div>
                    <div><?= e(t('poste.file.attente')) ?>
                        <strong><span id="file-minutes"><?= (int) $ticket['minutes'] ?></span> <?= e(t('poste.file.min')) ?></strong>
                    </div>
                </div>
                <p id="file-calcul"><?= e($ticket['calcul']) ?></p>
            </div>
            <p role="alert" id="file-erreur" hidden></p>
            <div class="poste-actions">
                <a href="<?= e(frontUrl('file-poste')) ?>" class="button button-dark"><?= e(t('poste.file.rafraichir')) ?></a>
                <?php if ($ticket['statut'] === 'en_attente'): ?>
                    <form method="post" action="<?= e(frontUrl('file-poste')) ?>" id="file-annuler">
                        <input type="hidden" name="csrf" value="<?= e($jeton) ?>">
                        <input type="hidden" name="id_ticket" value="<?= (int) $ticket['id_ticket'] ?>">
                        <input type="hidden" name="action" value="annuler">
                        <button type="submit" class="button button-light"><?= e(t('poste.file.annuler')) ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="poste-panneau" aria-labelledby="file-choix">
            <h2 id="file-choix"><?= e(t('poste.file.choisir')) ?></h2>
            <?php if (!$bureaux): ?>
                <p><?= e(t('poste.file.aucun')) ?></p>
            <?php else: ?>
                <form method="post" action="<?= e(frontUrl('file-poste')) ?>">
                    <input type="hidden" name="csrf" value="<?= e($jeton) ?>">
                    <input type="hidden" name="action" value="prendre">
                    <div class="poste-champs">
                        <div>
                            <label class="form-label" for="id_bureau"><?= e(t('poste.file.bureau')) ?></label>
                            <select class="form-select" name="id_bureau" id="id_bureau" required data-validate="required">
                                <option value=""><?= e(t('poste.file.selection')) ?></option>
                                <?php foreach ($bureaux as $bureau): ?>
                                    <option value="<?= (int) $bureau['id_bureau'] ?>" <?= $idBureau === (int) $bureau['id_bureau'] ? 'selected' : '' ?>>
                                        <?= e($bureau['ville'] . ' — ' . $bureau['nom']) ?> · <?= (int) $bureau['nb_actifs'] ?> <?= e(t((int) $bureau['nb_actifs'] === 1 ? 'poste.file.actif' : 'poste.file.actifs')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <p><?= e(t('poste.file.principe')) ?></p>
                    <button type="submit" class="button button-dark"><?= e(t('poste.file.prendre')) ?></button>
                </form>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
