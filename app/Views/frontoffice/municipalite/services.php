<?php require_once __DIR__ . '/../includes/icons.php'; ?>
<section class="poste-hero" aria-labelledby="municipalite-title">
  <span class="poste-hero-label">E-Tounsi · Municipalité</span><h1 class="page-title" id="municipalite-title">Démarches municipales</h1>
  <p>Choisissez un service pour déposer une demande ou prendre rendez-vous. Retrouvez ensuite le récépissé, le paiement et les notifications dans votre suivi.</p>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn-custom btn-custom-primary" href="index.php?page=municipalite-suivi">Mes demandes et notifications</a>
    <?php if (($utilisateur['role'] ?? '') === 'admin'): ?><a class="btn-custom btn-custom-light" href="index.php?page=admin-municipalite-agents">Accès des agents municipaux</a><?php endif; ?>
  </div>
</section>
<form class="search-form" method="get" action="index.php" role="search">
  <input type="hidden" name="page" value="<?= e($currentPage) ?>">
  <?= et_icon('search') ?>
  <label class="sr-only" for="municipalite-service-search">Rechercher un service municipal</label>
  <input id="municipalite-service-search" type="search" name="q" maxlength="100" value="<?= e($recherche) ?>" placeholder="Rechercher un service ou un document…">
  <button class="button button-dark button-small" type="submit">Rechercher</button>
</form>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3" role="status">
  <p class="small-note mb-0"><?= count($services) ?> service(s) trouvé(s)<?php if ($recherche !== ''): ?> pour « <bdi><?= e($recherche) ?></bdi> »<?php endif; ?></p>
  <?php if ($recherche !== ''): ?><a class="text-link" href="index.php?page=<?= e($currentPage) ?>">Afficher tous les services</a><?php endif; ?>
</div>
<section class="module-page" style="--module-accent:#365F90" aria-label="Services municipaux">
<div class="planned-services">
<?php if ($services === []): ?><p class="content-panel" role="status">Aucun service municipal ne correspond à votre recherche.</p><?php endif; ?>
<?php foreach($services as $i=>$service): ?><a class="service-link" href="index.php?page=municipalite-demande&amp;id=<?= (int)$service['id_service'] ?>"><article>
  <span class="step-number"><?= str_pad((string)($i+1),2,'0',STR_PAD_LEFT) ?></span><div>
    <h3><?= e($service['libelle']) ?></h3><p><?= e($service['description']) ?></p>
    <p><strong>Frais :</strong> <?= e(number_format((float)$service['frais'],3,',',' ')) ?> DT</p><p><strong>À préparer :</strong> <?= e($service['pieces_requises']) ?></p>
    <span class="badge badge-success"><?= $service['mode_traitement']==='rendez_vous'?'Prendre rendez-vous':'Formulaire · retrait au guichet' ?></span>
  </div><span class="card-arrow" aria-hidden="true">→</span>
</article></a><?php endforeach; ?>
</div></section>
