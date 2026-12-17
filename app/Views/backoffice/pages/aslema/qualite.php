<?php
$a = $aslema;
$pourcent = fn($v) => $v === null ? '—' : $v . ' %';
$secondes = $a['mediane_ms'] === null ? '—' : number_format($a['mediane_ms'] / 1000, 1, ',', ' ') . ' s';
$metrics = [
    ['icon' => 'chat-dots', 'value' => $a['questions'], 'label' => 'Questions posées'],
    ['icon' => 'people', 'value' => $a['conversations'], 'label' => 'Conversations'],
    ['icon' => 'hand-thumbs-up', 'value' => $pourcent($a['satisfaction']), 'label' => 'Satisfaction',
        'small' => $a['avis'] > 0 ? 'sur ' . $a['avis'] . ' avis' : 'aucun avis pour l’instant'],
    ['icon' => 'shield-check', 'value' => $pourcent($a['verifiees']), 'label' => 'Réponses rédigées vérifiées',
        'small' => $a['rediges'] > 0 ? 'sur ' . $a['rediges'] . ' rédigées' : 'aucune rédaction'],
    ['icon' => 'stopwatch', 'value' => $secondes, 'label' => 'Temps de rédaction', 'small' => 'médiane'],
    ['icon' => 'question-circle', 'value' => $a['sans_reponse'], 'label' => 'Questions sans réponse'],
];
$nomsModules = AslemaQualiteController::MODULES + ['hors_sujet' => 'Hors sujet (« je ne sais pas »)', 'salutation' => 'Salutations'];
$maxModule = max([1, ...array_values($a['modules'])]);
$controles = [
    ['ok', 'pa-done', 'Vérifiée', 'Le modèle a rédigé, le contrôle des chiffres et de la langue a réussi.'],
    ['rejete', 'pa-off', 'Écartée', 'Le contrôle a refusé la phrase : la carte officielle est restée seule.'],
    ['panne', 'pa-wait', 'Indisponible', 'n8n ou Ollama n’a pas répondu : la carte officielle est restée seule.'],
    ['direct', 'pa-ok', 'Sans modèle', 'Réponse écrite par le site : salutation, hors sujet, connexion demandée, résumé des dossiers.'],
    ['sans', 'pa-move', 'Non demandée', 'La page a été quittée avant la rédaction.'],
];
$langue = fn($l) => AslemaQualiteController::LANGUES[$l] ?? $l;
?>
<link rel="stylesheet" href="assets/backoffice/css/aslema-admin.css">
<main id="contenu" class="poste-admin">
<div class="poste-activity aslema-qualite" aria-label="Qualité de l’assistant Aslema">

    <section class="pa-hero pa-hero--aslema" aria-labelledby="qualite-aslema">
        <div class="pa-hero-text">
            <span class="pa-eyebrow"><i class="bi bi-chat-dots" aria-hidden="true"></i> Assistant · 5 administrations</span>
            <h1 id="qualite-aslema" class="page-title">Qualité Aslema</h1>
            <p>Ce que les citoyens demandent à l’assistant, ce qu’il sait répondre, et ce qu’il faut lui apprendre.</p>
            <div class="aq-liens">
                <a class="btn-custom btn-custom-light" href="index.php?page=admin-aslema-agents"><i class="bi bi-headset" aria-hidden="true"></i> Questions pour un agent</a>
                <a class="btn-custom btn-custom-light" href="index.php?page=admin-aslema-rapport"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Rapport de la semaine</a>
            </div>
        </div>
        <form class="pa-hero-actions aq-periode" method="get" action="index.php">
            <input type="hidden" name="page" value="admin-aslema">
            <label class="visually-hidden" for="periode">Période</label>
            <select class="form-select" id="periode" name="periode">
                <?php foreach (AslemaQualiteController::PERIODES as $jours => $nom): ?>
                    <option value="<?php echo $jours; ?>"<?php echo $jours === $periode ? ' selected' : ''; ?>><?php echo e($nom); ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Afficher</button>
        </form>
    </section>

    <ul class="pa-metrics" aria-label="Chiffres de l’assistant">
        <?php foreach ($metrics as $stat): ?>
            <li class="pa-metric">
                <span class="pa-metric-icon"><i class="bi bi-<?php echo e($stat['icon']); ?>" aria-hidden="true"></i></span>
                <strong><?php echo e($stat['value']); ?></strong>
                <span><?php echo e($stat['label']); ?><?php if (!empty($stat['small'])): ?> <small class="pa-metric-note"><?php echo e($stat['small']); ?></small><?php endif; ?></span>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($a['questions'] === 0): ?>
        <section class="pa-card">
            <p class="poste-empty">Aucune question posée à Aslema sur cette période. Les chiffres apparaîtront dès les premières questions des citoyens.</p>
        </section>
    <?php else: ?>

    <div class="aq-deux">
        <section class="pa-card" aria-labelledby="aq-modules">
            <div class="pa-card-head">
                <h2 id="aq-modules">Administrations les plus demandées</h2>
                <span class="pa-total"><?php echo e($a['questions']); ?> question<?php echo $a['questions'] > 1 ? 's' : ''; ?></span>
            </div>
            <ul class="aq-barres">
                <?php foreach ($a['modules'] as $module => $n): ?>
                    <li>
                        <span class="aq-nom"><?php echo e($nomsModules[$module] ?? $module); ?></span>
                        <span class="aq-piste" aria-hidden="true"><span class="aq-barre aq-<?php echo e($module); ?>" style="width: <?php echo max(4, round($n / $maxModule * 100)); ?>%"></span></span>
                        <span class="aq-n"><?php echo e($n); ?> <small><?php echo round($n / $a['questions'] * 100); ?> %</small></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="pa-card" aria-labelledby="aq-sujets">
            <div class="pa-card-head">
                <h2 id="aq-sujets">Sujets les plus demandés</h2>
                <span class="pa-total">les 8 premiers</span>
            </div>
            <?php if ($a['sujets'] === []): ?>
                <p class="poste-empty">Aucun sujet officiel demandé sur cette période.</p>
            <?php else: ?>
                <ol class="aq-sujets">
                    <?php foreach ($a['sujets'] as $s): ?>
                        <li><span><?php echo e($s['titre_fr']); ?> <small><?php echo e(AslemaQualiteController::MODULES[$s['module']] ?? $s['module']); ?></small></span><strong><?php echo e($s['n']); ?></strong></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <div class="aq-deux">
        <section class="pa-card" aria-labelledby="aq-controle">
            <div class="pa-card-head">
                <h2 id="aq-controle">Contrôle des réponses</h2>
                <span class="pa-total">les chiffres et la langue sont vérifiés avant affichage</span>
            </div>
            <dl class="aq-controles">
                <?php foreach ($controles as [$cle, $teinte, $nom, $explication]): ?>
                    <div>
                        <dt><span class="pa-dot <?php echo $teinte; ?>" aria-hidden="true"></span><?php echo e($nom); ?></dt>
                        <dd><strong><?php echo e($a['controles'][$cle]); ?></strong> <small><?php echo e($explication); ?></small></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>

        <section class="pa-card" aria-labelledby="aq-langues">
            <div class="pa-card-head">
                <h2 id="aq-langues">Langues des questions</h2>
            </div>
            <dl class="pa-legend">
                <?php foreach (AslemaQualiteController::LANGUES as $code => $nom): $n = $a['langues'][$code] ?? 0; ?>
                    <div>
                        <dt><?php echo e($nom); ?></dt>
                        <dd><?php echo e($n); ?> <small><?php echo round($n / $a['questions'] * 100); ?> %</small></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
    </div>

    <section class="table-card-custom" aria-labelledby="aq-inconnues">
        <div class="table-header-control poste-card-header">
            <h2 id="aq-inconnues">Questions sans réponse</h2>
            <span class="pa-total">à transformer en nouvelles fiches si elles concernent les 5 administrations</span>
        </div>
        <?php if ($a['inconnues'] === []): ?>
            <p class="poste-empty">Aucune question sans réponse sur cette période.</p>
        <?php else: ?>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Questions sans réponse">
                <table class="table-custom">
                    <thead><tr><th scope="col">Question</th><th scope="col">Langue</th><th scope="col">Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($a['inconnues'] as $q): ?>
                        <tr><td><bdi><?php echo e($q['question']); ?></bdi></td><td><?php echo e($langue($q['langue'])); ?></td><td class="aq-date"><?php echo e(date('d/m/Y H:i', strtotime($q['date_envoi']))); ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="table-card-custom" aria-labelledby="aq-inutiles">
        <div class="table-header-control poste-card-header">
            <h2 id="aq-inutiles">Réponses jugées inutiles</h2>
            <span class="pa-total">pouce baissé par le citoyen</span>
        </div>
        <?php if ($a['inutiles'] === []): ?>
            <p class="poste-empty">Aucune réponse jugée inutile sur cette période.</p>
        <?php else: ?>
            <div class="table-responsive" tabindex="0" role="region" aria-label="Réponses jugées inutiles">
                <table class="table-custom">
                    <thead><tr><th scope="col">Question</th><th scope="col">Sujet proposé</th><th scope="col">Langue</th><th scope="col">Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($a['inutiles'] as $q): ?>
                        <tr><td><bdi><?php echo e($q['question']); ?></bdi></td><td><?php echo e($q['titre_fr'] ?? '—'); ?></td><td><?php echo e($langue($q['langue'])); ?></td><td class="aq-date"><?php echo e(date('d/m/Y H:i', strtotime($q['date_avis']))); ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <p class="aq-note"><i class="bi bi-lock" aria-hidden="true"></i> Les courriels et les numéros sont masqués dans les questions enregistrées. Les réponses sur un dossier personnel ne sont jamais conservées.</p>
</div>
</main>
