<?php
$badges = ['en_attente_paiement' => 'pending', 'actif' => 'success', 'a_venir' => 'success', 'expire' => '', 'annule' => 'failed'];
$libellesStatut = ['en_attente_paiement' => 'En attente de paiement', 'paye' => 'Payé', 'annule' => 'Annulé'];
$filtreActif = $statut !== '' || $idBureau > 0 || $recherche !== '';
?>
<div class="page-header">
  <div>
    <h1 class="page-title">Abonnements</h1>
    <p class="page-subtitle">Transport → Poste : le citoyen paie au guichet du bureau choisi, puis vous enregistrez la référence du reçu.</p>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-12 col-sm-4">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">En attente de paiement</span><span class="stat-icone stat-jaune"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span></div>
      <div class="stat-value"><?php echo (int) $stats['en_attente']; ?></div>
    </div>
  </div>
  <div class="col-12 col-sm-4">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">Actifs aujourd’hui</span><span class="stat-icone stat-rouge"><i class="bi bi-ticket-perforated" aria-hidden="true"></i></span></div>
      <div class="stat-value"><?php echo (int) $stats['actifs']; ?></div>
    </div>
  </div>
  <div class="col-12 col-sm-4">
    <div class="card card-stat">
      <div class="card-header"><span class="stat-label">Montant encaissé</span><span class="stat-icone stat-gris"><i class="bi bi-cash-coin" aria-hidden="true"></i></span></div>
      <div class="stat-value"><?php echo e(number_format((float) $stats['encaisse'], 3, '.', ' ')); ?> <small class="stat-unit">DT</small></div>
    </div>
  </div>
</div>

<section class="table-card-custom" aria-label="Abonnements">
  <form method="get" action="index.php" class="table-header-control transport-filter" novalidate>
    <input type="hidden" name="page" value="admin-abonnements">
    <div class="transport-filter-field">
      <label for="statut" class="form-label-custom">État</label>
      <select class="form-select-custom" id="statut" name="statut">
        <option value="">Tous les états</option>
        <?php foreach ($libellesStatut as $valeur => $libelle): ?>
          <option value="<?php echo e($valeur); ?>" <?php if ($statut === $valeur) echo 'selected'; ?>><?php echo e($libelle); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="transport-filter-field">
      <label for="bureau" class="form-label-custom">Bureau de poste</label>
      <select class="form-select-custom" id="bureau" name="bureau">
        <option value="0">Tous les bureaux</option>
        <?php foreach ($bureaux as $b): ?>
          <option value="<?php echo (int) $b['id_bureau']; ?>" <?php if ((int) $b['id_bureau'] === $idBureau) echo 'selected'; ?>><?php echo e($b['nom'] . ' — ' . $b['ville']); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="transport-filter-field">
      <label for="q" class="form-label-custom">Référence, citoyen ou ligne</label>
      <input class="form-control-custom" type="search" id="q" name="q" maxlength="100" value="<?php echo e($recherche); ?>" placeholder="Ex : ABT-…">
    </div>
    <div class="transport-filter-actions">
      <button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button>
      <?php if ($filtreActif): ?>
        <a href="index.php?page=admin-abonnements" class="btn-custom btn-custom-light text-decoration-none">Effacer</a>
      <?php endif; ?>
    </div>
  </form>

  <div class="table-responsive" tabindex="0" role="region" aria-label="Tableau des abonnements">
    <table class="table-custom">
      <caption class="visually-hidden">Abonnements de transport et bureau de poste de paiement</caption>
      <thead>
        <tr>
          <th scope="col">Référence</th>
          <th scope="col">Citoyen</th>
          <th scope="col">Ligne, formule et montant</th>
          <th scope="col">Bureau de poste</th>
          <th scope="col">État</th>
          <th scope="col" class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$liste): ?>
          <tr><td colspan="6" class="text-center py-4">Aucun abonnement<?php echo $filtreActif ? ' ne correspond à ces filtres' : ' pour le moment'; ?>.</td></tr>
        <?php endif; ?>

        <?php foreach ($liste as $a): ?>
          <?php $reference = $a['reference_paiement']; ?>
          <tr>
            <td class="text-nowrap"><strong><?php echo e($reference); ?></strong><br><small class="text-muted">Demandé le <?php echo e(AbonnementTransportController::date($a['date_demande'])); ?></small></td>
            <td><?php echo e(trim($a['citoyen_prenom'] . ' ' . $a['citoyen_nom'])); ?><br><small class="text-muted"><?php echo e($a['citoyen_email']); ?></small></td>
            <td><span class="numero-ligne"><?php echo e($a['numero']); ?></span> <?php echo e($a['ligne_nom']); ?><br><small class="text-muted"><?php echo e($a['formule']); ?> · <?php echo (int) AbonnementTransport::FORMULES[$a['formule']]['jours']; ?> jours · <strong class="text-nowrap"><?php echo e(AbonnementTransportController::dinars($a['montant'])); ?></strong></small></td>
            <td><?php echo e($a['bureau_nom']); ?><br><small class="text-muted"><?php echo e($a['bureau_ville']); ?></small></td>
            <td>
              <span class="badge-table text-nowrap <?php echo e($badges[$a['etat']] ?? ''); ?>"><?php echo e(AbonnementTransportController::libelleEtat($a['etat'])); ?></span>
              <?php if ($a['statut'] === 'paye'): ?>
                <br><small class="text-muted text-nowrap">Reçu <?php echo e($a['reference_recu']); ?></small>
                <br><small class="text-muted text-nowrap"><?php echo e(AbonnementTransportController::date($a['date_debut']) . ' → ' . AbonnementTransportController::date($a['date_fin'])); ?></small>
              <?php endif; ?>
            </td>
            <td>
              <div class="d-flex justify-content-center gap-1">
                <?php if ($a['statut'] === 'en_attente_paiement'): ?>
                  <a href="index.php?page=admin-abonnement-paiement&amp;id=<?php echo (int) $a['id_abonnement']; ?>" class="table-btn-action" title="Enregistrer le paiement" aria-label="Enregistrer le paiement de l’abonnement <?php echo e($reference); ?>"><i class="bi bi-cash-coin" aria-hidden="true"></i></a>
                  <form method="post" action="index.php?page=admin-abonnement-annuler" class="d-inline" data-confirm="Annuler la demande <?php echo e($reference); ?> ?">
                    <input type="hidden" name="csrf" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="id" value="<?php echo (int) $a['id_abonnement']; ?>">
                    <button type="submit" class="table-btn-action border-0" title="Annuler la demande" aria-label="Annuler la demande <?php echo e($reference); ?>"><i class="bi bi-x-circle" aria-hidden="true"></i></button>
                  </form>
                <?php endif; ?>
                <?php if ($a['statut'] === 'annule'): ?>
                  <form method="post" action="index.php?page=admin-abonnement-delete" class="d-inline" data-confirm="Supprimer la demande <?php echo e($reference); ?> ?">
                    <input type="hidden" name="csrf" value="<?php echo e($csrfToken); ?>">
                    <input type="hidden" name="id" value="<?php echo (int) $a['id_abonnement']; ?>">
                    <button type="submit" class="table-btn-action delete border-0" title="Supprimer" aria-label="Supprimer la demande <?php echo e($reference); ?>"><i class="bi bi-trash" aria-hidden="true"></i></button>
                  </form>
                <?php elseif ($a['statut'] === 'paye'): ?>
                  <span class="text-muted small">Conservé</span>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
