<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
    <style>
        .recu-officiel { max-width: 640px; }
        .recu-officiel table { width: 100%; }
        .recu-officiel td { padding: 6px 0; }
        @media print {
            .site-header, .site-footer, .workspace-band, .workspace-sidebar, #spinner, .no-print { display: none !important; }
        }
    </style>
</head>
<body class="page-profile">
    <?php require_once __DIR__ . '/../includes/spinner.php'; ?>
    <?php require_once __DIR__ . '/../includes/navbar.php'; ?>

    <main id="main">
        <div class="workspace container">
            <?php require_once __DIR__ . '/menu.php'; ?>

            <div class="workspace-content">
                <div class="profile-card surface recu-officiel">
                    <p><strong>E-Tounsi — Recette des Finances</strong></p>
                    <h1>Reçu de paiement</h1>

                    <table>
                        <tr>
                            <td>N° du reçu</td>
                            <td><strong>REC-<?php echo $recu['id']; ?></strong></td>
                        </tr>
                        <tr>
                            <td>Citoyen</td>
                            <td><?php echo e($recu['prenom'] . ' ' . $recu['nom']); ?></td>
                        </tr>
                        <tr>
                            <td>Propriété</td>
                            <td><?php echo e($recu['reference']); ?> (<?php echo e(ProprieteController::TYPES[$recu['type']]); ?>)</td>
                        </tr>
                        <tr>
                            <td>Adresse</td>
                            <td><?php echo e($recu['adresse']); ?></td>
                        </tr>
                        <tr>
                            <td>Année</td>
                            <td><?php echo $recu['annee']; ?></td>
                        </tr>
                        <tr>
                            <td>Date limite</td>
                            <td><?php echo $recu['date_limite']; ?></td>
                        </tr>
                        <tr>
                            <td>Montant payé</td>
                            <td><strong><?php echo $recu['montant']; ?> DT</strong></td>
                        </tr>
                        <tr>
                            <td>Statut</td>
                            <td><span class="badge badge-success">Payé</span></td>
                        </tr>
                    </table>

                    <div class="no-print" style="display: flex; gap: 6px; margin-top: 16px;">
                        <button type="button" class="button button-brand" id="btn-imprimer">Imprimer / Enregistrer en PDF</button>
                        <a href="index.php?page=mes-recus" class="button button-light">Retour</a>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
    <script src="assets/frontoffice/js/recu.js"></script>
</body>
</html>
