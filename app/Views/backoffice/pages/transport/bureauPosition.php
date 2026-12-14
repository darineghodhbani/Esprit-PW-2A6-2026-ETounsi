<div class="page-header">
  <div>
    <h1 class="page-title">Placer « <?php echo e($bureau['nom']); ?> »</h1>
    <p class="page-subtitle"><?php echo e($bureau['adresse'] . ' · ' . $bureau['ville']); ?></p>
  </div>
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="index.php?page=admin-bureaux-carte" class="text-decoration-none text-body">Bureaux sur la carte</a></li>
      <li class="breadcrumb-item active text-main" aria-current="page">Position</li>
    </ol>
  </nav>
</div>

<div class="card border-light shadow-sm p-4 mb-4 transport-form-card">
  <?php if (isset($erreurs['global'])): ?>
    <div class="alert alert-danger" role="alert"><?php echo e($erreurs['global']); ?></div>
  <?php endif; ?>
  <form method="post" action="index.php?page=admin-bureau-position&amp;id=<?php echo (int) $id; ?>" novalidate data-validate-form data-poste-save>
    <input type="hidden" name="csrf" value="<?php echo e($csrfToken); ?>">
    <input type="hidden" name="id" value="<?php echo (int) $id; ?>">
    <div class="row g-3">
      <div class="col-12">
        <span class="form-label-custom d-block">Position sur la carte</span>
        <div class="form-text mb-2" id="aide-carte">Cliquez sur la carte à l’endroit du bureau, puis déplacez le repère si besoin. Les points verts sont les autres bureaux déjà placés.</div>
        <div class="carte-station" id="carte-station" dir="ltr" data-carte-station role="application" aria-label="Carte pour placer le bureau" aria-describedby="aide-carte"></div>
        <script type="application/json" id="carte-station-donnees"><?php echo json_encode($autresBureaux, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
      </div>

      <div class="col-6 col-md-4">
        <label for="latitude" class="form-label-custom">Latitude</label>
        <input type="text" inputmode="decimal" class="form-control-custom<?php echo invalidClass($erreurs, 'latitude'); ?>" id="latitude" name="latitude"
               value="<?php echo e($old['latitude']); ?>" data-validate="required|latitude" required maxlength="11" placeholder="Ex : 36.806400"
               <?php if (isset($erreurs['latitude'])): ?>aria-invalid="true" aria-describedby="erreur-latitude"<?php endif; ?>>
        <?php echo errorFor($erreurs, 'latitude'); ?>
      </div>

      <div class="col-6 col-md-4">
        <label for="longitude" class="form-label-custom">Longitude</label>
        <input type="text" inputmode="decimal" class="form-control-custom<?php echo invalidClass($erreurs, 'longitude'); ?>" id="longitude" name="longitude"
               value="<?php echo e($old['longitude']); ?>" data-validate="required|longitude" required maxlength="11" placeholder="Ex : 10.181400"
               <?php if (isset($erreurs['longitude'])): ?>aria-invalid="true" aria-describedby="erreur-longitude"<?php endif; ?>>
        <?php echo errorFor($erreurs, 'longitude'); ?>
      </div>

      <div class="col-12 d-flex gap-2 flex-wrap">
        <button class="btn-custom btn-custom-primary" type="submit">Enregistrer la position</button>
        <a href="index.php?page=admin-bureaux-carte" class="btn-custom btn-custom-light text-decoration-none">Annuler</a>
      </div>
    </div>
  </form>
</div>
