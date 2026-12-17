<?php
// php scripts/aslema/test-soutenance.php [rediger] : examen final de l'étape 9, par le même chemin que la bulle.
// examen-soutenance.json (100 questions) a été écrit avant toute mesure et n'a servi à aucun réglage :
// ne jamais recopier ses questions dans les exemples, sinon la note ne vaut plus rien.
// Avec « rediger », chaque réponse qui passe par n8n est aussi rédigée par le modèle, comme pour un visiteur,
// et le contrôle des nombres et de la langue est compté (ok, rejeté, panne).
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../config.php';
session_id('aslematest');
require __DIR__ . '/../../app/i18n.php';
require __DIR__ . '/../../app/poste.php';
require __DIR__ . '/../../app/Controllers/ChatbotController.php';
$_SESSION['lang'] = 'fr';

$rediger = ($argv[1] ?? '') === 'rediger';
$questions = json_decode(file_get_contents(__DIR__ . '/examen-soutenance.json'), true);
$chatbot = new ChatbotController();
$db = Database::getConnection();
if ($rediger) {
    $db->exec('INSERT INTO chatbot_conversation (id_citoyen) VALUES (NULL)');
    $conversation = (int) $db->lastInsertId();
}

$juste = 0;
$parLangue = [];
$parType = [];
$temps = [];
$controles = ['ok' => 0, 'rejete' => 0, 'panne' => 0];
$tempsRedaction = [];
$erreurs = [];
foreach ($questions as $q) {
    $attendus = (array) $q['fiche'];
    $langue = aslemaLangue($q['q']);
    $debut = microtime(true);
    [$taches, $sujets] = $chatbot->parcours($q['q']);
    if (count($taches) >= 2) {
        $trouve = 'journee';
        $detail = implode('+', array_map(fn($t) => $t[0]['code'], $taches));
        $sujet = null;
    } else {
        [$sujet, , $confirme] = $chatbot->comprendre($q['q'], $sujets);
        $trouve = $sujet['code'];
        $detail = sprintf('%.2f%s', $sujet['score'], $confirme ? ' modèle' : '');
    }
    $ms = (int) round((microtime(true) - $debut) * 1000);
    set_time_limit(0); // le site limite une demande à 90 s ; l'examen enchaîne 100 questions
    $temps[] = $ms;
    $ok = in_array($trouve, $attendus, true);
    $juste += $ok;
    $type = in_array('hors_sujet', $attendus, true) ? 'hors sujet' : (in_array('journee', $attendus, true) ? 'journée' : 'sujet du site');
    $parLangue[$langue][0] = ($parLangue[$langue][0] ?? 0) + $ok;
    $parLangue[$langue][1] = ($parLangue[$langue][1] ?? 0) + 1;
    $parType[$type][0] = ($parType[$type][0] ?? 0) + $ok;
    $parType[$type][1] = ($parType[$type][1] ?? 0) + 1;
    if (!$ok) $erreurs[] = sprintf('%3d %-7s %-20s attendu %-30s | %s', $q['id'], $langue, $trouve, implode('|', $attendus), $q['q']);

    $redaction = '';
    if ($rediger && $sujet !== null && !in_array($sujet['donnees'], ['fixe', 'agent'], true)) {
        $carte = $chatbot->carte($sujet, $q['q'], $langue, null);
        if (!$carte['connexion'] && !$carte['direct']) {
            $db->prepare('INSERT INTO chatbot_message (id_conversation, question, langue, id_connaissance, score) VALUES (?, ?, ?, ?, ?)')
                ->execute([$conversation, aslemaMasquer($q['q']), $langue, $sujet['id_connaissance'], round($sujet['score'], 3)]);
            $t = microtime(true);
            $r = aslemaAppel(aslemaConfig()['n8n'], ['jeton' => aslemaSigner((int) $db->lastInsertId(), 0)], 120);
            $tempsRedaction[] = (int) round((microtime(true) - $t) * 1000);
            $texte = is_string($r['reponse'] ?? null) ? trim($r['reponse']) : '';
            $controle = $r === null || $texte === '' ? 'panne' : (($r['controle'] ?? '') === 'ok' && mb_strlen($texte) <= 1500 ? 'ok' : 'rejete');
            $controles[$controle]++;
            $redaction = " [$controle] " . ($controle === 'rejete' ? '(' . mb_substr((string) ($r['controle'] ?? ''), 0, 60) . ') ' : '') . mb_substr(preg_replace('/\s+/u', ' ', $texte), 0, 160);
        }
    }
    printf("%s %3d %-7s %-20s %-16s %5d ms | %s%s\n", $ok ? 'ok ' : 'NON', $q['id'], $langue, $trouve, $detail, $ms, $q['q'], $redaction);
}
if ($rediger) $db->prepare('DELETE FROM chatbot_conversation WHERE id_conversation = ?')->execute([$conversation]);

$n = count($questions);
sort($temps);
printf("\nBonnes intentions : %d / %d\n", $juste, $n);
foreach ($parType as $t => [$b, $tot]) printf("  %-14s %d / %d\n", $t, $b, $tot);
foreach ($parLangue as $l => [$b, $tot]) printf("  %-14s %d / %d\n", $l, $b, $tot);
printf("Temps pour trouver le sujet : médiane %d ms, 90 %% sous %d ms, max %d ms\n", $temps[intdiv($n, 2)], $temps[(int) floor($n * 0.9)], end($temps));
if ($rediger && $tempsRedaction) {
    sort($tempsRedaction);
    printf("Rédaction : %d ok, %d rejetées par le contrôle (remplacées par une phrase sûre), %d pannes ; médiane %d ms\n",
        $controles['ok'], $controles['rejete'], $controles['panne'], $tempsRedaction[intdiv(count($tempsRedaction), 2)]);
}
echo "\nErreurs :\n", implode("\n", $erreurs), "\n";
