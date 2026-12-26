<?php
// filtres d’affichage (lecture seule) sur les dossiers déjà chargés
$q = trim((string) ($_GET['q'] ?? ''));
$filtreStatut = in_array($_GET['statut'] ?? '', ['EN_ATTENTE', 'A_COMPLETER', 'VALIDE', 'REFUSE'], true) ? $_GET['statut'] : '';
$visibles = array_values(array_filter($assures, function ($a) use ($q, $filtreStatut) {
    if ($filtreStatut !== '' && ($a['statut_dossier'] ?? 'VALIDE') !== $filtreStatut) return false;
    $texte = implode(' ', [$a['prenom'], $a['nom'], $a['matricule_cnam'], $a['email'], $a['filiere_soins'], $a['telephone']]);
    return $q === '' || mb_stripos($texte, $q) !== false;
}));
$compter = fn(string $s) => count(array_filter($assures, fn($a) => ($a['statut_dossier'] ?? 'VALIDE') === $s));
$filtre = $q !== '' || $filtreStatut !== '';
?>
<div class="page-header cnam-admin-head">
  <div>
    <h1 class="page-title">Dossiers des assurés</h1>
    <p class="page-subtitle">CNAM · vérifiez les pièces de chaque nouveau dossier avant de l’ouvrir aux bénéficiaires et aux remboursements.</p>
  </div>
  <a href="index.php?page=admin-cnam" class="btn-custom btn-custom-light text-decoration-none"><i class="bi bi-activity" aria-hidden="true"></i> Suivi CNAM</a>
</div>

<?php if (isset($_SESSION['flash'])): ?><div class="alert alert-<?= e($_SESSION['flash']['type']) ?>" role="status"><?= e($_SESSION['flash']['message']) ?></div><?php unset($_SESSION['flash']); endif; ?>

<div class="row g-4 mb-4">
  <?php foreach ([['À vérifier', 'EN_ATTENTE', 'bi-hourglass-split', 'stat-jaune'], ['À compléter', 'A_COMPLETER', 'bi-file-earmark-plus', 'stat-rouge'], ['Validés', 'VALIDE', 'bi-patch-check', 'stat-gris']] as [$label, $code, $icone, $ton]): ?>
  <div class="col-12 col-sm-4">
    <a class="card card-stat text-decoration-none" href="index.php?page=admin-assures&amp;statut=<?= e($code) ?>">
      <div class="card-header"><span class="stat-label"><?= e($label) ?></span><span class="stat-icone <?= e($ton) ?>"><i class="bi <?= e($icone) ?>" aria-hidden="true"></i></span></div>
      <div class="stat-value"><?= $compter($code) ?></div>
    </a>
  </div>
  <?php endforeach; ?>
</div>

