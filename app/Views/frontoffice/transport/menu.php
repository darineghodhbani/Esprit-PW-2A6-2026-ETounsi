<div class="workspace-band" aria-hidden="true"></div>
<aside class="workspace-sidebar" data-module="transport">
    <a class="workspace-crumb" href="index.php?page=home#stop-transport"><?= et_icon('arrow-left') ?> <?= e(t('scene.return')) ?></a>
    <div class="workspace-module"><span class="workspace-module-icon"><?= et_icon('bus-front') ?></span><p class="workspace-module-name"><?= e(tr('Bureau de transport', 'مكتب النقل')) ?></p></div>
    <?php if ($utilisateur): ?><div class="sidebar-person"><?= et_icon('user') ?><div><strong><?= e(trim(($utilisateur['prenom'] ?? '') . ' ' . $utilisateur['nom'])) ?></strong><small><?= e($utilisateur['email']) ?></small></div></div><?php endif; ?>
    <nav aria-label="<?= e(tr('Services de transport', 'خدمات النقل')) ?>">
        <a href="index.php?page=lignes-transport" <?= $currentPage === 'lignes-transport' ? 'aria-current="page"' : '' ?>><span class="guichet-no" aria-hidden="true">01</span> <?= e(t('service.transport.lignes')) ?></a>
        <a href="index.php?page=stations-transport" <?= $currentPage === 'stations-transport' ? 'aria-current="page"' : '' ?>><span class="guichet-no" aria-hidden="true">02</span> <?= e(t('service.transport.stations')) ?></a>
        <a href="index.php?page=carte-transport" <?= $currentPage === 'carte-transport' ? 'aria-current="page"' : '' ?>><span class="guichet-no" aria-hidden="true">03</span> <?= e(t('service.transport.carte')) ?></a>
        <a href="index.php?page=abonnements-transport" <?= in_array($currentPage, ['abonnements-transport', 'abonnement-transport', 'abonnement-transport-nouveau'], true) ? 'aria-current="page"' : '' ?>><span class="guichet-no" aria-hidden="true">04</span> <?= e(t('service.transport.abonnements')) ?></a>
    </nav>
    <a class="sidebar-logout" href="index.php?page=module&amp;id=transport"><?= et_icon('arrow-left') ?> <?= e(tr('Retour au bureau de transport', 'العودة إلى مكتب النقل')) ?></a>
</aside>
