<section class="poste-hero" aria-labelledby="relations-cnam-title">
  <span class="poste-hero-label">Back Office · Municipalité ↔ CNAM</span>
  <h1 class="page-title" id="relations-cnam-title">Relations avec la CNAM</h1>
  <p>Documents municipaux de naissance rattachés aux justificatifs déposés dans les dossiers CNAM.</p>
</section>

<?php if ($relations === []): ?>
  <section class="content-panel mt-4 p-4" role="status"><h2 class="h5">Aucun document lié à la CNAM</h2><p class="mb-0">Une relation apparaîtra lorsqu’un citoyen sélectionnera un extrait municipal disponible dans son formulaire de bénéficiaire CNAM.</p></section>
<?php else: ?>
  <div class="table-responsive content-panel mt-4"><table class="table align-middle">
    <caption class="visually-hidden">Relations entre les documents municipaux et les pièces CNAM</caption>
    <thead><tr><th scope="col">Demande municipale</th><th scope="col">Citoyen</th><th scope="col">Document municipal</th><th scope="col">Pièce CNAM</th><th scope="col">Lien créé le</th></tr></thead>
    <tbody><?php foreach ($relations as $r): ?><tr>
      <td>DM-<?= str_pad((string)$r['id_demande'],5,'0',STR_PAD_LEFT) ?><br><small><?= e($r['service']) ?> · <?= e(str_replace('_',' ',$r['statut_demande'])) ?></small></td>
      <td><?= e(trim($r['citoyen_prenom'].' '.$r['citoyen_nom'])) ?><br><small><?= e($r['email']) ?></small></td>
      <td><?= e($r['document_municipal']) ?><br><small><?= e(str_replace('_',' ',$r['statut_document'])) ?></small></td>
      <td>CNAM #<?= (int)$r['id_document_cnam'] ?> · <?= e($r['type_document_cnam']) ?><br><small><?= e($r['nom_original']) ?></small></td>
      <td><?= e(date('d/m/Y H:i',strtotime($r['cree_le']))) ?></td>
    </tr><?php endforeach; ?></tbody>
  </table></div>
<?php endif; ?>
