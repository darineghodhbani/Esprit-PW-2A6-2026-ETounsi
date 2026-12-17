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
                            <select class="form-select" name="id_bureau" id="id_bureau" required>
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

    <?php if ($bureaux): ?>
        <section class="poste-panneau" id="prevision" aria-labelledby="titre-prevision">
            <h2 id="titre-prevision"><?= e(t('poste.prevision.titre')) ?></h2>
            <p><?= e(t('poste.prevision.intro')) ?></p>
            <?php if ($prevision['exemple']): ?>
                <p class="poste-message alerte"><?= e($prevision['titre']) ?></p>
            <?php else: ?>
                <form method="get" action="index.php#prevision" class="stack">
                    <input type="hidden" name="page" value="file-poste">
                    <input type="hidden" name="lang" value="<?= e($language) ?>">
                    <div class="poste-champs">
                        <div>
                            <label for="bureau_prevision"><?= e(t('poste.file.bureau')) ?></label>
                            <select class="form-select" id="bureau_prevision" name="bureau_prevision" required>
                                <option value=""><?= e(t('poste.file.selection')) ?></option>
                                <?php foreach ($bureaux as $bureau): ?>
                                    <option value="<?= (int) $bureau['id_bureau'] ?>" <?= $prevision['bureau'] === (int) $bureau['id_bureau'] ? 'selected' : '' ?>>
                                        <?= e($bureau['ville'] . ' — ' . $bureau['nom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="date_prevision"><?= e(t('poste.prevision.date')) ?></label>
                            <select class="form-select" id="date_prevision" name="date_prevision" required>
                                <?php foreach ($prevision['dates'] as $date => $libelle): ?>
                                    <option value="<?= e($date) ?>" <?= $prevision['date'] === $date ? 'selected' : '' ?>><?= e($libelle) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="poste-actions">
                        <button type="submit" class="button button-dark"><?= e(t('poste.prevision.comparer')) ?></button>
                        <a class="button button-light" target="_self" href="<?= e(frontUrl('file-poste', ['exemple' => 1])) ?>#prevision"><?= e(t('poste.prevision.exemple')) ?></a>
                    </div>
                </form>
                <?php if ($prevision['erreur'] !== ''): ?>
                    <p class="poste-message erreur" role="alert"><?= e($prevision['erreur']) ?></p>
                <?php elseif ($prevision['titre'] !== ''): ?>
                    <h3><bdi><?= e($prevision['titre']) ?></bdi></h3>
                    <?php if (!$prevision['horaires']): ?>
                        <p class="poste-message" role="status"><?= e(t('poste.prevision.insuffisant')) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($prevision['horaires']): ?>
                <div class="poste-previsions">
                    <?php foreach ($prevision['horaires'] as $heure => $estimation): ?>
                        <?php $conseille = $estimation !== null && $estimation['minutes'] === $prevision['minimum']; ?>
                        <div class="<?= $conseille ? 'conseille' : '' ?>">
                            <bdi dir="ltr"><?= e($heure) ?></bdi>
                            <?php if ($estimation === null): ?>
                                <p><?= e(t('poste.prevision.inconnu')) ?></p>
                            <?php else: ?>
                                <strong><?= (int) $estimation['minutes'] ?> <?= e(t('poste.file.min')) ?></strong>
                                <small><?= e(sprintf(t('poste.prevision.jours'), $estimation['jours'])) ?></small>
                                <?php if ($conseille): ?>
                                    <span><?= e(t('poste.prevision.conseille')) ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <details>
                <summary><?= e(t('poste.prevision.comment')) ?></summary>
                <p><?= e(t('poste.prevision.methode')) ?></p>
            </details>
            <?php if ($prevision['exemple']): ?>
                <a class="button button-light" target="_self" href="<?= e(frontUrl('file-poste')) ?>#prevision"><?= e(t('poste.prevision.retour')) ?></a>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
