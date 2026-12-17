<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <link rel="stylesheet" href="assets/frontoffice/css/pages/finances.css?v=<?php echo filemtime(__DIR__ . '/../../../../assets/frontoffice/css/pages/finances.css'); ?>">
</head>
<body class="page-profile">
    <?php require_once __DIR__ . '/../includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main id="main">
        <div class="workspace container">
            <?php require_once __DIR__ . '/menu.php'; ?>

            <div class="workspace-content">
                <h1>Mes reçus</h1>
                <p class="page-lead">Les impôts dont le paiement a été validé par l'administration.</p>

                <?php if (count($recus) == 0): ?>
                    <div class="content-panel">
                        <p>Aucun impôt payé pour le moment.</p>
                    </div>
                <?php else: ?>
                    <ul class="receipt-list">
                        <?php foreach ($recus as $r): ?>
                            <li class="receipt">
                                <div class="receipt-top">
                                    <span class="receipt-no">REC-<?php echo $r['id']; ?></span>
                                    <span class="badge badge-success">Payé</span>
                                </div>
                                <h2><?php echo e($r['reference']); ?></h2>
                                <p class="receipt-address"><?php echo e($r['adresse']); ?></p>
                                <div class="receipt-bottom">
                                    <span>Année <?php echo $r['annee']; ?></span>
                                    <span class="receipt-amount"><?php echo $r['montant']; ?><small>DT</small></span>
                                </div>
                                <?php if ($r['penalite'] > 0): ?>
                                    <span class="fin-penalite">dont pénalité de retard : <?php echo $r['penalite']; ?> DT</span>
                                <?php endif; ?>
                                <a href="index.php?page=recu-impot&id=<?php echo $r['id']; ?>" class="button button-small button-light receipt-lien">Voir le reçu</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
</body>
</html>
