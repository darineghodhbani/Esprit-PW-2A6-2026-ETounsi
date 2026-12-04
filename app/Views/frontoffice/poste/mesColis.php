<?php
$intro = t('poste.mes_colis_introduction');
require __DIR__ . '/page-heading.php';
?>
<div class="poste-section">
    <div class="section-heading poste-section-heading">
        <p class="section-label"><?php echo e(t('poste.historique')); ?></p>
        <h2 id="mes-colis"><?php echo e(t('poste.mes_colis')); ?></h2>
    </div>
    <form method="get" action="index.php" class="content-panel poste-filtres-avances" aria-label="<?php echo e(t('poste.recherche_envois')); ?>">
        <input type="hidden" name="page" value="mes-colis">
        <input type="hidden" name="lang" value="<?php echo e(et_lang()); ?>">
        <div class="field">
            <label for="poste-q"><?php echo e(t('poste.rechercher_envoi')); ?></label>
            <input type="search" id="poste-q" name="q" maxlength="100" value="<?php echo e($filtres['q'] ?? ''); ?>" placeholder="<?php echo e(t('poste.recherche_indication')); ?>">
        </div>
        <div class="field">
            <label for="poste-bureau-filtre"><?php echo e(t('poste.bureau_depart')); ?></label>
            <select id="poste-bureau-filtre" name="id_bureau">
                <option value=""><?php echo e(t('poste.tous_bureaux')); ?></option>
                <?php foreach ($bureaux as $bureau): ?><option value="<?php echo (int) $bureau['id_bureau']; ?>" <?php if ((string) ($filtres['id_bureau'] ?? '') === (string) $bureau['id_bureau']) echo 'selected'; ?>><?php echo e($bureau['nom'] . ' — ' . $bureau['ville']); ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="poste-statut-filtre"><?php echo e(t('poste.statut')); ?></label>
            <select id="poste-statut-filtre" name="statut">
                <option value=""><?php echo e(t('poste.tous_statuts')); ?></option>
                <?php foreach (ColisController::STATUTS as $statut): ?><option value="<?php echo e($statut); ?>" <?php if (($filtres['statut'] ?? '') === $statut) echo 'selected'; ?>><?php echo e(parcelStatus($statut)); ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="field"><label for="poste-date-debut"><?php echo e(t('poste.date_debut')); ?></label><input id="poste-date-debut" name="date_debut" type="date" min="1000-01-01" max="9999-12-31" value="<?php echo e($filtres['date_debut'] ?? ''); ?>"></div>
        <div class="field"><label for="poste-date-fin"><?php echo e(t('poste.date_fin')); ?></label><input id="poste-date-fin" name="date_fin" type="date" min="1000-01-01" max="9999-12-31" value="<?php echo e($filtres['date_fin'] ?? ''); ?>"></div>
        <div class="poste-actions poste-filtre-actions"><button class="button button-dark" type="submit"><?php echo e(t('poste.filtrer')); ?></button><a class="button button-light" href="<?php echo e(frontUrl('mes-colis')); ?>"><?php echo e(t('poste.effacer_filtres')); ?></a></div>
    </form>
    <?php if ($erreursFiltres): ?>
        <div class="alert alert-danger" role="alert"><ul><?php foreach ($erreursFiltres as $message): ?><li><?php echo e($message); ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <p class="poste-resultats" role="status"><?php echo (int) $total; ?> <?php echo e(t('poste.resultats')); ?></p>
    <?php if ($erreur !== ''): ?>
        <p class="alert alert-danger" role="alert"><?php echo e($erreur); ?></p>
    <?php endif; ?>
    <?php if ($confirmation !== null): ?>
        <p class="alert alert-success" role="status">
            <?php if ($confirmation['kind'] === 'declared'): ?>
                <?php echo e(t('poste.envoi_declare')); ?>
                <a href="<?php echo e(frontUrl('suivi', ['numero' => $confirmation['number']])); ?>"><bdi><?php echo e($confirmation['number']); ?></bdi></a>
            <?php elseif ($confirmation['kind'] === 'updated'): ?>
                <?php echo e(t('poste.envoi_modifie')); ?>
            <?php elseif ($confirmation['kind'] === 'deleted'): ?>
                <?php echo e(t('poste.envoi_supprime')); ?>
            <?php else: ?>
                <?php echo e(t('poste.envoi_annule')); ?>
            <?php endif; ?>
        </p>
    <?php endif; ?>
    <?php if ($colisASupprimer !== null): ?>
        <section class="content-panel poste-delete-confirmation" aria-labelledby="confirmer-suppression">
            <h2 id="confirmer-suppression"><?php echo e(t('poste.supprimer_envoi_question')); ?></h2>
            <p><bdi><?php echo e($colisASupprimer['numero_suivi']); ?></bdi> — <bdi><?php echo e($colisASupprimer['bureau']); ?></bdi></p>
            <p><?php echo e(t('poste.supprimer_envoi_confirmation')); ?></p>
            <form method="post" action="<?php echo e(frontUrl('supprimer-colis', ['id' => $colisASupprimer['id_colis']])); ?>">
                <input type="hidden" name="csrf" value="<?php echo e($jeton); ?>">
                <div class="poste-actions">
                    <button class="button button-dark" type="submit"><?php echo e(t('poste.confirmer_suppression')); ?></button>
                    <a class="button button-light" href="<?php echo e(frontUrl('historique')); ?>"><?php echo e(t('poste.conserver_envoi')); ?></a>
                </div>
            </form>
        </section>
    <?php endif; ?>
    <?php if (empty($liste)): ?>
        <div class="content-panel">
            <p><?php echo e(t('poste.aucun_resultat')); ?></p>
            <a class="button button-dark" href="<?php echo e(frontUrl('envoi')); ?>"><?php echo e(t('poste.declarer_envoi')); ?></a>
        </div>
    <?php else: ?>
        <div class="table-scroll" role="region" aria-labelledby="mes-colis" tabindex="0">
        <table class="table poste-history-table">
            <thead><tr>
                <th scope="col"><?php echo e(t('poste.reference')); ?></th>
                <th scope="col"><?php echo e(t('poste.nom_prenom')); ?></th>
                <th scope="col"><?php echo e(t('poste.bureau_depart')); ?></th>
                <th scope="col"><?php echo e(t('poste.tarif_estime')); ?></th>
                <th scope="col"><?php echo e(t('poste.date')); ?></th>
                <th scope="col"><?php echo e(t('poste.statut')); ?></th>
                <th scope="col"><?php echo e(t('poste.action')); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($liste as $colis): ?>
                <tr class="parcel-row">
                    <th scope="row"><a href="<?php echo e(frontUrl('suivi', ['numero' => $colis['numero_suivi']])); ?>"><bdi><?php echo e($colis['numero_suivi']); ?></bdi></a></th>
                    <td data-label="<?php echo e(t('poste.nom_prenom')); ?>"><bdi><?php echo e($colis['nom_citoyen']); ?></bdi></td>
                    <td data-label="<?php echo e(t('poste.bureau_depart')); ?>"><bdi><?php echo e($colis['bureau']); ?></bdi></td>
                    <td data-label="<?php echo e(t('poste.tarif_estime')); ?>"><bdi><?php echo e(posteMontant($colis['tarif_millimes'] ?? null)); ?></bdi></td>
                    <td data-label="<?php echo e(t('poste.date')); ?>"><bdi><?php echo e(date('d/m/Y', strtotime($colis['date_declaration']))); ?></bdi></td>
                    <td data-label="<?php echo e(t('poste.statut')); ?>"><span class="status-badge" data-statut="<?php echo e($colis['statut']); ?>"><?php echo e(parcelStatus($colis['statut'])); ?></span><?php if (posteEstEnRetard($colis)): ?><small class="poste-retard"><?php echo e(t('poste.delai_depasse')); ?></small><?php endif; ?></td>
                    <td data-label="<?php echo e(t('poste.action')); ?>">
                        <div class="poste-actions">
                            <a class="button button-light" href="<?php echo e(frontUrl('recu-colis', ['id' => $colis['id_colis']])); ?>" aria-label="<?php echo e(t('poste.recu_envoi_libelle') . $colis['numero_suivi']); ?>"><?php echo e(t('poste.recu')); ?></a>
                            <a class="button button-light" href="<?php echo e(frontUrl('historique-colis', ['id' => $colis['id_colis']])); ?>" aria-label="<?php echo e(t('poste.historique_envoi_libelle') . $colis['numero_suivi']); ?>"><?php echo e(t('poste.historique')); ?></a>
                        </div>
                    <?php if ($colis['statut'] === 'En attente'): ?>
                        <div class="poste-actions">
                        <a class="button button-light" href="<?php echo e(frontUrl('modifier-colis', ['id' => $colis['id_colis']])); ?>" aria-label="<?php echo e(t('poste.modifier_envoi_libelle') . $colis['numero_suivi']); ?>"><?php echo e(t('poste.modifier')); ?></a>
                        <a class="button button-light" href="<?php echo e(frontUrl('supprimer-colis', ['id' => $colis['id_colis']])); ?>" aria-label="<?php echo e(t('poste.supprimer_envoi_libelle') . $colis['numero_suivi']); ?>"><?php echo e(t('poste.supprimer')); ?></a>
                        <form method="post" action="<?php echo e(frontUrl('historique')); ?>" novalidate>
                            <input type="hidden" name="csrf" value="<?php echo e($jeton); ?>">
                            <input type="hidden" name="id_colis" value="<?php echo e($colis['id_colis']); ?>">
                            <button class="button button-light" type="submit" aria-label="<?php echo e(t('poste.annuler_envoi_libelle') . $colis['numero_suivi']); ?>"><?php echo e(t('poste.annuler_envoi')); ?></button>
                        </form>
                        </div>
                    <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php if ($nombrePages > 1): ?>
            <?php $parametresPagination = ['q' => $filtres['q'] ?? '', 'id_bureau' => $filtres['id_bureau'] ?? '', 'statut' => $filtres['statut'] ?? '', 'date_debut' => $filtres['date_debut'] ?? '', 'date_fin' => $filtres['date_fin'] ?? '']; ?>
            <nav class="poste-pagination" aria-label="<?php echo e(t('poste.pagination')); ?>">
                <?php if ($pageActuelle > 1): ?><a class="button button-light" href="<?php echo e(frontUrl('mes-colis', array_merge($parametresPagination, ['p' => $pageActuelle - 1]))); ?>"><?php echo e(t('poste.page_precedente')); ?></a><?php endif; ?>
                <span><?php echo e(t('poste.page')); ?> <bdi><?php echo (int) $pageActuelle; ?> / <?php echo (int) $nombrePages; ?></bdi></span>
                <?php if ($pageActuelle < $nombrePages): ?><a class="button button-light" href="<?php echo e(frontUrl('mes-colis', array_merge($parametresPagination, ['p' => $pageActuelle + 1]))); ?>"><?php echo e(t('poste.page_suivante')); ?></a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
