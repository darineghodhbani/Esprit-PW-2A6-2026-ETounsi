<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($title); ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/frontoffice/img/brand/e-tounsi-mark.svg">
    <link rel="stylesheet" href="assets/backoffice/lib/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/backoffice/lib/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/backoffice/css/main.css">
<link rel="stylesheet" href="assets/backoffice/css/poste.css">
<link rel="stylesheet" href="assets/backoffice/css/transport.css?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/backoffice/css/transport.css') ?>">
<?php if (in_array($_GET['page'] ?? '', ['admin-station-add', 'admin-station-update', 'admin-bureaux-carte', 'admin-bureau-position'], true)): ?>
    <link rel="stylesheet" href="assets/frontoffice/lib/leaflet/leaflet.css">
<?php endif; ?>
    <link rel="stylesheet" href="assets/frontoffice/lib/lenis/lenis.css">
    <link rel="stylesheet" href="assets/backoffice/css/apple.css">
    <link rel="stylesheet" href="assets/backoffice/css/cnam.css?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/backoffice/css/cnam.css') ?>">
    <link rel="stylesheet" href="assets/backoffice/css/cnam-poste.css?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/backoffice/css/cnam-poste.css') ?>">
    <!-- ?v=date du fichier : le navigateur recharge le CSS dès qu'il est modifié -->
    <link rel="stylesheet" href="assets/backoffice/css/finances.css?v=<?php echo filemtime(__DIR__ . '/../../../../assets/backoffice/css/finances.css'); ?>">
    <link rel="stylesheet" href="assets/backoffice/css/entetes.css?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/backoffice/css/entetes.css') ?>">
</head>
