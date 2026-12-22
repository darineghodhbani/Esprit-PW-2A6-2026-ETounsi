<?php require dirname(__DIR__, 3) . '/municipalite-ui.php'; ?>
<div class="muni-ui">
<header class="muni-heading">
  <div>
    <span class="muni-kicker">Back Office · Municipalité</span>
    <h1>Services et tarifs</h1>
    <p>Ajoutez ou modifiez les démarches affichées dans le Front Office. Les demandes déjà déposées sont conservées.</p>
  </div>
  <div class="muni-actions">
    <a class="muni-action" href="index.php?page=admin-demandes-municipales">Voir les demandes</a>
  </div>
</header>

<section class="poste-form-card mt-4" aria-labelledby="ajouter-service-title">
  <h2 class="muni-section-title" id="ajouter-service-title">Ajouter un service municipal</h2>
  <p class="poste-form-intro">Le nouveau service sera visible dans le Front Office s’il est activé.</p>
  <form method="post" action="index.php?page=admin-municipalite-service-save" data-municipalite-validation>
    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="id_service" value="0">
    <div class="row g-3">
      <div class="col-12 col-lg-6">
        <label class="form-label-custom" for="nouveau-libelle">Nom du service</label>
        <input class="form-control-custom" id="nouveau-libelle" name="libelle" maxlength="150" required>
      </div>
      <div class="col-12 col-md-6 col-lg-3">
        <label class="form-label-custom" for="nouveau-type">Type de formulaire</label>
        <select class="form-select-custom" id="nouveau-type" name="type_formulaire" required>
          <option value="general">Général</option><option value="naissance">Naissance</option><option value="mariage">Mariage</option><option value="deces">Décès</option>
        </select>
      </div>
      <div class="col-6 col-md-3 col-lg-1">
        <label class="form-label-custom" for="nouveau-frais">Frais (DT)</label>
        <input class="form-control-custom" id="nouveau-frais" name="frais" type="number" min="0" max="99999999.999" step="0.001" value="0.000" required>
      </div>
      <div class="col-6 col-md-3 col-lg-2">
        <label class="form-label-custom" for="nouveau-mode">Parcours</label>
        <select class="form-select-custom" id="nouveau-mode" name="mode_traitement" required>
          <option value="formulaire">Formulaire</option><option value="rendez_vous">Rendez-vous</option>
        </select>
      </div>
      <div class="col-12 col-md-6">
        <label class="form-label-custom" for="nouveau-description">Description affichée</label>
        <textarea class="form-control-custom" id="nouveau-description" name="description" rows="3" maxlength="5000" required></textarea>
      </div>
      <div class="col-12 col-md-6">
        <label class="form-label-custom" for="nouveau-pieces">Pièces à préparer</label>
        <textarea class="form-control-custom" id="nouveau-pieces" name="pieces_requises" rows="3" maxlength="5000" required></textarea>
      </div>
      <div class="col-12 col-md-4">
        <label class="form-label-custom" for="nouveau-actif">Publication</label>
        <select class="form-select-custom" id="nouveau-actif" name="actif" required><option value="1">Actif et visible</option><option value="0">Inactif</option></select>
      </div>
      <div class="col-12 d-flex flex-wrap gap-2">
        <button class="btn-custom btn-custom-primary" type="submit">Ajouter le service</button>
      </div>
    </div>
  </form>
</section>

