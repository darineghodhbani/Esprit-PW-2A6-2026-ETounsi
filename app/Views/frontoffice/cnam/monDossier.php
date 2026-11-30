<?php require_once __DIR__ . '/../includes/icons.php'; require __DIR__ . '/../poste/page-heading.php'; ?>
<div class="poste-section">
    <?php if (!empty($erreurs)): ?><div class="alert alert-error" role="alert"><?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?></div><?php endif; ?>
    <?php if (isset($_SESSION['flash'])): ?><p class="alert alert-success" role="status"><?= e($_SESSION['flash']['message']) ?></p><?php unset($_SESSION['flash']); endif; ?>
    <?php if ($dossier):
        $rb = $resumeBeneficiaires ?? []; $rd = $resumeDemandes ?? [];
        $valides = count(array_filter($rb, fn($b) => $b['statut_validation'] === 'VALIDE'));
        $enAttente = count(array_filter($rb, fn($b) => $b['statut_validation'] === 'EN_ATTENTE'));
        $enCours = count(array_filter($rd, fn($d) => in_array($d['statut'], ['DEPOSEE', 'EN_ETUDE'], true)));
        $aCompleter = array_values(array_filter($rd, fn($d) => $d['statut'] === 'A_COMPLETER'));
        $rembourse = array_sum(array_map(fn($d) => $d['statut'] === 'PAYEE' ? (float) $d['montant_accorde'] : 0, $rd));
    ?>
    <ul class="cnam-summary" aria-label="<?= e(tr('Résumé de mon dossier','ملخّص ملفّي')) ?>">
        <li><a href="index.php?page=mes-beneficiaires"><span class="cnam-summary-icon"><?= et_icon('user') ?></span><strong><?= e($valides) ?></strong><span><?= e(tr('bénéficiaires validés','مستفيدون مُصادَق عليهم')) ?><?php if ($enAttente): ?> <small>· <?= e($enAttente) ?> <?= e(tr('en vérification','قيد التحقق')) ?></small><?php endif; ?></span></a></li>
        <li><a href="index.php?page=mes-remboursements"><span class="cnam-summary-icon"><?= et_icon('clock') ?></span><strong><?= e($enCours) ?></strong><span><?= e(tr('demandes en cours','طلبات قيد المعالجة')) ?></span></a></li>
        <li class="<?= $aCompleter ? 'is-alert' : '' ?>"><a href="index.php?page=mes-remboursements"><span class="cnam-summary-icon"><?= et_icon('bell') ?></span><strong><?= e(count($aCompleter)) ?></strong><span><?= e(tr('à compléter','يجب استكمالها')) ?></span></a></li>
        <li><a href="index.php?page=mes-remboursements"><span class="cnam-summary-icon"><?= et_icon('check') ?></span><strong><bdi><?= e(cnam_montant($rembourse)) ?></bdi></strong><span><?= e(tr('TND remboursés','دينار تمّ استرجاعها')) ?></span></a></li>
    </ul>
    <?php if ($aCompleter): ?>
    <section class="cnam-attention" aria-labelledby="cnam-attention-titre">
        <h2 id="cnam-attention-titre"><?= e(tr('Action requise','إجراء مطلوب')) ?></h2>
        <p><?= e(tr('La CNAM vous demande de compléter ces dossiers. Ajoutez la pièce demandée puis transmettez à nouveau.','يطلب منك الصندوق استكمال هذه الملفات. أضف الوثيقة المطلوبة ثم أعد الإرسال.')) ?></p>
        <ul><?php foreach ($aCompleter as $x): ?><li><span><bdi><?= e($x['reference']) ?></bdi> · <?= e($x['prenom'].' '.$x['nom']) ?><?php if (!empty($x['motif_decision'])): ?><small><?= e($x['motif_decision']) ?></small><?php endif; ?></span><a class="button button-dark" href="index.php?page=remboursement-form&amp;id=<?= e($x['id_demande']) ?>"><?= e(tr('Compléter','إكمال')) ?></a></li><?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
    <?php endif; ?>
    <section class="content-panel panel-narrow">
        <h2><?= e(tr($dossier?'Informations de l’assuré':'Créer mon dossier', $dossier?'بيانات المؤمن':'إنشاء ملفّي')) ?></h2>
        <p><?= e(tr('Votre dossier rassemble votre affiliation, vos bénéficiaires et les demandes de remboursement.','يجمع ملفّك الانخراط والمستفيدين وطلبات استرجاع المصاريف.')) ?></p>
        <form method="post" action="index.php?page=mon-dossier" novalidate>
            <input type="hidden" name="csrf" value="<?= e($jeton) ?>">
            <?php if (!$dossier): ?>
                <div class="poste-form-grid">
                    <div><label for="nom"><?= e(tr('Nom','اللقب')) ?></label><input id="nom" name="nom" maxlength="100" required value="<?= e($old['nom']??'') ?>"></div>
                    <div><label for="prenom"><?= e(tr('Prénom','الاسم')) ?></label><input id="prenom" name="prenom" maxlength="100" required value="<?= e($old['prenom']??'') ?>"></div>
                    <div><label for="date_naissance"><?= e(tr('Date de naissance','تاريخ الميلاد')) ?></label><input id="date_naissance" name="date_naissance" type="date" max="<?= e(date('Y-m-d')) ?>" required value="<?= e($old['date_naissance']??'') ?>"></div>
                    <div><label for="matricule_cnam"><?= e(tr('Matricule CNAM','رقم الانخراط')) ?></label><input id="matricule_cnam" name="matricule_cnam" maxlength="32" required autocomplete="off" value="<?= e($old['matricule_cnam']??'') ?>"></div>
                </div>
            <?php else: ?>
                <p><strong><?= e(tr('Matricule CNAM','رقم الانخراط')) ?> :</strong> <bdi><?= e($dossier['matricule_cnam']) ?></bdi></p>
            <?php endif; ?>
            <div class="poste-form-grid">
                <div><label for="filiere_soins"><?= e(tr('Filière de soins','نظام العلاج')) ?></label><input id="filiere_soins" name="filiere_soins" maxlength="80" required value="<?= e($old['filiere_soins']??'') ?>"></div>
                <div><label for="telephone"><?= e(tr('Téléphone','الهاتف')) ?></label><input id="telephone" name="telephone" type="tel" maxlength="25" autocomplete="tel" required value="<?= e($old['telephone']??'') ?>"></div>
                <div class="poste-form-wide"><label for="adresse"><?= e(tr('Adresse','العنوان')) ?></label><input id="adresse" name="adresse" maxlength="255" autocomplete="street-address" required value="<?= e($old['adresse']??'') ?>"></div>
            </div>
            <button class="button button-dark" type="submit"><?= e(tr($dossier?'Mettre à jour mon dossier':'Créer mon dossier CNAM',$dossier?'تحديث ملفّي':'إنشاء ملفّي')) ?></button>
        </form>
        <?php if ($dossier): ?><p class="form-text"><?= e(tr('Votre bénéficiaire titulaire est actif. Les bénéficiaires rattachés doivent être validés avant toute demande.','المؤمّن الرئيسي مفعّل. يجب التثبت من المستفيدين الملحقين قبل تقديم أي طلب.')) ?></p><?php endif; ?>
    </section>
</div>
