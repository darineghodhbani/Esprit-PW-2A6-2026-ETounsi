<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Propriete.php';

class ProprieteController extends Controller {

    public const TYPES = [
        'maison' => 'Maison', 'appartement' => 'Appartement', 'terrain' => 'Terrain',
        'voiture' => 'Voiture', 'local_commercial' => 'Local commercial',
    ];

    public function listerProprietes($recherche = '', $tri = '') {
        $sql = "SELECT propriete.*, CONCAT(citoyen.prenom, ' ', citoyen.nom) AS proprietaire
                FROM propriete JOIN citoyen ON propriete.id_citoyen = citoyen.id_citoyen";
        $parametres = [];

        // recherche par référence ou adresse
        if ($recherche != '') {
            $sql .= " WHERE propriete.reference LIKE :motif1 OR propriete.adresse LIKE :motif2";
            $parametres['motif1'] = '%' . $recherche . '%';
            $parametres['motif2'] = '%' . $recherche . '%';
        }

        // tri par valeur
        if ($tri == 'valeur_asc') {
            $sql .= " ORDER BY propriete.valeur ASC";
        } elseif ($tri == 'valeur_desc') {
            $sql .= " ORDER BY propriete.valeur DESC";
        } else {
            $sql .= " ORDER BY propriete.id ASC";
        }
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute($parametres);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function listerProprietesCitoyen($idCitoyen) {
        $sql = "SELECT * FROM propriete WHERE id_citoyen = :id_citoyen ORDER BY id ASC";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id_citoyen' => $idCitoyen]);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function recupererPropriete($id) {
        $sql = "SELECT * FROM propriete WHERE id = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function recupererProprieteCitoyen($id, $idCitoyen) {
        $sql = "SELECT * FROM propriete WHERE id = :id AND id_citoyen = :id_citoyen";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id, 'id_citoyen' => $idCitoyen]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function compterImpotsPropriete($id) {
        $sql = "SELECT COUNT(*) FROM impot WHERE id_propriete = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function statistiquesProprietes() {
        $sql = "SELECT COUNT(*) AS nb, SUM(valeur) AS valeur_totale, COUNT(DISTINCT id_citoyen) AS nb_proprietaires
                FROM propriete";
        $db = Database::getConnection();
        try {
            return $db->query($sql)->fetch();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function listerCitoyens() {
        $sql = "SELECT id_citoyen, nom, prenom FROM citoyen WHERE role = 'citoyen' ORDER BY nom ASC";
        $db = Database::getConnection();
        try {
            return $db->query($sql)->fetchAll();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function ajouterPropriete(Propriete $propriete) {
        $sql = "INSERT INTO propriete (id_citoyen, type, reference, adresse, valeur)
                VALUES (:id_citoyen, :type, :reference, :adresse, :valeur)";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id_citoyen' => $propriete->getIdCitoyen(),
                'type' => $propriete->getType(),
                'reference' => $propriete->getReference(),
                'adresse' => $propriete->getAdresse(),
                'valeur' => $propriete->getValeur()
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function modifierPropriete(Propriete $propriete, $id) {
        $sql = "UPDATE propriete SET id_citoyen = :id_citoyen, type = :type, reference = :reference,
                adresse = :adresse, valeur = :valeur WHERE id = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id_citoyen' => $propriete->getIdCitoyen(),
                'type' => $propriete->getType(),
                'reference' => $propriete->getReference(),
                'adresse' => $propriete->getAdresse(),
                'valeur' => $propriete->getValeur(),
                'id' => $id
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function supprimerPropriete($id) {
        $sql = "DELETE FROM propriete WHERE id = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public static function clean(array $post): array {
        return [
            'type'      => trim($post['type']),
            'reference' => trim($post['reference']),
            'adresse'   => trim($post['adresse']),
            'valeur'    => trim($post['valeur']),
        ];
    }

    public function verifierPropriete(array $d): array {
        $erreurs = [];

        if ($d['id_citoyen'] <= 0) {
            $erreurs['id_citoyen'] = 'Veuillez choisir un citoyen.';
        }

        if ($d['type'] == '') {
            $erreurs['type'] = 'Veuillez choisir un type.';
        }

        // la référence est un texte (ex : TF-123456), pas un nombre
        if ($d['reference'] == '') {
            $erreurs['reference'] = 'La référence est obligatoire.';
        } elseif (is_numeric($d['reference'])) {
            $erreurs['reference'] = 'La référence doit être un texte (ex : TF-123456).';
        }

        // l'adresse est un texte, pas un nombre
        if ($d['adresse'] == '') {
            $erreurs['adresse'] = "L'adresse est obligatoire.";
        } elseif (is_numeric($d['adresse'])) {
            $erreurs['adresse'] = "L'adresse doit être un texte.";
        }

        // la valeur doit être un nombre plus grand que 0
        if ($d['valeur'] == '') {
            $erreurs['valeur'] = 'La valeur est obligatoire.';
        } elseif (!is_numeric($d['valeur'])) {
            $erreurs['valeur'] = 'La valeur doit être un nombre.';
        } elseif ($d['valeur'] <= 0) {
            $erreurs['valeur'] = 'La valeur doit être plus grande que 0.';
        }

        return $erreurs;
    }

    public function declarer(): void {
        CitoyenController::requireLogin();
        $idCitoyen = (int) $_SESSION['id_citoyen'];

        $erreurs = [];
        $old = ['type' => '', 'reference' => '', 'adresse' => '', 'valeur' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::clean($_POST);
            $old['id_citoyen'] = $idCitoyen;
            $erreurs = $this->verifierPropriete($old);

            if (count($erreurs) == 0) {
                $propriete = new Propriete(null, $idCitoyen, $old['type'], $old['reference'], $old['adresse'], (int) $old['valeur']);
                $this->ajouterPropriete($propriete);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Propriété ajoutée avec succès.'];
                header('Location: index.php?page=declarer-propriete');
                exit;
            }
        }

        $this->renderFront('finances/declarerPropriete', [
            'title'         => 'Déclarer une propriété — E-Tounsi',
            'currentPage'   => 'declarer-propriete',
            'erreurs'       => $erreurs,
            'old'           => $old,
            'mesProprietes' => $this->listerProprietesCitoyen($idCitoyen),
        ]);
    }

    public function modifier(): void {
        CitoyenController::requireLogin();
        $idCitoyen = (int) $_SESSION['id_citoyen'];

        $id = (int) $_GET['id'];
        $erreurs = [];
        $old = $this->recupererProprieteCitoyen($id, $idCitoyen);

        if (!$old) {
            header('Location: index.php?page=declarer-propriete');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::clean($_POST);
            $old['id_citoyen'] = $idCitoyen;
            $erreurs = $this->verifierPropriete($old);

            if (count($erreurs) == 0) {
                $propriete = new Propriete($id, $idCitoyen, $old['type'], $old['reference'], $old['adresse'], (int) $old['valeur']);
                $this->modifierPropriete($propriete, $id);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Propriété modifiée avec succès.'];
                header('Location: index.php?page=declarer-propriete');
                exit;
            }
        }

        $this->renderFront('finances/modifierPropriete', [
            'title'       => 'Modifier une propriété — E-Tounsi',
            'currentPage' => 'declarer-propriete',
            'id'          => $id,
            'erreurs'     => $erreurs,
            'old'         => $old,
        ]);
    }

    public function supprimer(): void {
        CitoyenController::requireLogin();
        $idCitoyen = (int) $_SESSION['id_citoyen'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $propriete = $this->recupererProprieteCitoyen((int) $_POST['id'], $idCitoyen);

            if (!$propriete) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Suppression impossible.'];
            } elseif ($this->compterImpotsPropriete($propriete['id']) > 0) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Impossible de supprimer une propriété qui a des impôts.'];
            } else {
                $this->supprimerPropriete($propriete['id']);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Propriété supprimée.'];
            }
        }
        header('Location: index.php?page=declarer-propriete');
        exit;
    }

    public function listBack(): void {
        CitoyenController::requireAdmin();

        $recherche = '';
        $tri = '';
        if (isset($_GET['q'])) {
            $recherche = trim($_GET['q']);
        }
        if (isset($_GET['tri'])) {
            $tri = $_GET['tri'];
        }

        $this->renderBack('finances/proprietes', [
            'title'       => 'Propriétés — E-Tounsi',
            'currentPage' => 'admin-proprietes',
            'liste'       => $this->listerProprietes($recherche, $tri),
            'stats'       => $this->statistiquesProprietes(),
            'recherche'   => $recherche,
            'tri'         => $tri,
        ]);
    }

    public function addBack(): void {
        CitoyenController::requireAdmin();

        $erreurs = [];
        $old = ['id_citoyen' => 0, 'type' => '', 'reference' => '', 'adresse' => '', 'valeur' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::clean($_POST);
            $old['id_citoyen'] = (int) $_POST['id_citoyen'];
            $erreurs = $this->verifierPropriete($old);

            if (count($erreurs) == 0) {
                $propriete = new Propriete(null, $old['id_citoyen'], $old['type'], $old['reference'], $old['adresse'], (int) $old['valeur']);
                $this->ajouterPropriete($propriete);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Propriété ajoutée avec succès.'];
                header('Location: index.php?page=admin-proprietes');
                exit;
            }
        }

        $this->renderBack('finances/addPropriete', [
            'title'       => 'Ajouter une propriété — E-Tounsi',
            'currentPage' => 'admin-proprietes',
            'erreurs'     => $erreurs,
            'old'         => $old,
            'citoyens'    => $this->listerCitoyens(),
        ]);
    }

    public function updateBack(): void {
        CitoyenController::requireAdmin();

        $id = (int) $_GET['id'];
        $erreurs = [];
        $old = $this->recupererPropriete($id);

        if (!$old) {
            header('Location: index.php?page=admin-proprietes');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::clean($_POST);
            $old['id_citoyen'] = (int) $_POST['id_citoyen'];
            $erreurs = $this->verifierPropriete($old);

            if (count($erreurs) == 0) {
                $propriete = new Propriete($id, $old['id_citoyen'], $old['type'], $old['reference'], $old['adresse'], (int) $old['valeur']);
                $this->modifierPropriete($propriete, $id);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Propriété modifiée avec succès.'];
                header('Location: index.php?page=admin-proprietes');
                exit;
            }
        }

        $this->renderBack('finances/updatePropriete', [
            'title'       => 'Modifier une propriété — E-Tounsi',
            'currentPage' => 'admin-proprietes',
            'id'          => $id,
            'erreurs'     => $erreurs,
            'old'         => $old,
            'citoyens'    => $this->listerCitoyens(),
        ]);
    }

    public function deleteBack(): void {
        CitoyenController::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->supprimerPropriete((int) $_POST['id']);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Propriété supprimée.'];
        }
        header('Location: index.php?page=admin-proprietes');
        exit;
    }
}
