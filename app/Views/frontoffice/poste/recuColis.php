<?php
$intro = t('poste.recu_introduction');
require __DIR__ . '/page-heading.php';
?>
<div class="poste-section">
    <article class="content-panel poste-recu" aria-labelledby="titre-recu">
        <header class="poste-recu-entete">
            <p>E-Tounsi · <?php echo e(t('poste.nom')); ?></p>
            <h2 id="titre-recu"><?php echo e(t('poste.recu_declaration')); ?></h2>
            <p class="poste-recu-reference"><bdi><?php echo e($colis['numero_suivi']); ?></bdi></p>
        </header>
        <dl class="poste-details-envoi">
            <div><dt><?php echo e(t('poste.nom_prenom')); ?></dt><dd><?php echo e($colis['nom_citoyen']); ?></dd></div>
            <div><dt><?php echo e(t('poste.bureau_depart')); ?></dt><dd><?php echo e($colis['bureau'] . ' — ' . $colis['ville']); ?></dd></div>
            <div><dt><?php echo e(t('poste.date_declaration')); ?></dt><dd><bdi><?php echo e(date('d/m/Y', strtotime($colis['date_declaration']))); ?></bdi></dd></div>
            <div><dt><?php echo e(t('poste.enregistre_le')); ?></dt><dd><bdi><?php echo e(date('d/m/Y H:i', strtotime($colis['created_at']))); ?></bdi></dd></div>
            <div><dt><?php echo e(t('poste.statut')); ?></dt><dd><?php echo e(parcelStatus($colis['statut'])); ?></dd></div>
            <div><dt><?php echo e(t('poste.poids_grammes')); ?></dt><dd><?php echo isset($colis['poids_grammes']) ? e($colis['poids_grammes'] . ' g') : e(t('poste.non_renseigne')); ?></dd></div>
            <div><dt><?php echo e(t('poste.type_envoi')); ?></dt><dd><?php echo e(empty($colis['type_envoi']) ? t('poste.non_renseigne') : t('poste.type.' . $colis['type_envoi'])); ?></dd></div>
            <div><dt><?php echo e(t('poste.zone_destination')); ?></dt><dd><?php echo e(empty($colis['zone_destination']) ? t('poste.non_renseigne') : t('poste.zone.' . $colis['zone_destination'])); ?></dd></div>
            <div><dt><?php echo e(t('poste.tarif_estime')); ?></dt><dd><bdi><?php echo e(posteMontant($colis['tarif_millimes'] ?? null)); ?></bdi></dd></div>
            <div><dt><?php echo e(t('poste.delai_indicatif')); ?></dt><dd><?php echo isset($colis['delai_prevu_jours']) ? e($colis['delai_prevu_jours'] . ' ' . t('poste.jours_calendaires')) : e(t('poste.non_renseigne')); ?></dd></div>
            <?php if (!empty($colis['date_acceptation'])): ?><div><dt><?php echo e(t('poste.date_acceptation')); ?></dt><dd><bdi><?php echo e(date('d/m/Y H:i', strtotime($colis['date_acceptation']))); ?></bdi></dd></div><?php endif; ?>
            <?php if (!empty($colis['date_livraison'])): ?><div><dt><?php echo e(t('poste.date_livraison')); ?></dt><dd><bdi><?php echo e(date('d/m/Y H:i', strtotime($colis['date_livraison']))); ?></bdi></dd></div><?php endif; ?>
        </dl>
        <p class="poste-recu-note"><?php echo e(t('poste.recu_note')); ?></p>
        <?php if (isset($colis['tarif_millimes'])): ?><p class="poste-recu-note"><?php echo e(t('poste.bareme_demonstration')); ?></p><?php endif; ?>
    </article>
    <div class="poste-actions poste-no-print">
        <button class="button button-dark" type="button" data-poste-imprimer><?php echo e(t('poste.imprimer_recu')); ?></button>
        <a class="button button-light" href="<?php echo e($estAdmin ? 'index.php?page=admin-colis' : frontUrl('mes-colis')); ?>"><?php echo e(t('poste.retour_colis')); ?></a>
        <a class="button button-light" href="<?php echo e(frontUrl('historique-colis', ['id' => $colis['id_colis']])); ?>"><?php echo e(t('poste.historique_detail')); ?></a>
    </div>
    <p class="field-help poste-no-print"><?php echo e(t('poste.aide_impression')); ?></p>
</div>
