<section class="poste-hero" aria-labelledby="relations-finances-title">
  <span class="poste-hero-label">Back Office · Municipalité ↔ Finances</span>
  <h1 class="page-title" id="relations-finances-title">Relations avec les Finances</h1>
  <p>Demandes municipales liées aux propriétés déclarées à la Recette des Finances et suivi de leurs frais.</p>
  <a class="btn-custom btn-custom-primary text-decoration-none" href="index.php?page=admin-paiements-municipalite">Ouvrir les frais municipaux à encaisser</a>
</section>

<?php if ($relations === []): ?>
  <section class="content-panel mt-4 p-4" role="status"><h2 class="h5">Aucune demande liée aux Finances</h2><p class="mb-0">Une relation apparaîtra lorsqu’une demande municipale sera enregistrée avec une propriété du citoyen.</p></section>
<?php else: ?>
  <div class="table-responsive content-panel mt-4"><table class="table align-middle">
    <caption class="visually-hidden">Relations entre les demandes municipales et les propriétés aux Finances</caption>
    <thead><tr><th scope="col">Demande municipale</th><th scope="col">Citoyen / service</th><th scope="col">Propriété</th><th scope="col">Frais municipaux</th><th scope="col">Relation créée le</th></tr></thead>
    <tbody><?php foreach ($relations as $r): ?><tr>
      <td>DM-<?= str_pad((string)$r['id_demande'],5,'0',STR_PAD_LEFT) ?><br><small><?= e(str_replace('_',' ',$r['statut_demande'])) ?></small></td>
      <td><?= e(trim($r['citoyen_prenom'].' '.$r['citoyen_nom'])) ?><br><small><?= e($r['email']) ?><br><?= e($r['service']) ?></small></td>
      <td><?= e($r['propriete_reference']) ?><br><small><?= e($r['adresse']) ?></small></td>
      <td><?= e($r['paiement_statut'] ?? 'sans frais') ?><?php if ($r['montant'] !== null): ?><br><small><?= e(number_format((float)$r['montant'],3,',',' ')) ?> DT<?php if (!empty($r['paiement_reference'])): ?> · <?= e($r['paiement_reference']) ?><?php endif; ?></small><?php endif; ?></td>
      <td><?= e(date('d/m/Y H:i',strtotime($r['cree_le']))) ?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
<?php endif; ?>
