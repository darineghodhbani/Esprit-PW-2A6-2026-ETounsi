<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config.php';
try {
    $sql = file_get_contents(__DIR__ . '/../database/municipalite-metiers-avances.sql');
    if ($sql === false) throw new RuntimeException('Migration introuvable.');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    foreach (explode(';', $sql) as $statement) {
        if (trim($statement) !== '') Database::getConnection()->exec($statement);
    }
    echo "Migration des métiers municipaux terminée.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Migration impossible : " . $e->getMessage() . "\n");
    exit(1);
}
