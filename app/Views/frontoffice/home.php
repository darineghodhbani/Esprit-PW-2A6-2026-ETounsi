<?php

$sceneModules = array_map(static fn(array $m): array => [
    'id'            => $m['id'],
    'label'         => m($m, 'label'),
    'welcome'       => m($m, 'welcome'),
    'cta'           => m($m, 'cta'),
    'publicPath'    => 'index.php?page=module&id=' . $m['id'],
    'interior'      => $m['interiorHd'],
    'facade'        => $m['facade'],
    'door'          => $m['door'],
    'streetDoor'    => $m['streetDoor'],
    'stop'          => $m['stop'],
    'hotspot'       => $m['hotspot'],
    'threshold'     => $m['threshold'],
    'approachScale' => $m['approachScale'],
], array_values($modules));

$sceneI18n = [
    'loading'  => t('scene.loading'),
    'entering' => t('scene.entering'),
    'error'    => t('scene.error'),
    'goto'     => t('street.goto'),
];

$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
           | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

$total = count($modules);
$autre = et_lang() === 'fr' ? 'ar' : 'fr';
$streetLayer = static function (string $name, string $class, bool $eager = false): string {
    $base = 'assets/frontoffice/img/street/v2/street-' . $name;
    $set = static fn(string $ext): string => "$base-2560.$ext 2560w, $base.$ext 5120w";
    return '<picture class="street-layer ' . $class . '">'
        . '<source type="image/avif" srcset="' . $set('avif') . '" sizes="(max-width: 700px) 320vw, 290vw">'
        . '<source type="image/webp" srcset="' . $set('webp') . '" sizes="(max-width: 700px) 320vw, 290vw">'
        . '<img src="' . $base . '-2560.webp" width="5120" height="2859" alt="" decoding="async"'
        . ($eager ? ' fetchpriority="high"' : '') . '>'
        . '</picture>';
};
?>
<!DOCTYPE html>
<html lang="<?= et_lang() ?>" dir="<?= et_dir() ?>">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="page-home">
    <?php require_once __DIR__ . '/includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main id="main">

        <section class="portal" data-portal data-locale="<?= et_lang() ?>" data-scene-state="street"
                 aria-label="<?= e(t('hero.explore')) ?>">

            <div class="street" data-street>
                <div class="street-camera" data-camera>
                    <div class="street-sky" aria-hidden="true"></div>
                    <div class="street-plane" data-street-plane role="img" aria-label="<?= e(t('scene.alt')) ?>">
                        <?= $streetLayer('back', 'street-layer--back', true) ?>
                        <?= $streetLayer('mid', 'street-layer--mid') ?>
                        <div class="street-lights" aria-hidden="true">
                            <?php foreach ($modules as $item): ?>
                                <span class="door-glow" data-glow="<?= e($item['id']) ?>"
                                      style="--u:<?= $item['hotspot']['u'] ?>;--v:<?= $item['hotspot']['v'] ?>"></span>
                            <?php endforeach; ?>
                        </div>
                        <?= $streetLayer('front', 'street-layer--front') ?>
                    </div>
                    <?php foreach ($modules as $item): ?>
                        <a class="hotspot" data-hotspot="<?= e($item['id']) ?>"
                           href="index.php?page=module&id=<?= e($item['id']) ?>"
                           style="--u:<?= $item['hotspot']['u'] ?>;--v:<?= $item['hotspot']['v'] ?>"
                           aria-label="<?= e(m($item, 'label')) ?>" tabindex="-1">
                            <span class="hotspot-ring" aria-hidden="true"></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="street-shade" aria-hidden="true"></div>

                <header class="street-hero" data-scene-intro>
                    <h1><?= e(t('hero.first')) ?> <span><?= e(t('hero.second')) ?></span></h1>
                    <p><?= e(t('street.lead')) ?></p>
                    <a class="street-skip" href="#administrations" data-scroll-services><?= e(t('street.skip')) ?><?= et_icon('chevron-down') ?></a>
                </header>

                <ol class="street-stops" data-stops>
                    <?php $i = 0; foreach ($modules as $item): $i++; ?>
                        <li class="stop-card" data-stop="<?= e($item['id']) ?>" style="--accent:<?= e($item['accent']) ?>">
                            <p class="stop-index" dir="ltr"><span><?= sprintf('%02d', $i) ?></span> / <?= sprintf('%02d', $total) ?></p>
                            <h2><?= e(m($item, 'label')) ?></h2>
                            <p class="stop-other" lang="<?= $autre ?>" dir="<?= $autre === 'ar' ? 'rtl' : 'ltr' ?>"><?= e($item['label'][$autre]) ?></p>
                            <p class="stop-desc"><?= e(m($item, 'description')) ?></p>
                            <a class="glass-pill glass-pill--solid stop-enter" data-glass data-enter="<?= e($item['id']) ?>"
                               href="index.php?page=module&id=<?= e($item['id']) ?>">
                                <span><?= e(t('street.enter')) ?></span><?= et_icon('arrow-right') ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>

                <nav class="street-rail glass-panel" data-rail data-glass aria-label="<?= e(t('street.rail')) ?>">
                    <?php foreach ($modules as $item): ?>
                        <a href="index.php?page=module&id=<?= e($item['id']) ?>" data-rail-stop="<?= e($item['id']) ?>"
                           style="--accent:<?= e($item['accent']) ?>">
                            <span class="rail-dot" aria-hidden="true"></span>
                            <span class="rail-label"><?= e(m($item, 'label')) ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>

            <div class="door-scene" data-camera-viewport hidden>
                <div class="entry-veil" data-entry-veil aria-hidden="true"></div>
                <picture class="door-interior">
                    <source type="image/avif" data-interior-avif>
                    <img data-interior width="2560" height="1440" alt="">
                </picture>
            </div>

            <p class="scene-status" data-scene-status role="status" aria-live="polite"></p>

            <script type="application/json" data-administrations><?= json_encode($sceneModules, $jsonFlags) ?></script>
            <script type="application/json" data-scene-i18n><?= json_encode($sceneI18n, $jsonFlags) ?></script>
        </section>

        <div class="street-end" aria-hidden="true"></div>

        <?php $autreLangue = et_lang() === 'fr' ? 'ar' : 'fr'; ?>
        <section class="home-section container" id="administrations" aria-labelledby="administrations-title">
            <header class="home-section-head">
                <h2 id="administrations-title" tabindex="-1"><?= e(t('catalog.title')) ?></h2>
                <p class="page-lead"><?= e(t('catalog.description')) ?></p>
            </header>
            <ol class="street-index">
                <?php foreach (array_values($modules) as $rang => $item): ?>
                    <li>
                        <a class="street-index-card" href="index.php?page=module&amp;id=<?= e($item['id']) ?>"
                           style="--module-accent: <?= e($item['accent']) ?>">
                            <?php if (!empty($item['facade'])): ?>
                                <picture class="street-index-facade">
                                    <source type="image/avif" srcset="<?= e($item['facade']) ?>-1280.avif">
                                    <img src="<?= e($item['facade']) ?>-1280.webp" width="1280" height="720" alt="" loading="lazy" decoding="async">
                                </picture>
                            <?php endif; ?>
                            <div class="street-index-body">
                                <div class="street-index-top">
                                    <span class="street-index-no">0<?= $rang + 1 ?> / 0<?= count($modules) ?></span>
                                    <?php if ($item['ready']): ?>
                                        <span class="badge badge-success"><?= e(t('module.status.ready')) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-neutral"><?= e(t('module.status')) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="street-index-name">
                                    <h3><?= e(m($item, 'label')) ?></h3>
                                    <span class="street-index-other" lang="<?= $autreLangue ?>" dir="<?= $autreLangue === 'ar' ? 'rtl' : 'ltr' ?>"><?= e($item['label'][$autreLangue]) ?></span>
                                </div>
                                <p class="street-index-desc"><?= e(m($item, 'description')) ?></p>
                                <div class="street-index-go"><?= e(t('card.discover')) . et_icon('arrow-right') ?></div>
                            </div>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>

        <section class="home-section home-help container" id="aide" aria-labelledby="aide-title">
            <header class="home-section-head">
                <h2 id="aide-title" tabindex="-1"><?= e(t('info.help.title')) ?></h2>
                <p class="page-lead"><?= e(t('info.help.text')) ?></p>
            </header>
            <div class="faq-list">
                <details>
                    <summary><?= e(t('faq.one.q')) ?><?= et_icon('chevron-down') ?></summary>
                    <p><?= e(t('faq.one.a')) ?></p>
                </details>
                <details>
                    <summary><?= e(t('faq.two.q')) ?><?= et_icon('chevron-down') ?></summary>
                    <p><?= e(t('faq.two.a')) ?></p>
                </details>
                <details>
                    <summary><?= e(t('faq.three.q')) ?><?= et_icon('chevron-down') ?></summary>
                    <p><?= e(t('faq.three.a')) ?></p>
                </details>
            </div>
        </section>

        <section class="trust-section container">
            <div class="trust-intro">
                <img class="brand-logo" src="assets/frontoffice/img/brand/e-tounsi-mark.svg" width="34" height="43" alt="">
                <h2><?= e(t('trust.title')) ?></h2>
            </div>
            <div class="trust-grid">
                <div>
                    <?= et_icon('user') ?>
                    <h3><?= e(t('trust.one')) ?></h3>
                    <p><?= e(t('trust.one.text')) ?></p>
                </div>
                <div>
                    <?= et_icon('sparkles') ?>
                    <h3><?= e(t('trust.two')) ?></h3>
                    <p><?= e(t('trust.two.text')) ?></p>
                </div>
                <div>
                    <?= et_icon('shield-check') ?>
                    <h3><?= e(t('trust.three')) ?></h3>
                    <p><?= e(t('trust.three.text')) ?></p>
                </div>
            </div>
        </section>
    </main>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>
    <?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
