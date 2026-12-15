<div class="workspace-band" aria-hidden="true"></div>
<aside class="workspace-sidebar" data-module="poste">
<a class="workspace-crumb" href="index.php?page=home#stop-poste"><?= et_icon('arrow-left') ?> <?= e(t('scene.return')) ?></a>
<div class="workspace-module"><span class="workspace-module-icon"><?= et_icon('mail') ?></span><p class="workspace-module-name"><?= e(t('poste.nom')) ?></p></div>
<?php if ($utilisateur): ?><div class="sidebar-person"><?= et_icon('user') ?><div><strong><?= e(trim(($utilisateur['prenom'] ?? '') . ' ' . $utilisateur['nom'])) ?></strong><small><?= e($utilisateur['email']) ?></small></div></div><?php endif; ?>
<nav aria-label="<?= e(t('poste.services_postaux')) ?>">
<?php
$poste = (require __DIR__ . '/../../../modules.php')['poste'];
$pageActive = $currentPage;
if (in_array($currentPage, ['declarer-envoi', 'recu-colis', 'historique-colis'], true)) {
    $pageActive = 'mes-colis';
}
foreach ($poste['pages'] as $i => $route):
?>
    <a href="<?= e(frontUrl($route)) ?>" <?= $pageActive === $route ? 'aria-current="page"' : '' ?>>
        <span class="guichet-no" aria-hidden="true">0<?= $i + 1 ?></span>
        <?= e(t($poste['services'][$i])) ?>
    </a>
<?php endforeach; ?>
</nav><a class="sidebar-logout" href="index.php?page=module&amp;id=poste"><?= et_icon('arrow-left') ?> <?= e(t('poste.retour')) ?></a>
</aside>