<section class="mt-4" aria-labelledby="services-existants-title">
  <div class="page-header poste-page-header">
    <div><h2 class="h4" id="services-existants-title">Services existants</h2><p class="page-subtitle"><?= count($services) ?> service(s) enregistré(s)</p></div>
  </div>
  <?php if ($services === []): ?>
    <p class="poste-empty content-panel">Aucun service municipal n’est enregistré. Utilisez le formulaire ci-dessus pour en ajouter un.</p>
  <?php else: ?>
    <div class="row g-3">
      <?php foreach ($services as $s): ?>
        <div class="col-12 col-xxl-6">
          <article class="content-panel h-100">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
              <div>
                <p class="eyebrow mb-1">Service #<?= (int) $s['id_service'] ?> · <?= $s['mode_traitement'] === 'rendez_vous' ? 'Rendez-vous' : 'Formulaire' ?></p>
                <h3 class="h5 mb-2"><?= e($s['libelle']) ?></h3>
                <p class="mb-1"><strong>Frais :</strong> <?= e(number_format((float) $s['frais'], 3, ',', ' ')) ?> DT</p>
                <p class="mb-0"><strong>Publication :</strong> <?= (int) $s['actif'] === 1 ? 'Actif' : 'Inactif' ?></p>
                <p class="small text-secondary"><?= (int) $s['nombre_demandes'] ?> demande(s) associée(s)</p>
              </div>
              <details>
                <summary class="btn-custom btn-custom-light">Modifier</summary>
                <form method="post" action="index.php?page=admin-municipalite-service-save" class="poste-form-card mt-3" data-municipalite-validation>
                  <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                  <input type="hidden" name="id_service" value="<?= (int) $s['id_service'] ?>">
                  <div class="row g-3">
                    <div class="col-12"><label class="form-label-custom" for="libelle-<?= (int) $s['id_service'] ?>">Nom</label><input class="form-control-custom" id="libelle-<?= (int) $s['id_service'] ?>" name="libelle" value="<?= e($s['libelle']) ?>" maxlength="150" required></div>
                    <div class="col-12 col-md-6"><label class="form-label-custom" for="type-<?= (int) $s['id_service'] ?>">Type de formulaire</label><select class="form-select-custom" id="type-<?= (int) $s['id_service'] ?>" name="type_formulaire" required><?php foreach (['general' => 'Général', 'naissance' => 'Naissance', 'mariage' => 'Mariage', 'deces' => 'Décès'] as $value => $label): ?><option value="<?= e($value) ?>" <?= $s['type_formulaire'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
                    <div class="col-12 col-md-6"><label class="form-label-custom" for="frais-<?= (int) $s['id_service'] ?>">Frais (DT)</label><input class="form-control-custom" id="frais-<?= (int) $s['id_service'] ?>" name="frais" type="number" min="0" max="99999999.999" step="0.001" value="<?= e(number_format((float) $s['frais'], 3, '.', '')) ?>" required></div>
                    <div class="col-12"><label class="form-label-custom" for="description-<?= (int) $s['id_service'] ?>">Description affichée</label><textarea class="form-control-custom" id="description-<?= (int) $s['id_service'] ?>" name="description" rows="3" maxlength="5000" required><?= e($s['description']) ?></textarea></div>
                    <div class="col-12"><label class="form-label-custom" for="pieces-<?= (int) $s['id_service'] ?>">Pièces à préparer</label><textarea class="form-control-custom" id="pieces-<?= (int) $s['id_service'] ?>" name="pieces_requises" rows="3" maxlength="5000" required><?= e($s['pieces_requises']) ?></textarea></div>
                    <div class="col-12 col-md-6"><label class="form-label-custom" for="mode-<?= (int) $s['id_service'] ?>">Parcours</label><select class="form-select-custom" id="mode-<?= (int) $s['id_service'] ?>" name="mode_traitement" required><option value="formulaire" <?= $s['mode_traitement'] === 'formulaire' ? 'selected' : '' ?>>Formulaire</option><option value="rendez_vous" <?= $s['mode_traitement'] === 'rendez_vous' ? 'selected' : '' ?>>Rendez-vous</option></select></div>
                    <div class="col-12 col-md-6"><label class="form-label-custom" for="actif-<?= (int) $s['id_service'] ?>">Publication</label><select class="form-select-custom" id="actif-<?= (int) $s['id_service'] ?>" name="actif" required><option value="1" <?= (int) $s['actif'] === 1 ? 'selected' : '' ?>>Actif et visible</option><option value="0" <?= (int) $s['actif'] === 0 ? 'selected' : '' ?>>Inactif</option></select></div>
                    <div class="col-12"><button class="btn-custom btn-custom-primary" type="submit">Enregistrer</button></div>
                  </div>
                </form>
              </details>
            </div>
            <form method="post" action="index.php?page=admin-municipalite-service-gerer" class="d-flex flex-wrap gap-2 mt-3">
              <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="id_service" value="<?= (int) $s['id_service'] ?>">
              <?php if ((int) $s['actif'] === 1): ?>
                <button class="btn-custom btn-custom-light" type="submit" name="action_service" value="archiver"
                  data-municipalite-confirm="Archiver ce service ? Il ne sera plus proposé aux citoyens.">Archiver</button>
              <?php else: ?>
                <button class="btn-custom btn-custom-light" type="submit" name="action_service" value="activer">Republier</button>
              <?php endif; ?>
              <?php if ((int) $s['nombre_demandes'] === 0): ?>
                <button class="btn-custom btn-custom-light text-danger" type="submit" name="action_service" value="supprimer"
                  data-municipalite-confirm="Supprimer définitivement ce service ? Cette action est irréversible.">Supprimer</button>
              <?php endif; ?>
            </form>
            <?php if ((int) $s['nombre_demandes'] > 0): ?>
              <p class="small text-secondary mt-2">L’archivage conserve les demandes existantes.</p>
            <?php endif; ?>
            <p class="mt-3 mb-0"><?= e($s['description']) ?></p>
            <p class="small text-secondary mt-2 mb-0"><strong>Pièces :</strong> <?= e($s['pieces_requises']) ?></p>
          </article>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
</div>
<script src="assets/frontoffice/js/municipalite-validation.js?v=<?= (int) @filemtime(__DIR__ . '/../../../../../assets/frontoffice/js/municipalite-validation.js') ?>" defer></script>
