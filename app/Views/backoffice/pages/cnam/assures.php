<?php
// filtre d’affichage (lecture seule) sur les dossiers déjà chargés
$q = trim((string) ($_GET['q'] ?? ''));
$visibles = $q === '' ? $assures : array_values(array_filter($assures, function ($a) use ($q) {
    $texte = implode(' ', [$a['prenom'], $a['nom'], $a['matricule_cnam'], $a['email'], $a['filiere_soins'], $a['telephone']]);
    return mb_stripos($texte, $q) !== false;
}));
?>
<div class="page-header cnam-admin-head">
  <div>
    <h1 class="page-title">Dossiers des assurés</h1>
    <p class="page-subtitle">CNAM · chaque dossier relie un compte E-Tounsi à son matricule, sa filière de soins et ses coordonnées.</p>
  </div>
  <a href="index.php?page=admin-cnam" class="btn-custom btn-custom-light text-decoration-none"><i class="bi bi-activity" aria-hidden="true"></i> Suivi CNAM</a>
</div>

<section class="table-card-custom" aria-label="Dossiers des assurés">
  <form method="get" action="index.php" class="table-header-control transport-filter cnam-filter" novalidate>
    <input type="hidden" name="page" value="admin-assures">
    <div class="transport-filter-field">
      <label for="q" class="form-label-custom">Rechercher</label>
      <input class="form-control-custom" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, matricule, email…" maxlength="80">
    </div>
    <div class="transport-filter-actions">
      <button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button>
      <?php if ($q !== ''): ?><a href="index.php?page=admin-assures" class="btn-custom btn-custom-light text-decoration-none">Effacer</a><?php endif; ?>
    </div>
    <span class="cnam-count ms-auto"><?= count($visibles) ?> dossier(s)</span>
  </form>

  <?php if (!$visibles): ?>
    <p class="poste-empty"><?= $assures ? 'Aucun dossier ne correspond à cette recherche.' : 'Aucun dossier CNAM n’est enregistré.' ?></p>
  <?php else: ?>
  <div class="table-responsive" tabindex="0" role="region" aria-label="Tableau des assurés">
    <table class="table-custom">
      <thead><tr><th scope="col">Assuré</th><th scope="col">Matricule</th><th scope="col">Filière</th><th scope="col">Téléphone</th><th scope="col">Adresse</th></tr></thead>
      <tbody>
      <?php foreach ($visibles as $a): ?>
        <tr>
          <td><strong><?= e(trim($a['prenom'].' '.$a['nom'])) ?><small class="cnam-sub"><bdi><?= e($a['email']) ?></bdi></small></strong></td>
          <td><bdi class="cnam-ref"><?= e($a['matricule_cnam']) ?></bdi></td>
          <td><?= e($a['filiere_soins']) ?></td>
          <td><bdi><?= e($a['telephone']) ?></bdi></td>
          <td><?= e($a['adresse']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
