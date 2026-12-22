<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../app/Controllers/AuditController.php';
$db = Database::getConnection();
try {
    $db->beginTransaction();
    $audit = new AuditController($db);
    foreach (['MUNICIPALITE_SERVICE_SAVED', 'MUNICIPALITE_SERVICE_ACTION'] as $action) {
        $audit->log(null, $action, 'Test temporaire municipalité');
        $id = (int) $db->lastInsertId();
        $query = $db->prepare('SELECT action FROM audit_logs WHERE id=?');
        $query->execute([$id]);
        if ($query->fetchColumn() !== $action) throw new RuntimeException('Action non enregistrée.');
    }
    $db->rollBack();
    echo "OK : les deux actions municipales sont acceptées par le journal.\n";
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
