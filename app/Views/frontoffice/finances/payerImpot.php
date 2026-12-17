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
                <h1>Payer mes impôts</h1>

                <?php if (isset($_SESSION['flash'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['flash']['type']; ?>">
                        <p><?php echo $_SESSION['flash']['message']; ?></p>
                    </div>
                    <?php unset($_SESSION['flash']); ?>
                <?php endif; ?>

                <p class="page-lead">Cliquez sur « Payer » puis choisissez la carte ou le bureau de poste.</p>

                <form method="get" action="index.php" class="field-row">
                    <input type="hidden" name="page" value="payer-impot">
                    <div class="field">
                        <label for="statut">Afficher</label>
                        <select id="statut" name="statut">
                            <option value="">Tous mes impôts</option>
                            <?php foreach (ImpotController::STATUTS as $cle => $libelle): ?>
                                <option value="<?php echo $cle; ?>" <?php if ($statut == $cle) echo 'selected'; ?>><?php echo e($libelle); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <button type="submit" class="button button-small button-dark">Filtrer</button>
                        <?php if ($statut !== ''): ?>
                            <a href="index.php?page=payer-impot" class="button button-small button-light">Effacer</a>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if (count($mesImpots) == 0): ?>
                    <div class="content-panel">
                        <p>Vous n'avez aucun impôt.</p>
                    </div>
                <?php else: ?>
                    <ul class="impot-list">
                        <?php foreach ($mesImpots as $i): ?>
                            <li class="impot-carte impot-carte--<?php echo $i['statut']; ?>">
                                <div class="impot-haut">
                                    <span class="impot-ref"><?php echo e($i['reference']); ?></span>
                                    <span class="impot-annee"><?php echo $i['annee']; ?></span>
                                </div>

                                <div class="impot-badges">
                                    <?php if ($i['statut'] == 'paye'): ?>
                                        <span class="badge badge-success">Payé</span>
                                    <?php elseif ($i['statut'] == 'en_attente'): ?>
                                        <span class="badge badge-warning">En attente de validation</span>
                                    <?php else: ?>
                                        <span class="badge badge-error">Non payé</span>
                                    <?php endif; ?>
                                    <?php if ($i['statut'] == 'non_paye' && $i['date_limite'] < date('Y-m-d')): ?>
                                        <span class="badge badge-error">En retard</span>
                                    <?php endif; ?>
                                </div>

                                <p class="impot-montant"><?php echo $i['montant']; ?><small>DT</small></p>
                                <?php if ($i['penalite'] > 0): ?>
                                    <span class="fin-penalite">dont pénalité de retard : <?php echo $i['penalite']; ?> DT</span>
                                <?php endif; ?>

                                <p class="impot-date">Date limite : <strong><?php echo $i['date_limite']; ?></strong></p>

                                <div class="impot-action">
                                    <?php if ($i['statut'] == 'non_paye'): ?>
                                        <a href="index.php?page=payer-impot&id=<?php echo $i['id']; ?>" class="button button-dark">Payer</a>
                                    <?php elseif ($i['statut'] == 'en_attente'): ?>
                                        <span class="impot-info">À régler au bureau de poste</span>
                                    <?php else: ?>
                                        <a href="index.php?page=recu-impot&id=<?php echo $i['id']; ?>" class="button button-light">Voir le reçu</a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
    <script src="assets/frontoffice/js/validation.js"></script>
</body>
</html>
