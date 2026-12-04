<div class="page-header">
  <div>
    <h1 class="page-title">Colis</h1>
    <p class="page-subtitle">La Poste : déclarations et suivi des colis.</p>
  </div>
  <a href="index.php?page=addColis" class="btn-custom btn-custom-primary text-decoration-none">
    <i class="bi bi-plus-lg" aria-hidden="true"></i> Ajouter un colis
  </a>
</div>

<p class="text-secondary">Les compteurs ci-dessous portent sur l’ensemble des colis.</p>
<div class="row g-4 mb-4">
  <div class="col-12 col-sm-4">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">En attente d’acceptation</span><i class="bi bi-clock" aria-hidden="true"></i></div>
      <div class="stat-value"><?php echo (int) $nbEnAttente; ?></div>
    </div>
  </div>
  <div class="col-12 col-sm-4">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">En acheminement</span><i class="bi bi-truck" aria-hidden="true"></i></div>
      <div class="stat-value"><?php echo (int) $nbEnAcheminement; ?></div>
    </div>
  </div>
  <div class="col-12 col-sm-4">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">Livrés</span><i class="bi bi-check-circle" aria-hidden="true"></i></div>
      <div class="stat-value"><?php echo (int) $nbLivres; ?></div>
    </div>
  </div>
</div>

