<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#FAF7F2">
<meta name="description" content="E-Tounsi — Toute votre journée. Un seul parcours.">
<link rel="icon" type="image/svg+xml" href="assets/frontoffice/img/brand/e-tounsi-mark.svg">
<title><?= htmlspecialchars($title ?? 'E-Tounsi') ?></title>
<?php if (($currentPage ?? '') === 'home'): ?>
<link rel="preload" as="image" type="image/avif"
      imagesrcset="assets/frontoffice/img/street/v2/street-back-2560.avif 2560w, assets/frontoffice/img/street/v2/street-back.avif 5120w"
      imagesizes="(max-width: 700px) 320vw, 290vw" fetchpriority="high">
<?php endif; ?>
<?php $etVersion = static fn(string $f): int => (int) @filemtime(__DIR__ . '/../../../../assets/frontoffice/' . $f); ?>
<script src="assets/frontoffice/js/reveal.js?v=<?= $etVersion('js/reveal.js') ?>"></script>
<link rel="stylesheet" href="assets/frontoffice/lib/lenis/lenis.css">
<link rel="stylesheet" href="assets/frontoffice/css/tokens.css">
<link rel="stylesheet" href="assets/frontoffice/css/base.css">
<link rel="stylesheet" href="assets/frontoffice/css/components.css">
<link rel="stylesheet" href="assets/frontoffice/css/layouts.css">
<link rel="stylesheet" href="assets/frontoffice/css/etounsi.css">
<link rel="stylesheet" href="assets/frontoffice/css/glass.css?v=<?= $etVersion('css/glass.css') ?>">
<link rel="stylesheet" href="assets/frontoffice/css/transitions.css?v=<?= $etVersion('css/transitions.css') ?>">
<link rel="stylesheet" href="assets/frontoffice/css/pages/home.css">
<link rel="stylesheet" href="assets/frontoffice/css/pages/auth.css">
<link rel="stylesheet" href="assets/frontoffice/css/pages/module.css">
<link rel="stylesheet" href="assets/frontoffice/css/pages/workspace.css">
<link rel="stylesheet" href="assets/frontoffice/css/pages/info.css">

<link rel="stylesheet" href="assets/frontoffice/css/pages/poste.css">
<link rel="stylesheet" href="assets/frontoffice/css/pages/transport.css?v=<?= $etVersion('css/pages/transport.css') ?>">
<?php if (in_array($currentPage ?? '', ['carte-transport', 'abonnement-transport-nouveau'], true)): ?>
<link rel="stylesheet" href="assets/frontoffice/lib/leaflet/leaflet.css">
<?php endif; ?>
<link rel="stylesheet" href="assets/frontoffice/css/liquid.css?v=<?= $etVersion('css/liquid.css') ?>">
<link rel="stylesheet" href="assets/frontoffice/css/cnam-poste.css?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/frontoffice/css/cnam-poste.css') ?>">
<link rel="stylesheet" href="assets/frontoffice/css/aslema.css?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/frontoffice/css/aslema.css') ?>">
