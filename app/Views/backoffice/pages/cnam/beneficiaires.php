<?php
// filtres d’affichage (lecture seule) sur les rattachements déjà chargés
$q = trim((string) ($_GET['q'] ?? ''));
$filtreStatut = in_array($_GET['statut'] ?? '', ['EN_ATTENTE', 'VALIDE', 'REFUSE'], true) ? $_GET['statut'] : '';
$filtreLien = in_array($_GET['lien'] ?? '', ['SOI', 'CONJOINT', 'ENFANT', 'PARENT', 'AUTRE'], true) ? $_GET['lien'] : '';
$visibles = array_values(array_filter($liste, function ($b) use ($q, $filtreStatut, $filtreLien) {
    if ($filtreStatut !== '' && $b['statut_validation'] !== $filtreStatut) return false;
    if ($filtreLien !== '' && $b['lien_parente'] !== $filtreLien) return false;
    return $q === '' || mb_stripos($b['prenom'] . ' ' . $b['nom'] . ' ' . $b['matricule_cnam'], $q) !== false;
}));
$attente = count(array_filter($liste, fn($b) => $b['statut_validation'] === 'EN_ATTENTE'));
$filtre = $q !== '' || $filtreStatut !== '' || $filtreLien !== '';
?>
<div class="page-header cnam-admin-head">
  <div>
    <h1 class="page-title">Bénéficiaires</h1>
    <p class="page-subtitle">CNAM · vérifiez chaque rattachement avec son justificatif avant qu’il puisse recevoir un remboursement.</p>
  </div>
  <a href="index.php?page=admin-cnam" class="btn-custom btn-custom-light text-decoration-none"><i class="bi bi-activity" aria-hidden="true"></i> Suivi CNAM</a>
</div>

<?php if (isset($_SESSION['flash'])): ?><div class="alert alert-<?= e($_SESSION['flash']['type']) ?>" role="status"><?= e($_SESSION['flash']['message']) ?></div><?php unset($_SESSION['flash']); endif; ?>

<div class="row g-4 mb-4">
  <div class="col-12 col-sm-4">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">Bénéficiaires</span><span class="stat-icone stat-rouge"><i class="bi bi-people" aria-hidden="true"></i></span></div>
      <div class="stat-value"><?= count($liste) ?></div>
    </div>
  </div>
  <div class="col-12 col-sm-4">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">À vérifier</span><span class="stat-icone stat-jaune"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span></div>
      <div class="stat-value"><?= $attente ?></div>
    </div>
  </div>
  <div class="col-12 col-sm-4">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">Validés</span><span class="stat-icone stat-gris"><i class="bi bi-patch-check" aria-hidden="true"></i></span></div>
      <div class="stat-value"><?= count(array_filter($liste, fn($b) => $b['statut_validation'] === 'VALIDE')) ?></div>
    </div>
  </div>
</div>

<section class="table-card-custom" aria-label="Rattachements des bénéficiaires">
  <form method="get" action="index.php" class="table-header-control transport-filter cnam-filter" novalidate>
    <input type="hidden" name="page" value="admin-beneficiaires">
    <div class="transport-filter-field">
      <label for="q" class="form-label-custom">Rechercher</label>
      <input class="form-control-custom" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom ou matricule…" maxlength="80">
    </div>
    <div class="transport-filter-field">
      <label for="statut" class="form-label-custom">Statut</label>
      <select class="form-select-custom" id="statut" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (['EN_ATTENTE', 'VALIDE', 'REFUSE'] as $s): ?><option value="<?= e($s) ?>" <?= $filtreStatut === $s ? 'selected' : '' ?>><?= e(cnam_validation_label($s)) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="transport-filter-field">
      <label for="lien" class="form-label-custom">Lien de parenté</label>
      <select class="form-select-custom" id="lien" name="lien">
        <option value="">Tous</option>
        <?php foreach (['SOI', 'CONJOINT', 'ENFANT', 'PARENT', 'AUTRE'] as $l): ?><option value="<?= e($l) ?>" <?= $filtreLien === $l ? 'selected' : '' ?>><?= e(cnam_lien_label($l)) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="transport-filter-actions">
      <button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button>
      <?php if ($filtre): ?><a href="index.php?page=admin-beneficiaires" class="btn-custom btn-custom-light text-decoration-none">Effacer</a><?php endif; ?>
    </div>
  </form>

  <?php if (!$visibles): ?>
    <p class="poste-empty"><?= $liste ? 'Aucun bénéficiaire ne correspond à ce filtre.' : 'Aucun bénéficiaire enregistré.' ?></p>
  <?php else: ?>
  <div class="table-responsive" tabindex="0" role="region" aria-label="Tableau des bénéficiaires">
    <table class="table-custom">
      <thead><tr><th scope="col">Bénéficiaire</th><th scope="col">Parenté</th><th scope="col">Naissance</th><th scope="col">Statut</th><th scope="col">Justificatifs</th><th scope="col">Décision</th></tr></thead>
      <tbody>
      <?php foreach ($visibles as $b): $pieces = $documentsParBeneficiaire[(int) $b['id_beneficiaire']] ?? []; ?>
        <tr>
          <td><strong><?= e($b['prenom'].' '.$b['nom']) ?><small class="cnam-sub">Assuré <bdi><?= e($b['matricule_cnam']) ?></bdi></small></strong></td>
          <td><?= e(cnam_lien_label($b['lien_parente'])) ?></td>
          <td><?= e(date('d/m/Y', strtotime($b['date_naissance']))) ?></td>
          <td><span class="cnam-badge cs-<?= e(cnam_validation_tone($b['statut_validation'])) ?>"><?= e(cnam_validation_label($b['statut_validation'])) ?></span></td>
          <td>
            <?php if ($pieces): ?>
              <ul class="cnam-docs">
                <?php foreach ($pieces as $piece): ?><li class="cnam-doc-ligne"><a class="cnam-doc" href="<?= e(cnam_doc_url($piece, true)) ?>" target="_blank" rel="noopener" title="Ouvrir dans un nouvel onglet"><i class="bi bi-eye" aria-hidden="true"></i><span><?= e($piece['nom_original']) ?></span></a><a class="cnam-doc cnam-doc-dl" href="<?= e(cnam_doc_url($piece, false)) ?>" download aria-label="Télécharger <?= e($piece['nom_original']) ?>" title="Télécharger"><i class="bi bi-download" aria-hidden="true"></i></a></li><?php endforeach; ?>
              </ul>
            <?php else: ?>—<?php endif; ?>
          </td>
          <td>
            <?php if ($peutTraiter && $b['statut_validation']==='EN_ATTENTE' && $b['lien_parente']!=='SOI'): ?>
              <div class="cnam-actions">
                <form method="post" action="index.php?page=cnam-valider-beneficiaire"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_beneficiaire" value="<?= e($b['id_beneficiaire']) ?>"><input type="hidden" name="statut" value="VALIDE"><button class="btn-custom btn-custom-success btn-custom-sm" type="submit"><i class="bi bi-check-lg" aria-hidden="true"></i> Valider</button></form>
                <form method="post" action="index.php?page=cnam-valider-beneficiaire"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_beneficiaire" value="<?= e($b['id_beneficiaire']) ?>"><input type="hidden" name="statut" value="REFUSE"><button class="btn-custom btn-custom-light btn-custom-refuse btn-custom-sm" type="submit">Refuser</button></form>
              </div>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
