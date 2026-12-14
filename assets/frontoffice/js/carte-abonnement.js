// Module Transport : carte du formulaire d'abonnement (bureaux de poste et stations de la ligne choisie).
(function () {
    'use strict';

    var element = document.querySelector('[data-carte-abonnement]');
    if (!element || typeof L === 'undefined') return;

    var donnees = {};
    try {
        donnees = JSON.parse(document.getElementById('carte-abonnement-donnees').textContent) || {};
    } catch (erreur) {
        donnees = {};
    }
    var bureaux = donnees.bureaux || [];
    var lignes = donnees.lignes || {};
    var choixLigne = document.getElementById('id_ligne');
    var choixBureau = document.getElementById('id_bureau');
    var conseil = document.getElementById('conseil-bureau');
    var boutonConseil = document.querySelector('[data-choisir-bureau]');
    var bureauConseille = null;

    var carte = L.map(element).setView([36.8064, 10.1814], 7);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(carte);

    // Un point jaune par bureau ; un clic choisit ce bureau dans la liste.
    var marqueurs = {};
    bureaux.forEach(function (bureau) {
        marqueurs[bureau.id] = L.circleMarker([bureau.lat, bureau.lng], { radius: 8, color: '#0B130F', weight: 1.5, fillColor: '#F2B705', fillOpacity: 1 })
            .bindTooltip(bureau.nom + ' · ' + bureau.ville)
            .on('click', function () { choisir(bureau.id); })
            .addTo(carte);
    });

    var coucheLigne = L.layerGroup().addTo(carte);

    function choisir(idBureau) {
        if (!choixBureau.querySelector('option[value="' + idBureau + '"]')) return;
        choixBureau.value = String(idBureau);
        choixBureau.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function surligner() {
        var choisi = parseInt(choixBureau.value || '0', 10);
        Object.keys(marqueurs).forEach(function (id) {
            var actif = parseInt(id, 10) === choisi;
            var conseille = bureauConseille !== null && parseInt(id, 10) === bureauConseille;
            marqueurs[id].setStyle({ radius: actif ? 12 : (conseille ? 10 : 8), weight: actif ? 4 : (conseille ? 3 : 1.5) });
        });
    }

    function afficherLigne() {
        coucheLigne.clearLayers();
        var ligne = lignes[choixLigne.value] || null;
        bureauConseille = ligne && ligne.conseil ? ligne.conseil.id : null;
        if (ligne && ligne.conseil) {
            conseil.textContent = ligne.conseil.texte;
            conseil.hidden = false;
            boutonConseil.hidden = false;
        } else {
            conseil.hidden = true;
            boutonConseil.hidden = true;
        }
        var points = [];
        if (ligne) {
            ligne.arrets.forEach(function (arret) {
                L.circleMarker([arret.lat, arret.lng], { radius: 7, color: '#FFFFFF', weight: 2, fillColor: '#4C623F', fillOpacity: 1 })
                    .bindTooltip(arret.ordre + '. ' + arret.nom)
                    .addTo(coucheLigne);
                points.push([arret.lat, arret.lng]);
            });
            if (points.length > 1) {
                L.polyline(points, { color: '#4C623F', weight: 4, opacity: 0.7 }).addTo(coucheLigne);
            }
            if (bureauConseille !== null && marqueurs[bureauConseille]) {
                points.push(marqueurs[bureauConseille].getLatLng());
            }
        }
        if (points.length > 0) {
            carte.fitBounds(L.latLngBounds(points).pad(0.3), { maxZoom: 14 });
        } else if (bureaux.length > 0) {
            carte.fitBounds(L.latLngBounds(bureaux.map(function (b) { return [b.lat, b.lng]; })).pad(0.2), { maxZoom: 12 });
        }
        surligner();
    }

    choixLigne.addEventListener('change', afficherLigne);
    choixBureau.addEventListener('change', surligner);
    boutonConseil.addEventListener('click', function () {
        if (bureauConseille !== null) choisir(bureauConseille);
    });

    afficherLigne();
})();
