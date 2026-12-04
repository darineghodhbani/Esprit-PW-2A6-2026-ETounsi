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
                <h1>Payer un impôt</h1>

                <div class="alert alert-info">
                    <p>Propriété : <strong><?php echo e($impot['reference']); ?></strong>
                       — Année : <strong><?php echo $impot['annee']; ?></strong>
                       — Montant : <strong><?php echo $impot['montant']; ?> DT</strong></p>
                </div>

                <!-- Choix 1 : payer en espèces à la poste -->
                <div class="profile-card surface">
                    <h2>Payer à la poste (espèces)</h2>
                    <p>Vous réglez le montant au bureau de poste. L'impôt passe à « Payé » après validation par l'administration.</p>
                    <form method="post" action="index.php?page=payer-impot&id=<?php echo $impot['id']; ?>">
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="mode" value="poste">
                        <div class="field">
                            <label for="id_bureau">Bureau de poste</label>
                            <select id="id_bureau" name="id_bureau" required>
                                <option value="">— Choisir un bureau —</option>
                                <?php foreach ($bureaux as $bureau): ?>
                                    <option value="<?= (int) $bureau['id_bureau'] ?>" <?= (string) $bureauChoisi === (string) $bureau['id_bureau'] ? 'selected' : '' ?>><?= e($bureau['nom'] . ' — ' . $bureau['ville']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($erreurs['id_bureau'])): ?><p class="field-error" role="alert"><?= e($erreurs['id_bureau']) ?></p><?php endif; ?>
                        </div>
                        <button type="submit" class="button button-dark">Préparer le règlement à la Poste</button>
                    </form>
                </div>

                <!-- Choix 2 : payer par carte -->
                <div class="profile-card surface">
                    <h2>Simulation de paiement par carte</h2>
                    <p>Exercice pédagogique : aucun débit bancaire. Utilisez uniquement des numéros fictifs.</p>
                    <form method="post" action="index.php?page=payer-impot&id=<?php echo $impot['id']; ?>" class="stack" novalidate data-validate-form>
                        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                        <input type="hidden" name="mode" value="carte">
                        <div class="field-row">
                            <div class="field">
                                <label for="numero_carte">Numéro de carte</label>
                                <input type="text" id="numero_carte" name="numero_carte" placeholder="1234567812345678"
                                       maxlength="16" data-validate="required|carte">
                                <?php if (isset($erreurs['numero_carte'])): ?>
                                    <p class="field-error server-error"><?php echo $erreurs['numero_carte']; ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="field">
                                <label for="code_carte">Code</label>
                                <input type="password" id="code_carte" name="code_carte" placeholder="123"
                                       maxlength="3" data-validate="required|code">
                                <?php if (isset($erreurs['code_carte'])): ?>
                                    <p class="field-error server-error"><?php echo $erreurs['code_carte']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button type="submit" class="button button-brand">Simuler le paiement</button>
                    </form>
                </div>

                <a href="index.php?page=payer-impot" class="button button-small button-light">Retour</a>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
    <script src="assets/frontoffice/js/validation.js"></script>
</body>
</html>
