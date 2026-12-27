<?php require_once dirname(__DIR__) . '/includes/icons.php'; ?>
<div class="workspace-band" aria-hidden="true"></div>
<aside class="workspace-sidebar" data-module="municipalite">
  <a class="workspace-crumb" href="index.php?page=home#stop-municipalite"><?= et_icon('arrow-left') ?> <?= e(t('scene.return')) ?></a>
  <div class="workspace-module">
    <span class="workspace-module-icon"><?= et_icon('landmark') ?></span>
    <p class="workspace-module-name"><?= e(tr('Municipalité', 'البلدية')) ?></p>
  </div>
  <?php if ($utilisateur): ?><div class="sidebar-person"><?= et_icon('user') ?><div><strong><?= e(trim(($utilisateur['prenom'] ?? '').' '.$utilisateur['nom'])) ?></strong><small><?= e($utilisateur['email']) ?></small></div></div><?php endif; ?>
  <nav aria-label="Services municipaux">
    <?php $guichet = 0; foreach ([
      'municipalite-services' => 'Démarches municipales',
      'municipalite-rendez-vous' => 'Prendre un rendez-vous',
      'municipalite-documents' => 'Mes documents',
      'municipalite-suivi' => 'Mes demandes et notifications'
    ] as $route => $libelle): $guichet++; ?>
      <a href="index.php?page=<?= e($route) ?>" <?= $currentPage === $route ? 'aria-current="page"' : '' ?>><span class="guichet-no" aria-hidden="true">0<?= $guichet ?></span> <?= e($libelle) ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="sidebar-logout" href="index.php?page=module&amp;id=municipalite"><?= et_icon('arrow-left') ?> Retour à la Municipalité</a>
</aside>
