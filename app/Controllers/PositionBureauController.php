<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Station.php';
require_once __DIR__ . '/../Models/PositionBureau.php';
require_once __DIR__ . '/StationController.php';

class PositionBureauController extends Controller {

    public function listerBureauxCarte() {
        $sql = "SELECT b.id_bureau, b.nom, b.adresse, b.ville, p.latitude, p.longitude
                FROM bureau_postal b
                LEFT JOIN position_bureau p ON p.id_bureau = b.id_bureau
                ORDER BY b.ville, b.nom";
        $db = Database::getConnection();
        try {
            return $db->query($sql)->fetchAll();
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function bureauxPlaces() {
        $sql = "SELECT b.id_bureau, b.nom, b.adresse, b.ville, p.latitude, p.longitude
                FROM position_bureau p
                INNER JOIN bureau_postal b ON b.id_bureau = p.id_bureau
                ORDER BY b.ville, b.nom";
        $db = Database::getConnection();
        try {
            return $db->query($sql)->fetchAll();
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function recupererBureauCarte($idBureau) {
        $sql = "SELECT b.id_bureau, b.nom, b.adresse, b.ville, p.latitude, p.longitude
                FROM bureau_postal b
                LEFT JOIN position_bureau p ON p.id_bureau = b.id_bureau
                WHERE b.id_bureau = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $idBureau]);
            $bureau = $query->fetch();
            return $bureau === false ? null : $bureau;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function enregistrerPosition(PositionBureau $position) {
        $db = Database::getConnection();
        try {
            $existe = $db->prepare("SELECT COUNT(*) FROM position_bureau WHERE id_bureau = :id");
            $existe->execute(['id' => $position->getIdBureau()]);
            $sql = (int) $existe->fetchColumn() > 0
                ? "UPDATE position_bureau SET latitude = :latitude, longitude = :longitude WHERE id_bureau = :id"
                : "INSERT INTO position_bureau (id_bureau, latitude, longitude) VALUES (:id, :latitude, :longitude)";
            $query = $db->prepare($sql);
            $query->execute([
                'id' => $position->getIdBureau(),
                'latitude' => $position->getLatitude(),
                'longitude' => $position->getLongitude(),
            ]);
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function supprimerPosition($idBureau) {
        $sql = "DELETE FROM position_bureau WHERE id_bureau = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $idBureau]);
            return $query->rowCount() === 1;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public static function bureauLePlusProche(float $lat, float $lng, array $bureaux): ?array {
        $meilleur = null;
        foreach ($bureaux as $bureau) {
            $distance = StationController::distanceKm($lat, $lng, (float) $bureau['latitude'], (float) $bureau['longitude']);
            if ($meilleur === null || $distance < $meilleur['distance']) {
                $meilleur = $bureau;
                $meilleur['distance'] = $distance;
            }
        }
        return $meilleur;
    }


    public static function bureauLePlusProcheDeLigne(array $stations, array $bureaux): ?array {
        $meilleur = null;
        foreach ($stations as $station) {
            $bureau = self::bureauLePlusProche((float) $station['lat'], (float) $station['lng'], $bureaux);
            if ($bureau !== null && ($meilleur === null || $bureau['distance'] < $meilleur['distance'])) {
                $meilleur = $bureau;
                $meilleur['station'] = $station['nom'];
            }
        }
        return $meilleur;
    }

    public static function pointsCarte(array $bureaux): array {
        $points = [];
        foreach ($bureaux as $b) {
            $points[] = ['id' => (int) $b['id_bureau'], 'nom' => $b['nom'], 'adresse' => $b['adresse'], 'ville' => $b['ville'],
                'lat' => (float) $b['latitude'], 'lng' => (float) $b['longitude']];
        }
        return $points;
    }

    public function listBack(): void {
        CitoyenController::requireAdmin();

        $bureaux = $this->listerBureauxCarte();
        $places = array_values(array_filter($bureaux, fn($b) => $b['latitude'] !== null));
        $this->renderBack('transport/bureauCarte', [
            'title' => 'E-Tounsi Admin - Bureaux sur la carte',
            'currentPage' => 'admin-bureaux-carte',
            'section' => 'admin-bureaux-carte',
            'csrfToken' => csrfToken(),
            'bureaux' => $bureaux,
            'nbPlaces' => count($places),
            'pointsCarte' => self::pointsCarte($places),
        ]);
    }

    public function positionBack(): void {
        CitoyenController::requireAdmin();

        $id = posteId($_GET) ?? posteId($_POST);
        $bureau = $id === null ? null : $this->recupererBureauCarte($id);
        if (!$bureau) {
            http_response_code(404);
            $this->renderBack('commun/problem', ['title' => 'Bureau introuvable', 'currentPage' => 'admin-bureaux-carte',
                'section' => 'admin-bureaux-carte', 'message' => 'Ce bureau de poste n’existe plus ou le lien est incorrect.']);
            return;
        }

        $erreurs = [];
        $old = ['latitude' => (string) ($bureau['latitude'] ?? ''), 'longitude' => (string) ($bureau['longitude'] ?? '')];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = [
                'latitude' => str_replace(',', '.', posteText($_POST, 'latitude')),
                'longitude' => str_replace(',', '.', posteText($_POST, 'longitude')),
            ];
            if (!csrfValide($_POST['csrf'] ?? '')) {
                $erreurs['global'] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                if (!StationController::coordonneeValide($old['latitude'], 'latitude')) {
                    $erreurs['latitude'] = 'La latitude doit être un nombre entre 30 et 38 (Tunisie). Cliquez sur la carte pour la remplir.';
                }
                if (!StationController::coordonneeValide($old['longitude'], 'longitude')) {
                    $erreurs['longitude'] = 'La longitude doit être un nombre entre 7 et 12 (Tunisie). Cliquez sur la carte pour la remplir.';
                }
            }
            if (count($erreurs) == 0) {
                $this->enregistrerPosition(new PositionBureau($id, round((float) $old['latitude'], 6), round((float) $old['longitude'], 6)));
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'La position du bureau « ' . $bureau['nom'] . ' » a été enregistrée.'];
                header('Location: index.php?page=admin-bureaux-carte', true, 303);
                exit;
            }
            http_response_code(isset($erreurs['global']) ? 403 : 422);
        }

        $autres = array_values(array_filter($this->bureauxPlaces(), fn($b) => (int) $b['id_bureau'] !== $id));
        $this->renderBack('transport/bureauPosition', [
            'title' => 'Position d’un bureau de poste',
            'currentPage' => 'admin-bureaux-carte',
            'section' => 'admin-bureaux-carte',
            'csrfToken' => csrfToken(),
            'id' => $id,
            'bureau' => $bureau,
            'old' => $old,
            'erreurs' => $erreurs,
            'autresBureaux' => array_map(fn($b) => ['nom' => $b['nom'], 'ordre' => 0, 'ligne' => 0, 'lat' => (float) $b['latitude'], 'lng' => (float) $b['longitude']], $autres),
        ]);
    }

    public function deleteBack(): void {
        CitoyenController::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValide($_POST['csrf'] ?? '')) {
            $id = posteId($_POST);
            $supprime = $id !== null && $this->supprimerPosition($id);
            $_SESSION['flash'] = [
                'type' => $supprime ? 'success' : 'warning',
                'message' => $supprime ? 'Le bureau a été retiré de la carte. Le bureau lui-même n’est pas supprimé.' : 'Ce bureau n’était pas placé sur la carte.',
            ];
        } else {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') auditEvenement('ACCESS_DENIED', 'Jeton CSRF invalide pour la page ' . pageAudit() . '.');
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Action refusée (jeton de sécurité invalide).'];
        }

        header('Location: index.php?page=admin-bureaux-carte', true, 303);
        exit;
    }
}
