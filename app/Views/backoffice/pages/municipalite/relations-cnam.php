<?php require dirname(__DIR__, 3) . '/municipalite-ui.php'; ?>
<div class="muni-ui">
  <section class="muni-heading">
    <span class="muni-kicker">Back Office · Municipalité · CNAM</span>
    <h1>Relations avec la CNAM</h1>
    <p>Les extraits municipaux sélectionnés comme justificatifs dans un dossier CNAM apparaissent ici.</p>
    <div class="muni-actions"><a class="muni-action" href="index.php?page=admin-demandes-municipales">Demandes municipales</a><a class="muni-action" href="index.php?page=admin-municipalite-relations-finances">Relation Finances</a></div>
  </section>
  <h2 class="muni-section-title">Justificatifs liés · <?= count($relations) ?></h2>
  <?php if (!$relations): ?><p class="muni-empty" role="status">Aucun justificatif lié. Le citoyen peut sélectionner un extrait de naissance municipal disponible dans le formulaire de bénéficiaire CNAM.</p><?php else: ?>
    <div class="muni-table"><table class="table align-middle">
      <thead><tr><th>Demande</th><th>Citoyen</th><th>Document municipal</th><th>Pièce CNAM</th><th>Date du lien</th></tr></thead>
      <tbody><?php foreach ($relations as $r): ?><tr>
        <td>DM-<?= str_pad((string) $r['id_demande'], 5, '0', STR_PAD_LEFT) ?><br><small><?= e($r['service']) ?></small></td>
        <td><?= e($r['citoyen_prenom'] . ' ' . $r['citoyen_nom']) ?><br><small><?= e($r['email']) ?></small></td>
        <td><?= e($r['document_municipal']) ?><br><span class="muni-tag"><?= e(str_replace('_', ' ', $r['statut_document'])) ?></span></td>
        <td>CNAM #<?= (int) $r['id_document_cnam'] ?> · <?= e($r['type_document_cnam']) ?></td>
        <td><?= e(date('d/m/Y H:i', strtotime($r['cree_le']))) ?></td>
      </tr><?php endforeach; ?></tbody>
    </table></div>
  <?php endif; ?>
</div>
