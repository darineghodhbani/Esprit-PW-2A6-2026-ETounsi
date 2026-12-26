<?php
require_once __DIR__ . '/../includes/icons.php';
$intro=tr('Gérez le titulaire et les membres rattachés à votre dossier CNAM.','أدر المؤمن الرئيسي وأفراد العائلة المرتبطين بملفك.');
require __DIR__ . '/../poste/page-heading.php';
?>
<div class="poste-section">
    <?php if (isset($_SESSION['flash'])): ?><p class="alert alert-<?= e($_SESSION['flash']['type']==='danger'?'error':'success') ?>" role="status"><?= e($_SESSION['flash']['message']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <?php if (($statutDossier ?? null) !== null && $statutDossier !== 'VALIDE'): ?>
    <section class="cnam-dossier-etat is-<?= e(cnam_dossier_tone($statutDossier)) ?>"><div class="cnam-dossier-etat-tete"><h2><?= e(tr('Dossier pas encore validé','الملف غير مُصادَق عليه بعد')) ?></h2><span class="status-badge" data-statut="<?= e($statutDossier) ?>"><?= e(cnam_dossier_label($statutDossier)) ?></span></div>
        <p><?= e(tr('Vous pourrez rattacher des bénéficiaires et demander des remboursements après la validation de votre dossier par la CNAM.','يمكنك إضافة المستفيدين وطلب الاسترجاع بعد مصادقة الصندوق على ملفّك.')) ?></p>
        <a class="button button-dark" href="index.php?page=mon-dossier"><?= e(tr('Voir mon dossier','عرض ملفّي')) ?></a></section>
    <?php else: ?>
    <div class="poste-actions"><a class="button button-dark" href="index.php?page=beneficiaire-form"><?= e(tr('Ajouter un bénéficiaire','إضافة مستفيد')) ?></a><a class="button button-light" href="index.php?page=remboursement-form"><?= e(tr('Nouvelle demande','طلب جديد')) ?></a></div>
    <?php if (!empty($extraitsProposes)): ?>
    <section class="cnam-extraits" aria-labelledby="cnam-extraits-titre">
        <h2 id="cnam-extraits-titre"><?= e(tr('Proposé par la Municipalité','مقترح من البلدية')) ?></h2>
        <p><?= e(tr('La Municipalité vous a délivré ces extraits de naissance. Rattachez la personne en un clic : le formulaire est déjà rempli et l’extrait sert de justificatif.','سلّمتك البلدية مضامين الولادة التالية. أضف الشخص بنقرة واحدة: الاستمارة معبّأة والمضمون يُعتمد كوثيقة إثبات.')) ?></p>
        <ul>
        <?php foreach ($extraitsProposes as $x): ?>
            <li>
                <span class="cnam-extrait-icone" aria-hidden="true"><?= et_icon('user') ?></span>
                <span class="cnam-extrait-texte"><strong><?= e($x['prenom'] . ' ' . $x['nom']) ?></strong>
                    <small><?= e(tr('Né(e) le','تاريخ الولادة')) ?> <bdi><?= e(date('d/m/Y', strtotime($x['date_naissance']))) ?></bdi><?= $x['lieu'] !== '' ? ' · ' . e($x['lieu']) : '' ?><?= $x['lien'] === 'ENFANT' ? ' · ' . e(tr('vous êtes inscrit(e) comme parent','أنت مسجّل(ة) كوليّ')) : '' ?></small></span>
                <a class="button button-dark" href="index.php?page=beneficiaire-form&amp;extrait=<?= (int) $x['id_document'] ?>"><?= e(tr('Rattacher','إضافة')) ?><span class="sr-only"> <?= e($x['prenom'] . ' ' . $x['nom']) ?></span></a>
            </li>
        <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
    <?php endif; ?>
    <?php if (!$liste): ?><section class="content-panel"><p><?= e(tr('Créez d’abord votre dossier CNAM.','أنشئ ملفّك لدى الصندوق أولًا.')) ?></p><a class="button button-dark" href="index.php?page=mon-dossier"><?= e(tr('Créer mon dossier','إنشاء ملفّي')) ?></a></section>
    <?php else: ?><div class="table-scroll" role="region" aria-label="<?= e(tr('Mes bénéficiaires','المستفيدون')) ?>" tabindex="0"><table class="table poste-history-table"><thead><tr><th><?= e(tr('Nom','الاسم')) ?></th><th><?= e(tr('Date de naissance','تاريخ الميلاد')) ?></th><th><?= e(tr('Lien','الصلة')) ?></th><th><?= e(tr('Validation','التثبت')) ?></th><th><?= e(tr('Documents','الوثائق')) ?></th><th><?= e(tr('Actions','الإجراءات')) ?></th></tr></thead><tbody>
    <?php foreach ($liste as $b): $docs=$documentsParBeneficiaire[(int)$b['id_beneficiaire']]??[]; ?>
        <tr><th scope="row"><?= e($b['prenom'].' '.$b['nom']) ?></th><td><?= e(date('d/m/Y',strtotime($b['date_naissance']))) ?></td><td><?= e(cnam_lien_label($b['lien_parente'])) ?></td><td><span class="status-badge" data-statut="<?= e($b['statut_validation']) ?>"><?= e(cnam_validation_label($b['statut_validation'])) ?></span></td><td><?php foreach ($docs as $doc): ?><a href="<?= e(cnam_doc_url($doc, true)) ?>" target="_blank" rel="noopener"><?= e($doc['nom_original']) ?></a> <span class="cnam-doc-actions"><a href="<?= e(cnam_doc_url($doc, false)) ?>" download><?= e(tr('Télécharger','تنزيل')) ?></a></span><?php if (!empty($doc['municipal_type_document'])): ?><br><small><?= e(tr('Lié à la Municipalité','مرتبط بالبلدية')) ?> : <?= e($doc['municipal_type_document'].' · '.str_replace('_',' ',$doc['municipal_statut'])) ?></small><?php endif; ?><br><?php endforeach; ?><?php if (!$docs): ?>—<?php endif; ?></td><td><?php if ($b['lien_parente']!=='SOI' && $b['statut_validation']!=='VALIDE'): ?><div class="poste-actions"><a class="button button-light" href="index.php?page=beneficiaire-form&amp;id=<?= e($b['id_beneficiaire']) ?>"><?= e(tr('Modifier','تعديل')) ?></a><form method="post" action="index.php?page=beneficiaire-delete"><input type="hidden" name="csrf" value="<?= e($jeton) ?>"><input type="hidden" name="id_beneficiaire" value="<?= e($b['id_beneficiaire']) ?>"><button class="button button-light" type="submit"><?= e(tr('Supprimer','حذف')) ?></button></form></div><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
