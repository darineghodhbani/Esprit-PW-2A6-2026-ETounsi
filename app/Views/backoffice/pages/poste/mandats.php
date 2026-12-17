<?php
$aujourdhui = date('Y-m-d');
$lien = static fn(?string $s) => 'index.php?page=admin-mandats-cnam' . ($s ? '&amp;statut=' . rawurlencode($s) : '') . ($bureau ? '&amp;bureau=' . (int) $bureau : '');
?>
<div class="page-header"><div><h1 class="page-title">Mandats CNAM</h1>
    <p class="page-subtitle">Remboursements de la CNAM versés au guichet du bureau choisi par l’assuré.</p></div></div>
<p class="alert alert-info">Mettez un mandat à disposition quand le bureau a reçu les fonds. Au guichet, payez-le seulement après avoir vérifié la CIN de l’assuré : la demande CNAM passe alors en « Remboursée ».</p>
<?php if (isset($_SESSION['flash'])): ?><div class="alert alert-<?= e($_SESSION['flash']['type']) ?>" role="status"><?= e($_SESSION['flash']['message']) ?></div><?php unset($_SESSION['flash']); endif; ?>

<ul class="mandat-compteurs" aria-label="Mandats par état">
    <li><a href="<?= $lien(null) ?>"<?= $statut === null ? ' aria-current="true"' : '' ?>><span>Tous</span><strong><?= array_sum($compteurs) ?></strong></a></li>
    <?php foreach ($compteurs as $code => $n): ?>
    <li class="cs-<?= e(MandatPostalController::statutTone($code)) ?>"><a href="<?= $lien($code) ?>"<?= $statut === $code ? ' aria-current="true"' : '' ?>><span><?= e(MandatPostalController::statutLabel($code)) ?></span><strong><?= (int) $n ?></strong></a></li>
    <?php endforeach; ?>
</ul>

<section class="table-card-custom" aria-label="Mandats CNAM">
    <form method="get" action="index.php" class="table-header-control transport-filter" novalidate>
        <input type="hidden" name="page" value="admin-mandats-cnam">
        <?php if ($statut): ?><input type="hidden" name="statut" value="<?= e($statut) ?>"><?php endif; ?>
        <div class="transport-filter-field">
            <label for="filtre-bureau" class="form-label-custom">Bureau</label>
            <select class="form-select-custom" id="filtre-bureau" name="bureau">
                <option value="">Tous les bureaux</option>
                <?php foreach ($bureaux as $b): ?><option value="<?= (int) $b['id_bureau'] ?>" <?= (int) $bureau === (int) $b['id_bureau'] ? 'selected' : '' ?>><?= e($b['nom'] . ' — ' . $b['ville']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="transport-filter-actions"><button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Filtrer</button></div>
        <span class="cnam-count ms-auto"><?= count($liste) ?> mandat(s)</span>
    </form>
    <div class="table-responsive" tabindex="0" role="region" aria-label="Liste des mandats">
        <table class="table-custom mandat-table"><caption class="visually-hidden">Mandats de remboursement CNAM payés par La Poste</caption>
            <thead><tr><th scope="col">Mandat</th><th scope="col">Assuré</th><th scope="col">Bureau</th><th scope="col">État</th><th scope="col">Action au guichet</th></tr></thead>
            <tbody>
            <?php if ($liste === []): ?><tr><td colspan="5">Aucun mandat pour ce filtre. Un mandat est émis quand la CNAM accepte une demande dont l’assuré a choisi un bureau de retrait.</td></tr><?php endif; ?>
            <?php foreach ($liste as $m): $enRetard = $m['statut'] === 'DISPONIBLE' && $m['date_limite'] !== null && $m['date_limite'] < $aujourdhui; ?>
            <tr>
                <th scope="row"><span class="mandat-montant"><bdi><?= e(cnam_montant($m['montant'])) ?></bdi> TND</span><bdi class="mandat-numero"><?= e($m['numero']) ?></bdi><small class="cnam-sub">émis le <?= e(date('d/m/Y', strtotime($m['date_emission']))) ?></small></th>
                <td><strong><?= e(trim($m['prenom'] . ' ' . $m['nom'])) ?></strong><small class="cnam-sub">soins de <?= e(trim($m['benef_prenom'] . ' ' . $m['benef_nom'])) ?> · <bdi><?= e($m['reference_cnam']) ?></bdi> · <?= e(cnam_statut_label($m['statut_demande'])) ?></small></td>
                <td><?= e($m['bureau']) ?><br><small class="cnam-sub"><?= e($m['ville']) ?></small></td>
                <td class="cs-<?= e(MandatPostalController::statutTone($m['statut'])) ?>"><span class="mandat-etat"><?= e(MandatPostalController::statutLabel($m['statut'])) ?></span>
                    <?php if ($m['statut'] === 'DISPONIBLE' && $m['date_limite']): ?><br><small class="<?= $enRetard ? 'mandat-retard' : 'cnam-sub' ?>"><?= $enRetard ? 'délai dépassé le ' : 'jusqu’au ' ?><?= e(date('d/m/Y', strtotime($m['date_limite']))) ?></small><?php endif; ?>
                    <?php if ($m['statut'] === 'PAYE'): ?><br><small class="cnam-sub">le <?= e(date('d/m/Y H:i', strtotime($m['date_paiement']))) ?></small><?php endif; ?></td>
                <td><div class="mandat-actions">
                    <?php if ($m['statut'] === 'EMIS'): ?>
                        <form method="post" action="index.php?page=mandat-action"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_mandat" value="<?= (int) $m['id_mandat'] ?>"><input type="hidden" name="action" value="disponible"><button class="btn-custom btn-custom-primary" type="submit"><i class="bi bi-building-check" aria-hidden="true"></i> Mettre à disposition</button></form>
                    <?php elseif ($m['statut'] === 'DISPONIBLE' && !$enRetard): ?>
                        <form method="post" action="index.php?page=mandat-action"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_mandat" value="<?= (int) $m['id_mandat'] ?>"><input type="hidden" name="action" value="payer">
                            <label><input type="checkbox" name="identite_verifiee" value="1" required> CIN de l’assuré vérifiée</label>
                            <button class="btn-custom btn-custom-success" type="submit"><i class="bi bi-cash-stack" aria-hidden="true"></i> Payer au guichet</button></form>
                    <?php elseif ($enRetard): ?>
                        <form method="post" action="index.php?page=mandat-action"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_mandat" value="<?= (int) $m['id_mandat'] ?>"><input type="hidden" name="action" value="expirer"><button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-hourglass-bottom" aria-hidden="true"></i> Marquer expiré</button></form>
                    <?php elseif ($m['statut'] === 'EXPIRE' && $m['statut_demande'] === 'ACCEPTEE' && (int) $m['mandats_en_cours'] === 0): ?>
                        <form method="post" action="index.php?page=mandat-action"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="id_mandat" value="<?= (int) $m['id_mandat'] ?>"><input type="hidden" name="action" value="reemettre"><button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Réémettre (CNAM)</button></form>
                    <?php else: ?><span class="cnam-sub">—</span><?php endif; ?>
                </div></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
