<?php
$stats = $poste['stats'];
$liste = $poste['liste'];
$section = 'dashboard';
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

    <ul class="pa-metrics" aria-label="Chiffres du module Poste">
        <?php foreach ($stats as $stat): ?>
            <li class="pa-metric">
                <span class="pa-metric-icon"><i class="bi bi-<?php echo e($stat['icon']); ?>" aria-hidden="true"></i></span>
                <strong><?php echo e($stat['value']); ?></strong>
                <span><?php echo e($stat['label']); ?></span>
            </li>
        <?php endforeach; ?>
    </ul>

    <section class="table-card-custom" aria-labelledby="derniers-colis">
        <div class="table-header-control poste-card-header">
            <h2 id="derniers-colis">Derniers colis</h2>
            <a class="btn-custom btn-custom-light" href="?espace=admin&amp;page=colis">Voir tous les colis <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <?php if ($liste === []): ?>
            <p class="poste-empty">Aucun colis enregistré.</p>
        <?php else: ?>
            <?php require __DIR__ . '/../../partials/poste-colis.php'; ?>
        <?php endif; ?>
    </section>
</div>
