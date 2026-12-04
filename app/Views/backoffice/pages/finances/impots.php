<div class="finances-page">

  <section class="pa-hero pa-hero--finances">
    <div>
      <span class="pa-eyebrow"><i class="bi bi-bank"></i> Administration · Recette des Finances</span>
      <h1 class="page-title">Impôts</h1>
      <p>Pour valider un paiement : Modifier → statut « Payé ».</p>
    </div>
    <div class="pa-hero-actions">
      <a href="index.php?page=admin-impot-add" class="btn-custom btn-custom-primary text-decoration-none">
        <i class="bi bi-plus-lg"></i> Ajouter un impôt
      </a>
      <a href="index.php?page=admin-proprietes" class="btn-custom btn-custom-light text-decoration-none">
        <i class="bi bi-house-door"></i> Propriétés
      </a>
    </div>
  </section>

  <ul class="pa-metrics">
    <li class="pa-metric">
      <span class="pa-metric-icon"><i class="bi bi-x-circle"></i></span>
      <strong><?php echo $nbNonPayes; ?></strong>
      <span>Non payés</span>
    </li>
    <li class="pa-metric">
      <span class="pa-metric-icon"><i class="bi bi-hourglass-split"></i></span>
      <strong><?php echo $nbEnAttente; ?></strong>
      <span>En attente de validation</span>
    </li>
    <li class="pa-metric">
      <span class="pa-metric-icon"><i class="bi bi-check-circle"></i></span>
      <strong><?php echo $nbPayes; ?></strong>
      <span>Payés</span>
    </li>
  </ul>

<div class="table-card-custom p-4">
  <h2 class="h5 mb-3">Impôts par type de propriété</h2>

  <?php if (count($stats) == 0): ?>
    <p class="mb-0">Aucun impôt pour le moment.</p>
  <?php else: ?>
    <?php $plusGrand = $stats[0]['total']; ?>
    <?php foreach ($stats as $s): ?>
      <div class="row align-items-center mb-2">
        <div class="col-12 col-md-3"><?php echo e(ProprieteController::TYPES[$s['type']]); ?></div>
        <div class="col-12 col-md-6">
          <div class="progress" style="height: 12px;">
            <div class="progress-bar" style="width: <?php echo round($s['total'] / $plusGrand * 100); ?>%;"></div>
          </div>
        </div>
        <div class="col-12 col-md-3 text-md-end">
          <strong><?php echo $s['total']; ?> DT</strong>
          <span class="small">(<?php echo $s['nb']; ?> impôt<?php if ($s['nb'] > 1) echo 's'; ?>)</span>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<div class="table-card-custom">
  <form method="get" action="index.php" class="row g-3 align-items-end p-3">
    <input type="hidden" name="page" value="admin-impots">
    <div class="col-12 col-md-4">
      <label for="statut" class="form-label-custom">Statut</label>
      <select class="form-select-custom" id="statut" name="statut">
        <option value="">Tous</option>
        <?php foreach (ImpotController::STATUTS as $cle => $libelle): ?>
          <option value="<?php echo $cle; ?>" <?php if ($statut == $cle) echo 'selected'; ?>><?php echo e($libelle); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-12 col-md-4">
      <label for="tri" class="form-label-custom">Trier par</label>
      <select class="form-select-custom" id="tri" name="tri">
        <option value="">Par défaut</option>
        <option value="montant_asc" <?php if ($tri == 'montant_asc') echo 'selected'; ?>>Montant croissant</option>
        <option value="montant_desc" <?php if ($tri == 'montant_desc') echo 'selected'; ?>>Montant décroissant</option>
      </select>
    </div>
    <div class="col-12 col-md-4 d-flex gap-2">
      <button type="submit" class="btn-custom btn-custom-light"><i class="bi bi-funnel"></i> Filtrer</button>
      <?php if ($statut !== '' || $tri !== ''): ?>
        <a href="index.php?page=admin-impots" class="btn-custom btn-custom-light text-decoration-none">Effacer</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table-custom">
      <thead>
        <tr>
          <th>ID</th>
          <th>Propriété</th>
          <th>Année</th>
          <th>Montant (DT)</th>
          <th>Date limite</th>
          <th>Statut</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($liste) == 0): ?>
          <tr><td colspan="7" class="text-center py-4">Aucun impôt.</td></tr>
        <?php endif; ?>

        <?php foreach ($liste as $i): ?>
          <tr>
            <td class="table-order-id"><?php echo $i['id']; ?></td>
            <td><?php echo e($i['reference']); ?></td>
            <td><?php echo $i['annee']; ?></td>
            <td><?php echo $i['montant']; ?></td>
            <td><?php echo $i['date_limite']; ?></td>
            <td>
              <?php if ($i['statut'] == 'paye'): ?>
                <span class="badge bg-success">Payé</span>
              <?php elseif ($i['statut'] == 'en_attente'): ?>
                <span class="badge bg-warning text-dark">En attente de validation</span>
              <?php else: ?>
                <span class="badge bg-danger">Non payé</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="d-flex justify-content-center gap-1">
                <a href="index.php?page=admin-impot-update&id=<?php echo $i['id']; ?>" class="table-btn-action" title="Modifier"><i class="bi bi-pencil"></i></a>
                <form method="post" action="index.php?page=admin-impot-delete" class="d-inline"
                      data-confirm="Supprimer cet impôt ?">
<input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                  <input type="hidden" name="id" value="<?php echo $i['id']; ?>">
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
