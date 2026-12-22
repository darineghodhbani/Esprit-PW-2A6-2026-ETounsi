<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../app/Models/MetiersMunicipalite.php';
require_once __DIR__ . '/../app/Models/RecuMunicipalPdf.php';
try {
    $db = Database::getConnection();
    $stats = MetiersMunicipalite::statistiques($db);
    MetiersMunicipalite::rechercher($db, ['q' => '', 'statut' => '', 'du' => '', 'au' => '']);
    MetiersMunicipalite::rechercher($db, ['q' => 'naissance', 'statut' => 'en_attente', 'du' => '2020-01-01', 'au' => '2030-12-31']);
    MetiersMunicipalite::listeHistorique($db);
    $pdf = RecuMunicipalPdf::generer([
        'id_demande' => 1, 'libelle' => 'Extrait de naissance', 'date_depot' => '2026-01-01',
        'statut' => 'en_attente', 'frais' => 0.5,
    ], ['nom' => 'Exemple', 'prenom' => 'Élodie']);
    if (!str_starts_with($pdf, '%PDF-1.4') || !str_ends_with($pdf, "%%EOF\n")) {
        throw new RuntimeException('PDF invalide.');
    }
    // Tables temporaires propres à cette connexion, sans modifier les données du site.
    $db->exec('CREATE TEMPORARY TABLE municipalite_demande (id_demande INT PRIMARY KEY,id_citoyen INT,statut VARCHAR(30))');
    $db->exec('CREATE TEMPORARY TABLE municipalite_rendez_vous (id_rendez_vous INT PRIMARY KEY,id_demande INT,date_rendez_vous DATETIME,statut VARCHAR(30))');
    $db->exec('CREATE TEMPORARY TABLE municipalite_rappel (id_rendez_vous INT PRIMARY KEY)');
    $db->exec('CREATE TEMPORARY TABLE municipalite_notification (id_citoyen INT,id_demande INT,titre VARCHAR(150),message TEXT)');
    $db->exec("INSERT INTO municipalite_demande VALUES (1,42,'approuvee')");
    $db->exec("INSERT INTO municipalite_rendez_vous VALUES (1,1,DATE_ADD(NOW(),INTERVAL 2 HOUR),'confirme')");
    $first = MetiersMunicipalite::envoyerRappels($db, 42);
    $second = MetiersMunicipalite::envoyerRappels($db, 42);
    if ($first !== 1 || $second !== 0 || (int) $db->query('SELECT COUNT(*) FROM municipalite_notification')->fetchColumn() !== 1) {
        throw new RuntimeException('Rappel non dédupliqué.');
    }
    echo "OK : statistiques, recherche, historique, PDF et rappel unique.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Échec du test : " . $e->getMessage() . "\n");
    exit(1);
}
