<?php
// php scripts/aslema/test-choix.php [examen.json] : essai, rien n'est branché sur le site.
// La recherche donne les sujets les plus proches ; le modèle local choisit lequel répond vraiment à la question, ou « aucun ».
// Compare trois méthodes : recherche seule, modèle à chaque question, modèle seulement quand la recherche hésite.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../app/Controllers/ChatbotController.php';


$fichier = __DIR__ . '/' . basename($argv[1] ?? 'examen-choix.json');
$questions = json_decode(file_get_contents($fichier), true);
$chatbot = new ChatbotController();

function choisir(string $question, array $candidats): array {
    $debut = microtime(true);
    $code = aslemaChoisir($question, $candidats, 120);
    return [$code ?? 'ERREUR', (int) round((microtime(true) - $debut) * 1000)];
}

$notes = ['recherche' => 0, 'toujours' => 0, 'si_doute' => 0, 'dans_top' => 0];
$temps = [];
$doutes = 0;
foreach ($questions as $q) {
    $attendus = (array) ($q['fiche'] ?? 'hors_sujet');
    $sujets = $chatbot->chercher($q['q']);
    $recherche = $sujets[0]['score'] < ASLEMA_SEUIL ? 'hors_sujet' : $sujets[0]['code'];
    $candidats = array_values(array_filter($sujets, fn($s) => $s['donnees'] !== 'fixe'));
    $candidats = array_slice($candidats, 0, ASLEMA_CANDIDATS);
    [$modele, $ms] = choisir($q['q'], $candidats);
    $temps[] = $ms;
    // La salutation reste à la recherche : le modèle ne la voit pas.
    if ($recherche === 'salutation') $modele = 'salutation';
    $doute = $sujets[0]['score'] < ASLEMA_SUR || $sujets[0]['score'] - $sujets[1]['score'] < ASLEMA_ECART;
    $doutes += $doute;
    $siDoute = $doute ? $modele : $recherche;
    $siDouteParQuestion[$q['id']] = $siDoute;
    $dansTop = in_array('hors_sujet', $attendus, true) || array_intersect($attendus, array_column($candidats, 'code'));
    foreach (['recherche' => $recherche, 'toujours' => $modele, 'si_doute' => $siDoute] as $m => $code) $notes[$m] += in_array($code, $attendus, true);
    $notes['dans_top'] += (bool) $dansTop;
    printf("%3d %s%s%s %-19s %-19s %s %5d ms | %s (attendu %s)\n", $q['id'], in_array($recherche, $attendus, true) ? 'r' : '.',
        in_array($modele, $attendus, true) ? 'M' : '.', $doute ? '?' : ' ', $recherche, $modele, $dansTop ? '   ' : 'HORS', $ms, $q['q'], implode('|', $attendus));
}
$n = count($questions);
sort($temps);
printf("\nRecherche seule : %d / %d\nModèle à chaque question : %d / %d\nModèle seulement si doute : %d / %d (%d questions douteuses)\nBon sujet parmi les %d proposés : %d / %d\n",
    $notes['recherche'], $n, $notes['toujours'], $n, $notes['si_doute'], $n, $doutes, ASLEMA_CANDIDATS, $notes['dans_top'], $n);
printf("Temps du choix : médiane %d ms, 90 %% sous %d ms\n", $temps[intdiv($n, 2)], $temps[(int) floor($n * 0.9)]);

// Contrôle : le contrôleur du site donne le même sujet que la méthode « modèle seulement si doute ».
$ecarts = 0;
foreach (array_slice($questions, 0, 10) as $q) {
    [$s] = $chatbot->comprendre($q['q']);
    $ecarts += $s['code'] !== ($siDouteParQuestion[$q['id']] ?? null);
}
echo "Écarts entre l'essai et le site sur 10 questions : $ecarts\n";
