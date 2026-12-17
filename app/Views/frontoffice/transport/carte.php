<?php
require_once __DIR__ . '/../includes/icons.php';
$intro = tr('Les stations des lignes actives sur la carte. Utilisez votre position ou cliquez sur la carte pour trouver les stations les plus proches.',
    'محطّات الخطوط النشطة على الخريطة. استعمل موقعك أو انقر على الخريطة لإيجاد أقرب المحطّات.');
require __DIR__ . '/../poste/page-heading.php';

$distance = static fn(float $km): string => StationController::distanceTexte($km);
$donneesCarte = [
    'lignes' => $lignesCarte,
    'position' => $position,
    'proches' => array_map(static fn($s) => ['nom' => $s['nom'], 'lat' => (float) $s['latitude'], 'lng' => (float) $s['longitude']], $proches),
    'bureaux' => $bureaux,
    'bureauProche' => $bureauProche === null ? null : (int) $bureauProche['id_bureau'],
    'textes' => [
        'vous' => tr('Votre position', 'موقعك'),
        'ligne' => tr('Ligne', 'الخطّ'),
        'arret' => tr('arrêt', 'محطّة'),
        'tarif' => tr('Tarif', 'التعريفة'),
        'bureau' => tr('Bureau de poste', 'مكتب بريد'),
    ],
];
?>
<style>@view-transition { navigation: none; }</style>
<div class="transport-page carte-page">
    <form class="transport-filter surface" method="get" action="index.php" novalidate>
        <input type="hidden" name="page" value="carte-transport">
        <?php if ($position !== null): ?>
            <input type="hidden" name="lat" value="<?= e($position['lat']) ?>">
            <input type="hidden" name="lng" value="<?= e($position['lng']) ?>">
        <?php endif; ?>
        <div class="field">
            <label for="ligne"><?= e(tr('Ligne', 'الخطّ')) ?></label>
            <select id="ligne" name="ligne">
                <option value="0"><?= e(tr('Toutes les lignes', 'كلّ الخطوط')) ?></option>
                <?php foreach ($lignes as $ligne): ?>
                    <option value="<?= (int) $ligne['id_ligne'] ?>" <?= $filtre === (int) $ligne['id_ligne'] ? 'selected' : '' ?>><?= e($ligne['numero'] . ' · ' . $ligne['nom']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="transport-filter-actions">
            <button class="button button-dark button-small" type="submit"><?= e(tr('Afficher', 'عرض')) ?></button>
            <?php if ($filtre > 0 || $position !== null): ?>
                <a class="button button-outline button-small" href="index.php?page=carte-transport"><?= e(tr('Réinitialiser', 'إعادة التعيين')) ?></a>
            <?php endif; ?>
        </div>
    </form>

    <div class="carte-layout">
        <div class="carte-colonne">
            <div class="carte-transport surface" id="carte-transport" dir="ltr" data-carte-transport role="application"
                 aria-label="<?= e(tr('Carte des lignes de transport', 'خريطة خطوط النقل')) ?>"></div>
            <ul class="carte-legende" aria-label="<?= e(tr('Légende', 'مفتاح الخريطة')) ?>">
                <li><span class="legende-station" aria-hidden="true"></span> <?= e(tr('Station (couleur de sa ligne)', 'محطّة (بلون خطّها)')) ?></li>
                <li><span class="legende-bureau" aria-hidden="true"></span> <?= e(tr('Bureau de poste', 'مكتب بريد')) ?></li>
            </ul>
        </div>

        <aside class="carte-panneau surface" aria-labelledby="titre-proches">
            <h2 class="workspace-subtitle" id="titre-proches"><?= e(tr('Stations les plus proches', 'أقرب المحطّات')) ?></h2>

            <form id="form-position" method="get" action="index.php"
                  data-msg-attente="<?= e(tr('Recherche de votre position…', 'جارٍ تحديد موقعك…')) ?>"
                  data-msg-refus="<?= e(tr('Position refusée : cliquez sur la carte pour choisir un point.', 'تمّ رفض تحديد الموقع: انقر على الخريطة لاختيار نقطة.')) ?>"
                  data-msg-indispo="<?= e(tr('Position indisponible : cliquez sur la carte pour choisir un point.', 'الموقع غير متاح: انقر على الخريطة لاختيار نقطة.')) ?>">
                <input type="hidden" name="page" value="carte-transport">
                <input type="hidden" name="ligne" value="<?= (int) $filtre ?>">
                <input type="hidden" name="lat" id="position-lat" value="<?= $position !== null ? e($position['lat']) : '' ?>">
                <input type="hidden" name="lng" id="position-lng" value="<?= $position !== null ? e($position['lng']) : '' ?>">
                <button type="button" class="button button-dark button-small" data-ma-position><?= et_icon('map-pin') ?> <?= e(tr('Utiliser ma position', 'استعمال موقعي')) ?></button>
            </form>
            <p class="small-note"><?= e(tr('Ou cliquez sur la carte pour choisir un point.', 'أو انقر على الخريطة لاختيار نقطة.')) ?></p>
            <p class="small-note carte-message" id="message-position" role="status" aria-live="polite"></p>

            <?php if ($erreurPosition !== ''): ?>
                <p class="alert alert-warning" role="alert"><?= e($erreurPosition) ?></p>
            <?php elseif ($position !== null && $proches === []): ?>
                <p class="alert alert-warning" role="status"><?= e(tr('Aucune station placée sur la carte pour cette ligne.', 'لا توجد محطّة محدّدة على الخريطة لهذا الخطّ.')) ?></p>
            <?php elseif ($proches !== []): ?>
                <ol class="proches-liste">
                    <?php foreach ($proches as $rang => $station): ?>
                        <li class="<?= $rang === 0 ? 'proche-premier' : '' ?>">
                            <div class="proche-tete">
                                <span class="ligne-numero ligne-numero-petit" dir="ltr"><?= e($station['numero']) ?></span>
                                <strong><bdi><?= e($station['nom']) ?></bdi></strong>
                                <span class="proche-distance"><bdi><?= e($distance((float) $station['distance'])) ?></bdi></span>
                            </div>
                            <small><bdi><?= e($station['ligne_nom']) ?></bdi> · <?= e(tr('arrêt', 'محطّة')) ?> <?= e($station['ordre']) ?></small>
                            <?php if ($station['prochain'] !== null): ?>
                                <span class="badge badge-success"><?= e(tr('Prochain départ', 'الانطلاق القادم')) ?> <bdi><?= e(HoraireController::heure($station['prochain']['heure_depart'])) ?></bdi></span>
                            <?php else: ?>
                                <span class="badge badge-neutral"><?= e(tr('Plus de départ aujourd’hui', 'لا رحلات أخرى اليوم')) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <p class="small-note"><?= e(tr('Choisissez une position pour voir les 3 stations les plus proches, la distance et le prochain départ.', 'اختر موقعًا لرؤية أقرب 3 محطّات والمسافة والانطلاق القادم.')) ?></p>
            <?php endif; ?>

            <?php if ($bureauProche !== null): ?>
                <div class="bureau-proche">
                    <h3><?= e(tr('Bureau de poste le plus proche', 'أقرب مكتب بريد')) ?></h3>
                    <p><strong><bdi><?= e($bureauProche['nom']) ?></bdi></strong> <span class="proche-distance"><bdi><?= e($distance((float) $bureauProche['distance'])) ?></bdi></span></p>
                    <small><bdi><?= e($bureauProche['adresse'] . ' · ' . $bureauProche['ville']) ?></bdi></small>
                </div>
            <?php endif; ?>

            <?php if ($sansPosition > 0): ?>
                <p class="small-note"><?= e($sansPosition) ?> <?= e(tr('station(s) pas encore placée(s) sur la carte.', 'محطّة غير محدّدة بعد على الخريطة.')) ?></p>
            <?php endif; ?>
        </aside>
    </div>

    <script type="application/json" id="carte-transport-donnees"><?= json_encode($donneesCarte, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
</div>
