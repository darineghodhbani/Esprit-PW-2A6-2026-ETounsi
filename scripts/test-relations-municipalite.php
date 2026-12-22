<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/Models/RelationMunicipaliteCNAM.php';
require_once __DIR__ . '/../app/Models/RelationMunicipaliteFinances.php';
try {
    $db = Database::getConnection();
    foreach ([RelationMunicipaliteCNAM::lister($db), RelationMunicipaliteFinances::lister($db)] as $lignes) {
        foreach ($lignes as $ligne) {
            foreach (['id_demande', 'citoyen_nom', 'citoyen_prenom', 'service', 'cree_le'] as $cle) {
                if (!array_key_exists($cle, $ligne)) throw new RuntimeException('Champ manquant : ' . $cle);
            }
        }
    }
    echo "OK : relations CNAM et Finances consultables.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
