<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/Models/MunicipaliteService.php';
try {
    $db = Database::getConnection();
    // Tables temporaires isolées de celles du site.
    $db->exec('CREATE TEMPORARY TABLE municipalite_service (id_service INT PRIMARY KEY,actif TINYINT) ENGINE=InnoDB');
    $db->exec('CREATE TEMPORARY TABLE municipalite_demande (id_service INT) ENGINE=InnoDB');
    $db->exec('INSERT INTO municipalite_service VALUES (1,1),(2,1)');
    $db->exec('INSERT INTO municipalite_demande VALUES (2)');
    foreach ([[1,'archiver','ok'], [1,'activer','ok'], [2,'supprimer','utilise'], [1,'supprimer','ok']] as [$id,$action,$attendu]) {
        if (MunicipaliteService::gerer($db, $id, $action) !== $attendu) throw new RuntimeException('Action incorrecte.');
    }
    if ((int) $db->query('SELECT COUNT(*) FROM municipalite_service')->fetchColumn() !== 1) {
        throw new RuntimeException('Suppression incorrecte.');
    }
    echo "OK : archivage, republication, suppression et protection des demandes.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
