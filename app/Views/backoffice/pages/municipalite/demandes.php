<?php require dirname(__DIR__, 3) . '/municipalite-ui.php'; ?>
<div class="muni-ui">
<section class="muni-heading" aria-labelledby="municipalite-demandes-title">
  <span class="muni-kicker">Back Office · Municipalité</span>
  <h1 id="municipalite-demandes-title">Demandes des citoyens</h1>
  <p>Les comptes Administrateur peuvent consulter et traiter toutes les demandes municipales. Chaque changement de statut déclenche une notification au citoyen.</p>
</section>

<form method="get" action="index.php" class="content-panel mt-4 p-3 d-flex flex-wrap gap-2 align-items-end">
  <input type="hidden" name="page" value="admin-demandes-municipales">
  <label>Référence, citoyen ou service
    <input class="form-control" name="q" maxlength="100" value="<?= e($filtres['q']) ?>">
  </label>
  <label>Statut
    <select class="form-select" name="statut">
      <option value="">Tous</option>
      <?php foreach (['en_attente','en_cours','approuvee','document_pret','rejetee','annulee'] as $s): ?>
        <option value="<?= e($s) ?>" <?= $filtres['statut'] === $s ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $s)) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Du <input class="form-control" type="date" id="filtre-du" name="du" value="<?= e($filtres['du']) ?>"></label>
  <label>Au <input class="form-control" type="date" id="filtre-au" name="au" data-validate="date|apres:filtre-du" value="<?= e($filtres['au']) ?>"></label>
  <button class="button button-dark" type="submit">Filtrer</button>
  <a class="button button-light" href="index.php?page=admin-demandes-municipales">Réinitialiser</a>
</form>
<p class="mt-3" role="status"><?= count($demandes) ?> dossier(s) affiché(s), limite de 500.</p>

<?php if ($demandes === []): ?>
  <section class="content-panel mt-4 p-4" role="status" aria-labelledby="demandes-vides-title">
    <h2 class="h5" id="demandes-vides-title">Aucune demande municipale pour le moment</h2>
    <p>Les demandes apparaîtront ici après leur envoi depuis le Front Office. Cette base ne contient actuellement aucun dossier municipal.</p>
    <a class="btn-custom btn-custom-primary text-decoration-none" href="index.php?page=municipalite-services">Ouvrir les services municipaux</a>
  </section>
<?php else: ?>
  <div class="table-responsive muni-table mt-4">
    <table class="table align-middle">
      <caption class="visually-hidden">Demandes municipales reçues</caption>
      <thead><tr><th scope="col">Référence</th><th scope="col">Citoyen / service</th><th scope="col">Rendez-vous</th><th scope="col">Paiement</th><th scope="col">Statut</th><th scope="col">Action</th></tr></thead>
      <tbody>
      <?php foreach ($demandes as $d): ?>
        <tr>
          <td>DM-<?= str_pad((string) $d['id_demande'], 5, '0', STR_PAD_LEFT) ?><br><small><?= e(date('d/m/Y H:i', strtotime($d['date_depot']))) ?></small></td>
          <td><?= e(trim($d['prenom'] . ' ' . $d['citoyen_nom'])) ?><br><small><?= e($d['email']) ?><br><?= e($d['libelle']) ?></small></td>
          <td><?= $d['date_souhaitee'] ? e($d['delegation'] . ', ' . $d['gouvernorat'] . ' · ' . date('d/m/Y H:i', strtotime($d['date_souhaitee']))) : 'Retrait au guichet' ?></td>
          <td><?= e($d['paiement_statut'] ?? 'sans frais') ?></td>
          <td><?= e(str_replace('_', ' ', $d['statut'])) ?></td>
          <td>
            <form method="post" action="index.php?page=admin-demande-municipale-statut" class="d-flex gap-2">
              <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="id_demande" value="<?= (int) $d['id_demande'] ?>">
              <label class="visually-hidden" for="statut-<?= (int) $d['id_demande'] ?>">Nouveau statut de la demande DM-<?= str_pad((string) $d['id_demande'], 5, '0', STR_PAD_LEFT) ?></label>
              <select class="form-select form-select-sm" id="statut-<?= (int) $d['id_demande'] ?>" name="statut">
                <?php foreach (['en_attente', 'en_cours', 'approuvee', 'document_pret', 'rejetee'] as $statut): ?>
                  <option value="<?= e($statut) ?>" <?= $statut === $d['statut'] ? 'selected' : '' ?>><?= e(str_replace('_', ' ', $statut)) ?></option>
                <?php endforeach; ?>
              </select>
              <button class="button button-dark" type="submit">Valider</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>
</div>
