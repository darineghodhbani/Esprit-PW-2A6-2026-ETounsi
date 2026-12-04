<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/ProprieteController.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Impot.php';

class ImpotController extends Controller {

    public const STATUTS = ['non_paye' => 'Non payé', 'en_attente' => 'En attente de validation', 'paye' => 'Payé'];

    // Taux de l'impôt en % de la valeur de la propriété, selon son type.
    public const TAUX = [
        'maison' => 0.1, 'appartement' => 0.1, 'terrain' => 0.05,
        'local_commercial' => 0.2, 'voiture' => 0.3,
    ];

    public function calculerMontant($idPropriete) {
        $proprieteController = new ProprieteController();
        $propriete = $proprieteController->recupererPropriete($idPropriete);
        if (!$propriete) {
            return 0;
        }
        return (int) round($propriete['valeur'] * self::TAUX[$propriete['type']] / 100);
    }

    public function listerImpots($statut = '', $tri = '') {
        $sql = "SELECT impot.*, propriete.reference FROM impot
                JOIN propriete ON impot.id_propriete = propriete.id";
        $parametres = [];

        // filtre par statut
        if ($statut != '') {
            $sql .= " WHERE impot.statut = :statut";
            $parametres['statut'] = $statut;
        }

        // tri par montant
        if ($tri == 'montant_asc') {
            $sql .= " ORDER BY impot.montant ASC";
        } elseif ($tri == 'montant_desc') {
            $sql .= " ORDER BY impot.montant DESC";
        } else {
            $sql .= " ORDER BY impot.id ASC";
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

    public function listerImpotsCitoyen($idCitoyen, $statut = '') {
        $sql = "SELECT impot.*, propriete.reference FROM impot
                JOIN propriete ON impot.id_propriete = propriete.id
                WHERE propriete.id_citoyen = :id_citoyen";
        $parametres = ['id_citoyen' => $idCitoyen];
        if ($statut != '') {
            $sql .= " AND impot.statut = :statut";
            $parametres['statut'] = $statut;
        }
        $sql .= " ORDER BY impot.id ASC";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute($parametres);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function listerImpotsPayes($idCitoyen) {
        $sql = "SELECT impot.*, propriete.reference, propriete.adresse FROM impot
                JOIN propriete ON impot.id_propriete = propriete.id
                WHERE propriete.id_citoyen = :id_citoyen AND impot.statut = 'paye'
                ORDER BY impot.id ASC";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id_citoyen' => $idCitoyen]);
            return $query->fetchAll();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function recupererImpot($id) {
        $sql = "SELECT * FROM impot WHERE id = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function statistiquesParType() {
        $sql = "SELECT propriete.type, COUNT(impot.id) AS nb, SUM(impot.montant) AS total
                FROM impot JOIN propriete ON impot.id_propriete = propriete.id
                GROUP BY propriete.type
                ORDER BY total DESC";
        $db = Database::getConnection();
        try {
            return $db->query($sql)->fetchAll();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function compterImpots($statut) {
        $sql = "SELECT COUNT(*) FROM impot WHERE statut = :statut";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['statut' => $statut]);
            return $query->fetchColumn();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function ajouterImpot(Impot $impot) {
        $sql = "INSERT INTO impot (id_propriete, annee, montant, date_limite, statut)
                VALUES (:id_propriete, :annee, :montant, :date_limite, :statut)";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id_propriete' => $impot->getIdPropriete(),
                'annee' => $impot->getAnnee(),
                'montant' => $impot->getMontant(),
                'date_limite' => $impot->getDateLimite(),
                'statut' => $impot->getStatut()
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function modifierImpot(Impot $impot, $id) {
        $sql = "UPDATE impot SET id_propriete = :id_propriete, annee = :annee, montant = :montant,
                date_limite = :date_limite, statut = :statut WHERE id = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id_propriete' => $impot->getIdPropriete(),
                'annee' => $impot->getAnnee(),
                'montant' => $impot->getMontant(),
                'date_limite' => $impot->getDateLimite(),
                'statut' => $impot->getStatut(),
                'id' => $id
            ]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function supprimerImpot($id) {
        $sql = "DELETE FROM impot WHERE id = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function recupererImpotCitoyen($id, $idCitoyen) {
        $sql = "SELECT impot.*, propriete.reference FROM impot
                JOIN propriete ON impot.id_propriete = propriete.id
                WHERE impot.id = :id AND propriete.id_citoyen = :id_citoyen";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id, 'id_citoyen' => $idCitoyen]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function recupererRecu($id, $idCitoyen) {
        $sql = "SELECT impot.*, propriete.reference, propriete.type, propriete.adresse,
                       citoyen.nom, citoyen.prenom
                FROM impot
                JOIN propriete ON impot.id_propriete = propriete.id
                JOIN citoyen ON propriete.id_citoyen = citoyen.id_citoyen
                WHERE impot.id = :id AND propriete.id_citoyen = :id_citoyen AND impot.statut = 'paye'";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id, 'id_citoyen' => $idCitoyen]);
            return $query->fetch();
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public function changerStatut($id, $statut) {
        $sql = "UPDATE impot SET statut = :statut WHERE id = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['statut' => $statut, 'id' => $id]);
        } catch (Exception $e) {
            echo 'Error: ' . $e->getMessage();
        }
    }

    public static function clean(array $post): array {
        return [
            'id_propriete' => (int) $post['id_propriete'],
            'annee'        => trim($post['annee']),
            'date_limite'  => trim($post['date_limite']),
            'statut'       => trim($post['statut']),
        ];
    }

    public function verifierImpot(array $d): array {
        $erreurs = [];

        if ($d['id_propriete'] <= 0) {
            $erreurs['id_propriete'] = 'Veuillez choisir une propriété.';
        }

        // l'année doit être un nombre entre 2000 et 2100
        if ($d['annee'] == '') {
            $erreurs['annee'] = "L'année est obligatoire.";
        } elseif (!is_numeric($d['annee'])) {
            $erreurs['annee'] = "L'année doit être un nombre.";
        } elseif ($d['annee'] < 2000 || $d['annee'] > 2100) {
            $erreurs['annee'] = "L'année doit être entre 2000 et 2100.";
        }

        if ($d['id_propriete'] > 0 && $d['montant'] <= 0) {
            $erreurs['montant'] = 'Le montant calculé est 0 : la valeur de la propriété est trop petite.';
        }

        if ($d['date_limite'] == '') {
            $erreurs['date_limite'] = 'La date limite est obligatoire.';
        }

        if ($d['statut'] == '') {
            $erreurs['statut'] = 'Veuillez choisir un statut.';
        }

        return $erreurs;
    }

    public function payer(): void {
        CitoyenController::requireLogin();
        $idCitoyen = (int) $_SESSION['id_citoyen'];

        // un impôt est choisi : on affiche la page du choix (poste ou carte)
        if (isset($_GET['id'])) {
            $impot = $this->recupererImpotCitoyen((int) $_GET['id'], $idCitoyen);

            // l'impôt doit appartenir au citoyen et être non payé
            if (!$impot || $impot['statut'] != 'non_paye') {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Paiement impossible.'];
                header('Location: index.php?page=payer-impot');
                exit;
            }

            $erreurs = [];

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $mode = $_POST['mode'];

                if ($mode == 'poste') {
                    // espèces : l'admin validera après le paiement à la poste
                    $this->changerStatut($impot['id'], 'en_attente');
                    $_SESSION['flash'] = ['type' => 'success', 'message' =>
                        "Demande enregistrée. Rendez-vous au bureau de poste pour régler le montant. Votre impôt sera marqué « Payé » après validation par l'administration."];
                    header('Location: index.php?page=payer-impot');
                    exit;
                }

                if ($mode == 'carte') {
                    // carte : on vérifie le numéro et le code (ils ne sont pas enregistrés)
                    $numero = trim($_POST['numero_carte']);
                    $code = trim($_POST['code_carte']);

                    if (!preg_match('/^[0-9]{16}$/', $numero)) {
                        $erreurs['numero_carte'] = 'Le numéro de carte doit contenir 16 chiffres.';
                    }
                    if (!preg_match('/^[0-9]{3}$/', $code)) {
                        $erreurs['code_carte'] = 'Le code doit contenir 3 chiffres.';
                    }

                    if (count($erreurs) == 0) {
                        $this->changerStatut($impot['id'], 'paye');
                        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Paiement par carte réussi. Votre impôt est payé.'];
                        header('Location: index.php?page=payer-impot');
                        exit;
                    }
                }
            }

            $this->renderFront('finances/choixPaiement', [
                'title'       => 'Payer un impôt — E-Tounsi',
                'currentPage' => 'payer-impot',
                'impot'       => $impot,
                'erreurs'     => $erreurs,
            ]);
            return;
        }

        $statut = '';
        if (isset($_GET['statut'])) {
            $statut = $_GET['statut'];
        }

        $this->renderFront('finances/payerImpot', [
            'title'       => 'Payer mes impôts — E-Tounsi',
            'currentPage' => 'payer-impot',
            'mesImpots'   => $this->listerImpotsCitoyen($idCitoyen, $statut),
            'statut'      => $statut,
        ]);
    }

    public function recus(): void {
        CitoyenController::requireLogin();

        $this->renderFront('finances/mesRecus', [
            'title'       => 'Mes reçus — E-Tounsi',
            'currentPage' => 'mes-recus',
            'recus'       => $this->listerImpotsPayes((int) $_SESSION['id_citoyen']),
        ]);
    }

    public function recu(): void {
        CitoyenController::requireLogin();

        $recu = $this->recupererRecu((int) $_GET['id'], (int) $_SESSION['id_citoyen']);

        if (!$recu) {
            header('Location: index.php?page=mes-recus');
            exit;
        }

        $this->renderFront('finances/recu', [
            'title'       => 'Reçu REC-' . $recu['id'] . ' — E-Tounsi',
            'currentPage' => 'mes-recus',
            'recu'        => $recu,
        ]);
    }

    public function listBack(): void {
        CitoyenController::requireAdmin();

        $statut = '';
        $tri = '';
        if (isset($_GET['statut'])) {
            $statut = $_GET['statut'];
        }
        if (isset($_GET['tri'])) {
            $tri = $_GET['tri'];
        }

        $this->renderBack('finances/impots', [
            'title'       => 'Impôts — E-Tounsi',
            'currentPage' => 'admin-impots',
            'liste'       => $this->listerImpots($statut, $tri),
            'statut'      => $statut,
            'tri'         => $tri,
            'stats'       => $this->statistiquesParType(),
            'nbNonPayes'  => $this->compterImpots('non_paye'),
            'nbEnAttente' => $this->compterImpots('en_attente'),
            'nbPayes'     => $this->compterImpots('paye'),
        ]);
    }

    public function addBack(): void {
        CitoyenController::requireAdmin();

        $erreurs = [];
        $old = ['id_propriete' => 0, 'annee' => '', 'montant' => '', 'date_limite' => '', 'statut' => 'non_paye'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::clean($_POST);
            $old['montant'] = $this->calculerMontant($old['id_propriete']);
            $erreurs = $this->verifierImpot($old);

            if (count($erreurs) == 0) {
                $impot = new Impot(null, $old['id_propriete'], (int) $old['annee'], (int) $old['montant'], $old['date_limite'], $old['statut']);
                $this->ajouterImpot($impot);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Impôt ajouté avec succès.'];
                header('Location: index.php?page=admin-impots');
                exit;
            }
        }

        $proprieteController = new ProprieteController();
        $this->renderBack('finances/addImpot', [
            'title'       => 'Ajouter un impôt — E-Tounsi',
            'currentPage' => 'admin-impots',
            'erreurs'     => $erreurs,
            'old'         => $old,
            'proprietes'  => $proprieteController->listerProprietes(),
        ]);
    }

    public function updateBack(): void {
        CitoyenController::requireAdmin();

        $id = (int) $_GET['id'];
        $erreurs = [];
        $old = $this->recupererImpot($id);

        if (!$old) {
            header('Location: index.php?page=admin-impots');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::clean($_POST);
            $old['montant'] = $this->calculerMontant($old['id_propriete']);
            $erreurs = $this->verifierImpot($old);

            if (count($erreurs) == 0) {
                $impot = new Impot($id, $old['id_propriete'], (int) $old['annee'], (int) $old['montant'], $old['date_limite'], $old['statut']);
                $this->modifierImpot($impot, $id);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Impôt modifié avec succès.'];
                header('Location: index.php?page=admin-impots');
                exit;
            }
        }

        $proprieteController = new ProprieteController();
        $this->renderBack('finances/updateImpot', [
            'title'       => 'Modifier un impôt — E-Tounsi',
            'currentPage' => 'admin-impots',
            'id'          => $id,
            'erreurs'     => $erreurs,
            'old'         => $old,
            'proprietes'  => $proprieteController->listerProprietes(),
        ]);
    }

    public function deleteBack(): void {
        CitoyenController::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->supprimerImpot((int) $_POST['id']);
            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Impôt supprimé.'];
        }
        header('Location: index.php?page=admin-impots');
        exit;
    }
}
