<?php
require_once __DIR__ . '/../includes/icons.php';
$a = $abonnement;
$enAttente = $a['statut'] === 'en_attente_paiement';
$intro = $enAttente
    ? tr('Présentez cette référence au guichet du bureau de poste choisi pour payer votre abonnement.', 'قدّم هذا المرجع في شبّاك مكتب البريد المختار لدفع اشتراكك.')
    : '';
require __DIR__ . '/../poste/page-heading.php';
?>
<div class="transport-page abonnement-page">
    <?php if (isset($_SESSION['flash'])): ?>
        <p class="alert alert-<?= e($_SESSION['flash']['type'] === 'success' ? 'success' : 'error') ?>" role="status"><?= e($_SESSION['flash']['message']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <section class="surface abonnement-fiche" aria-labelledby="titre-fiche">
        <div class="abonnement-entete">
            <div>
                <p class="abonnement-libelle" id="titre-fiche"><?= e(tr('Référence de paiement', 'مرجع الدفع')) ?></p>
                <p class="abonnement-reference" dir="ltr"><?= e($a['reference_paiement']) ?></p>
            </div>
            <span class="status-badge" data-statut="<?= e($a['etat']) ?>"><?= e(AbonnementTransportController::libelleEtat($a['etat'])) ?></span>
        </div>

        <dl class="abonnement-details">
            <div>
                <dt><?= e($enAttente ? tr('Montant à payer', 'المبلغ المطلوب') : tr('Montant', 'المبلغ')) ?></dt>
                <dd class="abonnement-montant"><bdi><?= e(AbonnementTransportController::dinars($a['montant'])) ?></bdi></dd>
            </div>
            <div>
                <dt><?= e(tr('Ligne', 'الخطّ')) ?></dt>
                <dd><span class="ligne-numero ligne-numero-petit" dir="ltr"><?= e($a['numero']) ?></span> <bdi><?= e($a['ligne_nom']) ?></bdi></dd>
            </div>
            <div>
                <dt><?= e(tr('Formule', 'الصيغة')) ?></dt>
                <dd><?= e(AbonnementTransportController::libelleFormule($a['formule'])) ?></dd>
            </div>
            <div>
                <dt><?= e(tr('Bureau de poste choisi', 'مكتب البريد المختار')) ?></dt>
                <dd><strong><bdi><?= e($a['bureau_nom']) ?></bdi></strong><br><bdi><?= e($a['bureau_adresse']) ?></bdi>, <bdi><?= e($a['bureau_ville']) ?></bdi></dd>
            </div>
            <div>
                <dt><?= e(tr('Demande faite le', 'تاريخ الطلب')) ?></dt>
                <dd><?= e(AbonnementTransportController::date($a['date_demande'])) ?></dd>
            </div>
            <?php if ($a['statut'] === 'paye'): ?>
                <div>
                    <dt><?= e(tr('Référence du reçu', 'مرجع الوصل')) ?></dt>
                    <dd dir="ltr"><?= e($a['reference_recu']) ?></dd>
                </div>
                <div>
                    <dt><?= e(tr('Payé le', 'تاريخ الدفع')) ?></dt>
                    <dd><?= e(AbonnementTransportController::date($a['date_paiement'])) ?></dd>
                </div>
                <div>
                    <dt><?= e(tr('Valable', 'صالح')) ?></dt>
                    <dd><?= e(tr('du', 'من') . ' ' . AbonnementTransportController::date($a['date_debut']) . ' ' . tr('au', 'إلى') . ' ' . AbonnementTransportController::date($a['date_fin'])) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <?php if ($enAttente): ?>
        <h2 class="workspace-subtitle"><?= e(tr('Comment payer', 'كيفيّة الدفع')) ?></h2>
        <ol class="surface abonnement-etapes">
            <li><?= e(tr('Présentez-vous au guichet de', 'توجّه إلى شبّاك')) ?> <strong><bdi><?= e($a['bureau_nom']) ?></bdi></strong> <?= e(tr('avec la référence', 'بالمرجع')) ?> <strong dir="ltr"><?= e($a['reference_paiement']) ?></strong>.</li>
            <li><?= e(tr('Payez', 'ادفع')) ?> <strong><bdi><?= e(AbonnementTransportController::dinars($a['montant'])) ?></bdi></strong> <?= e(tr('au guichet et gardez votre reçu.', 'في الشبّاك واحتفظ بالوصل.')) ?></li>
            <li><?= e(tr('L’administration vérifie le règlement et enregistre votre reçu : l’abonnement devient « Payé » et actif le jour même.',
                'تتحقّق الإدارة من الدفع وتسجّل الوصل: يصبح الاشتراك «مدفوعًا» وساريًا في نفس اليوم.')) ?></li>
        </ol>
        <p class="small-note abonnement-note"><?= e(tr('Choisir un bureau ne valide pas le paiement. Tant que le reçu n’est pas enregistré, l’état reste « En attente de paiement ».',
            'اختيار المكتب لا يعني الدفع. ما دام الوصل غير مسجّل تبقى الحالة «في انتظار الدفع».')) ?></p>

        <form method="post" action="index.php?page=abonnement-transport-annuler" class="abonnement-annulation"
              data-confirm="<?= e(tr('Annuler la demande', 'إلغاء الطلب') . ' ' . $a['reference_paiement'] . ' ?') ?>">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $a['id_abonnement'] ?>">
            <button class="button button-light" type="submit"><?= e(tr('Annuler cette demande', 'إلغاء هذا الطلب')) ?></button>
        </form>
    <?php endif; ?>

    <p><a class="button button-light" href="index.php?page=abonnements-transport"><?= et_icon('arrow-left') ?> <?= e(tr('Mes abonnements', 'اشتراكاتي')) ?></a></p>
</div>