<section class="table-card-custom poste-recherche" aria-labelledby="rechercher-colis">
  <h2 id="rechercher-colis" class="h5">Rechercher des colis</h2>
  <?php if ($erreursFiltres): ?>
    <div class="alert alert-danger" role="alert"><?php foreach ($erreursFiltres as $erreurFiltre): ?><p class="mb-1"><?php echo e($erreurFiltre); ?></p><?php endforeach; ?></div>
  <?php endif; ?>
  <form method="get" action="index.php" class="poste-filtres-avances">
    <input type="hidden" name="page" value="admin-colis">
    <div class="poste-filtre-champ">
      <label for="q" class="form-label-custom">Numéro de suivi ou nom</label>
      <input type="search" id="q" name="q" class="form-control-custom" maxlength="120" value="<?php echo e($filtres['q']); ?>" placeholder="Numéro ou nom déclaré">
    </div>
    <div class="poste-filtre-champ">
      <label for="id_bureau" class="form-label-custom">Bureau de départ</label>
      <select id="id_bureau" name="id_bureau" class="form-select-custom">
        <option value="">Tous les bureaux</option>
        <?php foreach ($bureaux as $bureau): ?>
          <option value="<?php echo (int) $bureau['id_bureau']; ?>" <?php if ((string) $filtres['id_bureau'] === (string) $bureau['id_bureau']) echo 'selected'; ?>><?php echo e($bureau['nom'] . ' — ' . $bureau['ville']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="poste-filtre-champ">
      <label for="filtre-statut" class="form-label-custom">Statut</label>
      <select id="filtre-statut" name="statut" class="form-select-custom">
        <option value="">Tous les statuts</option>
        <?php foreach (ColisController::STATUTS as $statut): ?>
          <option value="<?php echo e($statut); ?>" <?php if ($filtres['statut'] === $statut) echo 'selected'; ?>><?php echo e($statut); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="poste-filtre-champ">
      <label for="date_debut" class="form-label-custom">Déclaration du</label>
      <input type="date" id="date_debut" name="date_debut" class="form-control-custom" value="<?php echo e($filtres['date_debut']); ?>">
    </div>
    <div class="poste-filtre-champ">
      <label for="date_fin" class="form-label-custom">Au</label>
      <input type="date" id="date_fin" name="date_fin" class="form-control-custom" value="<?php echo e($filtres['date_fin']); ?>">
    </div>
    <div class="poste-filtre-actions">
      <button type="submit" class="btn-custom btn-custom-primary">Rechercher</button>
      <a href="index.php?page=admin-colis" class="btn-custom btn-custom-light">Effacer les filtres</a>
    </div>
  </form>
</section>

<div class="table-card-custom">
  <div class="poste-resultats-entete">
    <p><?php echo (int) $total; ?> colis trouvé(s).</p>
    <small>Les tarifs sont des estimations de démonstration, sans encaissement.</small>
  </div>
  <div class="table-responsive" tabindex="0" role="region" aria-label="Tableau des colis">
    <table class="table-custom">
      <caption class="visually-hidden">Colis déclarés</caption>
      <thead>
        <tr>
          <th scope="col">ID</th>
          <th scope="col">Nº de suivi</th>
          <th scope="col">Bureau de départ</th>
          <th scope="col">Nom déclaré</th>
          <th scope="col">Date de déclaration</th>
          <th scope="col">Tarif estimé</th>
          <th scope="col">Statut</th>
          <th scope="col" class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$liste): ?>
          <tr><td colspan="8" class="text-center py-4">Aucun colis ne correspond à ces critères.</td></tr>
        <?php endif; ?>

        <?php foreach ($liste as $c): ?>
          <tr>
            <td class="table-order-id"><?php echo (int) $c['id_colis']; ?></td>
            <td><?php echo e($c['numero_suivi']); ?></td>
            <td><?php echo e($c['bureau']); ?></td>
            <td><?php echo e($c['nom_citoyen']); ?><br><small>Compte nº <?php echo (int) $c['id_citoyen']; ?></small></td>
            <td><?php echo e(date('d/m/Y', strtotime($c['date_declaration']))); ?></td>
            <td><?php echo e(posteMontant($c['tarif_millimes'] ?? null)); ?></td>
            <td>
              <?php
                $badge = 'failed';
                if ($c['statut'] === 'Livré') $badge = 'success';
                if (in_array($c['statut'], ['En attente', 'Accepté', 'En transit'], true)) $badge = 'pending';
              ?>
              <span class="badge-table <?php echo $badge; ?>"><?php echo e($c['statut']); ?></span>
              <?php if (posteEstEnRetard($c)): ?><small class="poste-retard">Délai indicatif dépassé</small><?php endif; ?>
            </td>
            <td>
              <div class="d-flex justify-content-center gap-1 flex-wrap">
                <a href="index.php?page=recu-colis&amp;id=<?php echo (int) $c['id_colis']; ?>" class="btn-custom btn-custom-light btn-custom-sm" aria-label="Récépissé du colis <?php echo e($c['numero_suivi']); ?>">Récépissé</a>
                <a href="index.php?page=historique-colis&amp;id=<?php echo (int) $c['id_colis']; ?>" class="btn-custom btn-custom-light btn-custom-sm" aria-label="Historique du colis <?php echo e($c['numero_suivi']); ?>">Historique</a>
                <a href="index.php?page=updateColis&amp;id=<?php echo (int) $c['id_colis']; ?>" class="table-btn-action" title="Modifier" aria-label="Modifier le statut du colis <?php echo e($c['numero_suivi']); ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                <form method="post" action="index.php?page=deleteColis" class="d-inline"
                      data-confirm="Supprimer ce colis ?">
                  <input type="hidden" name="csrf" value="<?php echo e($csrfToken); ?>">
                  <input type="hidden" name="id" value="<?php echo (int) $c['id_colis']; ?>">
                  <button type="submit" class="table-btn-action delete border-0" title="Supprimer" aria-label="Supprimer le colis <?php echo e($c['numero_suivi']); ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php if ($nombrePages > 1): ?>
    <?php $parametresPagination = ['page' => 'admin-colis', 'q' => $filtres['q'], 'id_bureau' => $filtres['id_bureau'], 'statut' => $filtres['statut'], 'date_debut' => $filtres['date_debut'], 'date_fin' => $filtres['date_fin']]; ?>
    <nav class="poste-pagination" aria-label="Pagination des colis">
      <?php if ($pageActuelle > 1): ?><a class="btn-custom btn-custom-light" href="index.php?<?php echo e(http_build_query(array_merge($parametresPagination, ['p' => $pageActuelle - 1]))); ?>">Précédente</a><?php endif; ?>
      <span>Page <?php echo (int) $pageActuelle; ?> sur <?php echo (int) $nombrePages; ?></span>
      <?php if ($pageActuelle < $nombrePages): ?><a class="btn-custom btn-custom-light" href="index.php?<?php echo e(http_build_query(array_merge($parametresPagination, ['p' => $pageActuelle + 1]))); ?>">Suivante</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</div>
