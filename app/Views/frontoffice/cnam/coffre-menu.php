<?php
$coffreModules = ['' => [tr('Tous mes documents', 'كل وثائقي'), 'file'], 'cnam' => [tr('CNAM', 'الكنام'), 'heart-pulse'],
    'municipalite' => [tr('Municipalité', 'البلدية'), 'landmark'], 'finances' => [tr('Recette des Finances', 'القباضة المالية'), 'receipt'],
    'poste' => [tr('La Poste', 'البريد'), 'mail']];
$coffreActif = $module ?? '';
?>
<div class="workspace-band" aria-hidden="true"></div>
<aside class="workspace-sidebar" data-module="coffre">
    <a class="workspace-crumb" href="index.php?page=home"><?= et_icon('arrow-left') ?> <?= e(t('scene.return')) ?></a>
    <div class="workspace-module"><span class="workspace-module-icon"><?= et_icon('shield-check') ?></span><p class="workspace-module-name"><?= e(tr('Mon coffre-fort', 'خزنتي')) ?></p></div>
    <?php if ($utilisateur): ?><div class="sidebar-person"><?= et_icon('user') ?><div><strong><?= e(trim(($utilisateur['prenom'] ?? '') . ' ' . $utilisateur['nom'])) ?></strong><small><?= e($utilisateur['email']) ?></small></div></div><?php endif; ?>
    <nav aria-label="<?= e(tr('Filtrer par service', 'تصفية حسب المصلحة')) ?>">
        <?php foreach ($coffreModules as $code => [$libelle, $icone]): $n = $code === '' ? ($total ?? 0) : ($compteurs[$code] ?? 0); ?>
            <a href="index.php?page=mes-documents<?= $code !== '' ? '&amp;module=' . e($code) : '' ?>" <?= $coffreActif === $code ? 'aria-current="page"' : '' ?>><span class="coffre-menu-icone" aria-hidden="true"><?= et_icon($icone) ?></span> <?= e($libelle) ?> <span class="coffre-menu-n"><bdi><?= (int) $n ?></bdi></span></a>
        <?php endforeach; ?>
    </nav>
    <a class="sidebar-logout" href="index.php?page=profile"><?= et_icon('arrow-left') ?> <?= e(tr('Retour à mon compte', 'العودة إلى حسابي')) ?></a>
</aside>
