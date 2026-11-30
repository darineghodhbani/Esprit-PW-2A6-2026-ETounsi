<?php
$c = $cnam['compteurs'];
$total = array_sum($c);
$base = max(1, $total);
$deposes = $total - $c['BROUILLON'];
$enCours = $c['DEPOSEE'] + $c['EN_ETUDE'] + $c['A_COMPLETER'];
$m = $cnam['montants'];
$b = $cnam['beneficiaires'];

$metrics = [
    ['icon' => 'person-vcard',     'value' => $cnam['assures'],      'label' => 'Dossiers assurés'],
    ['icon' => 'people',           'value' => $b['attente'],         'label' => 'Bénéficiaires à vérifier'],
    ['icon' => 'inbox',            'value' => $c['DEPOSEE'],         'label' => 'Demandes à prendre en charge'],
    ['icon' => 'hourglass-split',  'value' => $c['EN_ETUDE'],        'label' => 'Demandes en étude'],
    ['icon' => 'cash-coin',        'value' => cnam_montant($m['accorde']), 'label' => 'TND accordés', 'small' => 'sur ' . cnam_montant($m['demande']) . ' demandés'],
    ['icon' => 'check2-circle',    'value' => $c['PAYEE'],           'label' => 'Remboursements versés'],
];

// le parcours d’une demande, de la préparation au versement
$parcours = [
    ['n' => 1, 'titre' => 'Préparée',  'texte' => 'Brouillon de l’assuré',           'valeur' => $c['BROUILLON']],
    ['n' => 2, 'titre' => 'Déposée',   'texte' => 'Pièces jointes, référence créée', 'valeur' => $c['DEPOSEE']],
    ['n' => 3, 'titre' => 'Étudiée',   'texte' => 'En étude ou à compléter',         'valeur' => $c['EN_ETUDE'] + $c['A_COMPLETER']],
    ['n' => 4, 'titre' => 'Décidée',   'texte' => 'Acceptée ou refusée',             'valeur' => $c['ACCEPTEE'] + $c['REFUSEE']],
    ['n' => 5, 'titre' => 'Remboursée','texte' => 'Versement enregistré',            'valeur' => $c['PAYEE']],
];
?>
<div class="poste-activity cnam-activity" aria-label="Suivi du module CNAM">

    <section class="pa-hero pa-hero--cnam" aria-labelledby="suivi-cnam">
        <div class="pa-hero-text">
            <span class="pa-eyebrow"><i class="bi bi-heart-pulse" aria-hidden="true"></i> Espace agent · CNAM</span>
            <h1 id="suivi-cnam" class="page-title">Suivi CNAM</h1>
            <p>Les dossiers des assurés, les bénéficiaires à vérifier et chaque demande de remboursement, du dépôt jusqu’au versement.</p>
        </div>
        <div class="pa-hero-actions">
            <a class="btn-custom btn-custom-primary" href="index.php?page=admin-demandes-cnam&amp;statut=DEPOSEE"><i class="bi bi-inbox" aria-hidden="true"></i> Traiter les demandes</a>
            <a class="btn-custom btn-custom-light" href="index.php?page=admin-beneficiaires&amp;statut=EN_ATTENTE"><i class="bi bi-people" aria-hidden="true"></i> Vérifier les bénéficiaires</a>
        </div>
    </section>

    <ul class="pa-metrics" aria-label="Chiffres du module CNAM">
        <?php foreach ($metrics as $stat): ?>
            <li class="pa-metric">
                <span class="pa-metric-icon"><i class="bi bi-<?php echo e($stat['icon']); ?>" aria-hidden="true"></i></span>
                <strong><?php echo e($stat['value']); ?></strong>
                <span><?php echo e($stat['label']); ?><?php if (!empty($stat['small'])): ?> <small class="pa-metric-note"><?php echo e($stat['small']); ?></small><?php endif; ?></span>
            </li>
        <?php endforeach; ?>
    </ul>

    <section class="pa-card cnam-journey" aria-labelledby="parcours">
        <div class="pa-card-head">
            <h2 id="parcours">Le parcours d’une demande</h2>
            <span class="pa-total"><?php echo e($enCours); ?> en cours de traitement</span>
        </div>
        <ol class="cj-steps">
            <?php foreach ($parcours as $etape): ?>
                <li class="cj-step<?php echo $etape['valeur'] > 0 ? ' is-active' : ''; ?>">
                    <span class="cj-n" aria-hidden="true"><?php echo $etape['n']; ?></span>
                    <strong><?php echo e($etape['titre']); ?></strong>
                    <span class="cj-text"><?php echo e($etape['texte']); ?></span>
                    <span class="cj-count"><?php echo e($etape['valeur']); ?> <small>demande<?php echo $etape['valeur'] > 1 ? 's' : ''; ?></small></span>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section class="pa-card pa-status" aria-labelledby="repartition">
        <div class="pa-card-head">
            <h2 id="repartition">Statuts des demandes de remboursement</h2>
            <span class="pa-total"><?php echo e($total); ?> au total · <?php echo e($deposes); ?> déposée<?php echo $deposes > 1 ? 's' : ''; ?></span>
        </div>
        <div class="pa-bar" aria-hidden="true">
            <?php if ($total === 0): ?>
                <span class="pa-seg pa-empty" style="flex-grow: 1"></span>
            <?php endif; ?>
            <?php foreach ($c as $statut => $count): if ($count < 1) continue; ?>
                <span class="pa-seg cs-<?php echo e(cnam_statut_tone($statut)); ?>" style="flex-grow: <?php echo (int) $count; ?>"></span>
            <?php endforeach; ?>
        </div>
        <dl class="pa-legend">
            <?php foreach ($c as $statut => $count): ?>
                <div>
                    <dt><span class="pa-dot cs-<?php echo e(cnam_statut_tone($statut)); ?>" aria-hidden="true"></span><?php echo e(cnam_statut_label($statut)); ?></dt>
                    <dd><?php echo e($count); ?> <small><?php echo round($count / $base * 100); ?> %</small></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    </section>

    <div class="cnam-two">
        <section class="table-card-custom" aria-labelledby="dernieres-demandes">
            <div class="table-header-control poste-card-header">
                <h2 id="dernieres-demandes">Dernières demandes</h2>
                <a class="btn-custom btn-custom-light" href="index.php?page=admin-demandes-cnam">Toutes les demandes <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <?php if ($cnam['dernieres'] === []): ?>
                <p class="poste-empty">Aucune demande déposée pour l’instant. Elles apparaîtront ici dès qu’un assuré déposera son dossier.</p>
            <?php else: ?>
                <div class="table-responsive" tabindex="0" role="region" aria-label="Dernières demandes">
                    <table class="table-custom">
                        <thead><tr><th scope="col">Demande</th><th scope="col">Bénéficiaire</th><th scope="col">Montant</th><th scope="col">Statut</th></tr></thead>
                        <tbody>
                        <?php foreach ($cnam['dernieres'] as $d): ?>
                            <tr>
                                <td><bdi class="cnam-ref"><?php echo e($d['reference']); ?></bdi><small class="cnam-sub"><?php echo e($d['nature_soins']); ?> · <?php echo e(date('d/m/Y', strtotime($d['date_soins']))); ?></small></td>
                                <td><?php echo e(trim($d['prenom'] . ' ' . $d['nom'])); ?><small class="cnam-sub"><?php echo e($d['matricule_cnam']); ?></small></td>
                                <td class="cnam-num"><?php echo e(cnam_montant($d['montant_demande'])); ?> <small>TND</small></td>
                                <td><span class="cnam-badge cs-<?php echo e(cnam_statut_tone($d['statut'])); ?>"><?php echo e(cnam_statut_label($d['statut'])); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="table-card-custom" aria-labelledby="a-verifier">
            <div class="table-header-control poste-card-header">
                <h2 id="a-verifier">Bénéficiaires à vérifier</h2>
                <a class="btn-custom btn-custom-light" href="index.php?page=admin-beneficiaires">Tous <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
            <?php if ($cnam['aValider'] === []): ?>
                <p class="poste-empty">Aucun rattachement en attente.</p>
            <?php else: ?>
                <ul class="cnam-queue">
                    <?php foreach ($cnam['aValider'] as $bf): ?>
                        <li>
                            <span class="cnam-avatar" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($bf['prenom'], 0, 1) . mb_substr($bf['nom'], 0, 1))); ?></span>
                            <span><strong><?php echo e($bf['prenom'] . ' ' . $bf['nom']); ?></strong><small class="cnam-sub"><?php echo e(cnam_lien_label($bf['lien_parente'])); ?> · <?php echo e($bf['matricule_cnam']); ?></small></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
