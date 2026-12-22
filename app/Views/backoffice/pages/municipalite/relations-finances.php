<?php require dirname(__DIR__, 3) . '/municipalite-ui.php'; ?>
<div class="muni-ui">
  <section class="muni-heading">
    <span class="muni-kicker">Back Office · Municipalité · Finances</span>
    <h1>Relations avec les Finances</h1>
    <p>Retrouvez les demandes municipales associées à une propriété déclarée aux Finances, avec l’état de leurs frais.</p>
    <div class="muni-actions"><a class="muni-action" href="index.php?page=admin-demandes-municipales">Demandes municipales</a><a class="muni-action" href="index.php?page=admin-municipalite-relations-cnam">Relation CNAM</a></div>
  </section>
  <h2 class="muni-section-title">Demandes liées · <?= count($relations) ?></h2>
  <?php if (!$relations): ?><p class="muni-empty" role="status">Aucune demande liée. Une relation apparaît lorsqu’un citoyen choisit une de ses propriétés pour une autorisation d’occupation du domaine public.</p><?php else: ?>
    <div class="muni-table"><table class="table align-middle">
      <thead><tr><th>Demande</th><th>Citoyen / service</th><th>Propriété</th><th>Frais</th><th>Date du lien</th></tr></thead>
      <tbody><?php foreach ($relations as $r): ?><tr>
        <td>DM-<?= str_pad((string) $r['id_demande'], 5, '0', STR_PAD_LEFT) ?><br><small><?= e(str_replace('_', ' ', $r['statut_demande'])) ?></small></td>
        <td><?= e($r['citoyen_prenom'] . ' ' . $r['citoyen_nom']) ?><br><small><?= e($r['service']) ?></small></td>
        <td><?= e($r['propriete_reference']) ?><br><small><?= e($r['adresse']) ?></small></td>
        <td><?= e(str_replace('_', ' ', $r['paiement_statut'] ?? 'sans_frais')) ?><?php if ($r['montant'] !== null): ?><br><small><?= e(number_format((float) $r['montant'], 3, ',', ' ')) ?> DT</small><?php endif; ?></td>
        <td><?= e(date('d/m/Y H:i', strtotime($r['cree_le']))) ?></td>
      </tr><?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</div>
