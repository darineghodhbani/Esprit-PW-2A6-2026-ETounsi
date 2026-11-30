<!DOCTYPE html>
<html lang="<?= et_lang() ?>" dir="<?= et_dir() ?>">
<head>
    <?php require_once __DIR__ . '/includes/head.php'; ?>
</head>
<body class="page-administrations">
    <?php require_once __DIR__ . '/includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/includes/navbar.php'; ?>

    <main id="main">
        <section class="container page-section street-index-page">
            <header class="street-index-head">
                <h1><?= e(t('catalog.title')) ?></h1>
                <p class="page-lead"><?= e(t('catalog.description')) ?></p>
            </header>

            <?php $autreLangue = et_lang() === 'fr' ? 'ar' : 'fr'; ?>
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
                                    <h2><?= e(m($item, 'label')) ?></h2>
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
    </main>

    <?php require_once __DIR__ . '/includes/footer.php'; ?>
    <?php require_once __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
