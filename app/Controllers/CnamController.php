<?php
declare(strict_types=1);

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/CnamValidation.php';
require_once __DIR__ . '/../cnam_ui.php';

abstract class CnamController extends Controller {
    protected PDO $db;
    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getConnection();
        // Table de l'historique, créée au besoin avant toute transaction.
        CnamHistoriqueController::preparerSchema($this->db);
    }
    protected function one(string $sql, array $args = []): ?array {
        $q = $this->db->prepare($sql); $q->execute($args);
        return $q->fetch() ?: null;
    }
    protected function all(string $sql, array $args = []): array {
        $q = $this->db->prepare($sql); $q->execute($args); return $q->fetchAll();
    }
    protected function execute(string $sql, array $args = []): void {
        $q = $this->db->prepare($sql); $q->execute($args);
    }
    protected function transaction(callable $action): mixed {
        $this->db->beginTransaction();
        try { $result = $action(); $this->db->commit(); return $result; }
        catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    protected function idQuery(): ?int {
        if (!isset($_GET['id']) || $_GET['id']==='') return null;
        try { return CnamValidation::id($_GET['id']); }
        catch (DomainException $e) { http_response_code(400); exit('Identifiant invalide.'); }
    }
    protected function utilisateurCNAM(): array {
        return exigerRole(['admin']);
    }
}

// Chargé après CnamController, dont il hérite.
require_once __DIR__ . '/CnamHistoriqueController.php';
