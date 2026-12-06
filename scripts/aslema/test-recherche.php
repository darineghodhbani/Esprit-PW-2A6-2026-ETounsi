<?php
// php scripts/aslema/test-recherche.php [examen.json] : la bonne administration et le bon sujet sont-ils trouvés ?
// examen.json n'a jamais servi à choisir les phrases d'exemple : ne pas y recopier ses questions, sinon la note ne vaut plus rien.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../app/Controllers/ChatbotController.php';

$sujets = ['mun_naissance' => 'mun_1', 'mun_mariage' => 'mun_3', 'mun_deces' => 'mun_6', 'mun_signature' => 'mun_7', 'mun_copie' => 'mun_8', 'mun_domaine' => 'mun_10',
    'poste_tunis' => 'poste_bureaux', 'poste_sfax' => 'poste_bureaux', 'tr_t1' => 'tr_lignes', 'tr_t2' => 'tr_lignes',
    'P_colis' => 'poste_mes', 'P_impot' => 'fin_mes', 'P_remb' => 'cnam_mes'];
$questions = json_decode(file_get_contents(__DIR__ . '/questions.json'), true)['questions'];
$questions = array_merge($questions, json_decode(file_get_contents(__DIR__ . '/questions-nouvelles.json'), true));
if (isset($argv[1])) $questions = json_decode(file_get_contents(__DIR__ . '/' . basename($argv[1])), true);
$chatbot = new ChatbotController();
$juste = 0;
foreach ($questions as $q) {
    $r = $chatbot->chercher($q['q']);
    $trouve = $r[0]['score'] < ASLEMA_SEUIL ? 'hors_sujet' : $r[0]['code'];
    $attendus = array_map(fn($f) => $sujets[$f] ?? $f, (array) ($q['fiche'] ?? 'hors_sujet'));
    $attendu = implode('|', $attendus);
    $ok = in_array($trouve, $attendus, true);
    $juste += $ok;
    printf("%s %3d %-7s %.3f %-19s attendu %-19s 2e %s %.3f | %s\n", $ok ? 'ok ' : 'NON', $q['id'], aslemaLangue($q['q']), $r[0]['score'], $trouve, $attendu, $r[1]['code'], $r[1]['score'], $q['q']);
}
echo "$juste / ", count($questions), "\n";
