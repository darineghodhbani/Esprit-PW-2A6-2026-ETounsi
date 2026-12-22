<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/Models/MetiersMunicipalite.php';
try {
    $nombre = MetiersMunicipalite::envoyerRappels(Database::getConnection());
    echo $nombre . " rappel(s) créé(s).\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Échec des rappels municipaux : " . $e->getMessage() . "\n");
    exit(1);
}
