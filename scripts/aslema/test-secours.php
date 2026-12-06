<?php
// php scripts/aslema/test-secours.php [examen-soutenance] [detail] : mesure le mode de secours (sans Ollama)
// sur les examens existants. Ollama n'est jamais appelé : la recherche par mots est forcée.
// Sans nom d'examen, tous les examens à une fiche sont passés (ils ont tous déjà servi : la note est optimiste).
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../app/i18n.php';
require __DIR__ . '/../../app/poste.php';
require __DIR__ . '/../../app/Controllers/ChatbotController.php';

$noms = isset($argv[1]) && $argv[1] !== 'detail' ? [$argv[1]] : ['examen', 'examen-final', 'examen-derja', 'examen-choix', 'examen-soutenance'];
$detail = in_array('detail', $argv, true);
$chatbot = new ChatbotController();
$chatbot->secours = true;
$total = [0, 0];
$temps = [];
foreach ($noms as $nom) {
    $questions = json_decode(file_get_contents(__DIR__ . "/$nom.json"), true);
    $juste = 0;
    $parLangue = [];
    foreach ($questions as $q) {
        $attendus = (array) $q['fiche'];
        $langue = aslemaLangue($q['q']);
        $debut = microtime(true);
        [$taches, $sujets] = $chatbot->parcours($q['q']);
        [$sujet] = $chatbot->comprendre($q['q'], $sujets);
        $temps[] = (microtime(true) - $debut) * 1000;
        $ok = in_array($sujet['code'], $attendus, true);
        $juste += $ok;
        $parLangue[$langue][0] = ($parLangue[$langue][0] ?? 0) + $ok;
        $parLangue[$langue][1] = ($parLangue[$langue][1] ?? 0) + 1;
        if ($detail && !$ok) printf("  NON %-7s %-22s %.2f attendu %-22s | %s\n", $langue, $sujet['code'], $sujet['score'], implode('|', $attendus), $q['q']);
    }
    printf("%-20s %3d / %3d   %s\n", $nom, $juste, count($questions),
        implode('  ', array_map(fn($l, $v) => "$l {$v[0]}/{$v[1]}", array_keys($parLangue), $parLangue)));
    $total[0] += $juste;
    $total[1] += count($questions);
}
sort($temps);
printf("Total %d / %d ; temps médian %d ms, max %d ms\n", $total[0], $total[1], $temps[intdiv(count($temps), 2)], end($temps));
