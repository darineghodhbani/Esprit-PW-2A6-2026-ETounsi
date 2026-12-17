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
                <article class="recu">
                    <header class="recu-haut">
                        <div class="recu-logo">
                            <span class="recu-logo-icone"><?php echo et_icon('receipt'); ?></span>
                            <div>
                                <strong>E-Tounsi</strong>
                                <span>Recette des Finances</span>
                            </div>
                        </div>
                        <div class="recu-numero">
                            <span>Reçu n°</span>
                            <strong>REC-<?php echo $recu['id']; ?></strong>
                        </div>
                    </header>

                    <div class="recu-titre">
                        <h1>Reçu de paiement</h1>
                        <span class="recu-tampon">Payé</span>
                    </div>

                    <div class="recu-montant">
                        <span>Montant payé</span>
                        <strong><?php echo $recu['montant']; ?> <small>DT</small></strong>
                        <?php if ($recu['penalite'] > 0): ?>
                            <span class="fin-penalite">dont pénalité de retard : <?php echo $recu['penalite']; ?> DT</span>
                        <?php endif; ?>
                    </div>

                    <dl class="recu-details">
                        <div>
                            <dt>Citoyen</dt>
                            <dd><?php echo e($recu['prenom'] . ' ' . $recu['nom']); ?></dd>
                        </div>
                        <div>
                            <dt>Propriété</dt>
                            <dd><?php echo e($recu['reference']); ?></dd>
                        </div>
                        <div>
                            <dt>Type de bien</dt>
                            <dd><?php echo e(ProprieteController::TYPES[$recu['type']]); ?></dd>
                        </div>
                        <div>
                            <dt>Adresse</dt>
                            <dd><?php echo e($recu['adresse']); ?></dd>
                        </div>
                        <div>
                            <dt>Année de l'impôt</dt>
                            <dd><?php echo $recu['annee']; ?></dd>
                        </div>
                        <div>
                            <dt>Date limite</dt>
                            <dd><?php echo $recu['date_limite']; ?></dd>
                        </div>
                    </dl>

                    <p class="recu-pied">Ce reçu confirme le paiement de l'impôt auprès de la Recette des Finances.</p>
                </article>

                <div class="recu-boutons no-print">
                    <button type="button" class="button button-brand" id="btn-imprimer">Imprimer / Enregistrer en PDF</button>
                    <a href="index.php?page=mes-recus" class="button button-light">Retour à mes reçus</a>
                </div>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
    <script src="assets/frontoffice/js/recu.js"></script>
</body>
</html>
