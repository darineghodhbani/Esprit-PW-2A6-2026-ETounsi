<?php
$langues = AslemaQualiteController::LANGUES;
// Pour une question transmise, « tous » veut dire qu'aucune administration précise n'a été reconnue.
$modules = ['tous' => 'Sans administration précise'] + AslemaQualiteController::MODULES;
$enAttente = $compte['ouvert'] ?? 0;
?>
<link rel="stylesheet" href="assets/backoffice/css/aslema-admin.css">
<main id="contenu" class="poste-admin">
<div class="poste-activity aslema-qualite" aria-label="Questions transmises à un agent">

    <section class="pa-hero pa-hero--aslema" aria-labelledby="aslema-agents">
        <div class="pa-hero-text">
            <span class="pa-eyebrow"><i class="bi bi-headset" aria-hidden="true"></i> Assistant · transfert à un agent</span>
            <h1 id="aslema-agents" class="page-title">Questions pour un agent</h1>
            <p>Questions qu’Aslema n’a pas su traiter et que le citoyen a demandé de transmettre. Votre réponse lui arrive dans sa bulle Aslema.</p>
        </div>
        <form class="pa-hero-actions aq-periode" method="get" action="index.php">
            <input type="hidden" name="page" value="admin-aslema-agents">
            <label class="visually-hidden" for="statut">État</label>
            <select class="form-select" id="statut" name="statut">
                <?php foreach (AslemaQualiteController::STATUTS_TICKET as $cle => $nom): ?>
                    <option value="<?php echo e($cle); ?>"<?php echo $cle === $statut ? ' selected' : ''; ?>><?php echo e($nom); ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($equipe === null): ?>
            <label class="visually-hidden" for="module">Administration</label>
            <select class="form-select" id="module" name="module">
                <option value="">Toutes les administrations</option>
                <?php foreach ($modules as $cle => $nom): if ($cle === 'aucun') continue; ?>
                    <option value="<?php echo e($cle); ?>"<?php echo $cle === $module ? ' selected' : ''; ?>><?php echo e($nom); ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <button class="btn-custom btn-custom-light" type="submit"><i class="bi bi-funnel" aria-hidden="true"></i> Afficher</button>
        </form>
    </section>

    <ul class="pa-metrics" aria-label="Questions transmises">
        <li class="pa-metric"><span class="pa-metric-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span><strong><?php echo e($enAttente); ?></strong><span>En attente d’une réponse</span></li>
        <li class="pa-metric"><span class="pa-metric-icon"><i class="bi bi-check2-circle" aria-hidden="true"></i></span><strong><?php echo e($compte['repondu'] ?? 0); ?></strong><span>Répondues</span></li>
    </ul>

    <?php if ($tickets === []): ?>
        <section class="pa-card"><p class="poste-empty">Aucune question à afficher pour ce filtre.</p></section>
    <?php endif; ?>

    <?php foreach ($tickets as $t): ?>
        <article class="pa-card aq-ticket" aria-labelledby="ticket-<?php echo (int) $t['id_ticket']; ?>">
            <div class="pa-card-head">
                <h2 id="ticket-<?php echo (int) $t['id_ticket']; ?>"><?php echo e(trim($t['prenom'] . ' ' . $t['nom'])); ?></h2>
                <span class="pa-total"><?php echo e($modules[$t['module']] ?? $t['module']); ?> · <?php echo e($langues[$t['langue']] ?? $t['langue']); ?> · <span class="aq-date"><?php echo e(date('d/m/Y H:i', strtotime($t['date_creation']))); ?></span></span>
            </div>
            <blockquote class="aq-question"><bdi><?php echo e($t['question']); ?></bdi></blockquote>
            <?php if ($t['statut'] === 'repondu'): ?>
                <p class="aq-reponse"><span class="pa-dot pa-done" aria-hidden="true"></span><strong>Répondu le <?php echo e(date('d/m/Y H:i', strtotime($t['date_reponse']))); ?> :</strong> <bdi><?php echo nl2br(e($t['reponse'])); ?></bdi></p>
            <?php else: ?>
                <form method="post" action="index.php?page=admin-aslema-repondre" class="aq-repondre">
                    <input type="hidden" name="csrf" value="<?php echo e($csrf); ?>">
                    <input type="hidden" name="id_ticket" value="<?php echo (int) $t['id_ticket']; ?>">
                    <label class="form-label" for="reponse-<?php echo (int) $t['id_ticket']; ?>">Votre réponse, dans la langue du citoyen si possible</label>
                    <textarea class="form-control" id="reponse-<?php echo (int) $t['id_ticket']; ?>" name="reponse" rows="3" minlength="2" maxlength="1500" required data-validate="required|min:2|max:1500" dir="auto"></textarea>
                    <button class="btn-custom btn-custom-primary" type="submit"><i class="bi bi-send" aria-hidden="true"></i> Envoyer la réponse</button>
                </form>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>

    <p class="aq-note"><i class="bi bi-lock" aria-hidden="true"></i> Les courriels et les numéros sont masqués dans les questions. N’écrivez pas de donnée personnelle sensible dans la réponse.</p>
</div>
</main>
