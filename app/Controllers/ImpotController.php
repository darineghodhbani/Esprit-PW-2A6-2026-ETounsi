<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/ProprieteController.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Impot.php';
// Lien avec le module La Poste : paiement d'un impôt dans un bureau de poste
require_once __DIR__ . '/PaiementPostalController.php';
require_once __DIR__ . '/BureauPostalController.php';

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

    // Utilisée par le module Municipalité : nombre d'impôts non payés d'une propriété.
    public function compterImpotsNonPayesPropriete($idPropriete) {
        $sql = "SELECT COUNT(*) FROM impot WHERE id_propriete = :id_propriete AND statut = 'non_paye'";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id_propriete' => $idPropriete]);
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
        $db = Database::getConnection();
        // transaction : soit toutes les requêtes réussissent, soit aucune
        $db->beginTransaction();
        try {
            // FOR UPDATE : on bloque cet impôt pendant la modification
            $query = $db->prepare('SELECT id FROM impot WHERE id = :id FOR UPDATE');
            $query->execute(['id'=>$id]);
            $query->fetch();
            // si l'impôt a un paiement à la poste, on ne peut pas le modifier ici
            $query = $db->prepare('SELECT id_paiement FROM paiement_postal WHERE id_impot = :id');
            $query->execute(['id'=>$id]);
            if ($query->fetch()) throw new DomainException('Cet impôt est lié à un règlement postal. Utilisez la page Paiements postaux pour sa confirmation.');
            // sinon on modifie l'impôt
            $query = $db->prepare("UPDATE impot SET id_propriete = :id_propriete, annee = :annee, montant = :montant,
                date_limite = :date_limite, statut = :statut WHERE id = :id");
            $query->execute(['id_propriete'=>$impot->getIdPropriete(), 'annee'=>$impot->getAnnee(),
                'montant'=>$impot->getMontant(), 'date_limite'=>$impot->getDateLimite(),
                'statut'=>$impot->getStatut(), 'id'=>$id]);
            // tout est bon : on enregistre
            $db->commit();
        } catch (Throwable $e) {
            // erreur : on annule tout, puis on envoie l'erreur à updateBack()
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public function supprimerImpot($id) {
        $db = Database::getConnection();
        // transaction : soit toutes les requêtes réussissent, soit aucune
        $db->beginTransaction();
        try {
            // FOR UPDATE : on bloque cet impôt pendant la suppression
            $query = $db->prepare('SELECT id FROM impot WHERE id = :id FOR UPDATE');
            $query->execute(['id'=>$id]);
            $query->fetch();
            // si l'impôt a un paiement à la poste, on ne peut pas le supprimer
            $query = $db->prepare('SELECT id_paiement FROM paiement_postal WHERE id_impot = :id');
            $query->execute(['id'=>$id]);
            if ($query->fetch()) throw new DomainException('Cet impôt est lié à un règlement postal. Utilisez la page Paiements postaux pour sa confirmation.');
            // sinon on supprime l'impôt
            $query = $db->prepare('DELETE FROM impot WHERE id = :id');
            $query->execute(['id'=>$id]);
            // tout est bon : on enregistre
            $db->commit();
        } catch (Throwable $e) {
            // erreur : on annule tout, puis on envoie l'erreur à deleteBack()
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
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
        // on change le statut seulement si l'impôt est encore non payé
        // et s'il n'a pas déjà un paiement à la poste
        $sql = "UPDATE impot SET statut = :statut WHERE id = :id AND statut = 'non_paye'
                AND NOT EXISTS (SELECT 1 FROM paiement_postal WHERE id_impot = impot.id)";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['statut' => $statut, 'id' => $id]);
            // rowCount() = nombre de lignes modifiées : 1 veut dire que le statut a changé
            return $query->rowCount() === 1;
        } catch (Exception $e) {
            // on garde l'erreur dans le journal de PHP, puis on la renvoie
            error_log($e->getMessage());
            throw $e;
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
                // mode de paiement choisi : 'poste' ou 'carte'
                $mode = posteText($_POST, 'mode');

                if ($mode === 'poste') {
                    // poste : le citoyen choisit un bureau, le module La Poste enregistre la demande
                    try {
                        $idBureau = posteId($_POST, 'id_bureau');
                        if ($idBureau === null) throw new DomainException('Choisissez un bureau de poste.');
                        (new PaiementPostalController())->demander((int) $impot['id'], $idBureau, $idCitoyen);
                        $_SESSION['flash'] = ['type' => 'success', 'message' =>
                            'Demande enregistrée. Présentez sa référence au bureau choisi pour régler votre impôt.'];
                        header('Location: index.php?page=mes-paiements-postaux', true, 303);
                        exit;
                    } catch (DomainException $e) {
                        // problème (bureau non choisi...) : on affiche le message sous le champ
                        $erreurs['id_bureau'] = $e->getMessage();
                        http_response_code(422);
                    }
                } elseif ($mode !== 'carte') {
                    // ni poste ni carte : mode refusé
                    $erreurs['id_bureau'] = 'Choisissez un mode de règlement disponible.';
                    http_response_code(422);
                }

                if ($mode == 'carte') {
                    // carte : on vérifie le numéro et le code (ils ne sont pas enregistrés)
                    $numero = posteText($_POST, 'numero_carte');
                    $code = posteText($_POST, 'code_carte');

                    if (!preg_match('/^[0-9]{16}$/', $numero)) {
                        $erreurs['numero_carte'] = 'Le numéro de carte doit contenir 16 chiffres.';
                    }
                    if (!preg_match('/^[0-9]{3}$/', $code)) {
                        $erreurs['code_carte'] = 'Le code doit contenir 3 chiffres.';
                    }

                    if (count($erreurs) == 0) {
                        // changerStatut() renvoie true seulement si l'impôt était encore non payé
                        if ($this->changerStatut($impot['id'], 'paye')) {
                            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Simulation de paiement réussie. Aucun débit bancaire n’a été effectué.'];
                            header('Location: index.php?page=payer-impot', true, 303);
                            exit;
                        }
                        // sinon l'impôt a déjà été payé ou envoyé à la poste
                        $erreurs['numero_carte'] = 'Cet impôt a déjà été traité. Rechargez la liste des impôts.';
                        http_response_code(409);
                    }
                }
            }

            $this->renderFront('finances/choixPaiement', [
                'title'       => 'Payer un impôt — E-Tounsi',
                'currentPage' => 'payer-impot',
                'impot'       => $impot,
                // liste des bureaux de poste (module La Poste) pour le choix du citoyen
                'bureaux'     => (new BureauPostalController())->listerBureaux(),
                'bureauChoisi' => posteText($_POST, 'id_bureau'),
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
                try {
                    $this->modifierImpot($impot, $id);
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Impôt modifié avec succès.'];
                    header('Location: index.php?page=admin-impots');
                    exit;
                } catch (DomainException $e) {
                    // impôt lié à un paiement postal : on affiche le message dans le formulaire
                    $erreurs['statut'] = $e->getMessage();
                    http_response_code(409);
                }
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
            try {
                $this->supprimerImpot((int) $_POST['id']);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Impôt supprimé.'];
            } catch (DomainException $e) {
                // impôt lié à un paiement postal : suppression refusée, on affiche le message
                $_SESSION['flash'] = ['type'=>'warning', 'message'=>$e->getMessage()];
            }
        }
        header('Location: index.php?page=admin-impots');
        exit;
    }
}
