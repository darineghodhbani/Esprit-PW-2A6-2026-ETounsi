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
                <h1>Payer un impôt</h1>

                <!-- Résumé de l'impôt à payer -->
                <div class="fin-resume">
                    <div><span>Propriété</span><strong><?php echo e($impot['reference']); ?></strong></div>
                    <div><span>Année</span><strong><?php echo $impot['annee']; ?></strong></div>
                    <div><span>Date limite</span><strong><?php echo $impot['date_limite']; ?></strong></div>
                    <div class="fin-resume-total">
                        <span>Montant à payer</span>
                        <strong><?php echo $impot['montant']; ?> DT</strong>
                        <?php if ($impot['penalite'] > 0): ?>
                            <span class="fin-penalite">dont pénalité de retard : <?php echo $impot['penalite']; ?> DT</span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($mode == ''): ?>
                    <!-- Étape 1 : choisir le mode de paiement -->
                    <h2 class="fin-etape">Comment voulez-vous payer ?</h2>
                    <div class="fin-duo">
                        <a href="index.php?page=payer-impot&id=<?php echo $impot['id']; ?>&mode=poste" class="fin-choix">
                            <span class="fin-choix-icone"><?php echo et_icon('mail'); ?></span>
                            <strong>Payer à la poste</strong>
                            <span>En espèces, dans le bureau de poste de votre choix. L'impôt passe à « Payé » après validation par l'administration.</span>
                        </a>
                        <a href="index.php?page=payer-impot&id=<?php echo $impot['id']; ?>&mode=carte" class="fin-choix">
                            <span class="fin-choix-icone"><?php echo et_icon('shield-check'); ?></span>
                            <strong>Payer par carte</strong>
                            <span>Simulation : l'impôt est payé tout de suite. Aucun débit bancaire.</span>
                        </a>
                    </div>
                    <a href="index.php?page=payer-impot" class="button button-small button-light">Retour</a>

                <?php elseif ($mode == 'poste'): ?>
                    <!-- Étape 2 : payer en espèces à la poste -->
                    <div class="profile-card surface fin-formulaire">
                        <h2>Payer à la poste (espèces)</h2>
                        <p>Vous réglez le montant au bureau de poste. L'impôt passe à « Payé » après validation par l'administration.</p>
                        <form method="post" action="index.php?page=payer-impot&id=<?php echo $impot['id']; ?>&mode=poste" novalidate data-validate-form>
                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="mode" value="poste">
                            <div class="field">
                                <label for="id_bureau">Bureau de poste</label>
                                <select id="id_bureau" name="id_bureau" data-validate="required">
                                    <option value="">— Choisir un bureau —</option>
                                    <?php foreach ($bureaux as $bureau): ?>
                                        <option value="<?= (int) $bureau['id_bureau'] ?>" <?= (string) $bureauChoisi === (string) $bureau['id_bureau'] ? 'selected' : '' ?>><?= e($bureau['nom'] . ' — ' . $bureau['ville']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($erreurs['id_bureau'])): ?><p class="field-error server-error" role="alert"><?= e($erreurs['id_bureau']) ?></p><?php endif; ?>
                            </div>
                            <button type="submit" class="button button-dark">Préparer le règlement à la Poste</button>
                        </form>
                    </div>
                    <a href="index.php?page=payer-impot&id=<?php echo $impot['id']; ?>" class="button button-small button-light">← Changer de mode de paiement</a>

                <?php else: ?>
                    <!-- Étape 2 : payer par carte -->
                    <div class="profile-card surface fin-formulaire">
                        <h2>Simulation de paiement par carte</h2>
                        <p>Exercice pédagogique : aucun débit bancaire. Utilisez uniquement des numéros fictifs.</p>
                        <form method="post" action="index.php?page=payer-impot&id=<?php echo $impot['id']; ?>&mode=carte" class="stack" novalidate data-validate-form autocomplete="off">
                            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="mode" value="carte">
                            <div class="field-row">
                                <div class="field">
                                    <label for="numero_carte">Numéro de carte</label>
                                    <input type="text" id="numero_carte" name="numero_carte" placeholder="1234567812345678"
                                           maxlength="16" autocomplete="off" data-validate="required|carte">
                                    <?php if (isset($erreurs['numero_carte'])): ?>
                                        <p class="field-error server-error"><?php echo $erreurs['numero_carte']; ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="field">
                                    <label for="code_carte">Code</label>
                                    <input type="password" id="code_carte" name="code_carte" placeholder="123"
                                           maxlength="3" autocomplete="off" data-validate="required|code">
                                    <?php if (isset($erreurs['code_carte'])): ?>
                                        <p class="field-error server-error"><?php echo $erreurs['code_carte']; ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <button type="submit" class="button button-brand">Simuler le paiement</button>
                        </form>
                    </div>
                    <a href="index.php?page=payer-impot&id=<?php echo $impot['id']; ?>" class="button button-small button-light">← Changer de mode de paiement</a>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php require_once __DIR__ . '/../includes/footer.php'; ?>
    <?php require_once __DIR__ . '/../includes/scripts.php'; ?>
    <script src="assets/frontoffice/js/validation.js"></script>
</body>
</html>
