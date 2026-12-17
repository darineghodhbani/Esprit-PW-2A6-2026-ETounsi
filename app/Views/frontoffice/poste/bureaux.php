<?php
require_once __DIR__ . '/../includes/icons.php';
$intro = t('poste.bureaux_introduction');
require __DIR__ . '/page-heading.php';
?>
<div class="poste-section">
    <form method="get" action="./" class="filter-bar mb-4" novalidate>
        <input type="hidden" name="page" value="bureaux">
        <input type="hidden" name="lang" value="<?= e($language) ?>">
        <div>
            <label for="ville" class="form-label"><?= e(t('poste.ville')) ?></label>
            <select class="form-select" id="ville" name="ville">
                <option value=""><?= e(t('poste.toutes_les_villes')) ?></option>
                <?php foreach ($annuaire['villes'] as $ville): ?>
                    <option value="<?= e($ville) ?>" <?php if ($ville === $annuaire['ville']) echo 'selected'; ?>>
                        <?= e($ville) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-dark" type="submit"><?= e(t('poste.filtrer')) ?></button>
        <?php if ($annuaire['ville'] !== ''): ?>
            <a class="button button-light" href="<?= e(frontUrl('bureaux')) ?>"><?= e(t('poste.toutes_les_villes')) ?></a>
        <?php endif; ?>
    </form>
    <?php if (empty($annuaire['bureaux'])): ?>
        <p class="content-panel"><?= e(t('poste.aucun_bureau')) ?></p>
    <?php endif; ?>
    <div class="grille-bureaux">
        <?php foreach ($annuaire['bureaux'] as $bureau): ?>
            <article class="service-item office-card">
                <?= et_icon('map-pin') ?>
                <h3><bdi><?= e($bureau['nom']) ?></bdi></h3>
                <p><bdi><?= e($bureau['adresse']) ?></bdi></p>
                <strong><bdi><?= e($bureau['ville']) ?></bdi></strong>
                <?php if ($utilisateur && $utilisateur['role'] === 'citoyen'): ?>
                    <div class="poste-liens-bureau">
                        <a href="<?= e(frontUrl('file-poste', ['id_bureau' => (int) $bureau['id_bureau']])) ?>"><?= e(t('poste.bureau.ticket')) ?></a>
                        <a href="<?= e(frontUrl('rendez-vous-poste', ['id_bureau' => (int) $bureau['id_bureau']])) ?>"><?= e(t('poste.bureau.rdv')) ?></a>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</div>
