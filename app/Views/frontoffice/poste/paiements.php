<?php
$intro = t('poste.paiements_intro');
require __DIR__ . '/page-heading.php';
?>
<section class="poste-section">
        <p class="alert alert-info"><?= e(t('poste.paiement_instruction')) ?></p>
        <p><a class="button button-brand" href="index.php?page=payer-impot"><?= e(t('poste.paiement_finances')) ?></a></p>
        <?php if ($liste === []): ?>
            <p class="poste-empty"><?= e(t('poste.paiements_aucun')) ?></p>
        <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('poste.paiements')) ?>">
                <table class="table poste-history-table">
                    <caption class="visually-hidden"><?= e(t('poste.paiements')) ?></caption>
                    <thead><tr><th scope="col"><?= e(t('poste.paiement_reference')) ?></th>
                        <th scope="col"><?= e(t('poste.paiement_impot')) ?></th><th scope="col"><?= e(t('poste.bureaux')) ?></th>
                        <th scope="col"><?= e(t('poste.paiement_montant')) ?></th><th scope="col"><?= e(t('poste.paiement_statut')) ?></th>
                        <th scope="col"><?= e(t('poste.paiement_date')) ?></th><th scope="col"><?= e(t('poste.paiement_recu')) ?></th></tr></thead>
                    <tbody><?php foreach ($liste as $paiement): ?><tr>
                        <th scope="row"><?= e($paiement['reference']) ?></th>
                        <td><?= e($paiement['propriete']) ?> · <?= (int) $paiement['annee'] ?></td>
                        <td><?= e($paiement['bureau'] . ' — ' . $paiement['ville']) ?></td>
                        <td><?= e(posteMontant((int) $paiement['montant_millimes'])) ?></td>
                        <td><?= e(t($paiement['statut'] === 'paye' ? 'poste.paiement_paye' : 'poste.paiement_attente')) ?></td>
                        <td><?= e($paiement['date_paiement'] ?? '—') ?></td>
                        <td><?php if ($paiement['statut'] === 'paye'): ?>
                            <a href="index.php?page=recu-impot&amp;id=<?= (int) $paiement['id_impot'] ?>"><?= e($paiement['reference_recu']) ?></a>
                            <?php else: ?>—<?php endif; ?></td>
                    </tr><?php endforeach; ?></tbody>
                </table>
            </div>
        <?php endif; ?>
</section>
