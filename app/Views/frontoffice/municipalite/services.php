<?php require dirname(__DIR__, 2) . '/municipalite-ui.php'; ?>
<div class="muni-ui">
  <section class="muni-heading">
    <span class="muni-kicker">E-Tounsi · Municipalité</span>
    <h1><?= $currentPage === 'municipalite-rendez-vous' ? 'Rendez-vous municipaux' : 'Démarches municipales' ?></h1>
    <p>Choisissez un service, renseignez votre demande et retrouvez son avancement dans votre espace.</p>
    <div class="muni-actions">
      <a class="muni-action" href="index.php?page=municipalite-suivi">Mes demandes et notifications</a>
      <a class="muni-action" href="index.php?page=municipalite-documents">Mes documents</a>
    </div>
  </section>
  <form class="search-form" method="get" action="index.php" role="search">
    <input type="hidden" name="page" value="<?= e($currentPage) ?>">
    <label class="sr-only" for="municipalite-service-search">Rechercher un service municipal</label>
    <input id="municipalite-service-search" type="search" name="q" maxlength="100" value="<?= e($recherche) ?>" placeholder="Rechercher un service ou un document">
    <button class="button button-dark button-small" type="submit">Rechercher</button>
  </form>
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
    <h2 class="muni-section-title">Services disponibles</h2>
    <span class="muni-tag" role="status"><?= count($services) ?> résultat(s)</span>
  </div>
  <?php if ($recherche !== ''): ?><p><a class="text-link" href="index.php?page=<?= e($currentPage) ?>">Afficher tous les services</a></p><?php endif; ?>
  <?php if ($services === []): ?><p class="muni-empty" role="status">Aucun service municipal ne correspond à votre recherche.</p><?php endif; ?>
  <div class="muni-grid">
    <?php foreach ($services as $i => $service): ?>
      <a class="muni-card" href="index.php?page=municipalite-demande&amp;id=<?= (int) $service['id_service'] ?>">
        <div class="muni-card-top">
          <span class="muni-card-icon" aria-hidden="true"><?= et_icon($service['mode_traitement'] === 'rendez_vous' ? 'clock' : 'file') ?></span>
          <span class="muni-tag"><?= $service['mode_traitement'] === 'rendez_vous' ? 'Rendez-vous' : 'Formulaire' ?></span>
        </div>
        <h3 class="h5"><?= e($service['libelle']) ?></h3>
        <p><?= e($service['description']) ?></p>
        <div class="muni-meta"><strong><?= e(number_format((float) $service['frais'], 3, ',', ' ')) ?> DT</strong></div>
        <p><strong>À préparer</strong> · <?= e($service['pieces_requises']) ?></p>
        <span class="text-link"><?= $service['mode_traitement'] === 'rendez_vous' ? 'Choisir un rendez-vous' : 'Ouvrir le formulaire' ?> →</span>
      </a>
    <?php endforeach; ?>
  </div>
</div>
