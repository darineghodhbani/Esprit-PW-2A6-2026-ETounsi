// Module Transport : placer une station sur la carte (formulaires Ajouter et Modifier une station).
(function () {
    'use strict';

    var element = document.querySelector('[data-carte-station]');
    if (!element || typeof L === 'undefined') return;

    var champLat = document.getElementById('latitude');
    var champLng = document.getElementById('longitude');
    var choixLigne = document.getElementById('id_ligne');
    var boutonEffacer = document.querySelector('[data-carte-effacer]');
    var autresStations = [];
    try {
        autresStations = JSON.parse(document.getElementById('carte-station-donnees').textContent) || [];
    } catch (erreur) {
        autresStations = [];
    }

    var carte = L.map(element).setView([36.8064, 10.1814], 12);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(carte);

    var repere = null;
    var coucheLigne = L.layerGroup().addTo(carte);

    function lireNombre(champ) {
        var valeur = champ.value.trim().replace(',', '.');
        return /^-?\d{1,3}(\.\d{1,6})?$/.test(valeur) ? parseFloat(valeur) : null;
    }

    function prevenirValidation() {
        champLat.dispatchEvent(new Event('input', { bubbles: true }));
        champLng.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function remplir(lat, lng) {
        champLat.value = lat.toFixed(6);
        champLng.value = lng.toFixed(6);
        prevenirValidation();
    }

    function placer(lat, lng) {
        if (repere) {
            repere.setLatLng([lat, lng]);
            return;
        }
        repere = L.marker([lat, lng], { draggable: true, title: 'Position de la station' }).addTo(carte);
        repere.on('dragend', function () {
            var point = repere.getLatLng();
            remplir(point.lat, point.lng);
        });
    }

    function afficherLigne() {
        coucheLigne.clearLayers();
        var idLigne = parseInt(choixLigne ? choixLigne.value : '0', 10);
        var stations = autresStations
            .filter(function (s) { return s.ligne === idLigne; })
            .sort(function (a, b) { return a.ordre - b.ordre; });
        stations.forEach(function (s) {
            L.circleMarker([s.lat, s.lng], { radius: 7, color: '#3B4F30', weight: 2, fillColor: '#4C623F', fillOpacity: 0.85 })
                .bindTooltip(s.ordre + '. ' + s.nom)
                .addTo(coucheLigne);
        });
        if (stations.length > 1) {
            L.polyline(stations.map(function (s) { return [s.lat, s.lng]; }), { color: '#4C623F', weight: 3, opacity: 0.6 })
                .addTo(coucheLigne);
        }
        return stations;
    }

    function cadrer(stations) {
        if (stations.length === 0) return;
        var limites = L.latLngBounds(stations.map(function (s) { return [s.lat, s.lng]; }));
        carte.fitBounds(limites.pad(0.3), { maxZoom: 14 });
    }

    // Un clic sur la carte place la station et remplit la latitude et la longitude.
    carte.on('click', function (evenement) {
        placer(evenement.latlng.lat, evenement.latlng.lng);
        remplir(evenement.latlng.lat, evenement.latlng.lng);
    });

    // Les coordonnées tapées à la main déplacent aussi le repère.
    function depuisChamps() {
        var lat = lireNombre(champLat);
        var lng = lireNombre(champLng);
        if (lat !== null && lng !== null) {
            placer(lat, lng);
            carte.setView([lat, lng], Math.max(carte.getZoom(), 14));
        }
    }
    champLat.addEventListener('change', depuisChamps);
    champLng.addEventListener('change', depuisChamps);

    if (boutonEffacer) {
        boutonEffacer.addEventListener('click', function () {
            champLat.value = '';
            champLng.value = '';
            if (repere) {
                carte.removeLayer(repere);
                repere = null;
            }
            prevenirValidation();
        });
    }

    if (choixLigne) {
        choixLigne.addEventListener('change', function () {
            var stations = afficherLigne();
            if (!repere) cadrer(stations);
        });
    }

    // Au départ : la position enregistrée, sinon les stations de la ligne choisie, sinon Tunis.
    var stationsLigne = afficherLigne();
    var latDepart = lireNombre(champLat);
    var lngDepart = lireNombre(champLng);
    if (latDepart !== null && lngDepart !== null) {
        placer(latDepart, lngDepart);
        carte.setView([latDepart, lngDepart], 14);
    } else {
        cadrer(stationsLigne);
    }
})();
