<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Security/MunicipaliteAuthorization.php';

/**
 * Accès des agents municipaux (lecture / traitement).
 * Repris de l'ancienne version de MunicipaliteModuleController quand l'équipe a ouvert les demandes
 * municipales à tous les admins : la page reste disponible, et ces droits servent aux agents qui répondent
 * aux questions transmises par Aslema (Back Office « Questions Aslema »).
 */
class MunicipaliteAgentsController extends Controller
{
    public static function hasMunicipalitePermission(int $id, string $permission): bool
    {
        return MunicipaliteAuthorization::agentHasPermission($id, $permission);
    }

    private function db(): PDO
    {
        return Database::getConnection();
    }

    private function redirect(string $page): never
    {
        header('Location: index.php?' . http_build_query(['page' => $page]));
        exit;
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    public function agentsMunicipalite(): void
    {
        CitoyenController::requireAdmin();
        $sql = 'SELECT c.id_citoyen, c.nom, c.prenom, c.email, c.actif, a.consulter_demandes, a.traiter_demandes
                FROM citoyen c
                LEFT JOIN municipalite_agent_access a ON a.id_citoyen = c.id_citoyen
                WHERE c.role = "agent"
                ORDER BY c.nom, c.prenom, c.id_citoyen';
        $agents = $this->db()->query($sql)->fetchAll();
        $currentPage = 'admin-municipalite-agents';
        $title = 'Autorisations des agents municipaux · E-Tounsi';

        $this->renderBack('municipalite/agents', compact('agents', 'currentPage', 'title'));
    }

    public function affecterAgentMunicipalite(): void
    {
        CitoyenController::requireAdmin();
        $id = (int) ($_POST['id_citoyen'] ?? 0);
        $canView = isset($_POST['consulter_demandes']) && $_POST['consulter_demandes'] === '1';
        $canTreat = isset($_POST['traiter_demandes']) && $_POST['traiter_demandes'] === '1';

        $agentQuery = $this->db()->prepare('SELECT id_citoyen FROM citoyen WHERE id_citoyen = ? AND role = "agent"');
        $agentQuery->execute([$id]);
        if (!$agentQuery->fetchColumn()) {
            $this->flash('danger', 'Seul un compte ayant le rôle Agent peut recevoir ces autorisations.');
            $this->redirect('admin-municipalite-agents');
        }

        if ($canTreat) {
            $canView = true;
        }

        if (!$canView && !$canTreat) {
            $this->db()->prepare('DELETE FROM municipalite_agent_access WHERE id_citoyen = ?')->execute([$id]);
        } else {
            $sql = 'INSERT INTO municipalite_agent_access (id_citoyen, consulter_demandes, traiter_demandes, modifie_par)
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE consulter_demandes = VALUES(consulter_demandes),
                        traiter_demandes = VALUES(traiter_demandes), modifie_par = VALUES(modifie_par),
                        modifie_le = CURRENT_TIMESTAMP';
            $this->db()->prepare($sql)->execute([$id, (int) $canView, (int) $canTreat, (int) ($_SESSION['id_citoyen'] ?? 0)]);
        }

        auditEvenement('MUNICIPALITE_ACCESS_CHANGED', 'Autorisations Municipalité modifiées pour le compte agent #' . $id . '.', $id);
        $this->flash('success', 'Autorisations de l’agent municipal mises à jour.');
        $this->redirect('admin-municipalite-agents');
    }
}
