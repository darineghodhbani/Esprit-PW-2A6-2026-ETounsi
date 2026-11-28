<script src="assets/frontoffice/js/main.js"></script>
<?php if (in_array($currentPage ?? '', ['home', 'administrations'], true)): ?>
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
