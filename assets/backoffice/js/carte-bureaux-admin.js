
(function () {
    'use strict';

    var element = document.querySelector('[data-carte-bureaux]');
    if (!element || typeof L === 'undefined') return;

    var bureaux = [];
    try {
        bureaux = JSON.parse(document.getElementById('carte-bureaux-donnees').textContent) || [];
    } catch (erreur) {
        bureaux = [];
    }

    var carte = L.map(element).setView([36.8064, 10.1814], 7);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(carte);

    bureaux.forEach(function (bureau) {
        L.circleMarker([bureau.lat, bureau.lng], { radius: 8, color: '#0B130F', weight: 2, fillColor: '#F2B705', fillOpacity: 1 })
            .bindTooltip(bureau.nom + ' · ' + bureau.ville)
            .addTo(carte);
    });
    if (bureaux.length > 0) {
        carte.fitBounds(L.latLngBounds(bureaux.map(function (b) { return [b.lat, b.lng]; })).pad(0.2), { maxZoom: 13 });
    }
})();
