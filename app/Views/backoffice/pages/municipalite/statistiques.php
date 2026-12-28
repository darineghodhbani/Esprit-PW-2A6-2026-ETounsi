<?php require dirname(__DIR__, 3) . '/municipalite-ui.php'; ?>
<div class="muni-ui">
  <section class="muni-heading">
    <span class="muni-kicker">Back Office · Municipalité</span>
    <h1>Statistiques et historique</h1>
    <p>Vue des demandes, paiements enregistrés et actions de traitement.</p>
    <div class="muni-actions"><a class="muni-action" href="index.php?page=admin-demandes-municipales">Gérer les demandes</a></div>
  </section>
  <div class="muni-metrics" aria-label="Vue d’ensemble municipale">
    <article class="muni-metric">
      <span class="muni-metric-icon" aria-hidden="true"><?= et_icon('file') ?></span>
      <div><strong><?= (int) array_sum(array_column($statistiques['statuts'], 'total')) ?></strong><small>Demandes enregistrées</small></div>
    </article>
    <article class="muni-metric">
      <span class="muni-metric-icon" aria-hidden="true"><?= et_icon('clock') ?></span>
      <div><strong><?= (int) $statistiques['rdv'] ?></strong><small>Rendez-vous confirmés · 7 jours</small></div>
    </article>
    <article class="muni-metric">
      <span class="muni-metric-icon" aria-hidden="true"><?= et_icon('check') ?></span>
      <div><strong><?= (int) array_sum(array_column($statistiques['paiements'], 'total')) ?></strong><small>Paiements enregistrés</small></div>
    </article>
  </div>
  <h2 class="muni-section-title">Demandes par statut</h2>
  <div class="muni-grid">
    <?php foreach ($statistiques['statuts'] as $ligne): ?>
      <article class="muni-card"><span class="muni-tag"><?= e(str_replace('_', ' ', $ligne['statut'])) ?></span><h3><?= (int) $ligne['total'] ?></h3><p>Demande(s)</p></article>
    <?php endforeach; ?>
    <article class="muni-card"><span class="muni-tag">7 prochains jours</span><h3><?= (int) $statistiques['rdv'] ?></h3><p>Rendez-vous confirmés</p></article>
  </div>
  <h2 class="muni-section-title">Paiements</h2>
  <?php if (!$statistiques['paiements']): ?><p class="muni-empty">Aucun paiement enregistré.</p><?php endif; ?>
  <div class="muni-grid">
    <?php foreach ($statistiques['paiements'] as $ligne): ?>
      <article class="muni-card"><span class="muni-tag"><?= e(str_replace('_', ' ', $ligne['statut'])) ?></span>
        <h3><?= e(number_format((float) $ligne['montant'], 3, ',', ' ')) ?> DT</h3><p><?= (int) $ligne['total'] ?> paiement(s)</p></article>
    <?php endforeach; ?>
  </div>
  <h2 class="muni-section-title">Demandes par service</h2>
  <div class="muni-table"><table class="table"><thead><tr><th>Service</th><th>Total</th></tr></thead><tbody>
    <?php foreach ($statistiques['services'] as $ligne): ?><tr><td><?= e($ligne['libelle']) ?></td><td><?= (int) $ligne['total'] ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <h2 class="muni-section-title">Historique des actions</h2>
  <?php if (!$historique): ?><p class="muni-empty">Les nouveaux dépôts et changements de statut apparaîtront ici.</p><?php else: ?>
    <div class="muni-table"><table class="table"><thead><tr><th>Date</th><th>Dossier</th><th>Action</th><th>Statut</th><th>Compte</th></tr></thead><tbody>
      <?php foreach ($historique as $ligne): ?><tr>
        <td><?= e($ligne['cree_le']) ?></td><td>DM-<?= str_pad((string) $ligne['id_demande'], 5, '0', STR_PAD_LEFT) ?></td>
        <td><?= e($ligne['action']) ?></td><td><?= e(($ligne['ancien_statut'] ?? '—') . ' → ' . $ligne['nouveau_statut']) ?></td>
        <td><?= e(trim(($ligne['prenom'] ?? '') . ' ' . ($ligne['nom'] ?? '')) ?: 'Compte indisponible') ?></td>
      </tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
</div>
