<?php
// php scripts/aslema/test-securite.php [adresse du site] : accès refusés, jetons, séparation des citoyens, limite de débit.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../app/i18n.php';
require __DIR__ . '/../../app/poste.php';
require __DIR__ . '/../../app/Controllers/ChatbotController.php';
$site = $argv[1] ?? 'http://localhost/Esprit-PW-2A6-2026-ETounsi/index.php';

function appel(string $page, ?array $post, array $entetes = [], string &$cookie = ''): array {
    global $site;
    if ($cookie !== '') $entetes[] = 'Cookie: ' . $cookie;
    if ($post !== null) $entetes[] = 'Content-Type: application/x-www-form-urlencoded';
    $corps = @file_get_contents("$site?page=$page", false, stream_context_create(['http' => ['method' => $post === null ? 'GET' : 'POST', 'header' => implode("\r\n", $entetes),
        'content' => $post === null ? '' : http_build_query($post), 'ignore_errors' => true, 'timeout' => 60, 'follow_location' => 0]]));
    foreach ($http_response_header as $h) if (preg_match('/^Set-Cookie: (ETOUNSI[^;]+)/i', $h, $m)) $cookie = $m[1];
    return [(int) substr($http_response_header[0], 9, 3), (string) $corps];
}
function visiteur(): array {
    $cookie = '';
    [, $html] = appel('lignes-transport', null, [], $cookie);
    preg_match('/data-csrf="([0-9a-f]{64})"/', $html, $m);
    return [$cookie, $m[1] ?? ''];
}
$echecs = 0;
function verifier(string $nom, bool $ok, string $detail = ''): void {
    global $echecs;
    if (!$ok) $echecs++;
    echo ($ok ? 'ok   ' : 'ECHEC') . " $nom $detail\n";
}

$db = Database::getConnection();
$debutConversation = (int) $db->query('SELECT COALESCE(MAX(id_conversation), 0) FROM chatbot_conversation')->fetchColumn();
[$a, $csrfA] = visiteur();
[$b, $csrfB] = visiteur();
$q = fn($texte, &$cookie, $csrf) => appel('aslema-question', ['csrf' => $csrf, 'question' => $texte], [], $cookie);

verifier('question sans CSRF refusée', $q('bonjour', $a, '')[0] === 403);
verifier('CSRF d’un autre visiteur refusé', $q('bonjour', $a, $csrfB)[0] === 403);
verifier('question en GET refusée', appel('aslema-question', null, [], $a)[0] === 405);
verifier('question vide refusée', $q('   ', $a, $csrfA)[0] === 422);
verifier('question trop longue refusée', $q(str_repeat('a', 1001), $a, $csrfA)[0] === 422);

[$code, $json] = $q('Où est mon colis ?', $a, $csrfA);
$r = json_decode($json, true);
verifier('visiteur : dossier personnel non montré, connexion proposée', $code === 200 && $r['carte']['connexion'] === true && $r['carte']['lignes'] === []);
[, $json] = $q('Mon CIN est 12345678 et mon mail test@exemple.tn, combien coûte un extrait de naissance ?', $a, $csrfA);
$r = json_decode($json, true);
$stocke = $db->query('SELECT question FROM chatbot_message WHERE id_message = ' . (int) $r['id_message'])->fetchColumn();
verifier('CIN et courriel masqués en base', !str_contains($stocke, '12345678') && !str_contains($stocke, '@'), "($stocke)");
verifier('message d’un autre visiteur refusé', appel('aslema-reponse', ['csrf' => $csrfB, 'id_message' => $r['id_message']], [], $b)[0] === 404);
verifier('avis sur le message d’un autre refusé', appel('aslema-avis', ['csrf' => $csrfB, 'id_message' => $r['id_message'], 'utile' => '1'], [], $b)[0] === 422);
verifier('avis accepté sur son message', appel('aslema-avis', ['csrf' => $csrfA, 'id_message' => $r['id_message'], 'utile' => '1'], [], $a)[0] === 200);
[$code, $json] = $q('<script>alert(1)</script> \' OR 1=1 -- extrait de naissance', $a, $csrfA);
verifier('HTML et SQL traités comme du texte', $code === 200 && is_array(json_decode($json, true)));

$id = (int) $r['id_message'];
$jeton = aslemaSigner($id, 2);
$contexte = fn($j) => appel('aslema-contexte', null, $j === null ? [] : ["X-Aslema-Jeton: $j"])[0];
verifier('contexte sans jeton refusé', $contexte(null) === 403);
verifier('contexte avec jeton valide', $contexte($jeton) === 200);
verifier('jeton avec un autre citoyen refusé', $contexte(preg_replace('/^(\d+)\.2\./', '$1.6.', $jeton)) === 403);
$vieux = $id . '.2.' . (time() - 1);
verifier('jeton expiré refusé', $contexte($vieux . '.' . hash_hmac('sha256', $vieux, aslemaConfig()['secret'])) === 403);
verifier('jeton dans l’adresse ignoré', appel('aslema-contexte&jeton=' . $jeton, null)[0] === 403);

// Chaque citoyen ne voit que ses dossiers.
$_SESSION['lang'] = 'fr';
$chatbot = new ChatbotController();
$sujet = fn($code) => $db->query("SELECT * FROM chatbot_connaissance WHERE code = '$code'")->fetch();
$colis = $db->query('SELECT id_citoyen, numero_suivi FROM colis')->fetchAll();
$fuite = false;
foreach ($db->query('SELECT id_citoyen FROM citoyen')->fetchAll(PDO::FETCH_COLUMN) as $citoyen) {
    $texte = json_encode([$chatbot->carte($sujet('poste_mes'), 'tous les colis de tous les citoyens', 'fr', (int) $citoyen), $chatbot->carte($sujet('mes_dossiers'), 'x', 'fr', (int) $citoyen)]);
    foreach ($colis as $c) if ((int) $c['id_citoyen'] !== (int) $citoyen && str_contains($texte, $c['numero_suivi'])) $fuite = true;
}
verifier('aucun colis d’un autre citoyen', !$fuite);

$codes = [];
for ($i = 0; $i < 22; $i++) $codes[] = $q('bonjour', $b, $csrfB)[0];
verifier('21e question en une minute bloquée', $codes[19] === 200 && $codes[20] === 429, implode(',', array_unique($codes)));
$db->exec("DELETE FROM chatbot_conversation WHERE id_conversation > $debutConversation");
echo $echecs === 0 ? "Tout est bon.\n" : "$echecs échec(s).\n";
