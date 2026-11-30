<?php
$interiorHd = $module['interiorHd'] ?? null;
$autreLangue = et_lang() === 'fr' ? 'ar' : 'fr';
?>
<!DOCTYPE html>
<html lang="<?= et_lang() ?>" dir="<?= et_dir() ?>">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="page-module">
    <?php require_once __DIR__ . '/includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main id="main">
        <section class="module-scene" data-module="<?= e($module['id']) ?>"
                 style="--module-accent: <?= e($module['accent']) ?>">
            <?php if ($interiorHd): ?>
                <picture class="module-scene-picture">
                    <source type="image/avif" srcset="<?= e($interiorHd) ?>-1280.avif 1280w, <?= e($interiorHd) ?>.avif 2560w" sizes="100vw">
                    <source type="image/webp" srcset="<?= e($interiorHd) ?>-1280.webp 1280w, <?= e($interiorHd) ?>.webp 2560w" sizes="100vw">
                    <img class="module-scene-bg" src="<?= e($module['interior']) ?>" data-glass-backdrop
                         width="2560" height="1440" alt="" fetchpriority="high">
                </picture>
            <?php else: ?>
                <img class="module-scene-bg" src="<?= e($module['interior']) ?>" data-glass-backdrop
                     width="1672" height="941" alt="">
            <?php endif; ?>
            <div class="module-scene-blur" aria-hidden="true"></div>

            <div class="module-scene-inner container">
                <div class="module-scene-nav">
                    <a class="glass-pill" data-glass href="index.php?page=home#stop-<?= e($module['id']) ?>">
                        <?= et_icon('arrow-left') ?><span><?= e(t('scene.return')) ?></span>
                    </a>
                    <a class="breadcrumb breadcrumb-scene" href="index.php?page=home#administrations">
                        <?= et_icon('arrow-left') . e(t('nav.services')) ?>
                    </a>
                </div>

                <div class="module-welcome glass-panel" data-glass data-glass-tint="0.24">
                    <span class="module-welcome-icon"><?= et_icon($module['icon']) ?></span>
                    <h1 id="module-title" data-module-title tabindex="-1"><?= e(m($module, 'label')) ?></h1>
                    <p class="module-other" lang="<?= $autreLangue ?>" dir="<?= $autreLangue === 'ar' ? 'rtl' : 'ltr' ?>"><?= e($module['label'][$autreLangue]) ?></p>
                    <p class="page-lead"><?= e(m($module, 'description')) ?></p>
                    <div class="module-welcome-actions">
                        <?php if ($module['ready']): ?>
                            <a class="glass-pill glass-pill--solid module-welcome-cta" data-glass-nested href="index.php?page=<?= e($module['route']) ?>">
                                <?= e(t('module.access')) . et_icon('arrow-right') ?>
                            </a>
                        <?php else: ?>
                            <button class="glass-pill glass-pill--solid module-welcome-cta" type="button" disabled aria-disabled="true">
                                <?= e(t('module.access')) . et_icon('arrow-right') ?>
                            </button>
                        <?php endif; ?>
                        <p class="module-welcome-status">
                            <?php if ($module['ready']): ?>
                                <span class="badge badge-success"><?= e(t('module.status.ready')) ?></span>
                            <?php else: ?>
                                <span class="badge badge-neutral"><?= e(t('module.status')) ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <section class="module-page container page-section"
                 style="--module-accent: <?= e($module['accent']) ?>">

            <?php if (!$module['ready']): ?>
                <div class="alert alert-info">
                    <?= et_icon('info') ?>
                    <p><?= e(t('module.notice')) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($module['ready']): ?>
                <h2><?= e(t('module.services.ready')) ?></h2>
                <div class="planned-services">
                    <?php foreach ($module['services'] as $i => $serviceKey): ?>
                        <a class="service-link" href="index.php?page=<?= e($module['pages'][$i]) ?>">
                            <article>
                                <span class="step-number">0<?= $i + 1 ?></span>
                                <div>
                                    <h3><?= e(t($serviceKey)) ?></h3>
                                    <span class="badge badge-success"><?= e(t('card.available')) ?></span>
                                </div>
                                <span class="card-arrow"><?= et_icon('arrow-up-right') ?></span>
                            </article>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <h2><?= e(t('module.services')) ?></h2>
                <div class="planned-services">
                    <?php foreach ($module['services'] as $i => $serviceKey): ?>
                        <article>
                            <span class="step-number">0<?= $i + 1 ?></span>
                            <div>
                                <h3><?= e(t($serviceKey)) ?></h3>
                                <span class="badge badge-neutral"><?= e(t('card.planned')) ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="module-bottom">
                <a class="text-link" href="index.php?page=home#administrations">
                    <?= e(t('module.other')) . et_icon('arrow-up-right') ?>
                </a>
                <a class="text-link" href="index.php?page=login">
                    <?= e(t('module.agent')) . et_icon('arrow-up-right') ?>
                </a>
            </div>
        </section>
    </main>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>
    <?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
