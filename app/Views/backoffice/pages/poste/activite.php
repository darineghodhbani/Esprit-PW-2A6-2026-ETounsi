<?php
$stats = $poste['stats'];
$liste = $poste['liste'];
$section = 'dashboard';
$indicateurs = $poste['indicateurs'];
?>
<div class="poste-activity" aria-label="Activité du module Poste">

    <section class="pa-hero" aria-labelledby="tableau-de-bord">
        <div class="pa-hero-text">
            <span class="pa-eyebrow"><i class="bi bi-envelope" aria-hidden="true"></i> Administration · Poste</span>
            <h1 id="tableau-de-bord" class="page-title">Activité Poste</h1>
            <p>Bienvenue dans votre espace de gestion des colis et des bureaux de poste.</p>
        </div>
        <div class="pa-hero-actions">
            <a class="btn-custom btn-custom-primary" href="?espace=admin&amp;page=addColis"><i class="bi bi-plus-lg" aria-hidden="true"></i> Enregistrer un colis</a>
            <a class="btn-custom btn-custom-light" href="index.php?page=admin-bureaux"><i class="bi bi-geo-alt" aria-hidden="true"></i> Bureaux</a>
        </div>
    </section>

    <section class="pa-card poste-recherche" aria-labelledby="selection-statistiques">
        <h2 id="selection-statistiques">Choisir les colis à analyser</h2>
        <?php if ($erreursFiltres): ?>
            <div class="alert alert-danger mt-3" role="alert"><?php foreach ($erreursFiltres as $erreurFiltre): ?><p class="mb-1"><?php echo e($erreurFiltre); ?></p><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="get" action="index.php" class="poste-filtres-avances poste-filtres-statistiques">
            <input type="hidden" name="page" value="admin-poste">
            <div class="poste-filtre-champ">
                <label for="id_bureau" class="form-label-custom">Bureau de départ</label>
                <select id="id_bureau" name="id_bureau" class="form-select-custom">
                    <option value="">Tous les bureaux</option>
                    <?php foreach ($bureaux as $bureau): ?><option value="<?php echo (int) $bureau['id_bureau']; ?>" <?php if ((string) $filtres['id_bureau'] === (string) $bureau['id_bureau']) echo 'selected'; ?>><?php echo e($bureau['nom'] . ' — ' . $bureau['ville']); ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="poste-filtre-champ">
                <label for="date_debut" class="form-label-custom">Déclaration du</label>
                <input type="date" id="date_debut" name="date_debut" class="form-control-custom" value="<?php echo e($filtres['date_debut']); ?>">
            </div>
            <div class="poste-filtre-champ">
                <label for="date_fin" class="form-label-custom">Au</label>
                <input type="date" id="date_fin" name="date_fin" class="form-control-custom" value="<?php echo e($filtres['date_fin']); ?>">
            </div>
            <div class="poste-filtre-actions">
                <button type="submit" class="btn-custom btn-custom-primary">Analyser</button>
                <a href="index.php?page=admin-poste" class="btn-custom btn-custom-light">Tout afficher</a>
            </div>
        </form>
        <p class="poste-note">Les indicateurs de colis suivent cette sélection. Le nombre de bureaux reste celui de l’annuaire complet.</p>
    </section>

    <ul class="pa-metrics" aria-label="Chiffres du module Poste">
        <?php foreach ($stats as $stat): ?>
            <li class="pa-metric">
                <span class="pa-metric-icon"><i class="bi bi-<?php echo e($stat['icon']); ?>" aria-hidden="true"></i></span>
                <strong><?php echo e($stat['value']); ?></strong>
                <span><?php echo e($stat['label']); ?></span>
            </li>
        <?php endforeach; ?>
    </ul>

    <ul class="poste-indicateurs" aria-label="Indicateurs de la sélection">
        <li><span>Taux de livraison</span><strong><?php echo e(number_format((float) $indicateurs['taux_livraison'], 1, ',', ' ')); ?> %</strong><small>Colis livrés / tous les colis sélectionnés, y compris les annulés.</small></li>
        <li><span>Délai moyen de livraison</span><strong><?php echo $indicateurs['delai_moyen_jours'] === null ? 'Non mesuré' : e(number_format((float) $indicateurs['delai_moyen_jours'], 2, ',', ' ') . ' jours'); ?></strong><small><?php echo (int) $indicateurs['livraisons_mesurees']; ?> livraison(s) avec dates réelles d’acceptation et de livraison.</small></li>
        <li><span>Total des tarifs estimés</span><strong><?php echo e(posteMontant((int) $indicateurs['tarifs_millimes'])); ?></strong><small>Barème de démonstration · <?php echo (int) $indicateurs['tarifs_renseignes']; ?> colis renseigné(s). Aucun encaissement comptabilisé.</small></li>
        <li><span>Délai indicatif dépassé</span><strong><?php echo (int) $indicateurs['retards']; ?></strong><small>Envois acceptés ou en transit dont le délai enregistré est dépassé.</small></li>
    </ul>

    <div class="poste-statistiques-grille">
        <section class="table-card-custom" aria-labelledby="repartition-bureaux">
            <div class="poste-resultats-entete"><h2 id="repartition-bureaux">Répartition par bureau</h2></div>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Statistiques par bureau">
                <table class="table-custom">
                    <caption class="visually-hidden">Colis de la sélection par bureau de départ</caption>
                    <thead><tr><th scope="col">Bureau</th><th scope="col">Total</th><th scope="col">En attente</th><th scope="col">Livrés</th><th scope="col">Délai dépassé</th></tr></thead>
                    <tbody>
                    <?php if ($poste['par_bureau'] === []): ?><tr><td colspan="5" class="text-center py-4">Aucun colis dans cette sélection.</td></tr><?php endif; ?>
                    <?php foreach ($poste['par_bureau'] as $bureau): ?>
                        <tr><th scope="row"><?php echo e($bureau['bureau']); ?><br><small class="text-secondary"><?php echo e($bureau['ville']); ?></small></th><td><?php echo (int) $bureau['total']; ?></td><td><?php echo (int) $bureau['en_attente']; ?></td><td><?php echo (int) $bureau['livres']; ?></td><td><?php echo (int) $bureau['en_retard']; ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="table-card-custom" aria-labelledby="repartition-mois">
            <div class="poste-resultats-entete"><h2 id="repartition-mois">Répartition par mois</h2><small>Mois de déclaration des colis.</small></div>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Statistiques par mois">
                <table class="table-custom">
                    <caption class="visually-hidden">Colis de la sélection par mois de déclaration</caption>
                    <thead><tr><th scope="col">Mois</th><th scope="col">Total</th><th scope="col">Livrés</th></tr></thead>
                    <tbody>
                    <?php if ($poste['par_mois'] === []): ?><tr><td colspan="3" class="text-center py-4">Aucun colis dans cette sélection.</td></tr><?php endif; ?>
                    <?php foreach ($poste['par_mois'] as $mois): ?>
                        <tr><th scope="row"><?php echo e(date('m/Y', strtotime($mois['mois'] . '-01'))); ?></th><td><?php echo (int) $mois['total']; ?></td><td><?php echo (int) $mois['livres']; ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <section class="table-card-custom" aria-labelledby="derniers-colis">
        <div class="table-header-control poste-card-header">
            <h2 id="derniers-colis">Derniers colis de la sélection</h2>
            <a class="btn-custom btn-custom-light" href="index.php?<?php echo e(http_build_query(['page' => 'admin-colis', 'id_bureau' => $filtres['id_bureau'], 'date_debut' => $filtres['date_debut'], 'date_fin' => $filtres['date_fin']])); ?>">Voir la liste complète <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <?php if ($liste === []): ?>
            <p class="poste-empty">Aucun colis enregistré.</p>
        <?php else: ?>
            <?php require __DIR__ . '/../../partials/poste-colis.php'; ?>
        <?php endif; ?>
    </section>
</div>
