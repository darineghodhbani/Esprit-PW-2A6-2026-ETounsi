<div class="finances-page">

  <section class="pa-hero pa-hero--finances">
    <div>
      <span class="pa-eyebrow"><i class="bi bi-bank"></i> Administration · Recette des Finances</span>
      <h1 class="page-title">Propriétés</h1>
      <p>Les biens déclarés par les citoyens à la Recette des Finances.</p>
    </div>
    <div class="pa-hero-actions">
      <a href="index.php?page=admin-propriete-add" class="btn-custom btn-custom-primary text-decoration-none">
        <i class="bi bi-plus-lg"></i> Ajouter une propriété
      </a>
      <a href="index.php?page=admin-impots" class="btn-custom btn-custom-light text-decoration-none">
        <i class="bi bi-receipt"></i> Impôts
      </a>
    </div>
  </section>

  <ul class="pa-metrics">
    <li class="pa-metric">
      <span class="pa-metric-icon"><i class="bi bi-house-door"></i></span>
      <strong><?php echo $stats['nb']; ?></strong>
      <span>Propriétés enregistrées</span>
    </li>
    <li class="pa-metric">
      <span class="pa-metric-icon"><i class="bi bi-cash-stack"></i></span>
      <strong><?php echo number_format((int) $stats['valeur_totale'], 0, ',', ' '); ?></strong>
      <span>Valeur totale (DT)</span>
    </li>
    <li class="pa-metric">
      <span class="pa-metric-icon"><i class="bi bi-people"></i></span>
      <strong><?php echo $stats['nb_proprietaires']; ?></strong>
      <span>Propriétaires</span>
    </li>
  </ul>

<div class="table-card-custom">
  <form method="get" action="index.php" class="row g-3 align-items-end p-3">
    <input type="hidden" name="page" value="admin-proprietes">
    <div class="col-12 col-md-5">
      <label for="q" class="form-label-custom">Rechercher</label>
      <input type="search" class="form-control-custom" id="q" name="q" maxlength="50"
             value="<?php echo e($recherche); ?>" placeholder="Référence ou adresse">
    </div>
    <div class="col-12 col-md-3">
      <label for="tri" class="form-label-custom">Trier par</label>
      <select class="form-select-custom" id="tri" name="tri">
        <option value="">Par défaut</option>
        <option value="valeur_asc" <?php if ($tri == 'valeur_asc') echo 'selected'; ?>>Valeur croissante</option>
        <option value="valeur_desc" <?php if ($tri == 'valeur_desc') echo 'selected'; ?>>Valeur décroissante</option>
      </select>
    </div>
    <div class="col-12 col-md-4 d-flex gap-2">
      <button type="submit" class="btn-custom btn-custom-light"><i class="bi bi-search"></i> Rechercher</button>
      <?php if ($recherche !== '' || $tri !== ''): ?>
        <a href="index.php?page=admin-proprietes" class="btn-custom btn-custom-light text-decoration-none">Effacer</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table-custom">
      <thead>
        <tr>
          <th>ID</th>
          <th>Référence</th>
          <th>Type</th>
          <th>Propriétaire</th>
          <th>Adresse</th>
          <th>Valeur (DT)</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($liste) == 0): ?>
          <tr><td colspan="7" class="text-center py-4">Aucune propriété.</td></tr>
        <?php endif; ?>

        <?php $icones = ['maison' => 'bi-house', 'appartement' => 'bi-building', 'terrain' => 'bi-map',
                         'voiture' => 'bi-car-front', 'local_commercial' => 'bi-shop']; ?>
        <?php foreach ($liste as $p): ?>
          <tr>
            <td class="table-order-id"><?php echo $p['id']; ?></td>
            <td><strong><?php echo e($p['reference']); ?></strong></td>
            <td>
              <span class="badge rounded-pill bg-light text-dark border">
                <i class="bi <?php echo $icones[$p['type']]; ?> me-1"></i><?php echo e(ProprieteController::TYPES[$p['type']]); ?>
              </span>
            </td>
            <td><i class="bi bi-person-circle me-1"></i><?php echo e($p['proprietaire']); ?></td>
            <td class="small"><?php echo e($p['adresse']); ?></td>
            <td class="fw-bold"><?php echo number_format($p['valeur'], 0, ',', ' '); ?></td>
            <td>
              <div class="d-flex justify-content-center gap-1">
                <a href="index.php?page=admin-propriete-update&id=<?php echo $p['id']; ?>" class="table-btn-action" title="Modifier"><i class="bi bi-pencil"></i></a>
                <form method="post" action="index.php?page=admin-propriete-delete" class="d-inline"
                      data-confirm="Supprimer cette propriété et tous ses impôts ?">
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                  <input type="hidden" name="id" value="<?php echo $p['id']; ?>">
                  <button type="submit" class="table-btn-action delete border-0" title="Supprimer"><i class="bi bi-trash"></i></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
</div>
