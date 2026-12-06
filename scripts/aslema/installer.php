<?php
// php scripts/aslema/installer.php : crée les tables chatbot_* et (re)calcule les vecteurs des exemples avec bge-m3.
// Peut être relancé sans risque : les conversations sont conservées.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../../config.php';
require __DIR__ . '/../../app/aslema.php';

$db = Database::getConnection();
foreach (array_filter(array_map('trim', explode(';', preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/../../database/chatbot.sql'))))) as $sql) {
    $db->exec($sql);
}
$sujets = require __DIR__ . '/connaissances.php';
$vecteurs = [];
foreach ($sujets as &$sujet) {
    // Les titres servent de boutons de suggestion : ils doivent aussi être reconnus.
    if ($sujet['donnees'] !== 'fixe') array_push($sujet['exemples'], $sujet['titre_fr'], $sujet['titre_ar']);
    $vecteurs[$sujet['code']] = aslemaVecteurs($sujet['exemples']);
}
unset($sujet);

$db->beginTransaction();
$champs = ['code', 'module', 'donnees', 'parametre', 'page', 'titre_fr', 'titre_ar', 'contenu_fr', 'contenu_ar'];
$ajout = $db->prepare('INSERT INTO chatbot_connaissance (' . implode(',', $champs) . ') VALUES (:' . implode(',:', $champs) . ')
    ON DUPLICATE KEY UPDATE ' . implode(',', array_map(fn($c) => "$c=VALUES($c)", $champs)));
$lire = $db->prepare('SELECT id_connaissance FROM chatbot_connaissance WHERE code = ?');
$vider = $db->prepare('DELETE FROM chatbot_exemple WHERE id_connaissance = ?');
$exemple = $db->prepare('INSERT INTO chatbot_exemple (id_connaissance, phrase, vecteur) VALUES (?, ?, ?)');
$total = 0;
foreach ($sujets as $sujet) {
    $ajout->execute(array_intersect_key($sujet, array_flip($champs)));
    $lire->execute([$sujet['code']]);
    $id = (int) $lire->fetchColumn();
    $vider->execute([$id]);
    foreach ($sujet['exemples'] as $i => $phrase) {
        $exemple->execute([$id, $phrase, json_encode(array_map(fn($x) => round($x, 5), $vecteurs[$sujet['code']][$i]))]);
        $total++;
    }
}
$db->commit();
echo count($sujets), " sujets, $total exemples indexés.\n";
