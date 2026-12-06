/* Arriving through a cross-document View Transition: the transition is the
   entrance, so page-load entrance animations stand down (transitions.css,
   workspace.css, module.css key off html.vt-nav). Loaded in <head> so the
   listener exists before the page is first revealed. */
addEventListener('pagereveal', (event) => {
    if (event.viewTransition) document.documentElement.classList.add('vt-nav');
});
/* Leaving a page: a glass panel that has no partner on the next page fades out
   with the rest of the page instead of travelling alone. Captured on its own,
   its blur stayed on screen over the next page for half a second. */
addEventListener('pageswap', (event) => {
    if (!event.viewTransition) return;
    document.querySelectorAll('.module-welcome').forEach((el) => { el.style.viewTransitionName = 'none'; });
});
