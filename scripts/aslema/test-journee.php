<?php
// php scripts/aslema/test-journee.php [examen-journee.json] : mesure « Ma journée administrative ».
// Une question à plusieurs démarches réussit si chaque démarche attendue est trouvée une fois, sans démarche en trop.
// Une question à une seule démarche réussit si elle n'est pas transformée en journée.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../app/Controllers/ChatbotController.php';

$fichier = __DIR__ . '/' . basename($argv[1] ?? 'examen-journee.json');
$questions = json_decode(file_get_contents($fichier), true);
$chatbot = new ChatbotController();
$notes = ['journees' => [0, 0], 'simples' => [0, 0]];
$temps = [];
foreach ($questions as $q) {
    $debut = microtime(true);
    [$taches] = $chatbot->parcours($q['q']);
    $temps[] = (microtime(true) - $debut) * 1000;
    $trouves = array_map(fn($t) => $t[0]['code'], $taches);
    $attendues = $q['taches'];
    if (count($attendues) >= 2) {
        // Chaque démarche attendue doit être couverte par un sujet trouvé différent, et rien de plus.
        $reste = $trouves;
        $ok = count($trouves) === count($attendues);
        foreach ($attendues as $codes) {
            $i = array_key_first(array_filter($reste, fn($c) => in_array($c, $codes, true)));
            if ($i === null) { $ok = false; break; }
            unset($reste[$i]);
        }
        $type = 'journees';
    } else {
        $ok = count($trouves) < 2;
        $type = 'simples';
    }
    $notes[$type][0] += (int) $ok;
    $notes[$type][1]++;
    printf("%s %2d %-60s -> %s\n", $ok ? 'OK ' : 'NON', $q['id'], mb_strimwidth($q['q'], 0, 60, '…'),
        $trouves ? implode(' + ', $trouves) : '(pas une journée)');
    if (!$ok) echo '       morceaux : ' . implode(' | ', $chatbot->decouper($q['q'])) . "\n";
}
sort($temps);
printf("\nJournées reconnues : %d/%d\nQuestions simples laissées simples : %d/%d\nTotal : %d/%d\nTemps médian du découpage + recherche : %d ms\n",
    $notes['journees'][0], $notes['journees'][1], $notes['simples'][0], $notes['simples'][1],
    $notes['journees'][0] + $notes['simples'][0], count($questions), $temps[intdiv(count($temps), 2)]);
