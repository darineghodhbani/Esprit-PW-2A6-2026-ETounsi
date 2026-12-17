<?php

function pagesFrontPoste()
{
    return ['accueil' => 'module', 'connexion' => 'login', 'inscription' => 'signup',
        'profil' => 'profile', 'suivi' => 'suivi-colis', 'envoi' => 'declarer-envoi', 'historique' => 'mes-colis'];
}

function frontUrl($page = 'accueil', $parametres = [], $langue = null)
{
    $page = pagesFrontPoste()[$page] ?? $page;

    if ($langue === null) {
        $langue = et_lang();
    }

    $query = ['page' => $page, 'lang' => $langue];
    if ($page === 'module') $query['id'] = 'poste';
    foreach ($parametres as $nom => $valeur) {
        $query[$nom] = $valeur;
    }

    return 'index.php?' . http_build_query($query);
}

function parcelStatus($statut)
{
    switch ($statut) {
        case 'En attente':
            return t('poste.statut.en_attente');
        case 'Accepté':
            return t('poste.statut.accepte');
        case 'En transit':
            return t('poste.statut.en_transit');
        case 'Livré':
            return t('poste.statut.livre');
        case 'Annulé':
            return t('poste.statut.annule');
        default:
            return $statut;
    }
}

function posteText($source, $field)
{
    if (isset($source[$field]) && is_string($source[$field])) {
        return trim($source[$field]);
    }
    return '';
}

function posteId($source, $field = 'id')
{
    $id = filter_var(posteText($source, $field), FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        return null;
    }
    return $id;
}

function posteMatches($query, $text)
{
    if ($query === '') {
        return true;
    }
    return mb_stripos($text, $query, 0, 'UTF-8') !== false;
}

// Barème pédagogique en millimes : il ne représente pas les tarifs officiels.
function posteBareme(): array
{
    return [
        'types' => [
            'standard' => ['base' => 5000, 'supplement' => 2000, 'delai' => 5],
            'express' => ['base' => 8000, 'supplement' => 3000, 'delai' => 2],
        ],
        'zones' => [
            'locale' => ['supplement' => 0, 'delai' => 0],
            'nationale' => ['supplement' => 3000, 'delai' => 2],
        ],
        'poids_max' => 30000,
    ];
}

function posteCalculerTarif(int $poids, string $type, string $zone): array
{
    $bareme = posteBareme();
    if ($poids < 1 || $poids > $bareme['poids_max']
        || !isset($bareme['types'][$type]) || !isset($bareme['zones'][$zone])) {
        throw new InvalidArgumentException('Choisissez un poids, un type et une zone valides.');
    }

    $tarifType = $bareme['types'][$type];
    $tarifZone = $bareme['zones'][$zone];
    $tranches = (int) ceil($poids / 1000);

    return [
        'tarif_millimes' => $tarifType['base'] + ($tranches - 1) * $tarifType['supplement'] + $tarifZone['supplement'],
        'delai_prevu_jours' => $tarifType['delai'] + $tarifZone['delai'],
    ];
}

function posteMontant(?int $millimes): string
{
    if ($millimes === null) {
        return function_exists('t') ? t('poste.non_renseigne') : 'Non renseigné';
    }
    return number_format($millimes / 1000, 3, ',', ' ') . ' TND';
}

function posteEstEnRetard(array $colis): bool
{
    if (!in_array($colis['statut'] ?? '', ['Accepté', 'En transit'], true)
        || empty($colis['date_acceptation']) || !isset($colis['delai_prevu_jours'])
        || (int) $colis['delai_prevu_jours'] < 1) {
        return false;
    }

    $acceptation = strtotime($colis['date_acceptation']);
    if ($acceptation === false) return false;
    $limite = strtotime('+' . (int) $colis['delai_prevu_jours'] . ' days', $acceptation);
    return $limite !== false && $limite < time();
}

// Régression par les k plus proches voisins. Les observations proviennent du bureau du ticket.
function postePrevoirDuree(array $historique, string $heure, string $mesure): ?array
{
    $cible = (int) substr($heure, 0, 2) * 60 + (int) substr($heure, 3, 2);
    $voisins = [];
    foreach ($historique as $ticket) {
        $jour = $ticket['jour'];
        $ecart = abs($ticket['minute_prise'] - $cible);
        if ($ecart > 40) continue;
        // À horaire comparable, privilégier le même jour de semaine et un seul ticket par date.
        $distance = $ticket['meme_jour'] ? $ecart : $ecart + 41;
        if (!isset($voisins[$jour]) || $distance < $voisins[$jour]['distance']) {
            $voisins[$jour] = ['distance' => $distance, 'secondes' => (int) $ticket[$mesure]];
        }
    }
    if (count($voisins) < 3) return null;

    usort($voisins, function ($a, $b) {
        return $a['distance'] <=> $b['distance'];
    });
    $durees = array_column(array_slice($voisins, 0, 5), 'secondes');
    sort($durees);
    // La médiane limite l’effet d’une durée exceptionnellement longue.
    $nombre = count($durees);
    $milieu = intdiv($nombre, 2);
    $mediane = $durees[$milieu];
    if ($nombre % 2 === 0) {
        $mediane = ($durees[$milieu - 1] + $durees[$milieu]) / 2;
    }
    return ['minutes' => (int) ceil($mediane / 60), 'jours' => $nombre];
}
