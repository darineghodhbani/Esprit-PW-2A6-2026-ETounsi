<?php
require_once __DIR__ . '/../includes/icons.php';
$intro = tr('Choisissez votre ligne, votre formule et le bureau de poste où vous paierez. L’abonnement commence le jour où le paiement est confirmé.',
    'اختر الخطّ والصيغة ومكتب البريد الذي ستدفع فيه. يبدأ الاشتراك يوم تأكيد الدفع.');
require __DIR__ . '/../poste/page-heading.php';
?>
<style>@view-transition { navigation: none; }</style>
<div class="transport-page abonnement-page">
    <?php if ($grille !== []): ?>
        <h2 class="workspace-subtitle" id="titre-prix"><?= e(tr('Prix des abonnements', 'أسعار الاشتراكات')) ?></h2>
        <div class="table-scroll" tabindex="0" role="region" aria-labelledby="titre-prix">
            <table>
                <thead>
                    <tr>
                        <th scope="col"><?= e(tr('Ligne', 'الخطّ')) ?></th>
                        <?php foreach (array_keys(AbonnementTransport::FORMULES) as $formule): ?>
                            <th scope="col"><?= e(AbonnementTransportController::libelleFormule($formule)) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($grille as $rang): ?>
                        <tr>
                            <th scope="row"><span class="ligne-numero ligne-numero-petit" dir="ltr"><?= e($rang['ligne']['numero']) ?></span> <bdi><?= e($rang['ligne']['nom']) ?></bdi></th>
                            <?php foreach ($rang['prix'] as $prix): ?>
                                <td><bdi><?= e(AbonnementTransportController::dinars($prix)) ?></bdi></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <h2 class="workspace-subtitle"><?= e(tr('Ma demande', 'طلبي')) ?></h2>
    <div class="profile-card surface">
        <?php if (isset($erreurs['global'])): ?>
            <p class="alert alert-error" role="alert"><?= e($erreurs['global']) ?></p>
        <?php endif; ?>

        <?php if ($lignes === [] || $bureaux === []): ?>
            <p><?= e(tr('Aucune ligne active ou aucun bureau de poste n’est disponible pour le moment.', 'لا يوجد حاليًّا خطّ نشط أو مكتب بريد متاح.')) ?></p>
        <?php else: ?>
            <form method="post" action="index.php?page=abonnement-transport-nouveau" class="stack" novalidate data-validate-form>
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <div class="field-row">
                    <div class="field">
                        <label for="id_ligne"><?= e(tr('Ligne', 'الخطّ')) ?></label>
                        <select id="id_ligne" name="id_ligne" class="<?= isset($erreurs['id_ligne']) ? 'is-invalid' : '' ?>" data-validate="required" required
                                <?php if (isset($erreurs['id_ligne'])): ?>aria-invalid="true" aria-describedby="erreur-id-ligne"<?php endif; ?>>
                            <option value=""><?= e(tr('Choisir une ligne', 'اختر خطًّا')) ?></option>
                            <?php foreach ($lignes as $l): ?>
                                <option value="<?= (int) $l['id_ligne'] ?>" <?= $old['id_ligne'] === (string) $l['id_ligne'] ? 'selected' : '' ?>><?= e($l['numero'] . ' · ' . $l['nom'] . ' (' . AbonnementTransportController::dinars($l['tarif']) . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($erreurs['id_ligne'])): ?><p class="field-error server-error" id="erreur-id-ligne" role="alert"><?= e($erreurs['id_ligne']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="formule"><?= e(tr('Formule', 'الصيغة')) ?></label>
                        <select id="formule" name="formule" class="<?= isset($erreurs['formule']) ? 'is-invalid' : '' ?>" data-validate="required" required
                                <?php if (isset($erreurs['formule'])): ?>aria-invalid="true" aria-describedby="erreur-formule"<?php endif; ?>>
                            <option value=""><?= e(tr('Choisir une formule', 'اختر صيغة')) ?></option>
                            <?php foreach (array_keys(AbonnementTransport::FORMULES) as $formule): ?>
                                <option value="<?= e($formule) ?>" <?= $old['formule'] === $formule ? 'selected' : '' ?>><?= e(AbonnementTransportController::libelleFormule($formule)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($erreurs['formule'])): ?><p class="field-error server-error" id="erreur-formule" role="alert"><?= e($erreurs['formule']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="field">
                    <label for="id_bureau"><?= e(tr('Bureau de poste pour le paiement', 'مكتب البريد للدفع')) ?></label>
                    <select id="id_bureau" name="id_bureau" class="<?= isset($erreurs['id_bureau']) ? 'is-invalid' : '' ?>" data-validate="required" required aria-describedby="aide-bureau<?= isset($erreurs['id_bureau']) ? ' erreur-id-bureau' : '' ?>"
                            <?php if (isset($erreurs['id_bureau'])): ?>aria-invalid="true"<?php endif; ?>>
                        <option value=""><?= e(tr('Choisir un bureau de poste', 'اختر مكتب بريد')) ?></option>
                        <?php foreach ($bureaux as $b): ?>
                            <option value="<?= (int) $b['id_bureau'] ?>" <?= $old['id_bureau'] === (string) $b['id_bureau'] ? 'selected' : '' ?>><?= e($b['nom'] . ' — ' . $b['ville']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="field-help" id="aide-bureau"><?= e(tr('Choisir un bureau ne valide pas le paiement : vous payez au guichet, puis l’administration confirme votre reçu.',
                        'اختيار المكتب لا يعني الدفع: تدفع في الشبّاك ثمّ تؤكّد الإدارة الوصل.')) ?></p>
                    <?php if (isset($erreurs['id_bureau'])): ?><p class="field-error server-error" id="erreur-id-bureau" role="alert"><?= e($erreurs['id_bureau']) ?></p><?php endif; ?>
                </div>
                <?php if ($carteAbonnement['bureaux'] !== []): ?>
                    <div class="abonnement-carte">
                        <p class="conseil-bureau" id="conseil-bureau" role="status" aria-live="polite" hidden></p>
                        <button type="button" class="button button-outline button-small" data-choisir-bureau hidden><?= et_icon('map-pin') ?> <?= e(tr('Choisir ce bureau', 'اختيار هذا المكتب')) ?></button>
                        <div class="carte-abonnement surface" id="carte-abonnement" dir="ltr" data-carte-abonnement role="application"
                             aria-label="<?= e(tr('Carte des bureaux de poste et des stations de la ligne', 'خريطة مكاتب البريد ومحطّات الخطّ')) ?>"></div>
                        <p class="small-note"><?= e(tr('Les points jaunes sont les bureaux de poste : cliquez sur un bureau pour le choisir.', 'النقاط الصفراء هي مكاتب البريد: انقر على مكتب لاختياره.')) ?></p>
                        <script type="application/json" id="carte-abonnement-donnees"><?= json_encode($carteAbonnement, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
                    </div>
                <?php endif; ?>
                <div class="poste-actions">
                    <button class="button button-brand" type="submit"><?= e(tr('Demander l’abonnement', 'طلب الاشتراك')) ?></button>
                    <a class="button button-light" href="index.php?page=abonnements-transport"><?= e(tr('Annuler', 'إلغاء')) ?></a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
