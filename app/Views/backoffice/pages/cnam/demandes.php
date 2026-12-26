<?php
// le statut filtre côté serveur (inchangé) ; la recherche filtre l’affichage
$statutActif = in_array($_GET['statut'] ?? '', DemandeRemboursementController::STATUTS, true) ? $_GET['statut'] : '';
$q = trim((string) ($_GET['q'] ?? ''));
$visibles = $q === '' ? $liste : array_values(array_filter($liste, fn($d) =>
    mb_stripos($d['reference'] . ' ' . $d['prenom'] . ' ' . $d['nom'] . ' ' . $d['matricule_cnam'] . ' ' . $d['nature_soins'], $q) !== false));
$etapes = ['Préparée', 'Déposée', 'Étudiée', 'Décidée', 'Remboursée'];
?>
<div class="page-header cnam-admin-head">
  <div>
    <h1 class="page-title">Demandes de remboursement</h1>
    <p class="page-subtitle">CNAM · prenez en charge chaque demande, vérifiez l’assuré, le bénéficiaire et les pièces, puis décidez : à compléter, acceptée ou refusée.</p>
  </div>
  <a href="index.php?page=admin-cnam" class="btn-custom btn-custom-light text-decoration-none"><i class="bi bi-activity" aria-hidden="true"></i> Suivi CNAM</a>
</div>

<?php if (isset($_SESSION['flash'])): ?><div class="alert alert-<?= e($_SESSION['flash']['type']) ?>" role="status"><?= e($_SESSION['flash']['message']) ?></div><?php unset($_SESSION['flash']); endif; ?>

