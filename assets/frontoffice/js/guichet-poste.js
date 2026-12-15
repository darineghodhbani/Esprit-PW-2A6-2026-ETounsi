'use strict';

// Après un POST, le contrôleur redirige vers la confirmation du guichet.
// Seuls ces envois se font sans transition entre les deux pages.
document.querySelectorAll('.poste-espace form[method="post"]').forEach(formulaire => {
    formulaire.addEventListener('submit', () => {
        window.addEventListener('pageswap', evenement => {
            if (evenement.viewTransition) evenement.viewTransition.skipTransition();
        }, { once: true });
    });
});

const filePostale = document.getElementById('file-ticket');
if (filePostale) {
    const alerte = document.getElementById('file-alerte');
    const erreur = document.getElementById('file-erreur');
    const annulation = document.getElementById('file-annuler');
    let actif = true;
    let chargement = false;

    async function actualiserFile() {
        if (!actif || chargement || document.hidden) return;
        chargement = true;
        try {
            const reponse = await fetch(filePostale.dataset.url, { cache: 'no-store' });
            if (!reponse.ok || reponse.redirected) throw new Error();
            const donnees = await reponse.json();
            const ticket = donnees.ticket;
            erreur.hidden = true;

            if (!ticket || String(ticket.id_ticket) !== filePostale.dataset.ticket) {
                actif = false;
                document.getElementById('file-suivi').hidden = true;
                if (annulation) annulation.hidden = true;
                alerte.className = 'poste-message';
                alerte.textContent = filePostale.dataset.fin;
                clearInterval(minuteurFile);
                return;
            }

            document.getElementById('file-position').textContent = ticket.position;
            document.getElementById('file-minutes').textContent = ticket.minutes;
            document.getElementById('file-calcul').textContent = ticket.calcul;
            if (alerte.textContent !== ticket.alerte) alerte.textContent = ticket.alerte;
            if (ticket.statut === 'appele') {
                alerte.className = 'poste-message succes';
                if (annulation) annulation.hidden = true;
            }
        } catch (e) {
            erreur.textContent = filePostale.dataset.erreur;
            erreur.hidden = false;
        } finally {
            chargement = false;
        }
    }

    const minuteurFile = setInterval(actualiserFile, 10000);
    document.addEventListener('visibilitychange', actualiserFile);
}
