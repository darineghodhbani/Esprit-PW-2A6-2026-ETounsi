<?php $a = $abonnement; ?>
<div class="page-header">
  <div>
    <h1 class="page-title">Enregistrer un paiement</h1>
    <p class="page-subtitle">Vérifiez le règlement au bureau de poste, puis saisissez la référence du reçu remis au citoyen.</p>
  </div>
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="index.php?page=admin-abonnements" class="text-decoration-none text-body">Abonnements</a></li>
      <li class="breadcrumb-item active text-main" aria-current="page">Paiement</li>
    </ol>
  </nav>
</div>

<div class="card border-light shadow-sm p-4 mb-4 transport-form-card">
  <h2 class="h6 mb-3">Demande <?php echo e($a['reference_paiement']); ?> · <span class="badge-table pending">En attente de paiement</span></h2>
  <dl class="row mb-0">
    <dt class="col-sm-4">Citoyen</dt>
    <dd class="col-sm-8"><?php echo e(trim($a['citoyen_prenom'] . ' ' . $a['citoyen_nom'])); ?> (<?php echo e($a['citoyen_email']); ?>)</dd>
    <dt class="col-sm-4">Ligne</dt>
    <dd class="col-sm-8"><span class="numero-ligne"><?php echo e($a['numero']); ?></span> <?php echo e($a['ligne_nom']); ?></dd>
    <dt class="col-sm-4">Formule</dt>
    <dd class="col-sm-8"><?php echo e($a['formule']); ?> (<?php echo (int) AbonnementTransport::FORMULES[$a['formule']]['jours']; ?> jours)</dd>
    <dt class="col-sm-4">Montant à encaisser</dt>
    <dd class="col-sm-8"><strong><?php echo e(AbonnementTransportController::dinars($a['montant'])); ?></strong></dd>
    <dt class="col-sm-4">Bureau de poste choisi</dt>
    <dd class="col-sm-8"><?php echo e($a['bureau_nom']); ?> — <?php echo e($a['bureau_adresse']); ?>, <?php echo e($a['bureau_ville']); ?></dd>
    <dt class="col-sm-4">Demandé le</dt>
    <dd class="col-sm-8"><?php echo e(AbonnementTransportController::date($a['date_demande'])); ?></dd>
  </dl>
</div>

<div class="card border-light shadow-sm p-4 mb-4 transport-form-card">
  <?php if (isset($erreurs['global'])): ?>
    <div class="alert alert-danger" role="alert"><?php echo e($erreurs['global']); ?></div>
  <?php endif; ?>
  <form method="post" action="index.php?page=admin-abonnement-paiement&amp;id=<?php echo (int) $a['id_abonnement']; ?>" novalidate data-validate-form>
    <input type="hidden" name="csrf" value="<?php echo e($csrfToken); ?>">
    <input type="hidden" name="id" value="<?php echo (int) $a['id_abonnement']; ?>">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="reference_recu" class="form-label-custom">Référence du reçu</label>
        <input type="text" class="form-control-custom<?php echo invalidClass($erreurs, 'reference_recu'); ?>" id="reference_recu" name="reference_recu"
               value="<?php echo e($old['reference_recu']); ?>" maxlength="30" pattern="[A-Za-z0-9][A-Za-z0-9\/\-]{3,29}" placeholder="Ex : REC-2026-0145"
               data-validate="required|recu" required aria-describedby="aide-recu<?php echo isset($erreurs['reference_recu']) ? ' erreur-reference_recu' : ''; ?>"
               <?php if (isset($erreurs['reference_recu'])): ?>aria-invalid="true"<?php endif; ?>>
        <div class="form-text" id="aide-recu">4 à 30 caractères : lettres, chiffres, - ou /. Chaque reçu ne sert qu’une fois.</div>
        <?php echo errorFor($erreurs, 'reference_recu'); ?>
      </div>

      <div class="col-12">
        <div class="form-check">
          <input class="form-check-input<?php echo invalidClass($erreurs, 'verifie'); ?>" type="checkbox" id="verifie" name="verifie" value="1" required
                 <?php if ($old['verifie'] === '1') echo 'checked'; ?> <?php if (isset($erreurs['verifie'])): ?>aria-invalid="true" aria-describedby="erreur-verifie"<?php endif; ?>>
          <label class="form-check-label" for="verifie">J’ai vérifié le règlement de <?php echo e(AbonnementTransportController::dinars($a['montant'])); ?> au guichet de « <?php echo e($a['bureau_nom']); ?> ».</label>
        </div>
        <?php echo errorFor($erreurs, 'verifie'); ?>
      </div>

      <div class="col-12">
        <p class="mb-0">Après l’enregistrement, l’abonnement devient <strong>Payé</strong> et il est actif du <strong><?php echo e(AbonnementTransportController::date($debut)); ?></strong> au <strong><?php echo e(AbonnementTransportController::date($fin)); ?></strong>.</p>
      </div>

      <div class="col-12 d-flex gap-2 flex-wrap">
        <button class="btn-custom btn-custom-primary" type="submit">Enregistrer le paiement</button>
        <a href="index.php?page=admin-abonnements" class="btn-custom btn-custom-light text-decoration-none">Annuler</a>
      </div>
    </div>
  </form>
</div>