<section class="table-card-custom" aria-label="Demandes de remboursement">
  <form method="get" action="index.php" class="table-header-control transport-filter cnam-filter" novalidate>
    <input type="hidden" name="page" value="admin-demandes-cnam">
    <div class="transport-filter-field">
      <label for="filtre-statut" class="form-label-custom">Statut</label>
      <select class="form-select-custom" id="filtre-statut" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (DemandeRemboursementController::STATUTS as $s): ?><option value="<?= e($s) ?>" <?= $statutActif === $s ? 'selected' : '' ?>><?= e(cnam_statut_label($s)) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="transport-filter-field">
      <label for="q" class="form-label-custom">Rechercher</label>
      <input class="form-control-custom" id="q" name="q" value="<?= e($q) ?>" placeholder="Référence, nom, matricule, soins…" maxlength="80">
    </div>
    <div class="transport-filter-actions">
      <button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button>
      <?php if ($statutActif !== '' || $q !== ''): ?><a href="index.php?page=admin-demandes-cnam" class="btn-custom btn-custom-light text-decoration-none">Effacer</a><?php endif; ?>
    </div>
    <span class="cnam-count ms-auto"><?= count($visibles) ?> demande(s)</span>
  </form>

  <?php if (!$visibles): ?>
    <p class="poste-empty">Aucune demande pour ce filtre.</p>
  <?php else: ?>
  <div class="cnam-dossiers">
    <?php foreach ($visibles as $d):
        $pieces = $documentsParDemande[(int) $d['id_demande']] ?? [];
        $histoire = $decisionsParDemande[(int) $d['id_demande']] ?? [];
        $etape = cnam_etape($d['statut']);
    ?>
    <article class="cnam-dossier" aria-labelledby="demande-<?= e($d['id_demande']) ?>">
      <div class="cnam-dossier-head">
        <div>
          <bdi class="cnam-ref"><?= e($d['reference']) ?></bdi>
          <h2 id="demande-<?= e($d['id_demande']) ?>"><?= e($d['prenom'].' '.$d['nom']) ?> <span>· assuré <bdi><?= e($d['matricule_cnam']) ?></bdi></span></h2>
        </div>
        <span class="cnam-badge cs-<?= e(cnam_statut_tone($d['statut'])) ?>"><?= e(cnam_statut_label($d['statut'])) ?></span>
      </div>

      <ol class="cnam-stepper" aria-label="Étape de la demande">
        <?php foreach ($etapes as $i => $nom): $n = $i + 1; ?>
          <li class="<?= $n < $etape ? 'is-done' : ($n === $etape ? 'is-now' : '') ?>"<?= $n === $etape ? ' aria-current="step"' : '' ?>><?= e($nom) ?></li>
        <?php endforeach; ?>
      </ol>

      <dl class="cnam-dossier-meta">
        <div><dt>Soins</dt><dd><?= e($d['nature_soins']) ?></dd></div>
        <div><dt>Date des soins</dt><dd><?= e(date('d/m/Y', strtotime($d['date_soins']))) ?></dd></div>
        <div><dt>Montant demandé</dt><dd class="cnam-num"><bdi><?= e(cnam_montant($d['montant_demande'])) ?></bdi> <small>TND</small></dd></div>
        <?php if ($d['date_depot']): ?><div><dt>Déposée le</dt><dd><?= e(date('d/m/Y H:i', strtotime($d['date_depot']))) ?></dd></div><?php endif; ?>
        <?php if ($d['reference_versement']): ?><div><dt>Versement</dt><dd><bdi><?= e($d['reference_versement']) ?></bdi><?php if ($d['date_versement']): ?> · <?= e(date('d/m/Y', strtotime($d['date_versement']))) ?><?php endif; ?></dd></div><?php endif; ?>
      </dl>

      <div>
        <p class="cnam-section-title">Justificatifs</p>
        <?php if ($pieces): ?>
          <ul class="cnam-docs">
            <?php foreach ($pieces as $doc): ?><li class="cnam-doc-ligne"><a class="cnam-doc" href="<?= e(cnam_doc_url($doc, true)) ?>" target="_blank" rel="noopener" title="Ouvrir dans un nouvel onglet"><i class="bi bi-eye" aria-hidden="true"></i><span><?= e($doc['nom_original']) ?></span> <small><?= e(number_format($doc['taille']/1024,0)) ?> Ko</small></a><a class="cnam-doc cnam-doc-dl" href="<?= e(cnam_doc_url($doc, false)) ?>" download aria-label="Télécharger <?= e($doc['nom_original']) ?>" title="Télécharger"><i class="bi bi-download" aria-hidden="true"></i></a></li><?php endforeach; ?>
          </ul>
        <?php else: ?><span class="cnam-sub">Aucune pièce jointe.</span><?php endif; ?>
      </div>

      <?php if ($histoire): ?>
      <div>
        <p class="cnam-section-title">Historique des décisions (<?= count($histoire) ?>)</p>
        <ol class="cnam-timeline">
          <?php foreach ($histoire as $h): ?>
            <li class="cs-<?= e(cnam_statut_tone($h['resultat'])) ?>">
              <strong><?= e(cnam_statut_label($h['resultat'])) ?></strong><?php if ($h['montant_accorde']!==null): ?> · <bdi><?= e(cnam_montant($h['montant_accorde'])) ?></bdi> TND<?php endif; ?> — <?= e($h['motif']) ?>
              <small><?= e(trim($h['auteur_prenom'].' '.$h['auteur_nom'])) ?> · <?= e(date('d/m/Y H:i', strtotime($h['date_decision']))) ?></small>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
      <?php endif; ?>

      <?php if ($peutTraiter && $d['statut']==='DEPOSEE'): ?>
        <form class="cnam-action" method="post" action="index.php?page=cnam-prise-en-charge"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_demande" value="<?= e($d['id_demande']) ?>"><input type="hidden" name="version" value="<?= e($d['version']) ?>"><button class="btn-custom btn-custom-primary" type="submit"><i class="bi bi-hand-index" aria-hidden="true"></i> Prendre en charge</button></form>
      <?php elseif ($peutTraiter && $d['statut']==='EN_ETUDE'): $calcul = $calculs[(int) $d['id_demande']] ?? null; ?>
        <?php if ($calcul): ?>
        <section class="cnam-calcul" aria-labelledby="calcul-<?= e($d['id_demande']) ?>">
          <div class="cnam-calcul-head">
            <p class="cnam-section-title" id="calcul-<?= e($d['id_demande']) ?>">Calcul proposé · règle CNAM</p>
            <span class="cnam-calcul-soin"><?= e($calcul['soin_fr']) ?><?= $calcul['hors_plafond'] ? ' · hors plafond' : '' ?></span>
          </div>
          <ol class="cnam-calcul-etapes">
            <li><span>Base</span><strong><bdi><?= e(cnam_montant($calcul['base'])) ?></bdi> TND</strong><small><?= $calcul['tarif'] !== null ? 'min(payé ' . e(cnam_montant($calcul['paye'])) . ', tarif conventionnel ' . e(cnam_montant($calcul['tarif'])) . ')' : 'montant payé (pas de tarif de référence)' ?></small></li>
            <li><span>Part CNAM</span><strong><bdi><?= e(cnam_montant($calcul['part_cnam'])) ?></bdi> TND</strong><small>base × <?= e(rtrim(rtrim(number_format((float) $calcul['taux'], 2, ',', ''), '0'), ',')) ?> %<?= $calcul['forfait'] !== null ? ', forfait ' . e(cnam_montant($calcul['forfait'])) . ' TND' : '' ?></small></li>
            <?php if (!$calcul['hors_plafond']): ?>
            <li><span>Plafond <?= e($calcul['annee']) ?></span><strong><bdi><?= e(cnam_montant($calcul['plafond'])) ?></bdi> TND</strong><small><?= e($calcul['a_charge']) ?> à charge, <?= e($calcul['ascendants']) ?> ascendant(s)<?= (float) $calcul['majoration'] > 0 ? ', majoration ' . e(cnam_montant($calcul['majoration'])) : '' ?></small></li>
            <li><span>Reste du plafond</span><strong><bdi><?= e(cnam_montant($calcul['reste'])) ?></bdi> TND</strong><small>déjà accordé cette année : <?= e(cnam_montant($calcul['deja_utilise'])) ?> TND</small></li>
            <?php endif; ?>
            <li class="is-total"><span>Montant proposé</span><strong><bdi><?= e(cnam_montant($calcul['montant_propose'])) ?></bdi> TND</strong><small>reste à la charge de l’assuré : <?= e(cnam_montant($calcul['reste_patient'])) ?> TND</small></li>
          </ol>
        </section>
        <?php else: ?><p class="cnam-sub cnam-calcul-absent">Type de soin non renseigné (demande antérieure au barème) : saisissez le montant accordé.</p><?php endif; ?>
        <form class="cnam-action cnam-action-grid" method="post" action="index.php?page=cnam-decision"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_demande" value="<?= e($d['id_demande']) ?>"><input type="hidden" name="version" value="<?= e($d['version']) ?>">
          <div><label for="resultat-<?= e($d['id_demande']) ?>">Décision</label><select class="form-select-custom" id="resultat-<?= e($d['id_demande']) ?>" name="resultat" required data-validate="required"><option value="A_COMPLETER">À compléter</option><option value="ACCEPTEE">Accepter</option><option value="REFUSEE">Refuser</option></select></div>
          <div><label for="montant-<?= e($d['id_demande']) ?>">Montant accordé (TND)</label><input class="form-control-custom" id="montant-<?= e($d['id_demande']) ?>" type="number" name="montant_accorde" min="0" max="<?= e($d['montant_demande']) ?>" step="0.001" inputmode="decimal" data-validate="montantZero|requisSi:resultat-<?= e($d['id_demande']) ?>=ACCEPTEE"<?= $calcul ? ' value="' . e($calcul['montant_propose']) . '"' : '' ?>><?php if ($calcul): ?><small class="cnam-sub">Pré-rempli par le calcul. Si vous le changez, expliquez pourquoi dans le motif.</small><?php endif; ?></div>
          <div><label for="motif-<?= e($d['id_demande']) ?>">Motif ou pièce manquante</label><input class="form-control-custom" id="motif-<?= e($d['id_demande']) ?>" name="motif" maxlength="2000" required data-validate="required|text|min:3|max:2000"></div>
          <div><button class="btn-custom btn-custom-primary" type="submit">Enregistrer</button></div>
        </form>
      <?php endif; ?>
      <?php $mandat = $mandats[(int) $d['id_demande']] ?? null; $preuve = $preuves[(int) $d['id_demande']] ?? null; ?>
      <?php if ($preuve && in_array($d['statut'], ['ACCEPTEE', 'PAYEE'], true)): ?>
        <p class="cnam-sub cnam-preuve">Calcul retenu (<?= e($preuve['libelle_fr']) ?>) : proposé <bdi><?= e(cnam_montant($preuve['montant_propose'])) ?></bdi> TND, accordé <bdi><?= e(cnam_montant($preuve['montant_accorde'])) ?></bdi> TND.</p>
      <?php endif; ?>
      <?php if ($mandat): ?>
        <div class="cnam-mandat-admin cs-<?= e(MandatPostalController::statutTone($mandat['statut'])) ?>">
          <i class="bi bi-cash-coin" aria-hidden="true"></i>
          <div>
            <strong>Mandat <bdi><?= e($mandat['numero']) ?></bdi> · <?= e(MandatPostalController::statutLabel($mandat['statut'])) ?></strong>
            <small><bdi><?= e(cnam_montant($mandat['montant'])) ?></bdi> TND · <?= e($mandat['bureau'] . ' — ' . $mandat['ville']) ?><?= $mandat['statut'] === 'DISPONIBLE' && $mandat['date_limite'] ? ' · à retirer avant le ' . e(date('d/m/Y', strtotime($mandat['date_limite']))) : '' ?><?= $mandat['statut'] === 'PAYE' ? ' · payé le ' . e(date('d/m/Y', strtotime($mandat['date_paiement']))) : '' ?></small>
          </div>
          <?php if ($mandat['statut'] === 'EXPIRE' && $d['statut'] === 'ACCEPTEE'): ?>
            <form method="post" action="index.php?page=mandat-action"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_mandat" value="<?= e($mandat['id_mandat']) ?>"><input type="hidden" name="action" value="reemettre"><input type="hidden" name="retour" value="admin-demandes-cnam"><button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Réémettre</button></form>
          <?php elseif (in_array($mandat['statut'], ['EMIS', 'DISPONIBLE'], true)): ?>
            <a class="btn-custom btn-custom-light text-decoration-none" href="index.php?page=admin-mandats-cnam">Suivi à La Poste</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if ($peutTraiter && $d['statut']==='ACCEPTEE' && !($mandat && in_array($mandat['statut'], ['EMIS', 'DISPONIBLE'], true))): ?>
        <form class="cnam-action cnam-action-grid cnam-action-grid--pay" method="post" action="index.php?page=cnam-versement"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_demande" value="<?= e($d['id_demande']) ?>"><input type="hidden" name="version" value="<?= e($d['version']) ?>">
          <div><label for="date-versement-<?= e($d['id_demande']) ?>">Date du versement manuel</label><input class="form-control-custom" id="date-versement-<?= e($d['id_demande']) ?>" type="date" name="date_versement"<?php $acceptation = $histoire ? substr((string) end($histoire)['date_decision'], 0, 10) : ''; if ($acceptation !== ''): ?> min="<?= e($acceptation) ?>"<?php endif; ?> max="<?= e(date('Y-m-d')) ?>" value="<?= e(date('Y-m-d')) ?>" required data-validate="required|pastDate"></div>
          <div><label for="reference-versement-<?= e($d['id_demande']) ?>">Référence de versement</label><input class="form-control-custom" id="reference-versement-<?= e($d['id_demande']) ?>" name="reference_versement" maxlength="100" required data-validate="required|reference"></div>
          <div><button class="btn-custom btn-custom-success" type="submit"><i class="bi bi-check2-circle" aria-hidden="true"></i> Confirmer le versement</button></div>
        </form>
      <?php endif; ?>
    </article>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</section>
