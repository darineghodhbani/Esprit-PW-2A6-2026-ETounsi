<?php
$intro = t('poste.historique_introduction');
require __DIR__ . '/page-heading.php';
?>
<div class="poste-section">
    <section class="content-panel" aria-labelledby="historique-reference">
        <h2 id="historique-reference"><bdi><?php echo e($colis['numero_suivi']); ?></bdi></h2>
        <p><?php echo e(t('poste.statut_actuel')); ?> : <strong><?php echo e(parcelStatus($colis['statut'])); ?></strong></p>
        <?php if (posteEstEnRetard($colis)): ?><p class="alert alert-warning" role="status"><?php echo e(t('poste.retard_aide')); ?></p><?php endif; ?>
        <?php if ($historique === []): ?>
            <p><?php echo e(t('poste.historique_vide')); ?></p>
        <?php else: ?>
            <ol class="poste-evenements">
                <?php foreach ($historique as $evenement): ?>
                    <li>
                        <strong><?php echo e(parcelStatus($evenement['nouveau_statut'])); ?></strong>
                        <time datetime="<?php echo e(date('c', strtotime($evenement['created_at']))); ?>"><bdi><?php echo e(date('d/m/Y H:i', strtotime($evenement['created_at']))); ?></bdi></time>
                        <?php if ($evenement['ancien_statut'] !== null): ?><p><?php echo e(t('poste.statut_precedent')); ?> : <?php echo e(parcelStatus($evenement['ancien_statut'])); ?></p><?php else: ?><p><?php echo e(t('poste.declaration_enregistree')); ?></p><?php endif; ?>
                        <p><?php echo e(t('poste.auteur_action')); ?> : <?php echo e($evenement['nom_auteur'] !== '' ? $evenement['nom_auteur'] : t('poste.auteur_non_renseigne')); ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <div class="poste-actions">
            <a class="button button-dark" href="<?php echo e(frontUrl('recu-colis', ['id' => $colis['id_colis']])); ?>"><?php echo e(t('poste.recu_declaration')); ?></a>
            <a class="button button-light" href="<?php echo e($estAdmin ? 'index.php?page=admin-colis' : frontUrl('mes-colis')); ?>"><?php echo e(t('poste.retour_colis')); ?></a>
        </div>
    </section>
</div>
