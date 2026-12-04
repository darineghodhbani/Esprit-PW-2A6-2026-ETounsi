document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form[data-poste-tarif]').forEach(function (formulaire) {
        var bareme;
        try {
            bareme = JSON.parse(formulaire.dataset.posteTarif);
        } catch (erreur) {
            return;
        }
        var poids = formulaire.querySelector('[name="poids_grammes"]');
        var type = formulaire.querySelector('[name="type_envoi"]');
        var zone = formulaire.querySelector('[name="zone_destination"]');
        var estimation = formulaire.querySelector('[data-poste-estimation]');
        if (!poids || !type || !zone || !estimation) return;

        function actualiserEstimation() {
            var grammes = Number(poids.value);
            if (!Number.isInteger(grammes) || grammes < 1 || grammes > bareme.poids_max
                || !bareme.types[type.value] || !bareme.zones[zone.value]) {
                estimation.textContent = estimation.dataset.estimationVide;
                return;
            }
            var tarifType = bareme.types[type.value];
            var tarifZone = bareme.zones[zone.value];
            var tranches = Math.ceil(grammes / 1000);
            var millimes = tarifType.base + (tranches - 1) * tarifType.supplement + tarifZone.supplement;
            var delai = tarifType.delai + tarifZone.delai;
            var langue = document.documentElement.lang === 'ar' ? 'ar-TN' : 'fr-TN';
            var montant = new Intl.NumberFormat(langue, { minimumFractionDigits: 3, maximumFractionDigits: 3 }).format(millimes / 1000);
            estimation.textContent = estimation.dataset.estimationTarif + ' : ' + montant + ' TND — '
                + estimation.dataset.estimationDelai + ' : ' + delai + ' ' + estimation.dataset.estimationJours + '.';
        }
        formulaire.addEventListener('input', actualiserEstimation);
        formulaire.addEventListener('change', actualiserEstimation);
        actualiserEstimation();
    });
    document.querySelectorAll('[data-poste-imprimer]').forEach(function (bouton) {
        bouton.addEventListener('click', function () {
            window.print();
        });
    });
});
