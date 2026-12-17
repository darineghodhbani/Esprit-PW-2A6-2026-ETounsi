<div class="finances-page">

<section class="pa-hero pa-hero--finances">
  <div>
    <span class="pa-eyebrow"><i class="bi bi-bank"></i> Administration · Recette des Finances</span>
    <h1 class="page-title">Modifier un impôt</h1>
    <p>Pour valider un paiement : choisir le statut « Payé ».</p>
  </div>
  <div class="pa-hero-actions">
    <a href="index.php?page=admin-impots" class="btn-custom btn-custom-light text-decoration-none">
      <i class="bi bi-arrow-left"></i> Retour aux impôts
    </a>
  </div>
</section>

<div class="table-card-custom p-4 finances-form">
  <div class="generer-entete">
    <span class="generer-icone"><i class="bi bi-pencil-square"></i></span>
    <div>
      <h2 class="h5 mb-1">Impôt n° <?php echo $id; ?></h2>
      <p class="small mb-0">Le montant est recalculé à partir de la valeur de la propriété.</p>
    </div>
  </div>
  <form method="post" action="index.php?page=admin-impot-update&id=<?php echo $id; ?>" novalidate data-validate-form>
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="id_propriete" class="form-label-custom">Propriété</label>
        <select class="form-select-custom" id="id_propriete" name="id_propriete" data-validate="required">
          <option value="">-- Choisir une propriété --</option>
          <?php foreach ($proprietes as $p): ?>
            <option value="<?php echo $p['id']; ?>" <?php if ($old['id_propriete'] == $p['id']) echo 'selected'; ?>>
              <?php echo e($p['reference'] . ' — ' . $p['proprietaire']); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($erreurs['id_propriete'])): ?>
          <div class="invalid-feedback d-block server-error"><?php echo $erreurs['id_propriete']; ?></div>
        <?php endif; ?>
      </div>

      <div class="col-12 col-md-6">
        <label for="annee" class="form-label-custom">Année</label>
        <input type="text" class="form-control-custom" id="annee" name="annee"
               value="<?php echo e($old['annee']); ?>" placeholder="2026" data-validate="required|number|year">
        <?php if (isset($erreurs['annee'])): ?>
          <div class="invalid-feedback d-block server-error"><?php echo $erreurs['annee']; ?></div>
        <?php endif; ?>
      </div>

      <div class="col-12 col-md-6">
        <label for="montant" class="form-label-custom">Montant (DT)</label>
        <input type="text" class="form-control-custom" id="montant" value="Calculé automatiquement" disabled>
        <div class="finances-info">
          <i class="bi bi-calculator"></i> Valeur de la propriété × taux :
          <?php foreach (ImpotController::TAUX as $type => $taux): ?>
            <span class="me-2"><?php echo e(ProprieteController::TYPES[$type]); ?> <strong><?php echo $taux; ?> %</strong></span>
          <?php endforeach; ?>
        </div>
        <?php if (isset($erreurs['montant'])): ?>
          <div class="invalid-feedback d-block server-error"><?php echo $erreurs['montant']; ?></div>
        <?php endif; ?>
      </div>

      <div class="col-12 col-md-6">
        <label for="date_limite" class="form-label-custom">Date limite</label>
        <input type="date" class="form-control-custom" id="date_limite" name="date_limite"
               value="<?php echo e($old['date_limite']); ?>" data-validate="required">
        <?php if (isset($erreurs['date_limite'])): ?>
          <div class="invalid-feedback d-block server-error"><?php echo $erreurs['date_limite']; ?></div>
        <?php endif; ?>
      </div>

      <div class="col-12 col-md-6">
        <label for="statut" class="form-label-custom">Statut</label>
        <select class="form-select-custom" id="statut" name="statut" data-validate="required">
          <?php foreach (ImpotController::STATUTS as $key => $label): ?>
            <option value="<?php echo $key; ?>" <?php if ($old['statut'] == $key) echo 'selected'; ?>><?php echo $label; ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($erreurs['statut'])): ?>
          <div class="invalid-feedback d-block server-error"><?php echo $erreurs['statut']; ?></div>
        <?php endif; ?>
      </div>

      <div class="col-12 finances-actions">
        <a href="index.php?page=admin-impots" class="btn-custom btn-custom-light text-decoration-none">Annuler</a>
        <button class="btn-custom btn-custom-primary" type="submit"><i class="bi bi-check-lg"></i> Enregistrer</button>
      </div>
    </div>
  </form>
</div>
</div>
