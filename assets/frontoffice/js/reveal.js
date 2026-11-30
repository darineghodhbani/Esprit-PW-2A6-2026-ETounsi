/* Arriving through a cross-document View Transition: the transition is the
   entrance, so page-load entrance animations stand down (transitions.css,
   workspace.css, module.css key off html.vt-nav). Loaded in <head> so the
   listener exists before the page is first revealed. */
addEventListener('pagereveal', (event) => {
    if (event.viewTransition) document.documentElement.classList.add('vt-nav');
});