<section class="table-card-custom" aria-label="Dossiers des assurés">
  <form method="get" action="index.php" class="table-header-control transport-filter cnam-filter" novalidate>
    <input type="hidden" name="page" value="admin-assures">
    <div class="transport-filter-field">
      <label for="q" class="form-label-custom">Rechercher</label>
      <input class="form-control-custom" id="q" name="q" value="<?= e($q) ?>" placeholder="Nom, matricule, email…" maxlength="80">
    </div>
    <div class="transport-filter-field">
      <label for="statut" class="form-label-custom">Statut du dossier</label>
      <select class="form-select-custom" id="statut" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (['EN_ATTENTE', 'A_COMPLETER', 'VALIDE', 'REFUSE'] as $s): ?><option value="<?= e($s) ?>" <?= $filtreStatut === $s ? 'selected' : '' ?>><?= e(cnam_dossier_label($s)) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="transport-filter-actions">
      <button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button>
      <?php if ($filtre): ?><a href="index.php?page=admin-assures" class="btn-custom btn-custom-light text-decoration-none">Effacer</a><?php endif; ?>
    </div>
    <span class="cnam-count ms-auto"><?= count($visibles) ?> dossier(s)</span>
  </form>

  <?php if (!$visibles): ?>
    <p class="poste-empty"><?= $assures ? 'Aucun dossier ne correspond à cette recherche.' : 'Aucun dossier CNAM n’est enregistré.' ?></p>
  <?php else: ?>
  <div class="table-responsive" tabindex="0" role="region" aria-label="Tableau des assurés">
    <table class="table-custom cnam-dossiers-table">
      <thead><tr><th scope="col">Assuré</th><th scope="col">Matricule</th><th scope="col">Situation · coordonnées</th><th scope="col">Pièces</th><th scope="col">Statut</th><th scope="col">Décision</th></tr></thead>
      <tbody>
      <?php foreach ($visibles as $a):
        $statut = $a['statut_dossier'] ?? 'VALIDE';
        $pieces = $piecesParDossier[(int) $a['id_assure']] ?? [];
        $aTraiter = in_array($statut, ['EN_ATTENTE', 'A_COMPLETER'], true);
        $idForm = 'decision-dossier-' . (int) $a['id_assure'];
      ?>
        <tr>
          <td><strong><?= e(trim($a['prenom'].' '.$a['nom'])) ?><small class="cnam-sub"><bdi><?= e($a['email']) ?></bdi></small></strong></td>
          <td><bdi class="cnam-ref"><?= e($a['matricule_cnam']) ?></bdi><?php if (!empty($a['date_depot_dossier'])): ?><small class="cnam-sub">Déposé le <?= e(date('d/m/Y H:i', strtotime($a['date_depot_dossier']))) ?></small><?php endif; ?></td>
          <td><?= e(cnam_activite_label($a['type_activite'] ?? null)) ?><small class="cnam-sub"><?= e($a['filiere_soins']) ?> · <bdi><?= e($a['telephone']) ?></bdi></small><small class="cnam-sub"><?= e($a['adresse']) ?></small></td>
          <td>
            <?php if ($pieces): ?>
              <ul class="cnam-docs cnam-docs-col">
                <?php foreach ($pieces as $piece): ?>
                <li class="cnam-doc-ligne">
                  <a class="cnam-doc" href="<?= e(cnam_doc_url($piece, true)) ?>" target="_blank" rel="noopener" title="Ouvrir <?= e($piece['nom_original']) ?> dans un nouvel onglet"><i class="bi bi-eye" aria-hidden="true"></i><span><?= e(cnam_piece_label($piece['type_document'])) ?></span> <small><?= e(number_format($piece['taille']/1024,0)) ?> Ko</small></a>
                  <a class="cnam-doc cnam-doc-dl" href="<?= e(cnam_doc_url($piece, false)) ?>" download aria-label="Télécharger <?= e($piece['nom_original']) ?>" title="Télécharger"><i class="bi bi-download" aria-hidden="true"></i></a>
                </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?><span class="cnam-sub">Dossier antérieur, sans pièce.</span><?php endif; ?>
          </td>
          <td><span class="cnam-badge cs-<?= e(cnam_dossier_tone($statut)) ?>"><?= e(cnam_dossier_label($statut)) ?></span>
            <?php if (!empty($a['motif_dossier'])): ?><small class="cnam-sub cnam-motif-admin"><?= e($a['motif_dossier']) ?></small><?php endif; ?>
            <a class="cnam-lien-historique" href="index.php?page=admin-historique-cnam&amp;id=<?= (int) $a['id_assure'] ?>"><i class="bi bi-clock-history" aria-hidden="true"></i> Historique</a></td>
          <td>
            <?php if ($aTraiter): ?>
              <form method="post" action="index.php?page=cnam-decision-dossier" class="cnam-dossier-decision" id="<?= e($idForm) ?>">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_assure" value="<?= (int) $a['id_assure'] ?>">
                <label class="form-label-custom" for="<?= e($idForm) ?>-statut">Décision</label>
                <select class="form-select-custom" id="<?= e($idForm) ?>-statut" name="statut" required data-validate="required">
                  <option value="">Choisir</option>
                  <option value="VALIDE">Valider le dossier</option>
                  <option value="A_COMPLETER">Demander des pièces</option>
                  <option value="REFUSE">Refuser</option>
                </select>
                <label class="form-label-custom" for="<?= e($idForm) ?>-motif">Pièces manquantes ou motif</label>
                <textarea class="form-control-custom" id="<?= e($idForm) ?>-motif" name="motif" rows="2" maxlength="500" placeholder="Ex. : CIN illisible, ajoutez le verso." data-validate="text|min:3|max:500|requisSi:<?= e($idForm) ?>-statut=A_COMPLETER|requisSi:<?= e($idForm) ?>-statut=REFUSE"></textarea>
                <?php if ($statut === 'A_COMPLETER'): ?><small class="cnam-sub">En attente des pièces du citoyen.</small><?php endif; ?>
                <button class="btn-custom btn-custom-primary btn-custom-sm" type="submit"><i class="bi bi-check2-square" aria-hidden="true"></i> Enregistrer</button>
              </form>
            <?php else: ?>
              <span class="cnam-sub"><?= !empty($a['date_decision_dossier']) ? 'Traité le ' . e(date('d/m/Y', strtotime($a['date_decision_dossier']))) : '—' ?></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</section>
