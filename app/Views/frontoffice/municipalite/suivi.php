<?php require dirname(__DIR__, 2) . '/municipalite-ui.php'; ?>
<div class="muni-ui">
  <section class="muni-heading">
    <span class="muni-kicker">E-Tounsi · Municipalité</span>
    <h1>Mes demandes municipales</h1>
    <p>Suivez l’état de vos dossiers, vos rendez-vous et les messages de la municipalité.</p>
    <div class="muni-actions"><a class="muni-action" href="index.php?page=municipalite-services">Nouvelle démarche</a><a class="muni-action" href="index.php?page=municipalite-documents">Mes documents</a></div>
  </section>
  <h2 class="muni-section-title">Notifications</h2>
  <?php if (!$notifications): ?><p class="muni-empty">Vous n’avez pas encore de notification.</p><?php else: ?>
    <div class="muni-grid">
      <?php foreach ($notifications as $n): ?>
        <article class="muni-card"><span class="muni-tag"><?= e(date('d/m/Y H:i', strtotime($n['cree_le']))) ?></span><h3 class="h6"><?= e($n['titre']) ?></h3><p><?= e($n['message']) ?></p></article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <h2 class="muni-section-title">Dossiers déposés · <?= count($demandes) ?></h2>
  <?php if (!$demandes): ?><p class="muni-empty">Aucune demande enregistrée pour votre compte.</p><?php endif; ?>
  <div class="muni-grid">
    <?php foreach ($demandes as $d): $details = json_decode((string) $d['precision_demande'], true) ?: []; ?>
      <article class="muni-card">
        <span class="muni-tag"><?= e(str_replace('_', ' ', $d['statut'])) ?></span>
        <h3 class="h5"><?= e($d['libelle']) ?></h3>
        <div class="muni-meta"><span>DM-<?= str_pad((string) $d['id_demande'], 5, '0', STR_PAD_LEFT) ?></span><span><?= e(date('d/m/Y H:i', strtotime($d['date_depot']))) ?></span></div>
        <p><?= $d['mode_traitement'] === 'rendez_vous' ? 'Rendez-vous' : 'Retrait au guichet' ?><?php if ($d['date_souhaitee']): ?> · <?= e($d['delegation']) ?>, <?= e($d['gouvernorat']) ?> · <?= e(date('d/m/Y H:i', strtotime($d['date_souhaitee']))) ?> (<?= e(str_replace('_', ' ', $d['statut_rdv'] ?? 'en_attente')) ?>)<?php endif; ?></p>
        <?php if (!empty($d['document_statut'])): ?><p><strong>Document</strong> · <?= e($d['document_type']) ?> · <?= e(str_replace('_', ' ', $d['document_statut'])) ?></p><?php endif; ?>
        <p><strong>Frais</strong> · <?= e(number_format((float) $d['frais'], 3, ',', ' ')) ?> DT<br><strong>Paiement</strong> · <?= e(str_replace('_', ' ', $d['paiement_statut'] ?? 'sans_frais')) ?></p>
        <?php if (($d['mode_paiement'] ?? '') === 'finances_guichet'): ?><p class="alert alert-info">Règlement aux Finances avec la référence DM-<?= str_pad((string)$d['id_demande'],5,'0',STR_PAD_LEFT) ?>. <?php if (($d['paiement_statut'] ?? '') === 'payee'): ?>Paiement confirmé.<?php else: ?>En attente de confirmation.<?php endif; ?></p><?php endif; ?>
        <details><summary>Informations déclarées</summary><dl class="row mt-3"><?php foreach ($details as $key => $value): if ($key === 'telephone_contact' || $value === '') continue; ?><dt class="col-sm-5"><?= e(ucfirst(str_replace('_', ' ', $key))) ?></dt><dd class="col-sm-7"><?= e(is_scalar($value) ? (string) $value : '') ?></dd><?php endforeach; ?></dl></details>
        <a class="button button-light" href="index.php?page=municipalite-recu&amp;id=<?= (int) $d['id_demande'] ?>">Voir / imprimer le récépissé</a>
        <?php if (($d['mode_paiement'] ?? '') !== 'finances_guichet' && $d['paiement_statut'] === 'en_attente' && $carteActive): ?><form method="post" action="index.php?page=municipalite-payer"><input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="id_demande" value="<?= (int) $d['id_demande'] ?>"><button class="button button-dark" type="submit">Payer par carte bancaire</button></form><?php endif; ?>
        <?php if (($d['mode_paiement'] ?? '') !== 'finances_guichet' && $d['paiement_statut'] === 'en_attente' && $demoActive): ?><form method="post" action="index.php?page=municipalite-paiement-demo"><input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>"><input type="hidden" name="id_demande" value="<?= (int) $d['id_demande'] ?>"><button class="button button-light" type="submit">Tester le paiement (démo)</button></form><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
</div>
