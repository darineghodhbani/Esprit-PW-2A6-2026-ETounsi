// Rapport Aslema : le bouton ouvre la boîte d'impression du navigateur (papier ou PDF).
document.querySelector('[data-imprimer]')?.addEventListener('click', () => window.print());
