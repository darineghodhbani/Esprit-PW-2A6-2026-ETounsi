<?php
require_once __DIR__ . '/../includes/icons.php';
$intro = tr('Pièces, reçus et récépissés de tous vos services, au même endroit. Ouvrez-les dans le navigateur ou téléchargez-les.',
    'الوثائق والوصولات من كل المصالح في مكان واحد. افتحها في المتصفح أو نزّلها.');
require __DIR__ . '/../poste/page-heading.php';
$noms = ['cnam' => tr('CNAM', 'الكنام'), 'municipalite' => tr('Municipalité', 'البلدية'), 'finances' => tr('Finances', 'المالية'), 'poste' => tr('La Poste', 'البريد')];
$icones = ['cnam' => 'heart-pulse', 'municipalite' => 'landmark', 'finances' => 'receipt', 'poste' => 'mail'];
?>
<div class="poste-section coffre">
    <form class="coffre-recherche" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="mes-documents">
        <?php if ($module !== ''): ?><input type="hidden" name="module" value="<?= e($module) ?>"><?php endif; ?>
        <label for="coffre-q" class="sr-only"><?= e(tr('Rechercher un document', 'البحث عن وثيقة')) ?></label>
        <input id="coffre-q" name="q" type="search" value="<?= e($q) ?>" maxlength="80" placeholder="<?= e(tr('Référence, numéro, nom…', 'مرجع، رقم، اسم…')) ?>" data-validate="max:80">
        <button class="button button-dark" type="submit"><?= et_icon('search') ?> <?= e(tr('Rechercher', 'بحث')) ?></button>
        <?php if ($q !== ''): ?><a class="button button-light" href="index.php?page=mes-documents<?= $module !== '' ? '&amp;module=' . e($module) : '' ?>"><?= e(tr('Effacer', 'مسح')) ?></a><?php endif; ?>
    </form>

    <p class="coffre-compte" role="status"><?= count($documents) ?> <?= e(tr('document(s)', 'وثيقة')) ?><?= $module !== '' ? ' · ' . e($noms[$module]) : '' ?><?= $q !== '' ? ' · « ' . e($q) . ' »' : '' ?></p>

    <?php if (!$documents): ?>
        <section class="content-panel coffre-vide">
            <p><?= e($total === 0
                ? tr('Votre coffre-fort est vide pour l’instant. Vos pièces CNAM, récépissés municipaux, reçus d’impôt et reçus de colis apparaîtront ici automatiquement.', 'خزنتك فارغة حاليًا. ستظهر هنا تلقائيًا وثائق الكنام ووصولات البلدية والأداءات والطرود.')
                : tr('Aucun document ne correspond à cette recherche.', 'لا توجد وثيقة تطابق هذا البحث.')) ?></p>
        </section>
    <?php else: ?>
    <ul class="coffre-liste">
        <?php foreach ($documents as $d): ?>
        <li class="coffre-doc" data-module="<?= e($d['module']) ?>">
            <span class="coffre-doc-icone" aria-hidden="true"><?= et_icon($icones[$d['module']]) ?></span>
            <div class="coffre-doc-texte">
                <p class="coffre-doc-titre"><?= e($d['titre']) ?></p>
                <p class="coffre-doc-meta"><span class="coffre-doc-module"><?= e($noms[$d['module']]) ?></span> · <time datetime="<?= e($d['date']->format('c')) ?>"><?= e($d['date']->format('d/m/Y')) ?></time><?= $d['detail'] !== '' ? ' · <span>' . e($d['detail']) . '</span>' : '' ?></p>
            </div>
            <div class="coffre-doc-actions">
                <?php if ($d['ouvrir']): ?><a class="button button-light" href="<?= e($d['ouvrir']) ?>"<?= $d['telecharger'] ? ' target="_blank" rel="noopener"' : '' ?>><?= e(tr('Ouvrir', 'فتح')) ?><span class="sr-only"> <?= e($d['titre']) ?><?= $d['telecharger'] ? ' ' . e(tr('(nouvel onglet)', '(علامة تبويب جديدة)')) : '' ?></span></a><?php endif; ?>
                <?php if ($d['telecharger']): ?><a class="button button-dark" href="<?= e($d['telecharger']) ?>" download><?= e(tr('Télécharger', 'تنزيل')) ?><span class="sr-only"> <?= e($d['titre']) ?></span></a><?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
