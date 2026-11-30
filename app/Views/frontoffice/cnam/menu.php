<div class="workspace-band" aria-hidden="true"></div>
<aside class="workspace-sidebar" data-module="cnam">
    <a class="workspace-crumb" href="index.php?page=home#stop-cnam"><?= et_icon('arrow-left') ?> <?= e(t('scene.return')) ?></a>
    <div class="workspace-module"><span class="workspace-module-icon"><?= et_icon('heart-pulse') ?></span><p class="workspace-module-name"><?= e(tr('CNAM','الصندوق الوطني للتأمين على المرض')) ?></p></div>
    <?php if ($utilisateur): ?><div class="sidebar-person"><?= et_icon('user') ?><div><strong><?= e(trim(($utilisateur['prenom']??'').' '.$utilisateur['nom'])) ?></strong><small><?= e($utilisateur['email']) ?></small></div></div><?php endif; ?>
    <nav aria-label="<?= e(tr('Services CNAM','خدمات الصندوق')) ?>">
        <?php $guichet = 0; foreach (['mon-dossier'=>tr('Mon dossier','ملفي'),'mes-beneficiaires'=>tr('Mes bénéficiaires','المستفيدون'),'mes-remboursements'=>tr('Mes remboursements','استرجاع مصاريفي')] as $route=>$libelle): $guichet++; ?>
            <a href="index.php?page=<?= e($route) ?>" <?= $currentPage===$route?'aria-current="page"':'' ?>><span class="guichet-no" aria-hidden="true">0<?= $guichet ?></span> <?= e($libelle) ?></a>
        <?php endforeach; ?>
    </nav>
    <a class="sidebar-logout" href="index.php?page=module&amp;id=cnam"><?= et_icon('arrow-left') ?> <?= e(tr('Retour à la CNAM','العودة إلى الصندوق')) ?></a>
</aside>
