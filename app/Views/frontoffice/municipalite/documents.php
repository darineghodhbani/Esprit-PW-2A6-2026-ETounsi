<?php require dirname(__DIR__, 2) . '/municipalite-ui.php'; ?>
<div class="muni-ui">
  <section class="muni-heading">
    <span class="muni-kicker">E-Tounsi · Municipalité</span>
    <h1>Mes documents municipaux</h1>
    <p>Retrouvez les documents associés à vos demandes et imprimez votre récépissé.</p>
    <div class="muni-actions"><a class="muni-action" href="index.php?page=municipalite-services">Consulter les services</a></div>
  </section>
  <form class="search-form" method="get" action="index.php" role="search">
    <input type="hidden" name="page" value="municipalite-documents">
    <label class="sr-only" for="municipalite-document-search">Rechercher un document</label>
    <input id="municipalite-document-search" type="search" name="q" maxlength="100" value="<?= e($recherche) ?>" placeholder="Document, statut ou numéro">
    <button class="button button-dark button-small" type="submit">Rechercher</button>
  </form>
  <h2 class="muni-section-title">Documents de mon compte · <?= count($documents) ?></h2>
  <?php if ($recherche !== ''): ?><p><a class="text-link" href="index.php?page=municipalite-documents">Afficher tous mes documents</a></p><?php endif; ?>
  <?php if (!$documents): ?><p class="muni-empty" role="status"><?= $recherche !== '' ? 'Aucun document ne correspond à cette recherche.' : 'Aucun document municipal n’est encore associé à vos demandes.' ?></p><?php endif; ?>
  <div class="muni-grid">
    <?php foreach ($documents as $document): ?>
      <article class="muni-card">
        <span class="muni-tag"><?= e(str_replace('_', ' ', $document['document_statut'])) ?></span>
        <h3 class="h5"><?= e($document['type_document']) ?></h3>
        <p>Demande DM-<?= str_pad((string) $document['id_demande'], 5, '0', STR_PAD_LEFT) ?></p>
        <?php if ($document['document_statut'] === 'pret_a_retirer'): ?><p>Votre document est prêt au guichet municipal.</p><?php endif; ?>
        <a class="button button-light" href="index.php?page=municipalite-recu&amp;id=<?= (int) $document['id_demande'] ?>">Voir / imprimer le récépissé</a>
      </article>
    <?php endforeach; ?>
  </div>
</div>
