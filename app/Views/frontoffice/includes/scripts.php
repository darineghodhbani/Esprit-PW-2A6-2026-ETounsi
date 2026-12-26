<script src="assets/frontoffice/js/main.js"></script>
<script src="assets/frontoffice/js/validation.js?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/frontoffice/js/validation.js') ?>"></script>
<script src="assets/frontoffice/lib/lenis/lenis.min.js"></script>
<script src="assets/frontoffice/js/smooth.js?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/frontoffice/js/smooth.js') ?>"></script>
<script src="assets/frontoffice/js/gradient.js" defer></script>
<script src="assets/frontoffice/js/workspace.js" defer></script>
<?php if (in_array($currentPage ?? '', ['file-poste', 'rendez-vous-poste'], true)): ?>
<script src="assets/frontoffice/js/guichet-poste.js" defer></script>
<?php endif; ?>
<?php if (in_array($currentPage ?? '', ['declarer-envoi','mes-colis','recu-colis','historique-colis','portefeuille-poste'], true)): ?>
<script src="assets/frontoffice/js/poste.js" defer></script>
<?php endif; ?>
<?php if (($currentPage ?? '') === 'carte-transport'): ?>
<script src="assets/frontoffice/lib/leaflet/leaflet.js"></script>
<script src="assets/frontoffice/js/carte-transport.js?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/frontoffice/js/carte-transport.js') ?>"></script>
<?php elseif (($currentPage ?? '') === 'abonnement-transport-nouveau'): ?>
<script src="assets/frontoffice/lib/leaflet/leaflet.js"></script>
<script src="assets/frontoffice/js/carte-abonnement.js?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/frontoffice/js/carte-abonnement.js') ?>"></script>
<?php endif; ?>
<?php if (in_array($currentPage ?? '', ['home'], true)): ?>
<script src="assets/frontoffice/lib/liquid-glass/container.js"></script>
<script src="assets/frontoffice/lib/liquid-glass/button.js"></script>
<script src="assets/frontoffice/js/glass.js?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/frontoffice/js/glass.js') ?>"></script>
<?php endif; ?>
<?php if (($currentPage ?? '') === 'home'): ?>
<script src="assets/frontoffice/lib/gsap/gsap.min.js"></script>
<script src="assets/frontoffice/lib/gsap/ScrollToPlugin.min.js"></script>
<script src="assets/frontoffice/lib/gsap/ScrollTrigger.min.js"></script>
<script src="assets/frontoffice/js/portal.js"></script>
<?php endif; ?>
<?php
// Aslema n'apparaît ni sur l'accueil ni sur les pages de connexion et d'inscription.
$pageSansAslema = in_array($currentPage ?? ($_GET['page'] ?? 'home'), ['home', 'login', 'signup', 'connexion', 'inscription', 'register', 'google-callback'], true);
if (!$pageSansAslema && function_exists('aslemaActif') && aslemaActif()) require __DIR__ . '/aslema.php';
?>
