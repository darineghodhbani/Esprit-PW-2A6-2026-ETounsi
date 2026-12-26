<div class="page-header"><div><h1 class="page-title">Paiements à la Poste</h1>
    <p class="page-subtitle">Règlement des impôts dans le bureau choisi par le citoyen.</p></div></div>
<p class="alert alert-info">Confirmez uniquement après vérification du règlement au guichet. Cette page enregistre la confirmation ; elle ne débite aucun compte.</p>
<?php if ($erreur !== ''): ?><p class="alert alert-danger" role="alert"><?= e($erreur) ?></p><?php endif; ?>
<section class="table-card-custom" aria-label="Paiements postaux">
    <div class="table-responsive" tabindex="0" role="region" aria-label="Liste des paiements">
        <table class="table-custom"><caption class="visually-hidden">Demandes de règlement aux bureaux de poste</caption>
            <thead><tr><th scope="col">Référence</th><th scope="col">Citoyen</th><th scope="col">Impôt</th>
                <th scope="col">Bureau</th><th scope="col">Montant</th><th scope="col">État</th><th scope="col">Confirmation</th></tr></thead>
            <tbody><?php if ($liste === []): ?><tr><td colspan="7">Aucun paiement postal enregistré.</td></tr><?php endif; ?>
            <?php foreach ($liste as $paiement): ?><tr>
                <th scope="row"><?= e($paiement['reference']) ?></th>
                <td><?= e(trim($paiement['prenom'] . ' ' . $paiement['nom'])) ?></td>
                <td><?= e($paiement['propriete']) ?> · <?= (int) $paiement['annee'] ?></td>
                <td><?= e($paiement['bureau'] . ' — ' . $paiement['ville']) ?></td>
                <td><?= e(posteMontant((int) $paiement['montant_millimes'])) ?></td>
                <td><?= $paiement['statut'] === 'paye' ? 'Règlement confirmé' : 'En attente' ?></td>
                <td><?php if ($paiement['statut'] === 'en_attente'): ?>
                    <form method="post" action="index.php?page=admin-paiements-postaux" class="poste-payment-confirm">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <input type="hidden" name="id" value="<?= (int) $paiement['id_paiement'] ?>">
                        <label class="form-label-custom" for="recu-<?= (int) $paiement['id_paiement'] ?>">Référence du reçu au guichet</label>
                        <input class="form-control-custom" id="recu-<?= (int) $paiement['id_paiement'] ?>" name="reference_recu" required data-message="La référence du reçu contient 3 à 64 caractères : lettres, chiffres, / _ . ou -." minlength="3" maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9/_.\-]{2,63}">
                        <label><input type="checkbox" name="reglement_verifie" value="1" required> Règlement vérifié au guichet</label>
                        <button class="btn-custom btn-custom-primary" type="submit">Confirmer le règlement</button>
                    </form>
                <?php else: ?>
                    <strong><?= e($paiement['reference_recu']) ?></strong><br><?= e($paiement['date_paiement']) ?>
                <?php endif; ?></td>
            </tr><?php endforeach; ?></tbody>
        </table>
    </div>
</section>
