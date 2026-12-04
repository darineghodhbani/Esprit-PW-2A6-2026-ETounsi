<!DOCTYPE html>
<html lang="fr">
<head>
    <?php require_once __DIR__ . '/../includes/head.php'; ?>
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

                <div class="alert alert-info">
                    <p>Cliquez sur « Payer », puis choisissez : payer par carte (l'impôt est payé tout de suite)
                       ou payer à la poste (l'impôt passe à « Payé » après validation par l'administration).</p>
                </div>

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

                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th>Propriété</th>
                                <th>Année</th>
                                <th>Montant (DT)</th>
                                <th>Date limite</th>
                                <th>Statut</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($mesImpots) == 0): ?>
                                <tr><td colspan="6">Vous n'avez aucun impôt.</td></tr>
                            <?php endif; ?>

                            <?php foreach ($mesImpots as $i): ?>
                                <tr>
                                    <td><?php echo e($i['reference']); ?></td>
                                    <td><?php echo $i['annee']; ?></td>
                                    <td><?php echo $i['montant']; ?></td>
                                    <td><?php echo $i['date_limite']; ?></td>
                                    <td>
                                        <?php if ($i['statut'] == 'paye'): ?>
                                            <span class="badge badge-success">Payé</span>
                                        <?php elseif ($i['statut'] == 'en_attente'): ?>
                                            <span class="badge badge-warning">En attente de validation</span>
                                        <?php else: ?>
                                            <span class="badge badge-error">Non payé</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($i['statut'] == 'non_paye'): ?>
                                            <a href="index.php?page=payer-impot&id=<?php echo $i['id']; ?>" class="button button-small button-dark">Payer</a>
                                        <?php elseif ($i['statut'] == 'en_attente'): ?>
                                            À régler à la poste
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
    <script src="assets/frontoffice/js/validation.js"></script>
</body>
</html>
