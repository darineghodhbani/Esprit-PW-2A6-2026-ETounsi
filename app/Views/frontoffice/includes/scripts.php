<script src="assets/frontoffice/js/main.js"></script>
<script src="assets/frontoffice/lib/lenis/lenis.min.js"></script>
<script src="assets/frontoffice/js/smooth.js"></script>
<script src="assets/frontoffice/js/gradient.js" defer></script>
<script src="assets/frontoffice/js/workspace.js" defer></script>
<?php if (in_array($currentPage ?? '', ['declarer-envoi','mes-colis','recu-colis','historique-colis'], true)): ?>
<script src="assets/frontoffice/js/poste.js" defer></script>
<?php endif; ?>
<?php if (in_array($currentPage ?? '', ['home'], true)): ?>
<script src="assets/frontoffice/lib/liquid-glass/container.js"></script>
<script src="assets/frontoffice/lib/liquid-glass/button.js"></script>
<script src="assets/frontoffice/js/glass.js"></script>
<?php endif; ?>
<?php if (($currentPage ?? '') === 'home'): ?>
<script src="assets/frontoffice/lib/gsap/gsap.min.js"></script>
<script src="assets/frontoffice/lib/gsap/ScrollToPlugin.min.js"></script>
<script src="assets/frontoffice/lib/gsap/ScrollTrigger.min.js"></script>
<script src="assets/frontoffice/js/portal.js"></script>
<?php endif; ?>
