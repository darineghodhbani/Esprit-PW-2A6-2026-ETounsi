// Module Transport : carte des lignes et recherche des stations les plus proches.
(function () {
    'use strict';

    var element = document.querySelector('[data-carte-transport]');
    if (!element || typeof L === 'undefined') return;

    var donnees = {};
    try {
        donnees = JSON.parse(document.getElementById('carte-transport-donnees').textContent) || {};
    } catch (erreur) {
        donnees = {};
    }
    var lignes = donnees.lignes || [];
    var textes = donnees.textes || {};
    var couleurs = ['#4C623F', '#B5452F', '#2F6690', '#8E5A9B', '#C08A1E', '#2E8B78'];

    var carte = L.map(element).setView([36.8064, 10.1814], 11);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
    }).addTo(carte);

    // Contenu des bulles construit avec textContent : aucun texte de la base n'est interprété comme du HTML.
    function bulle(ligne, arret) {
        var bloc = document.createElement('div');
        var titre = document.createElement('strong');
        titre.textContent = arret.nom;
        bloc.appendChild(titre);
        var lignesTexte = [
            (textes.ligne || 'Ligne') + ' ' + ligne.numero + ' · ' + ligne.nom,
            (textes.arret || 'arrêt') + ' ' + arret.ordre + (arret.adresse ? ' · ' + arret.adresse : ''),
            (textes.tarif || 'Tarif') + ' : ' + ligne.tarif + ' DT'
        ];
        lignesTexte.forEach(function (texte) {
            var ligneBulle = document.createElement('div');
            ligneBulle.textContent = texte;
            bloc.appendChild(ligneBulle);
        });
        return bloc;
    }

    var points = [];
    lignes.forEach(function (ligne, index) {
        var couleur = couleurs[index % couleurs.length];
        var trace = ligne.arrets.map(function (arret) { return [arret.lat, arret.lng]; });
        if (trace.length > 1) {
            L.polyline(trace, { color: couleur, weight: 5, opacity: 0.75 })
                .bindTooltip(ligne.numero + ' · ' + ligne.nom, { sticky: true })
                .addTo(carte);
        }
        ligne.arrets.forEach(function (arret) {
            L.circleMarker([arret.lat, arret.lng], { radius: 8, color: '#FFFFFF', weight: 2, fillColor: couleur, fillOpacity: 1 })
                .bindPopup(bulle(ligne, arret))
                .addTo(carte);
            points.push([arret.lat, arret.lng]);
        });
    });

    // Bureaux de poste (positions du module Transport, table position_bureau).
    function bulleBureau(bureau) {
        var bloc = document.createElement('div');
        var titre = document.createElement('strong');
        titre.textContent = bureau.nom;
        bloc.appendChild(titre);
        [textes.bureau || 'Bureau de poste', bureau.adresse + ' · ' + bureau.ville].forEach(function (texte) {
            var ligneBulle = document.createElement('div');
            ligneBulle.textContent = texte;
            bloc.appendChild(ligneBulle);
        });
        return bloc;
    }
    (donnees.bureaux || []).forEach(function (bureau) {
        var proche = donnees.bureauProche === bureau.id;
        L.circleMarker([bureau.lat, bureau.lng], { radius: proche ? 9 : 7, color: '#0B130F', weight: proche ? 3 : 1.5, fillColor: '#F2B705', fillOpacity: 1 })
            .bindPopup(bulleBureau(bureau))
            .addTo(carte);
    });

    var position = donnees.position;
    if (position) {
        L.marker([position.lat, position.lng], { title: textes.vous || 'Votre position' })
            .bindPopup(textes.vous || 'Votre position')
            .addTo(carte);
        var cadre = [[position.lat, position.lng]];
        (donnees.proches || []).forEach(function (station, rang) {
            L.polyline([[position.lat, position.lng], [station.lat, station.lng]],
                { color: '#0B130F', weight: 2, dashArray: '6 6', opacity: rang === 0 ? 0.9 : 0.4 }).addTo(carte);
            L.circleMarker([station.lat, station.lng], { radius: rang === 0 ? 14 : 11, color: '#0B130F', weight: 2, fill: false })
                .addTo(carte);
            cadre.push([station.lat, station.lng]);
        });
        if (cadre.length > 1) {
            carte.fitBounds(L.latLngBounds(cadre).pad(0.25), { maxZoom: 15 });
        } else {
            carte.setView([position.lat, position.lng], 13);
        }
    } else if (points.length > 0) {
        carte.fitBounds(L.latLngBounds(points).pad(0.2), { maxZoom: 13 });
    }

    // Choisir une position : clic sur la carte ou géolocalisation du navigateur.
    var formulaire = document.getElementById('form-position');
    var champLat = document.getElementById('position-lat');
    var champLng = document.getElementById('position-lng');
    var message = document.getElementById('message-position');
    var bouton = document.querySelector('[data-ma-position]');

    function chercher(lat, lng) {
        champLat.value = lat.toFixed(6);
        champLng.value = lng.toFixed(6);
        formulaire.submit();
    }

    carte.on('click', function (evenement) {
        chercher(evenement.latlng.lat, evenement.latlng.lng);
    });

    if (bouton) {
        bouton.addEventListener('click', function () {
            if (!navigator.geolocation) {
                message.textContent = formulaire.dataset.msgIndispo;
                return;
            }
            message.textContent = formulaire.dataset.msgAttente;
            navigator.geolocation.getCurrentPosition(
                function (resultat) {
                    chercher(resultat.coords.latitude, resultat.coords.longitude);
                },
                function (erreur) {
                    message.textContent = erreur.code === 1 ? formulaire.dataset.msgRefus : formulaire.dataset.msgIndispo;
                },
                { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 }
            );
        });
    }
})();
