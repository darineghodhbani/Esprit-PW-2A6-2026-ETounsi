<div class="page-header">
  <div>
    <h1 class="page-title">Ajouter un colis</h1>
    <p class="page-subtitle">Renseignez les informations du formulaire.</p>
  </div>
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="index.php?page=admin-colis" class="text-decoration-none text-body">Colis</a></li>
      <li class="breadcrumb-item active text-main" aria-current="page">Ajouter</li>
    </ol>
  </nav>
</div>

<div class="card border-light shadow-sm p-4 mb-4">
  <?php if (isset($erreurs['global'])): ?>
    <div class="alert alert-danger" role="alert"><?php echo e($erreurs['global']); ?></div>
  <?php endif; ?>
  <?php if (count($bureaux) == 0): ?>
    <p class="alert alert-warning">Ajoutez un bureau de poste avant d’enregistrer un colis.</p>
    <a class="btn-custom btn-custom-primary" href="index.php?page=admin-bureau-add">Ajouter un bureau</a>
  <?php elseif (count($citoyens) == 0): ?>
    <p class="alert alert-warning">Aucun compte citoyen disponible pour enregistrer un colis.</p>
  <?php else: ?>
    <p class="text-main">Le code de suivi sera généré automatiquement et le statut initial sera « En attente ».</p>
  <form method="post" action="index.php?page=admin-colis-add" novalidate data-validate-form data-poste-save data-poste-tarif="<?php echo e(json_encode(posteBareme())); ?>">
    <input type="hidden" name="csrf" value="<?php echo e($csrfToken); ?>">
    <div class="row g-3">
      <div class="col-12 col-md-6">
        <label for="id_bureau_depart" class="form-label-custom">Bureau de départ</label>
        <select class="form-select-custom<?php echo invalidClass($erreurs, 'id_bureau_depart'); ?>" id="id_bureau_depart" name="id_bureau_depart" data-validate="required" required
                <?php if (isset($erreurs['id_bureau_depart'])): ?>aria-invalid="true" aria-describedby="erreur-id_bureau_depart"<?php endif; ?>>
          <option value="">-- Choisir un bureau --</option>
          <?php foreach ($bureaux as $b): ?>
            <option value="<?php echo e($b['id_bureau']); ?>" <?php if ((string) $old['id_bureau_depart'] === (string) $b['id_bureau']) echo 'selected'; ?>>
              <?php echo e($b['nom'] . ' — ' . $b['ville']); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php echo errorFor($erreurs, 'id_bureau_depart'); ?>
      </div>

      <div class="col-12 col-md-6">
        <label for="id_citoyen" class="form-label-custom">Compte citoyen</label>
        <select class="form-select-custom<?php echo invalidClass($erreurs, 'id_citoyen'); ?>" id="id_citoyen" name="id_citoyen" data-validate="required" required
                <?php if (isset($erreurs['id_citoyen'])): ?>aria-invalid="true" aria-describedby="erreur-id_citoyen"<?php endif; ?>>
          <option value="">-- Choisir un citoyen --</option>
          <?php foreach ($citoyens as $c): ?>
            <option value="<?php echo e($c['id_citoyen']); ?>" <?php if ((string) $old['id_citoyen'] === (string) $c['id_citoyen']) echo 'selected'; ?>>
              <?php echo e($c['prenom'] . ' ' . $c['nom']); ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php echo errorFor($erreurs, 'id_citoyen'); ?>
      </div>

      <div class="col-12 col-md-4">
        <label for="poids_grammes" class="form-label-custom">Poids du colis (g)</label>
        <input type="number" id="poids_grammes" name="poids_grammes" min="1" max="30000" step="1" required data-validate="required|number"
               class="form-control-custom<?php echo invalidClass($erreurs, 'poids_grammes'); ?>" value="<?php echo e($old['poids_grammes'] ?? ''); ?>"
               aria-describedby="aide-poids<?php if (isset($erreurs['poids_grammes'])) echo ' erreur-poids_grammes'; ?>"<?php if (isset($erreurs['poids_grammes'])) echo ' aria-invalid="true"'; ?>>
        <small id="aide-poids" class="form-text">De 1 g à 30 000 g.</small>
        <?php echo errorFor($erreurs, 'poids_grammes'); ?>
      </div>
      <div class="col-12 col-md-4">
        <label for="type_envoi" class="form-label-custom">Type d’envoi</label>
        <select id="type_envoi" name="type_envoi" required data-validate="required" class="form-select-custom<?php echo invalidClass($erreurs, 'type_envoi'); ?>"
                <?php if (isset($erreurs['type_envoi'])): ?>aria-invalid="true" aria-describedby="erreur-type_envoi"<?php endif; ?>>
          <option value="">-- Choisir un type --</option>
          <option value="standard" <?php if (($old['type_envoi'] ?? '') === 'standard') echo 'selected'; ?>>Standard</option>
          <option value="express" <?php if (($old['type_envoi'] ?? '') === 'express') echo 'selected'; ?>>Express</option>
        </select>
        <?php echo errorFor($erreurs, 'type_envoi'); ?>
      </div>
      <div class="col-12 col-md-4">
        <label for="zone_destination" class="form-label-custom">Zone de destination</label>
        <select id="zone_destination" name="zone_destination" required data-validate="required" class="form-select-custom<?php echo invalidClass($erreurs, 'zone_destination'); ?>"
                <?php if (isset($erreurs['zone_destination'])): ?>aria-invalid="true" aria-describedby="erreur-zone_destination"<?php endif; ?>>
          <option value="">-- Choisir une zone --</option>
          <option value="locale" <?php if (($old['zone_destination'] ?? '') === 'locale') echo 'selected'; ?>>Locale — même ville</option>
          <option value="nationale" <?php if (($old['zone_destination'] ?? '') === 'nationale') echo 'selected'; ?>>Nationale — autre ville en Tunisie</option>
        </select>
        <?php echo errorFor($erreurs, 'zone_destination'); ?>
      </div>
      <div class="col-12">
        <div class="poste-tarif-apercu">
          <strong>Estimation de l’envoi</strong>
          <output data-poste-estimation data-estimation-vide="Renseignez le poids, le type et la destination." data-estimation-tarif="Tarif estimé" data-estimation-delai="Délai indicatif" data-estimation-jours="jours calendaires" aria-live="polite">Renseignez le poids, le type et la destination.</output>
          <p>Barème de démonstration : premier kilogramme inclus, puis supplément par kilogramme commencé. Cette estimation ne constitue pas un paiement.</p>
        </div>
      </div>
      <div class="col-12 d-flex gap-2 flex-wrap">
        <button class="btn-custom btn-custom-primary" type="submit">Ajouter</button>
        <a href="index.php?page=admin-colis" class="btn-custom btn-custom-light text-decoration-none">Annuler</a>
      </div>
    </div>
  </form>
  <?php endif; ?>
</div>
