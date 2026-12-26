<div class="finances-page">
  <section class="pa-hero pa-hero--finances">
    <div>
      <span class="pa-eyebrow"><i class="bi bi-bank"></i> Administration · Recette des Finances</span>
      <h1 class="page-title">Frais municipaux à encaisser</h1>
      <p>Confirmez le paiement au guichet des frais des autorisations municipales d’occupation du domaine public.</p>
    </div>
    <div class="pa-hero-actions"><a class="btn-custom btn-custom-light text-decoration-none" href="index.php?page=admin-impots"><i class="bi bi-receipt"></i> Gérer les impôts</a></div>
  </section>

  <p class="alert alert-info">Le citoyen présente la référence DM de sa demande et règle les frais au guichet. Confirmez uniquement après encaissement réel ; cette page n’effectue aucun débit bancaire.</p>
  <?php if ($liste === []): ?>
    <section class="table-card-custom p-4"><h2 class="h5">Aucun règlement municipal en attente</h2><p class="mb-0">Les demandes liées à une propriété apparaîtront ici après leur envoi depuis le module Municipalité.</p></section>
  <?php else: ?>
    <section class="table-card-custom">
      <div class="table-responsive">
        <table class="table-custom"><caption class="visually-hidden">Paiements municipaux reçus par les Finances</caption>
          <thead><tr><th scope="col">Référence demande</th><th scope="col">Citoyen</th><th scope="col">Propriété</th><th scope="col">Montant</th><th scope="col">État</th><th scope="col">Confirmation du reçu</th></tr></thead>
          <tbody>
          <?php foreach ($liste as $paiement): ?>
            <tr>
              <th scope="row">DM-<?= str_pad((string) $paiement['id_demande'],5,'0',STR_PAD_LEFT) ?><br><small><?= e(date('d/m/Y H:i',strtotime($paiement['cree_le']))) ?></small></th>
              <td><?= e(trim($paiement['prenom'].' '.$paiement['nom'])) ?><br><small><?= e($paiement['email']) ?></small></td>
              <td><?= e($paiement['propriete_reference']) ?><br><small><?= e($paiement['adresse']) ?></small></td>
              <td><strong><?= e(number_format((float)$paiement['montant'],3,',',' ')) ?> DT</strong></td>
              <td><?= $paiement['statut']==='payee' ? 'Payé' : 'À régler' ?></td>
              <td>
                <?php if ($paiement['statut']==='en_attente'): ?>
                  <form method="post" action="index.php?page=admin-paiements-municipalite" class="d-grid gap-2">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="id_paiement" value="<?= (int)$paiement['id_paiement'] ?>">
                    <label class="form-label-custom" for="recu-finances-<?= (int)$paiement['id_paiement'] ?>">Référence du reçu</label>
                    <input class="form-control-custom" id="recu-finances-<?= (int)$paiement['id_paiement'] ?>" name="reference_recu" required data-message="La référence du reçu contient 3 à 64 caractères : lettres, chiffres, / _ . ou -." minlength="3" maxlength="64" pattern="[A-Za-z0-9][A-Za-z0-9/_.\-]{2,63}">
                    <label><input type="checkbox" name="reglement_verifie" value="1" required> Règlement encaissé au guichet</label>
                    <button class="btn-custom btn-custom-primary" type="submit">Confirmer le paiement</button>
                  </form>
                <?php else: ?>
                  <strong><?= e($paiement['reference'] ?? 'Paiement confirmé') ?></strong><br><small><?= e(date('d/m/Y H:i',strtotime($paiement['paye_le']))) ?></small>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </section>
  <?php endif; ?>
</div>
