<?php require_once __DIR__ . '/../includes/icons.php'; require __DIR__ . '/../poste/page-heading.php';
$statutDossier = $dossier['statut_dossier'] ?? 'VALIDE';
$acceptFichiers = '.pdf,.png,.jpg,.jpeg,application/pdf,image/png,image/jpeg';
// Un champ de pièce : $requis rend la pièce obligatoire côté navigateur.
$champPiece = function (string $nom, string $label, string $aide, int $max, bool $requis) use ($acceptFichiers) { ?>
    <div class="cnam-piece-field">
        <label for="<?= e($nom) ?>"><?= e($label) ?><?= $requis ? '' : ' <span class="form-text">(' . e(tr('facultatif','اختياري')) . ')</span>' ?></label>
        <input id="<?= e($nom) ?>" name="<?= e($nom) ?>[]" type="file" accept="<?= e($acceptFichiers) ?>" <?= $max > 1 ? 'multiple' : '' ?> data-max-files="<?= (int) $max ?>" data-max-size="5" data-max-total="15" <?= $requis ? 'required' : '' ?>>
        <small class="form-text"><?= e($aide) ?></small>
    </div>
<?php };
$aideFormat = tr('PDF, PNG ou JPEG · 5 Mo par fichier.','PDF أو PNG أو JPEG · 5 ميغابايت لكل ملف.');
?>
<div class="poste-section">
    <?php if (!empty($erreurs)): ?><div class="alert alert-error" role="alert"><?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?></div><?php endif; ?>
    <?php if (isset($_SESSION['flash'])): ?><p class="alert alert-success" role="status"><?= e($_SESSION['flash']['message']) ?></p><?php unset($_SESSION['flash']); endif; ?>

    <?php if ($dossier && $statutDossier !== 'VALIDE'): ?>
    <section class="cnam-dossier-etat is-<?= e(cnam_dossier_tone($statutDossier)) ?>" aria-labelledby="cnam-etat-titre">
        <div class="cnam-dossier-etat-tete">
            <h2 id="cnam-etat-titre"><?= e(tr('État de mon dossier','حالة ملفّي')) ?></h2>
            <span class="status-badge" data-statut="<?= e($statutDossier) ?>"><?= e(cnam_dossier_label($statutDossier)) ?></span>
        </div>
        <?php if ($statutDossier === 'EN_ATTENTE'): ?>
            <p><?= e(tr('La CNAM vérifie vos pièces. Après la validation, vous pourrez ajouter vos bénéficiaires et demander vos remboursements. Vous recevrez une notification dans la bulle Aslema.','يتثبّت الصندوق من وثائقك. بعد المصادقة يمكنك إضافة المستفيدين وطلب استرجاع المصاريف، وسيصلك إشعار في فقاعة «أسلمة».')) ?></p>
        <?php elseif ($statutDossier === 'A_COMPLETER'): ?>
            <p><?= e(tr('La CNAM a besoin de pièces supplémentaires :','يحتاج الصندوق إلى وثائق إضافية:')) ?></p>
            <blockquote class="cnam-motif"><?= e($dossier['motif_dossier'] ?? '') ?></blockquote>
            <form method="post" action="index.php?page=mon-dossier" enctype="multipart/form-data" class="cnam-completer">
                <input type="hidden" name="csrf" value="<?= e($jeton) ?>"><input type="hidden" name="action" value="completer">
                <div class="poste-form-grid">
                    <?php $champPiece('piece_cin', tr('Carte d’identité nationale','بطاقة التعريف الوطنية'), $aideFormat, 2, false); ?>
                    <?php $champPiece('piece_activite', tr('Justificatif d’activité','وثيقة تثبت النشاط'), $aideFormat, 2, false); ?>
                    <?php $champPiece('piece_autre', tr('Autre pièce demandée','وثيقة أخرى مطلوبة'), $aideFormat, 3, false); ?>
                </div>
                <p class="form-text"><?= e(tr('Ajoutez au moins une pièce, puis transmettez : votre dossier repart en vérification.','أضف وثيقة واحدة على الأقل ثم أرسل: يعود ملفّك إلى التحقق.')) ?></p>
                <button class="button button-dark" type="submit"><?= e(tr('Transmettre les pièces','إرسال الوثائق')) ?></button>
            </form>
        <?php else: ?>
            <p><?= e(tr('Votre dossier n’a pas été accepté par la CNAM. Motif :','لم يقبل الصندوق ملفّك. السبب:')) ?></p>
            <blockquote class="cnam-motif"><?= e($dossier['motif_dossier'] ?? '') ?></blockquote>
            <p class="form-text"><?= e(tr('Pour toute réclamation, rendez-vous au bureau CNAM de votre région avec votre CIN.','لأيّ اعتراض، توجّه إلى مكتب الصندوق بجهتك مصحوبًا ببطاقة التعريف.')) ?></p>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($dossier && $statutDossier === 'VALIDE'):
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
    <?php if (!empty($jauge)): $j = $jauge; ?>
    <section class="cnam-jauge is-<?= e($j['ton']) ?>" aria-labelledby="cnam-jauge-titre">
        <div class="cnam-jauge-tete">
            <h2 id="cnam-jauge-titre"><?= e(tr('Mon plafond annuel','سقفي السنوي')) ?> <?= e($j['annee']) ?></h2>
            <p class="cnam-jauge-reste"><strong><bdi><?= e(cnam_montant($j['reste'])) ?></bdi> <?= e(tr('TND','د')) ?></strong> <?= e(tr('disponibles','متاحة')) ?></p>
        </div>
        <div class="cnam-jauge-barre" role="meter" aria-valuemin="0" aria-valuemax="<?= e($j['plafond']) ?>" aria-valuenow="<?= e($j['utilise']) ?>"
             aria-valuetext="<?= e(tr(cnam_montant($j['utilise']) . ' TND utilisés sur ' . cnam_montant($j['plafond']) . ' TND', 'تمّ استعمال ' . cnam_montant($j['utilise']) . ' د من ' . cnam_montant($j['plafond']) . ' د')) ?>" aria-labelledby="cnam-jauge-titre">
            <span class="cnam-jauge-utilise" style="width: <?= (int) $j['pct_utilise'] ?>%"></span><?php if ($j['pct_en_cours'] > 0): ?><span class="cnam-jauge-encours" style="width: <?= (int) $j['pct_en_cours'] ?>%"></span><?php endif; ?>
        </div>
        <ul class="cnam-jauge-legende">
            <li><span class="cnam-jauge-puce is-utilise" aria-hidden="true"></span><?= e(tr('Utilisé','مستعمل')) ?> <strong><bdi><?= e(cnam_montant($j['utilise'])) ?></bdi> <?= e(tr('TND','د')) ?></strong> · <?= (int) $j['pct_utilise'] ?> %</li>
            <?php if ($j['demandes_en_cours'] > 0): ?><li><span class="cnam-jauge-puce is-encours" aria-hidden="true"></span><?= e(tr('En cours d’étude (estimation)','قيد الدراسة (تقدير)')) ?> <strong><bdi><?= e(cnam_montant($j['en_cours'])) ?></bdi> <?= e(tr('TND','د')) ?></strong> · <?= (int) $j['demandes_en_cours'] ?> <?= e(tr('demande(s)','طلب(ات)')) ?></li><?php endif; ?>
            <li><span class="cnam-jauge-puce" aria-hidden="true"></span><?= e(tr('Plafond','السقف')) ?> <strong><bdi><?= e(cnam_montant($j['plafond'])) ?></bdi> <?= e(tr('TND','د')) ?></strong></li>
        </ul>
        <?php if ($j['ton'] !== 'ok'): ?><p class="cnam-jauge-alerte"><?= e($j['ton'] === 'off'
            ? tr('Votre plafond est presque atteint : les prochains soins sous plafond seront peu ou pas remboursés cette année.','اقتربت من بلوغ سقفك: لن تُسترجع مصاريف العلاج الخاضعة للسقف إلا جزئيًا أو لا تُسترجع هذه السنة.')
            : tr('Vous avez utilisé plus de 70 % de votre plafond annuel.','استعملت أكثر من 70 % من سقفك السنوي.')) ?></p><?php endif; ?>
        <details class="cnam-jauge-detail">
            <summary><?= e(tr('Comment ce plafond est calculé','كيف يُحتسب هذا السقف')) ?></summary>
            <ul>
                <li><?= e(tr('Base par assuré','القاعدة لكل مؤمَّن')) ?> : <bdi><?= e(cnam_montant($j['base'])) ?></bdi> <?= e(tr('TND','د')) ?></li>
                <li><?= e(tr('Personnes à charge validées','الأشخاص في الكفالة المُصادَق عليهم')) ?> : <?= (int) $j['a_charge'] ?> × 225 <?= e(tr('TND','د')) ?> = <bdi><?= e(cnam_montant($j['part_personnes'])) ?></bdi> <?= e(tr('TND','د')) ?><?php if ($j['a_charge_total'] > $j['a_charge']): ?> <small>(<?= e(tr('4 personnes au maximum','4 أشخاص كحد أقصى')) ?>)</small><?php endif; ?></li>
                <li><?= e(tr('Ascendants validés','الأصول المُصادَق عليهم')) ?> : <?= (int) $j['ascendants'] ?> × 100 <?= e(tr('TND','د')) ?> = <bdi><?= e(cnam_montant($j['part_ascendants'])) ?></bdi> <?= e(tr('TND','د')) ?></li>
            </ul>
            <p><?= e(tr('Certains soins ne consomment pas le plafond : hospitalisation, maladie chronique reconnue, IRM ou scanner, rééducation, lunettes.','بعض العلاجات لا تُحتسب ضمن السقف: الإقامة بالمستشفى، المرض المزمن المعترف به، التصوير بالرنين أو الماسح، إعادة التأهيل، النظارات.')) ?><?php if ((float) $j['hors_plafond'] > 0): ?> <?= e(tr('Cette année, vous avez reçu','تحصّلت هذه السنة على')) ?> <strong><bdi><?= e(cnam_montant($j['hors_plafond'])) ?></bdi> <?= e(tr('TND','د')) ?></strong> <?= e(tr('hors plafond.','خارج السقف.')) ?><?php endif; ?></p>
        </details>
    </section>
    <?php endif; ?>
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
        <p><?= e($dossier
            ? tr('Votre dossier rassemble votre affiliation, vos bénéficiaires et les demandes de remboursement.','يجمع ملفّك الانخراط والمستفيدين وطلبات استرجاع المصاريف.')
            : tr('Joignez votre carte d’identité et le justificatif de votre situation. La CNAM vérifie ces pièces et vous attribue votre matricule.','أرفق بطاقة التعريف وما يثبت وضعيتك المهنية. يتثبّت الصندوق من الوثائق ويسند لك رقم انخراط.')) ?></p>
        <form method="post" action="index.php?page=mon-dossier" <?= $dossier ? '' : 'enctype="multipart/form-data"' ?> novalidate>
            <input type="hidden" name="csrf" value="<?= e($jeton) ?>">
            <?php if (!$dossier): ?>
                <div class="poste-form-grid">
                    <div><label for="nom"><?= e(tr('Nom','اللقب')) ?></label><input id="nom" name="nom" maxlength="100" required data-validate="required|lettres|min:2|max:100" autocomplete="family-name" value="<?= e($old['nom']??'') ?>"></div>
                    <div><label for="prenom"><?= e(tr('Prénom','الاسم')) ?></label><input id="prenom" name="prenom" maxlength="100" required data-validate="required|lettres|min:2|max:100" autocomplete="given-name" value="<?= e($old['prenom']??'') ?>"></div>
                    <div><label for="date_naissance"><?= e(tr('Date de naissance','تاريخ الميلاد')) ?></label><input id="date_naissance" name="date_naissance" type="date" max="<?= e(date('Y-m-d')) ?>" required data-validate="required|naissance" value="<?= e($old['date_naissance']??'') ?>"></div>
                    <div><label for="type_activite"><?= e(tr('Situation professionnelle','الوضعية المهنية')) ?></label><select id="type_activite" name="type_activite" required data-validate="required"><option value=""><?= e(tr('Choisir','اختر')) ?></option><?php foreach (AssureSocialController::ACTIVITES as $code): ?><option value="<?= e($code) ?>" <?= ($old['type_activite']??'')===$code?'selected':'' ?>><?= e(cnam_activite_label($code)) ?></option><?php endforeach; ?></select></div>
                </div>
                <p class="form-text cnam-matricule-note"><?= et_icon('check') ?> <?= e(tr('Votre matricule CNAM est attribué automatiquement à l’envoi du dossier.','يُسنَد رقم انخراطك آليًا عند إرسال الملف.')) ?></p>
            <?php else: ?>
                <dl class="cnam-dossier-infos">
                    <div><dt><?= e(tr('Matricule CNAM','رقم الانخراط')) ?></dt><dd><bdi><?= e($dossier['matricule_cnam']) ?></bdi></dd></div>
                    <div><dt><?= e(tr('Situation','الوضعية')) ?></dt><dd><?= e(cnam_activite_label($dossier['type_activite'] ?? null)) ?></dd></div>
                    <div><dt><?= e(tr('Dossier','الملف')) ?></dt><dd><span class="status-badge" data-statut="<?= e($statutDossier) ?>"><?= e(cnam_dossier_label($statutDossier)) ?></span></dd></div>
                </dl>
            <?php endif; ?>
            <div class="poste-form-grid">
                <div><label for="filiere_soins"><?= e(tr('Filière de soins','نظام العلاج')) ?></label><input id="filiere_soins" name="filiere_soins" maxlength="80" required data-validate="required|text|min:2|max:80" value="<?= e($old['filiere_soins']??'') ?>"></div>
                <div><label for="telephone"><?= e(tr('Téléphone','الهاتف')) ?></label><input id="telephone" name="telephone" type="tel" maxlength="25" autocomplete="tel" inputmode="tel" required data-validate="required|telephone" value="<?= e($old['telephone']??'') ?>"></div>
                <div class="poste-form-wide"><label for="adresse"><?= e(tr('Adresse','العنوان')) ?></label><input id="adresse" name="adresse" maxlength="255" autocomplete="street-address" required data-validate="required|text|min:5|max:255" value="<?= e($old['adresse']??'') ?>"></div>
            </div>
            <?php if (!$dossier): ?>
            <fieldset class="cnam-pieces">
                <legend><?= e(tr('Pièces justificatives','الوثائق المؤيدة')) ?></legend>
                <div class="poste-form-grid">
                    <?php $champPiece('piece_cin', tr('Carte d’identité nationale (recto et verso)','بطاقة التعريف الوطنية (الوجهان)'), tr('Un ou deux fichiers · ','ملف أو ملفّان · ') . $aideFormat, 2, true); ?>
                    <?php $champPiece('piece_activite', tr('Justificatif d’activité','وثيقة تثبت النشاط'), tr('Salarié ou agent public : attestation de travail ou dernière fiche de paie · Retraité : attestation de pension · Non salarié : attestation d’affiliation CNSS.','أجير أو عون عمومي: شهادة عمل أو آخر بطاقة خلاص · متقاعد: شهادة في الجراية · غير أجير: شهادة انخراط بالـ CNSS.'), 2, true); ?>
                    <?php $champPiece('piece_autre', tr('Autre pièce','وثيقة أخرى'), tr('Attestation d’affiliation CNSS ou CNRPS, photo d’identité… · ','شهادة انخراط، صورة شمسية… · ') . $aideFormat, 3, false); ?>
                </div>
            </fieldset>
            <?php endif; ?>
            <button class="button button-dark" type="submit"><?= e(tr($dossier?'Mettre à jour mes coordonnées':'Envoyer mon dossier à la CNAM',$dossier?'تحديث بياناتي':'إرسال ملفّي إلى الصندوق')) ?></button>
        </form>
        <?php if ($dossier && !empty($piecesDossier)): ?>
        <div class="cnam-pieces-liste">
            <h3><?= e(tr('Mes pièces transmises','الوثائق المرسلة')) ?></h3>
            <ul>
                <?php foreach ($piecesDossier as $piece): ?>
                <li>
                    <span><strong><?= e(cnam_piece_label($piece['type_document'])) ?></strong><small><?= e($piece['nom_original']) ?> · <?= e(date('d/m/Y', strtotime($piece['date_ajout']))) ?></small></span>
                    <span class="cnam-piece-actions">
                        <a href="<?= e(cnam_doc_url($piece, true)) ?>" target="_blank" rel="noopener"><?= e(tr('Ouvrir','فتح')) ?><span class="sr-only"> <?= e($piece['nom_original']) ?> <?= e(tr('dans un nouvel onglet','في نافذة جديدة')) ?></span></a>
                        <a href="<?= e(cnam_doc_url($piece, false)) ?>" download><?= e(tr('Télécharger','تنزيل')) ?></a>
                    </span>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <?php if ($dossier && $statutDossier === 'VALIDE'): ?><p class="form-text"><?= e(tr('Votre bénéficiaire titulaire est actif. Les bénéficiaires rattachés doivent être validés avant toute demande.','المؤمّن الرئيسي مفعّل. يجب التثبت من المستفيدين الملحقين قبل تقديم أي طلب.')) ?></p><?php endif; ?>
    </section>

    <?php if (!empty($historique)):
        $chrono = function (array $ev): void { ?>
            <li class="is-<?= e($ev['ton']) ?>">
                <time datetime="<?= e($ev['date']->format('c')) ?>"><?= e($ev['date']->format('d/m/Y')) ?><?php if ($ev['heure']): ?> · <bdi><?= e($ev['date']->format('H:i')) ?></bdi><?php endif; ?></time>
                <p class="cnam-chrono-titre"><?= e($ev['titre']) ?></p>
                <?php if (!empty($ev['detail'])): ?><p class="cnam-chrono-detail"><?= e($ev['detail']) ?></p><?php endif; ?>
                <p class="cnam-chrono-acteur"><?= e($ev['acteur']) ?></p>
            </li>
        <?php };
        $premiers = array_slice($historique, 0, 6); $suite = array_slice($historique, 6); ?>
    <section class="cnam-historique" aria-labelledby="cnam-historique-titre">
        <h2 id="cnam-historique-titre"><?= e(tr('Historique de mon dossier','تاريخ ملفّي')) ?></h2>
        <p class="cnam-historique-intro"><?= e(tr('Chaque étape de votre dossier, datée, avec qui l’a faite.','كل مراحل ملفّك، بتاريخها ومن قام بها.')) ?></p>
        <ol class="cnam-chrono"><?php foreach ($premiers as $ev) $chrono($ev); ?></ol>
        <?php if ($suite): ?>
        <details class="cnam-chrono-suite">
            <summary><?= e(tr('Voir les étapes plus anciennes','عرض المراحل الأقدم')) ?> (<?= count($suite) ?>)</summary>
            <ol class="cnam-chrono"><?php foreach ($suite as $ev) $chrono($ev); ?></ol>
        </details>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div>
