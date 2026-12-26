<?php
declare(strict_types=1);

// Mise à jour de la base pour le contrôle des dossiers CNAM :
// situation professionnelle, statut du dossier, motif et dates de dépôt et de décision.
// Sans effet si la base est déjà à jour. Usage : php scripts/cnam-dossier-assure.php

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/Controllers/AssureSocialController.php';

$db = Database::getConnection();
$avant = (bool) $db->query("SHOW COLUMNS FROM assure_social LIKE 'statut_dossier'")->fetch();
AssureSocialController::preparerSchema($db);
echo $avant ? "La table assure_social est déjà à jour.\n" : "Colonnes du contrôle des dossiers ajoutées ; les dossiers existants restent validés.\n";
