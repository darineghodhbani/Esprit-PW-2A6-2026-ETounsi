<div class="col-12">
  <span class="form-label-custom d-block">Position sur la carte (facultatif)</span>
  <div class="form-text mb-2" id="aide-carte">Cliquez sur la carte pour placer la station, puis déplacez le repère si besoin. Les points verts sont les autres stations de la ligne choisie.</div>
  <div class="carte-station" id="carte-station" data-carte-station role="application" aria-label="Carte pour placer la station" aria-describedby="aide-carte"></div>
  <script type="application/json" id="carte-station-donnees"><?php echo json_encode($stationsCarte, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
</div>

<div class="col-6 col-md-4">
  <label for="latitude" class="form-label-custom">Latitude</label>
  <input type="text" inputmode="decimal" class="form-control-custom<?php echo invalidClass($erreurs, 'latitude'); ?>" id="latitude" name="latitude"
         value="<?php echo e($old['latitude']); ?>" data-validate="latitude" maxlength="11" placeholder="Ex : 36.806400"
         <?php if (isset($erreurs['latitude'])): ?>aria-invalid="true" aria-describedby="erreur-latitude"<?php endif; ?>>
  <?php echo errorFor($erreurs, 'latitude'); ?>
</div>

<div class="col-6 col-md-4">
  <label for="longitude" class="form-label-custom">Longitude</label>
  <input type="text" inputmode="decimal" class="form-control-custom<?php echo invalidClass($erreurs, 'longitude'); ?>" id="longitude" name="longitude"
         value="<?php echo e($old['longitude']); ?>" data-validate="longitude" maxlength="11" placeholder="Ex : 10.181400"
         <?php if (isset($erreurs['longitude'])): ?>aria-invalid="true" aria-describedby="erreur-longitude"<?php endif; ?>>
  <?php echo errorFor($erreurs, 'longitude'); ?>
</div>

<div class="col-12 col-md-4 d-flex align-items-start carte-station-actions">
  <button type="button" class="btn-custom btn-custom-light" data-carte-effacer>Effacer la position</button>
</div>
