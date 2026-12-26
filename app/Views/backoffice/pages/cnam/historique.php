<?php
$statut = $assure['statut_dossier'] ?? 'VALIDE';
$icones = ['sent' => 'bi-send', 'ok' => 'bi-check2-circle', 'todo' => 'bi-file-earmark-plus', 'off' => 'bi-x-circle',
    'study' => 'bi-hourglass-split', 'paid' => 'bi-cash-coin', 'draft' => 'bi-dash-circle'];
?>
<div class="page-header cnam-admin-head">
  <div>
    <h1 class="page-title">Historique du dossier <bdi class="cnam-ref"><?= e($assure['matricule_cnam']) ?></bdi></h1>
    <p class="page-subtitle"><?= e(trim($assure['prenom'] . ' ' . $assure['nom'])) ?> · <bdi><?= e($assure['email']) ?></bdi> ·
      <span class="cnam-badge cs-<?= e(cnam_dossier_tone($statut)) ?>"><?= e(cnam_dossier_label($statut)) ?></span></p>
  </div>
  <a href="index.php?page=admin-assures" class="btn-custom btn-custom-light text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> Dossiers des assurés</a>
</div>

<section class="table-card-custom" aria-label="Chronologie du dossier">
  <?php if (!$evenements): ?>
    <p class="poste-empty">Aucun événement enregistré pour ce dossier.</p>
  <?php else: ?>
  <p class="cnam-count"><?= count($evenements) ?> événement(s), du plus récent au plus ancien.</p>
  <ol class="cnam-chrono-admin">
    <?php foreach ($evenements as $ev): ?>
    <li class="is-<?= e($ev['ton']) ?>">
      <span class="cnam-chrono-icone" aria-hidden="true"><i class="bi <?= e($icones[$ev['ton']] ?? 'bi-dot') ?>"></i></span>
      <div>
        <p class="cnam-chrono-titre"><?= e($ev['titre']) ?></p>
        <?php if (!empty($ev['detail'])): ?><p class="cnam-chrono-detail"><?= e($ev['detail']) ?></p><?php endif; ?>
        <p class="cnam-sub"><time datetime="<?= e($ev['date']->format('c')) ?>"><?= e($ev['date']->format($ev['heure'] ? 'd/m/Y · H:i' : 'd/m/Y')) ?></time> · <?= e($ev['acteur']) ?></p>
      </div>
    </li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>
</section>
