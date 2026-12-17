<?php
if (empty($impressionPoste)) $intro = t('poste.wallet.intro');
require __DIR__ . '/page-heading.php';
?>
<div class="poste-espace">
    <?php if (!empty($impressionPoste)): ?>
        <?php if ($mandat): ?>
            <article class="poste-panneau poste-recu" aria-labelledby="titre-mandat">
                <header class="poste-recu-entete">
                    <p>E-Tounsi · <?= e(t('poste.nom')) ?></p>
                    <h2 id="titre-mandat"><?= e(t('poste.wallet.mandat')) ?></h2>
                    <p class="poste-recu-reference"><bdi><?= e($mandat['numero']) ?></bdi></p>
                </header>
                <dl class="poste-details-envoi">
                    <div><dt><?= e(t('poste.nom_prenom')) ?></dt><dd><bdi><?= e(trim($utilisateur['prenom'] . ' ' . $utilisateur['nom'])) ?></bdi></dd></div>
                    <div><dt><?= e(t('poste.wallet.demande')) ?></dt><dd><bdi><?= e($mandat['reference_cnam']) ?></bdi></dd></div>
                    <div><dt><?= e(t('poste.statut')) ?></dt><dd><?= e($mandat['libelle']) ?></dd></div>
                    <div><dt><?= e(t('poste.wallet.montant')) ?></dt><dd><bdi><?= e($mandat['montant']) ?> TND</bdi></dd></div>
                    <div><dt><?= e(t('poste.wallet.bureau')) ?></dt><dd><bdi><?= e($mandat['bureau'] . ' — ' . $mandat['adresse'] . ', ' . $mandat['ville']) ?></bdi></dd></div>
                    <div><dt><?= e(t('poste.wallet.emis')) ?></dt><dd><bdi><?= e(date('d/m/Y', strtotime($mandat['date_emission']))) ?></bdi></dd></div>
                    <?php if ($mandat['date_limite']): ?>
                        <div><dt><?= e(t('poste.wallet.limite')) ?></dt><dd><bdi><?= e(date('d/m/Y', strtotime($mandat['date_limite']))) ?></bdi></dd></div>
                    <?php endif; ?>
                    <?php if ($mandat['date_paiement']): ?>
                        <div><dt><?= e(t('poste.wallet.paiement')) ?></dt><dd><bdi><?= e(date('d/m/Y', strtotime($mandat['date_paiement']))) ?></bdi></dd></div>
                    <?php endif; ?>
                </dl>
                <p class="poste-recu-note"><?= e(t('poste.wallet.note')) ?></p>
            </article>
        <?php else: ?>
            <p class="poste-message erreur" role="alert"><?= e($erreur) ?></p>
        <?php endif; ?>
        <div class="poste-actions poste-no-print">
            <?php if ($mandat): ?>
                <button type="button" class="button button-dark" data-poste-imprimer><?= e(t('poste.imprimer_recu')) ?></button>
            <?php endif; ?>
            <a class="button button-light" href="<?= e(frontUrl('portefeuille-poste')) ?>"><?= e(t('poste.wallet.retour')) ?></a>
        </div>
    <?php else: ?>
        <form class="poste-panneau" method="get" action="index.php" role="search">
            <input type="hidden" name="page" value="portefeuille-poste">
            <input type="hidden" name="lang" value="<?= e($language) ?>">
            <div class="poste-champs">
                <div>
                    <label for="categorie"><?= e(t('poste.wallet.categorie')) ?></label>
                    <select class="form-select" id="categorie" name="categorie">
                        <option value=""><?= e(t('poste.wallet.tous')) ?></option>
                        <?php foreach ($categories as $type => $libelle): ?>
                            <option value="<?= e($type) ?>" <?= $categorie === $type ? 'selected' : '' ?>><?= e($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="recherche-document"><?= e(t('poste.wallet.recherche')) ?></label>
                    <input class="form-control" id="recherche-document" name="q" type="search" maxlength="100"
                           value="<?= e($recherche) ?>" placeholder="<?= e(t('poste.wallet.exemple')) ?>">
                </div>
            </div>
            <div class="poste-actions">
                <button type="submit" class="button button-dark"><?= e(t('poste.filtrer')) ?></button>
                <?php if ($categorie !== '' || $recherche !== '' || $erreur): ?>
                    <a class="button button-light" href="<?= e(frontUrl('portefeuille-poste')) ?>"><?= e(t('poste.effacer_filtres')) ?></a>
                <?php endif; ?>
            </div>
        </form>

        <?php if ($erreur): ?>
            <p class="poste-message erreur" role="alert"><?= e($erreur) ?></p>
        <?php endif; ?>
        <?php if ($indisponibles): ?>
            <p class="poste-message alerte" role="status"><?= e(t('poste.wallet.indisponible') . ' · ' . implode(', ', $indisponibles)) ?></p>
        <?php endif; ?>
        <?php if ($documents): ?>
            <p role="status"><?= e(t('poste.wallet.documents')) ?> · <strong><?= (int) $total ?></strong></p>
            <div class="poste-documents">
                <?php foreach ($documents as $document): ?>
                    <article class="poste-panneau">
                        <p class="section-label"><?= e($categories[$document['type']]) ?></p>
                        <h2><bdi><?= e($document['reference']) ?></bdi></h2>
                        <span class="poste-etiquette"><?= e($document['statut']) ?></span>
                        <?php foreach ($document['details'] as $detail): ?>
                            <p><bdi><?= e($detail) ?></bdi></p>
                        <?php endforeach; ?>
                        <div class="poste-actions">
                            <a class="button button-light" href="<?= e($document['url']) ?>"
                               aria-label="<?= e(t('poste.wallet.ouvrir_' . $document['type']) . ' ' . $document['reference']) ?>">
                                <?= e(t('poste.wallet.ouvrir_' . $document['type'])) ?>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <?php if ($pages > 1): ?>
                <?php $filtres = ['categorie' => $categorie, 'q' => $recherche]; ?>
                <nav class="poste-actions" aria-label="<?= e(t('poste.wallet.documents')) ?>">
                    <?php if ($numeroPage > 1): ?>
                        <a class="button button-light" href="<?= e(frontUrl('portefeuille-poste', $filtres + ['p' => $numeroPage - 1])) ?>"><?= e(t('poste.page_precedente')) ?></a>
                    <?php endif; ?>
                    <span><?= e(t('poste.page')) ?> <bdi><?= (int) $numeroPage ?> / <?= (int) $pages ?></bdi></span>
                    <?php if ($numeroPage < $pages): ?>
                        <a class="button button-light" href="<?= e(frontUrl('portefeuille-poste', $filtres + ['p' => $numeroPage + 1])) ?>"><?= e(t('poste.page_suivante')) ?></a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php elseif (!$erreur && !$indisponibles): ?>
            <?php if ($categorie === 'impots' && $recherche === ''): ?>
                <p class="poste-message" role="status"><?= e(t('poste.wallet.aucun_recu_fiscal')) ?></p>
                <div><a class="button button-light" href="<?= e(frontUrl('mes-paiements-postaux')) ?>"><?= e(t('poste.paiements')) ?></a></div>
            <?php else: ?>
                <p class="poste-message" role="status"><?= e(t($categorie === '' && $recherche === '' ? 'poste.wallet.vide' : 'poste.wallet.aucun')) ?></p>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
