<?php
require_once __DIR__ . '/../includes/icons.php';
$intro = tr('Vos demandes d’abonnement et vos abonnements payés. Le paiement se fait au guichet du bureau de poste que vous choisissez.',
    'طلبات الاشتراك واشتراكاتك المدفوعة. يتمّ الدفع في شبّاك مكتب البريد الذي تختاره.');
require __DIR__ . '/../poste/page-heading.php';
?>
<div class="transport-page abonnement-page">
    <?php if (isset($_SESSION['flash'])): ?>
        <p class="alert alert-<?= e($_SESSION['flash']['type'] === 'success' ? 'success' : 'error') ?>" role="status"><?= e($_SESSION['flash']['message']) ?></p>
        <?php unset($_SESSION['flash']); ?>
    <?php endif; ?>

    <div class="abonnement-actions">
        <a class="button button-brand" href="index.php?page=abonnement-transport-nouveau"><?= et_icon('ticket') ?> <?= e(tr('Nouvel abonnement', 'اشتراك جديد')) ?></a>
    </div>

    <?php if ($abonnements === []): ?>
        <div class="surface empty-state">
            <?= et_icon('ticket') ?>
            <h2><?= e(tr('Vous n’avez pas encore d’abonnement.', 'ليس لديك اشتراك بعد.')) ?></h2>
            <p><?= e(tr('Choisissez une ligne, une formule et le bureau de poste où vous paierez.', 'اختر خطًّا وصيغة ومكتب البريد الذي ستدفع فيه.')) ?></p>
        </div>
    <?php else: ?>
        <h2 class="workspace-subtitle" id="titre-abonnements"><?= e(tr('Mes demandes et abonnements', 'طلباتي واشتراكاتي')) ?></h2>
        <div class="table-scroll" tabindex="0" role="region" aria-labelledby="titre-abonnements">
            <table>
                <thead>
                    <tr>
                        <th scope="col"><?= e(tr('Référence', 'المرجع')) ?></th>
                        <th scope="col"><?= e(tr('Ligne et formule', 'الخطّ والصيغة')) ?></th>
                        <th scope="col"><?= e(tr('Montant', 'المبلغ')) ?></th>
                        <th scope="col"><?= e(tr('Bureau de poste', 'مكتب البريد')) ?></th>
                        <th scope="col"><?= e(tr('État', 'الحالة')) ?></th>
                        <th scope="col"><?= e(tr('Validité', 'الصلوحية')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($abonnements as $a): ?>
                        <tr>
                            <th scope="row"><a class="abonnement-ref" href="index.php?page=abonnement-transport&amp;id=<?= (int) $a['id_abonnement'] ?>" dir="ltr"><?= e($a['reference_paiement']) ?></a></th>
                            <td><span class="ligne-numero ligne-numero-petit" dir="ltr"><?= e($a['numero']) ?></span> <bdi><?= e($a['ligne_nom']) ?></bdi><small class="abonnement-ville"><?= e(AbonnementTransportController::libelleFormule($a['formule'])) ?></small></td>
                            <td class="abonnement-nowrap"><bdi><?= e(AbonnementTransportController::dinars($a['montant'])) ?></bdi></td>
                            <td><bdi><?= e($a['bureau_nom']) ?></bdi><small class="abonnement-ville"><bdi><?= e($a['bureau_ville']) ?></bdi></small></td>
                            <td><span class="status-badge" data-statut="<?= e($a['etat']) ?>"><?= e(AbonnementTransportController::libelleEtat($a['etat'])) ?></span></td>
                            <td class="abonnement-nowrap"><?= $a['statut'] === 'paye'
                                ? e(AbonnementTransportController::date($a['date_debut'])) . '<br>→ ' . e(AbonnementTransportController::date($a['date_fin']))
                                : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
