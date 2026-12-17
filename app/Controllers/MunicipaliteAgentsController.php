<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Security/MunicipaliteAuthorization.php';

/** Vérification utilisée uniquement pour router les questions Aslema à l'équipe concernée. */
class MunicipaliteAgentsController extends Controller
{
    public static function hasMunicipalitePermission(int $id, string $permission): bool
    {
        return MunicipaliteAuthorization::agentHasPermission($id, $permission);
    }

    public function agentsMunicipalite(): void
    {
        CitoyenController::requireAdmin();
        header('Location: index.php?page=admin-demandes-municipales', true, 303);
        exit;
    }
}
