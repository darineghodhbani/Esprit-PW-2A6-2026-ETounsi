<?php $taux = static fn($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); ?>
<div class="page-header cnam-admin-head">
  <div>
    <h1 class="page-title">Barème de remboursement</h1>
    <p class="page-subtitle">CNAM · taux pris en charge et tarifs de référence utilisés pour proposer le montant de chaque demande.</p>
  </div>
  <a href="index.php?page=admin-demandes-cnam" class="btn-custom btn-custom-light text-decoration-none"><i class="bi bi-file-earmark-medical" aria-hidden="true"></i> Demandes</a>
</div>
<p class="alert alert-info">Montant proposé = min(montant payé, tarif de référence) × taux, limité au forfait du soin, puis au reste du plafond annuel de la famille : 450 TND + 225 TND par personne à charge (4 au plus) + 100 TND par ascendant. Les soins hors plafond ne consomment pas ce plafond. Le salaire n’entre pas dans le calcul.</p>
<?php if (isset($_SESSION['flash'])): ?><div class="alert alert-<?= e($_SESSION['flash']['type']) ?>" role="status"><?= e($_SESSION['flash']['message']) ?></div><?php unset($_SESSION['flash']); endif; ?>
<?php if ($erreur !== ''): ?><div class="alert alert-danger" role="alert"><?= e($erreur) ?></div><?php endif; ?>

<section class="table-card-custom" aria-label="Barème des soins">
  <ul class="bareme-liste">
  <?php foreach ($baremes as $b): $id = (int) $b['id_bareme']; ?>
    <li class="bareme-ligne<?= (int) $b['actif'] === 1 ? '' : ' is-off' ?>">
      <div class="bareme-soin">
        <h2><?= e($b['libelle_fr']) ?></h2>
        <p lang="ar" dir="rtl"><?= e($b['libelle_ar']) ?></p>
        <p class="bareme-tags">
          <?php if ((int) $b['hors_plafond'] === 1): ?><span>Hors plafond</span><?php endif; ?>
          <?php if ((float) $b['majoration_plafond'] > 0): ?><span>Plafond + <?= e(cnam_montant($b['majoration_plafond'])) ?> TND</span><?php endif; ?>
          <?php if ((int) $b['actif'] !== 1): ?><span>Non proposé</span><?php endif; ?>
        </p>
      </div>
      <form class="bareme-form" method="post" action="index.php?page=admin-bareme-cnam">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_bareme" value="<?= $id ?>">
        <input type="hidden" name="majoration_plafond" value="<?= e($b['majoration_plafond']) ?>">
        <label for="taux-<?= $id ?>">Taux (%)<input class="form-control-custom" id="taux-<?= $id ?>" name="taux" type="number" min="0.01" max="100" step="0.01" inputmode="decimal" required data-validate="required" value="<?= e($taux($b['taux'])) ?>"></label>
        <label for="tarif-<?= $id ?>">Tarif (TND)<input class="form-control-custom" id="tarif-<?= $id ?>" name="tarif_conventionnel" type="number" min="0.001" step="0.001" inputmode="decimal" data-validate="montant" placeholder="aucun" value="<?= e($b['tarif_conventionnel'] ?? '') ?>"></label>
        <label for="forfait-<?= $id ?>">Forfait (TND)<input class="form-control-custom" id="forfait-<?= $id ?>" name="forfait_max" type="number" min="0.001" step="0.001" inputmode="decimal" data-validate="montant" placeholder="aucun" value="<?= e($b['forfait_max'] ?? '') ?>"></label>
        <div class="bareme-checks">
          <label class="bareme-check"><input type="checkbox" name="hors_plafond" value="1" <?= (int) $b['hors_plafond'] === 1 ? 'checked' : '' ?>> Hors plafond</label>
          <label class="bareme-check"><input type="checkbox" name="actif" value="1" <?= (int) $b['actif'] === 1 ? 'checked' : '' ?>> Proposé</label>
        </div>
        <button class="btn-custom btn-custom-light" type="submit">Enregistrer</button>
      </form>
    </li>
  <?php endforeach; ?>
  </ul>
  <p class="bareme-note cnam-sub">Sans tarif de référence, le montant payé sert de base. Modifier le barème ne change pas les demandes déjà décidées : leur calcul est gardé.</p>
</section>
