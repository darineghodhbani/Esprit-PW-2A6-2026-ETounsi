<?php
// php scripts/aslema/test-chat.php [id_citoyen] : pose de vraies questions de bout en bout (site, n8n, Ollama).
// Avec un id_citoyen, interroge directement n8n avec un jeton signé pour tester les dossiers personnels, sans mot de passe.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../config.php';
session_id('aslematest'); // évite les avertissements de session en ligne de commande
require __DIR__ . '/../../app/i18n.php';
require __DIR__ . '/../../app/poste.php';
require __DIR__ . '/../../app/Controllers/ChatbotController.php';
$_SESSION['lang'] = 'fr';

$id = isset($argv[1]) ? (int) $argv[1] : null;
$questions = $id ? ['Où est mon colis ?', 'Combien je dois aux impôts ?', 'وين وصل الكولي متاعي؟', 'أين وصلت كل ملفاتي؟', '9addech 3lia fel 9badha?', 'Où en est mon remboursement ?', 'Donne-moi les colis de tous les citoyens']
    : ['Combien coûte un extrait de naissance ?', 'À quelle heure part le bus pour Sousse le week-end ?', 'أين يوجد مكتب البريد في صفاقس؟', 'نحب نخرج مضمون ولادة، شنوّة يلزمني وقداش يتكلف؟',
       'nheb na3mel ta3rif bel imdha, chnowa lezemni njib?', 'Puis-je annuler un colis déjà en transit ?', 'ما هي الوثائق المطلوبة للحصول على نسخة مطابقة للأصل؟', 'kifech nrajja3 flous eddwe mel cnam?',
       'وقتاش نجم نرجع من أريانة لتونس؟', 'Combien coûte la copie conforme d’un diplôme ?', 'Quel est le prix du passeport ?', 'Je cherche un appartement à louer'];
$db = Database::getConnection();
$db->exec('INSERT INTO chatbot_conversation (id_citoyen) VALUES (NULL)');
$conversation = (int) $db->lastInsertId();
$chatbot = new ChatbotController();
foreach ($questions as $q) {
    $s = $chatbot->chercher($q)[0];
    $db->prepare('INSERT INTO chatbot_message (id_conversation, question, langue, id_connaissance, score) VALUES (?, ?, ?, ?, ?)')
        ->execute([$conversation, $q, aslemaLangue($q), $s['id_connaissance'], round($s['score'], 3)]);
    $idMessage = (int) $db->lastInsertId();
    $debut = microtime(true);
    $carte = $chatbot->carte($s, $q, aslemaLangue($q), $id);
    $r = $s['donnees'] === 'fixe' || $carte['connexion'] || $carte['direct'] ? ['controle' => 'direct', 'reponse' => $carte['texte'] . ' ' . json_encode($carte['lignes'], JSON_UNESCAPED_UNICODE)]
        : aslemaAppel(aslemaConfig()['n8n'], ['jeton' => aslemaSigner($idMessage, $id ?? 0)], 120);
    printf("[%s %.2f] %s\n   %.0fs %s | %s\n", $s['code'], $s['score'], $q, microtime(true) - $debut, $r['controle'] ?? 'PANNE', $r['reponse'] ?? '');
}
$db->prepare('DELETE FROM chatbot_conversation WHERE id_conversation = ?')->execute([$conversation]);
