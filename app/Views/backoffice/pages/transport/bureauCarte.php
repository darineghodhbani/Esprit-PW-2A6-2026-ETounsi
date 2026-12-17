<div class="page-header">
  <div>
    <h1 class="page-title">Bureaux sur la carte</h1>
    <p class="page-subtitle">Transport : position des bureaux de poste, utilisée par la carte des lignes et les abonnements. Les bureaux eux-mêmes sont gérés par le module Poste.</p>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-12 col-sm-6">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">Bureaux placés sur la carte</span><span class="stat-icone stat-rouge"><i class="bi bi-geo-alt" aria-hidden="true"></i></span></div>
      <div class="stat-value"><?php echo (int) $nbPlaces; ?> <small class="stat-unit">/ <?php echo count($bureaux); ?></small></div>
    </div>
  </div>
  <div class="col-12 col-sm-6">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">Bureaux à placer</span><span class="stat-icone stat-jaune"><i class="bi bi-envelope" aria-hidden="true"></i></span></div>
      <div class="stat-value"><?php echo count($bureaux) - (int) $nbPlaces; ?></div>
    </div>
  </div>
</div>

<section class="card border-light shadow-sm p-3 mb-4" aria-label="Carte des bureaux de poste">
  <div class="carte-station" id="carte-bureaux" dir="ltr" data-carte-bureaux role="img" aria-label="Carte des bureaux de poste placés"></div>
  <script type="application/json" id="carte-bureaux-donnees"><?php echo json_encode($pointsCarte, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
</section>

<section class="table-card-custom" aria-label="Bureaux de poste">
  <div class="table-responsive" tabindex="0" role="region" aria-label="Tableau des bureaux de poste">
    <table class="table-custom">
      <caption class="visually-hidden">Position des bureaux de poste</caption>
      <thead>
        <tr>
          <th scope="col">Bureau</th>
          <th scope="col">Ville</th>
          <th scope="col">Adresse</th>
          <th scope="col">Carte</th>
          <th scope="col" class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$bureaux): ?>
          <tr><td colspan="5" class="text-center py-4">Aucun bureau de poste. Les bureaux sont ajoutés dans le module Poste.</td></tr>
        <?php endif; ?>

        <?php foreach ($bureaux as $b): ?>
          <tr>
            <td class="table-product-name"><?php echo e($b['nom']); ?></td>
            <td><?php echo e($b['ville']); ?></td>
            <td><?php echo e($b['adresse']); ?></td>
            <td>
              <?php if ($b['latitude'] !== null): ?>
                <span class="badge text-bg-success" title="<?php echo e($b['latitude'] . ', ' . $b['longitude']); ?>"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> Placé</span>
              <?php else: ?>
                <span class="badge text-bg-light">Non placé</span>
              <?php endif; ?>
            </td>
            <td>
              <div class="d-flex justify-content-center gap-1">
                <a href="index.php?page=admin-bureau-position&amp;id=<?php echo (int) $b['id_bureau']; ?>" class="table-btn-action" title="Placer sur la carte" aria-label="Placer le bureau <?php echo e($b['nom']); ?> sur la carte"><i class="bi bi-geo-alt" aria-hidden="true"></i></a>
                <?php if ($b['latitude'] !== null): ?>
                  <form method="post" action="index.php?page=admin-bureau-position-delete" class="d-inline" data-confirm="Retirer « <?php echo e($b['nom']); ?> » de la carte ? Le bureau n’est pas supprimé.">
                    <input type="hidden" name="csrf" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="id" value="<?php echo (int) $b['id_bureau']; ?>">
                    <button type="submit" class="table-btn-action delete border-0" title="Retirer de la carte" aria-label="Retirer le bureau <?php echo e($b['nom']); ?> de la carte"><i class="bi bi-x-circle" aria-hidden="true"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
