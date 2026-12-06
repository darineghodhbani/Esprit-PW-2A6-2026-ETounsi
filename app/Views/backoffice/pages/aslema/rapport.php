<?php
$s = $semaine;
$p = $avant;
$pourcent = fn($v) => $v === null ? '—' : $v . ' %';
$secondes = fn($ms) => $ms === null ? '—' : number_format($ms / 1000, 1, ',', ' ') . ' s';
$delai = fn($min) => $min === null ? '—' : ($min < 60 ? $min . ' min' : number_format($min / 60, 1, ',', ' ') . ' h');
$lignes = [
    ['Questions posées', $s['questions'], $p['questions']],
    ['Conversations', $s['conversations'], $p['conversations']],
    ['Satisfaction (pouces)', $pourcent($s['satisfaction']), $pourcent($p['satisfaction'])],
    ['Réponses rédigées vérifiées', $pourcent($s['verifiees']), $pourcent($p['verifiees'])],
    ['Temps médian de rédaction', $secondes($s['mediane_ms']), $secondes($p['mediane_ms'])],
    ['Questions sans réponse', $s['sans_reponse'], $p['sans_reponse']],
    ['« Ma journée » : plusieurs démarches d’un coup', $s['journees'], $p['journees']],
    ['Questions transmises à un agent', $s['transmises'], $p['transmises']],
    ['Réponses des agents', $s['repondues'], $p['repondues']],
    ['Délai médian de réponse d’un agent', $delai($s['delai_min']), $delai($p['delai_min'])],
];
$langue = fn($l) => AslemaQualiteController::LANGUES[$l] ?? $l;
?>
<link rel="stylesheet" href="assets/backoffice/css/aslema-admin.css">
<main id="contenu" class="poste-admin">
<div class="poste-activity aslema-qualite aslema-rapport" aria-label="Rapport Aslema de la semaine">

    <section class="pa-hero pa-hero--aslema" aria-labelledby="aslema-rapport">
        <div class="pa-hero-text">
            <span class="pa-eyebrow"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Rapport hebdomadaire</span>
            <h1 id="aslema-rapport" class="page-title">Aslema, semaine du <?php echo e(date('d/m/Y', strtotime('-7 days'))); ?> au <?php echo e(date('d/m/Y')); ?></h1>
            <p>Les 7 derniers jours comparés aux 7 jours précédents, et la liste de ce qu’il faut traiter.</p>
        </div>
        <div class="pa-hero-actions aq-periode">
            <button class="btn-custom btn-custom-light" type="button" data-imprimer><i class="bi bi-printer" aria-hidden="true"></i> Imprimer ou PDF</button>
        </div>
    </section>

    <section class="table-card-custom" aria-labelledby="ar-chiffres">
        <div class="table-header-control poste-card-header"><h2 id="ar-chiffres">Chiffres de la semaine</h2></div>
        <div class="table-responsive" tabindex="0" role="region" aria-label="Chiffres de la semaine">
            <table class="table-custom">
                <thead><tr><th scope="col">Indicateur</th><th scope="col">Cette semaine</th><th scope="col">Semaine précédente</th></tr></thead>
                <tbody>
                <?php foreach ($lignes as [$nom, $maintenant, $precedent]): ?>
                    <tr><td class="aq-indicateur"><?php echo e($nom); ?></td><td class="aq-n"><?php echo e($maintenant); ?></td><td class="aq-n"><?php echo e($precedent); ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="pa-card" aria-labelledby="ar-afaire">
        <div class="pa-card-head"><h2 id="ar-afaire">À traiter</h2></div>
        <ul class="aq-afaire">
            <li><strong><?php echo e($s['en_attente']); ?></strong> question<?php echo $s['en_attente'] > 1 ? 's' : ''; ?> en attente d’un agent — <a href="index.php?page=admin-aslema-agents">répondre</a></li>
            <li><strong><?php echo e($s['sans_reponse']); ?></strong> question<?php echo $s['sans_reponse'] > 1 ? 's' : ''; ?> sans réponse : à transformer en fiches si elles concernent les 5 administrations (liste ci-dessous)</li>
            <li><strong><?php echo e(count($s['inutiles'])); ?></strong> réponse<?php echo count($s['inutiles']) > 1 ? 's' : ''; ?> jugée<?php echo count($s['inutiles']) > 1 ? 's' : ''; ?> inutile<?php echo count($s['inutiles']) > 1 ? 's' : ''; ?> : vérifier la fiche proposée</li>
        </ul>
    </section>

    <div class="aq-deux">
        <section class="pa-card" aria-labelledby="ar-sujets">
            <div class="pa-card-head"><h2 id="ar-sujets">Sujets les plus demandés</h2></div>
            <?php if ($s['sujets'] === []): ?>
                <p class="poste-empty">Aucun sujet demandé cette semaine.</p>
            <?php else: ?>
                <ol class="aq-sujets">
                    <?php foreach ($s['sujets'] as $sujet): ?>
                        <li><span><?php echo e($sujet['titre_fr']); ?> <small><?php echo e(AslemaQualiteController::MODULES[$sujet['module']] ?? $sujet['module']); ?></small></span><strong><?php echo e($sujet['n']); ?></strong></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>

        <section class="pa-card" aria-labelledby="ar-inconnues">
            <div class="pa-card-head"><h2 id="ar-inconnues">Questions sans réponse</h2></div>
            <?php if ($s['inconnues'] === []): ?>
                <p class="poste-empty">Aucune cette semaine.</p>
            <?php else: ?>
                <ul class="aq-sujets">
                    <?php foreach ($s['inconnues'] as $q): ?>
                        <li><span><bdi><?php echo e($q['question']); ?></bdi> <small><?php echo e($langue($q['langue'])); ?></small></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <p class="aq-note"><i class="bi bi-lock" aria-hidden="true"></i> Rapport tiré des tables de l’assistant. Les courriels et les numéros sont masqués dans les questions. Généré le <?php echo e(date('d/m/Y à H:i')); ?>.</p>
</div>
</main>
<script src="assets/backoffice/js/aslema-rapport.js" defer></script>
