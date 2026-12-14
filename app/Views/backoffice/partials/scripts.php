<script src="assets/backoffice/lib/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/backoffice/js/sidebar.js"></script>
<script src="assets/backoffice/js/validation.js"></script>
<script src="assets/backoffice/js/main.js"></script>
<script src="assets/backoffice/js/poste.js" defer></script>
<?php if (in_array($_GET['page'] ?? '', ['admin-station-add', 'admin-station-update'], true)): ?>
<script src="assets/frontoffice/lib/leaflet/leaflet.js"></script>
<script src="assets/backoffice/js/carte-station.js"></script>
<?php endif; ?>
<?php if (in_array($currentPage ?? '', ['admin-colis','admin-poste'], true)): ?>
<script src="assets/frontoffice/js/poste.js" defer></script>
<?php endif; ?>
<script src="assets/frontoffice/lib/lenis/lenis.min.js"></script>
<script src="assets/frontoffice/js/smooth.js"></script>
<script src="assets/frontoffice/js/gradient.js" defer></script>
