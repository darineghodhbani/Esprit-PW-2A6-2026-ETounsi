<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/BureauPostalController.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/Colis.php';
require_once __DIR__ . '/../Models/HistoriqueColis.php';

class ColisController extends Controller {
    public const STATUTS = ['En attente', 'Accepté', 'En transit', 'Livré', 'Annulé'];

    public function listerColis() {
        try {
            $sql = "SELECT c.*, b.nom AS bureau, b.ville FROM colis c
                    JOIN bureau_postal b ON c.id_bureau_depart = b.id_bureau
                    ORDER BY c.created_at DESC, c.id_colis DESC";
            $db = Database::getConnection();
            return $db->query($sql)->fetchAll();
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function compterColis($statut = null) {
        $db = Database::getConnection();
        try {
            if ($statut === null) {
                $sql = "SELECT COUNT(*) FROM colis";
                return (int) $db->query($sql)->fetchColumn();
            }
            $sql = "SELECT COUNT(*) FROM colis WHERE statut = :statut";
            $query = $db->prepare($sql);
            $query->execute(['statut' => $statut]);
            return (int) $query->fetchColumn();
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function listerColisCitoyen($idCitoyen) {
        try {
            $sql = "SELECT c.*, b.nom AS bureau, b.ville FROM colis c
                    JOIN bureau_postal b ON c.id_bureau_depart = b.id_bureau
                    WHERE c.id_citoyen = :id_citoyen ORDER BY c.created_at DESC, c.id_colis DESC";
            $db = Database::getConnection();
            $query = $db->prepare($sql);
            $query->execute(['id_citoyen' => $idCitoyen]);
            return $query->fetchAll();
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function recupererColis($id) {
        try {
            $sql = "SELECT c.*, b.nom AS bureau, b.ville FROM colis c
                    JOIN bureau_postal b ON c.id_bureau_depart = b.id_bureau WHERE c.id_colis = :id";
            $db = Database::getConnection();
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            $colis = $query->fetch();
            return $colis === false ? null : $colis;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function recupererColisCitoyen($id, $idCitoyen) {
        try {
            $sql = "SELECT c.*, b.nom AS bureau, b.ville FROM colis c
                    JOIN bureau_postal b ON c.id_bureau_depart = b.id_bureau
                    WHERE c.id_colis = :id AND c.id_citoyen = :id_citoyen";
            $db = Database::getConnection();
            $query = $db->prepare($sql);
            $query->execute(['id' => $id, 'id_citoyen' => $idCitoyen]);
            $colis = $query->fetch();
            return $colis === false ? null : $colis;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function chercherColis($numero) {
        try {
            $sql = "SELECT c.*, b.nom AS bureau, b.ville FROM colis c
                    JOIN bureau_postal b ON c.id_bureau_depart = b.id_bureau WHERE c.numero_suivi = :numero";
            $db = Database::getConnection();
            $query = $db->prepare($sql);
            $query->execute(['numero' => strtoupper(trim($numero))]);
            $colis = $query->fetch();
            return $colis === false ? null : $colis;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function listerCitoyens() {
        $sql = "SELECT id_citoyen, nom, prenom FROM citoyen WHERE role = 'citoyen' AND actif = 1 ORDER BY nom";
        $db = Database::getConnection();
        try {
            return $db->query($sql)->fetchAll();
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function ajouterColis(Colis $colis) {
        $sql = "INSERT INTO colis (id_bureau_depart, id_citoyen, numero_suivi, statut, nom_citoyen, date_declaration, poids_grammes, type_envoi, zone_destination, tarif_millimes, delai_prevu_jours)
                VALUES (:id_bureau, :id_citoyen, :numero, :statut, :nom, :date_declaration, :poids, :type, :zone, :tarif, :delai)";
        $db = Database::getConnection();
        if ($colis->getNomCitoyen() === null) {
            $sqlCitoyen = 'SELECT nom, prenom FROM citoyen WHERE id_citoyen = :id';
            $query = $db->prepare($sqlCitoyen);
            $query->execute(['id' => $colis->getIdCitoyen()]);
            $citoyen = $query->fetch();
            $colis->setNomCitoyen(trim(($citoyen['prenom'] ?? '') . ' ' . ($citoyen['nom'] ?? '')));
        }
        if ($colis->getDateDeclaration() === null) $colis->setDateDeclaration($this->dateDuJour());
        $colis->setStatut('En attente');
        $db->beginTransaction();
        try {
            $query = $db->prepare($sql);
            do {
                $colis->setNumeroSuivi('ET' . strtoupper(bin2hex(random_bytes(5))) . 'TN');
                try {
                    $query->execute([
                        'id_bureau' => $colis->getIdBureau(), 'id_citoyen' => $colis->getIdCitoyen(),
                        'numero' => $colis->getNumeroSuivi(), 'statut' => $colis->getStatut(),
                        'nom' => $colis->getNomCitoyen(), 'date_declaration' => $colis->getDateDeclaration(),
                        'poids' => $colis->getPoidsGrammes(), 'type' => $colis->getTypeEnvoi(),
                        'zone' => $colis->getZoneDestination(), 'tarif' => $colis->getTarifMillimes(),
                        'delai' => $colis->getDelaiPrevuJours(),
                    ]);
                    $enregistre = true;
                } catch (PDOException $e) {
                    if (!isset($e->errorInfo[1]) || (int) $e->errorInfo[1] !== 1062) throw $e;
                    $enregistre = false;
                }
            } while (!$enregistre);
            $colis->setId((int) $db->lastInsertId());
            $this->enregistrerHistorique($colis->getId(), null, 'En attente');
            $resultat = $this->recupererColis($colis->getId());
            $db->commit();
            return $resultat;
        } catch (Exception $e) {
            $db->rollBack();
            throw $e;
        }
    }

    public function modifierColis(Colis $colis, $id, $statutActuel) {
        if (!in_array($colis->getStatut(), self::statutsSuivants($statutActuel), true)) return false;
        $db = Database::getConnection();
        $sql = "UPDATE colis SET statut = :statut";
        if ($colis->getStatut() === 'Accepté') $sql .= ", date_acceptation = NOW()";
        if ($colis->getStatut() === 'Livré') $sql .= ", date_livraison = NOW()";
        $sql .= " WHERE id_colis = :id AND statut = :statut_actuel";
        $db->beginTransaction();
        try {
            $query = $db->prepare($sql);
            $query->execute(['statut' => $colis->getStatut(), 'id' => $id, 'statut_actuel' => $statutActuel]);
            if ($query->rowCount() !== 1) { $db->rollBack(); return false; }
            $this->enregistrerHistorique($id, $statutActuel, $colis->getStatut());
            $db->commit();
            return true;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function modifierColisCitoyen(Colis $colis, $id) {
        try {
            $sql = "UPDATE colis SET id_bureau_depart = :id_bureau, nom_citoyen = :nom, date_declaration = :date_declaration,
                    poids_grammes = :poids, type_envoi = :type, zone_destination = :zone, tarif_millimes = :tarif, delai_prevu_jours = :delai
                    WHERE id_colis = :id AND id_citoyen = :id_citoyen AND statut = :statut";
            $db = Database::getConnection();
            $query = $db->prepare($sql);
            $query->execute([
                'id_bureau' => $colis->getIdBureau(), 'nom' => $colis->getNomCitoyen(),
                'date_declaration' => $colis->getDateDeclaration(), 'id' => $id,
                'id_citoyen' => $colis->getIdCitoyen(), 'statut' => 'En attente',
                'poids' => $colis->getPoidsGrammes(), 'type' => $colis->getTypeEnvoi(),
                'zone' => $colis->getZoneDestination(), 'tarif' => $colis->getTarifMillimes(),
                'delai' => $colis->getDelaiPrevuJours(),
            ]);
            return $query->rowCount() === 1;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function supprimerColis($id) {
        $sql = "DELETE FROM colis WHERE id_colis = :id";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->rowCount() === 1;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function supprimerColisCitoyen($id, $idCitoyen) {
        $sql = "DELETE FROM colis WHERE id_colis = :id AND id_citoyen = :id_citoyen AND statut = :statut";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id, 'id_citoyen' => $idCitoyen, 'statut' => 'En attente']);
            return $query->rowCount() === 1;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function annulerColis($id, $idCitoyen) {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $query = $db->prepare("UPDATE colis SET statut = 'Annulé' WHERE id_colis = :id AND id_citoyen = :citoyen AND statut = 'En attente'");
            $query->execute(['id' => $id, 'citoyen' => $idCitoyen]);
            if ($query->rowCount() !== 1) { $db->rollBack(); return false; }
            $this->enregistrerHistorique($id, 'En attente', 'Annulé');
            $db->commit();
            return true;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public static function statutsSuivants($statut) {
        $transitions = [
            'En attente' => ['Accepté', 'Annulé'],
            'Accepté' => ['En transit', 'Annulé'],
            'En transit' => ['Livré'],
        ];
        return $transitions[$statut] ?? [];
    }

    public static function clean(array $post): array {
        return [
            'id_bureau_depart' => posteText($post, 'id_bureau_depart'),
            'id_citoyen' => posteText($post, 'id_citoyen'),
            'nom_citoyen' => posteText($post, 'nom_citoyen'),
            'date_declaration' => posteText($post, 'date_declaration'),
            'poids_grammes' => posteText($post, 'poids_grammes'),
            'type_envoi' => posteText($post, 'type_envoi'),
            'zone_destination' => posteText($post, 'zone_destination'),
        ];
    }

    private function dateDuJour(): string {
        $maintenant = new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis'));
        return $maintenant->format('Y-m-d');
    }

    public function verifierColis(array $d, bool $admin = false): array {
        $erreurs = [];
        $idBureau = posteId($d, 'id_bureau_depart');
        if ($idBureau === null || !(new BureauPostalController())->recupererBureau($idBureau)) {
            $erreurs['id_bureau_depart'] = t('poste.erreur.bureau_depart');
        }
        if ($admin) {
            $idCitoyen = posteId($d, 'id_citoyen');
            if ($idCitoyen === null || !in_array($idCitoyen, array_column($this->listerCitoyens(), 'id_citoyen'), true)) {
                $erreurs['id_citoyen'] = 'Choisissez un compte citoyen disponible.';
            }
        } else {
            if (mb_strlen($d['nom_citoyen']) < 2 || mb_strlen($d['nom_citoyen']) > 200
                || preg_match('/[\x00-\x1F\x7F<>]/u', $d['nom_citoyen'])) {
                $erreurs['nom_citoyen'] = t('poste.erreur.nom_citoyen');
            }
            $dateValide = preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $d['date_declaration'], $parties) === 1
                && (int) $parties[1] >= 1000 && checkdate((int) $parties[2], (int) $parties[3], (int) $parties[1]);
            if (!$dateValide) {
                $erreurs['date_declaration'] = t('poste.erreur.date_declaration');
            } elseif ($d['date_declaration'] < $this->dateDuJour()) {
                $erreurs['date_declaration'] = t('poste.erreur.date_passee');
            }
        }
        $poids = filter_var($d['poids_grammes'] ?? '', FILTER_VALIDATE_INT);
        if ($poids === false || $poids < 1 || $poids > posteBareme()['poids_max']) $erreurs['poids_grammes'] = t('poste.erreur.poids_grammes');
        if (!isset(posteBareme()['types'][$d['type_envoi'] ?? ''])) $erreurs['type_envoi'] = t('poste.erreur.type_envoi');
        if (!isset(posteBareme()['zones'][$d['zone_destination'] ?? ''])) $erreurs['zone_destination'] = t('poste.erreur.zone_destination');
        return $erreurs;
    }

    public function declarer(): void {
        $citoyen = exigerRole(['citoyen']);
        $idCitoyen = (int) $_SESSION['id_citoyen'];
        $erreurs = [];
        $aujourdhui = $this->dateDuJour();
        $old = self::clean([
            'nom_citoyen' => trim(($citoyen['prenom'] ?? '') . ' ' . $citoyen['nom']),
            'date_declaration' => $aujourdhui,
        ]);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::clean($_POST);
            $erreurs = $this->verifierColis($old);
            if (count($erreurs) == 0) {
                $colis = new Colis(null, (int) $old['id_bureau_depart'], $idCitoyen, null, null, $old['nom_citoyen'], $old['date_declaration']);
                $this->appliquerTarif($colis, $old);
                try {
                    $resultat = $this->ajouterColis($colis);
                    $_SESSION['flash'] = ['type' => 'success', 'kind' => 'declared', 'message' => 'Envoi déclaré.', 'number' => $resultat['numero_suivi']];
                    header('Location: ' . frontUrl('mes-colis'), true, 303);
                    exit;
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                    $erreurs['id_bureau_depart'] = t('poste.erreur.bureau_indisponible');
                    http_response_code(409);
                }
            } else {
                http_response_code(422);
            }
        }
        $this->renderFront('poste/declarerEnvoi', [
            'title' => t('poste.declarer_envoi'), 'currentPage' => 'declarer-envoi',
            'old' => $old, 'erreurs' => $erreurs, 'modification' => false,
            'dateMinimum' => $aujourdhui,
            'bureaux' => (new BureauPostalController())->listerBureaux(),
        ]);
    }

    public function mesColis(): void {
        exigerRole(['citoyen']);
        $erreur = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = posteId($_POST, 'id_colis');
            if ($id !== null && $this->annulerColis($id, (int) $_SESSION['id_citoyen'])) {
                $_SESSION['flash'] = ['type' => 'success', 'kind' => 'cancelled', 'message' => 'L’envoi a été annulé.'];
                header('Location: ' . frontUrl('mes-colis'), true, 303);
                exit;
            }
            http_response_code(409);
            $erreur = t('poste.erreur.annulation');
        }
        $this->afficherMesColis($erreur);
    }

    public function modifierFront(): void {
        exigerRole(['citoyen']);
        $idCitoyen = (int) $_SESSION['id_citoyen'];
        $colis = $this->trouverColisCitoyen($idCitoyen);
        if (!$colis) return;
        $id = (int) $colis['id_colis'];
        $old = $colis;
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::clean($_POST);
            $old['id_colis'] = $id;
            $old['numero_suivi'] = $colis['numero_suivi'];
            $erreurs = $this->verifierColis($old);
            if (count($erreurs) == 0) {
                $modifie = (int) $old['id_bureau_depart'] !== (int) $colis['id_bureau_depart']
                    || $old['nom_citoyen'] !== $colis['nom_citoyen'] || $old['date_declaration'] !== $colis['date_declaration']
                    || (int) $old['poids_grammes'] !== (int) $colis['poids_grammes']
                    || $old['type_envoi'] !== $colis['type_envoi'] || $old['zone_destination'] !== $colis['zone_destination'];
                $declaration = new Colis($id, (int) $old['id_bureau_depart'], $idCitoyen, null, null, $old['nom_citoyen'], $old['date_declaration']);
                $this->appliquerTarif($declaration, $old);
                try {
                    if ($modifie && !$this->modifierColisCitoyen($declaration, $id)) {
                        http_response_code(409);
                        $this->afficherMesColis(t('poste.erreur.colis_deja_traite'));
                        return;
                    }
                    $_SESSION['flash'] = ['type' => 'success', 'kind' => 'updated', 'message' => 'Les informations de votre envoi ont été mises à jour.'];
                    header('Location: ' . frontUrl('mes-colis'), true, 303);
                    exit;
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                    http_response_code(409);
                    $erreurs['id_bureau_depart'] = t('poste.erreur.bureau_indisponible');
                }
            } else {
                http_response_code(422);
            }
        }
        $this->renderFront('poste/declarerEnvoi', [
            'title' => t('poste.modifier_mon_envoi'), 'currentPage' => 'mes-colis',
            'old' => $old, 'erreurs' => $erreurs, 'modification' => true,
            'dateMinimum' => $this->dateDuJour(),
            'bureaux' => (new BureauPostalController())->listerBureaux(),
        ]);
    }

    public function supprimerFront(): void {
        exigerRole(['citoyen']);
        $idCitoyen = (int) $_SESSION['id_citoyen'];
        $colis = $this->trouverColisCitoyen($idCitoyen);
        if (!$colis) return;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$this->supprimerColisCitoyen($colis['id_colis'], $idCitoyen)) {
                http_response_code(409);
                $this->afficherMesColis(t('poste.erreur.colis_deja_traite'));
                return;
            }
            $_SESSION['flash'] = ['type' => 'success', 'kind' => 'deleted', 'message' => 'Votre envoi a été supprimé.'];
            header('Location: ' . frontUrl('mes-colis'), true, 303);
            exit;
        }
        $this->afficherMesColis('', $colis);
    }

    public function suivi(): void {
        $rechercheLancee = isset($_GET['numero']);
        $numeroSuivi = strtoupper(posteText($_GET, 'numero'));
        $numeroValide = preg_match('/^ET[0-9A-Z]{6,20}TN$/', $numeroSuivi) === 1;
        $colis = $numeroValide ? $this->chercherColis($numeroSuivi) : null;
        $this->renderFront('poste/suiviColis', [
            'title' => t('poste.suivre_colis'), 'currentPage' => 'suivi-colis',
            'rechercheLancee' => $rechercheLancee, 'numeroSuivi' => $numeroSuivi,
            'numeroValide' => $numeroValide, 'colis' => $colis,
        ]);
    }

    public function listBack(): void {
        CitoyenController::requireAdmin();

        $erreursFiltres = [];
        $filtres = $this->preparerFiltres($_GET, $erreursFiltres);
        $total = $this->compterRecherche($filtres);
        $nombrePages = max(1, (int) ceil($total / 10));
        $pageActuelle = min($filtres['page'], $nombrePages);
        $liste = $this->rechercherColis($filtres, null, 10, ($pageActuelle - 1) * 10);
        $nbEnAttente = $this->compterColis('En attente');

        $title = 'E-Tounsi Admin - Colis';
        $currentPage = 'admin-colis';
        $section = 'colis';
        $csrfToken = csrfToken();

        $this->renderBack('poste/colisList', [
            'title' => $title,
            'currentPage' => $currentPage,
            'section' => $section,
            'csrfToken' => $csrfToken,
            'liste' => $liste,
            'nbEnAttente' => $nbEnAttente,
            'filtres' => $filtres, 'erreursFiltres' => $erreursFiltres,
            'total' => $total, 'nombrePages' => $nombrePages, 'pageActuelle' => $pageActuelle,
            'bureaux' => (new BureauPostalController())->listerBureaux(),
        ]);
    }

    public function addBack(): void {
        CitoyenController::requireAdmin();

        $erreurs = [];
        $old = self::clean([]);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::clean($_POST);
            if (!csrfValide($_POST['csrf'] ?? '')) {
                $erreurs['global'] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $erreurs = $this->verifierColis($old, true);
            }
            if (count($erreurs) == 0) {
                $colis = new Colis(null, (int) $old['id_bureau_depart'], (int) $old['id_citoyen'], null, null, null, null);
                $this->appliquerTarif($colis, $old);
                try {
                    $resultat = $this->ajouterColis($colis);
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le colis ' . $resultat['numero_suivi'] . ' a été enregistré.'];
                    header('Location: index.php?page=admin-colis', true, 303);
                    exit;
                } catch (PDOException $e) {
                    if ($e->getCode() !== '23000') throw $e;
                    $erreurs['id_bureau_depart'] = 'Vérifiez le bureau de départ et le compte citoyen.';
                    http_response_code(409);
                }
            } else {
                http_response_code(isset($erreurs['global']) ? 403 : 422);
            }
        }

        $bureaux = (new BureauPostalController())->listerBureaux();
        $citoyens = $this->listerCitoyens();
        $title = 'Enregistrer un colis';
        $currentPage = 'admin-colis';
        $section = 'colis';
        $csrfToken = csrfToken();

        $this->renderBack('poste/addColis', [
            'title' => $title,
            'currentPage' => $currentPage,
            'section' => $section,
            'csrfToken' => $csrfToken,
            'old' => $old,
            'erreurs' => $erreurs,
            'bureaux' => $bureaux,
            'citoyens' => $citoyens,
        ]);
    }

    public function updateBack(): void {
        CitoyenController::requireAdmin();

        $title = 'Modifier le statut du colis';
        $currentPage = 'admin-colis';
        $section = 'colis';

        $id = posteId($_GET) ?? posteId($_POST);
        $old = $id === null ? null : $this->recupererColis($id);
        if (!$old) {
            http_response_code(404);
            $title = 'Colis introuvable';
            $message = 'Cet élément n’existe plus ou le lien est incorrect.';
            $this->renderBack('commun/problem', ['title' => $title, 'currentPage' => $currentPage, 'section' => $section, 'message' => $message]);
            return;
        }
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $statut = posteText($_POST, 'statut');
            if (!csrfValide($_POST['csrf'] ?? '')) {
                http_response_code(403);
                $erreurs['global'] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } elseif (posteText($_POST, 'statut_actuel') !== $old['statut']) {
                http_response_code(409);
                $erreurs['statut'] = 'Le statut a changé depuis l’ouverture du formulaire. Vérifiez son état actuel.';
            } elseif (!in_array($statut, ColisController::statutsSuivants($old['statut']), true)) {
                http_response_code(422);
                $erreurs['statut'] = 'Choisissez une étape proposée pour ce colis.';
            } else {
                $colis = new Colis($id, null, null, null, $statut, null, null);
                if ($this->modifierColis($colis, $id, $old['statut'])) {
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le statut du colis a été mis à jour.'];
                    header('Location: index.php?page=admin-colis', true, 303);
                    exit;
                }
                http_response_code(409);
                $erreurs['statut'] = 'Ce colis vient d’être modifié. Rechargez son état avant de réessayer.';
                $old = $this->recupererColis($id);
                if (!$old) {
                    http_response_code(404);
                    $title = 'Colis introuvable';
                    $message = 'Cet élément n’existe plus ou le lien est incorrect.';
                    $this->renderBack('commun/problem', ['title' => $title, 'currentPage' => $currentPage, 'section' => $section, 'message' => $message]);
                    return;
                }
            }
        }

        $statuts = ColisController::statutsSuivants($old['statut']);
        $statutChoisi = posteText($_POST, 'statut');
        $csrfToken = csrfToken();

        $this->renderBack('poste/updateColis', [
            'title' => $title,
            'currentPage' => $currentPage,
            'section' => $section,
            'csrfToken' => $csrfToken,
            'id' => $id,
            'old' => $old,
            'erreurs' => $erreurs,
            'statuts' => $statuts,
            'statutChoisi' => $statutChoisi,
        ]);
    }

    public function deleteBack(): void {
        CitoyenController::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrfValide($_POST['csrf'] ?? '')) {

            $id = posteId($_POST);
            $supprime = $id !== null && $this->supprimerColis($id);
            $_SESSION['flash'] = [
                'type' => $supprime ? 'success' : 'warning',
                'message' => $supprime ? 'Le colis a été supprimé.' : 'Colis introuvable ou identifiant invalide.',
            ];
        } else {
            if ($_SERVER['REQUEST_METHOD'] === 'POST') auditEvenement('ACCESS_DENIED', 'Jeton CSRF invalide pour la page ' . pageAudit() . '.');
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Action refusée (jeton de sécurité invalide).'];
        }

        header('Location: index.php?page=admin-colis', true, 303);
        exit;
    }

    public function accepter(): void {
        CitoyenController::requireAdmin();
        $id = posteId($_POST);
        $old = $id === null ? null : $this->recupererColis($id);
        if (!$old) { $this->introuvable(); return; }
        $colis = new Colis($id, null, null, null, 'Accepté', null, null);
        if (!$this->modifierColis($colis, $id, 'En attente')) {
            http_response_code(409);
            $this->renderBack('commun/problem', [
                'title' => 'Déclaration déjà traitée', 'currentPage' => 'admin-colis', 'section' => 'colis',
                'message' => 'Ce colis n’est plus en attente. Rechargez la liste des colis.',
            ]);
            return;
        }
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le colis ' . $old['numero_suivi'] . ' a été accepté.'];
        header('Location: index.php?page=admin-colis', true, 303);
        exit;
    }

    public function statistiques(array $filtres = []): array {
        CitoyenController::requireAdmin();
        $liste = $this->rechercherColis($filtres);
        $compteurs = array_fill_keys(self::STATUTS, 0);
        $bureaux = []; $mois = []; $durees = []; $tarifs = 0; $nbTarifs = 0; $retards = 0;
        foreach ($liste as $colis) {
            $compteurs[$colis['statut']]++;
            $idBureau = $colis['id_bureau_depart'];
            if (!isset($bureaux[$idBureau])) $bureaux[$idBureau] = ['id_bureau'=>$idBureau, 'bureau'=>$colis['bureau'], 'ville'=>$colis['ville'], 'total'=>0, 'en_attente'=>0, 'livres'=>0, 'en_retard'=>0];
            $bureaux[$idBureau]['total']++;
            if ($colis['statut'] === 'En attente') $bureaux[$idBureau]['en_attente']++;
            if ($colis['statut'] === 'Livré') $bureaux[$idBureau]['livres']++;
            if (posteEstEnRetard($colis)) { $bureaux[$idBureau]['en_retard']++; $retards++; }
            $cle = substr($colis['date_declaration'], 0, 7);
            if (!isset($mois[$cle])) $mois[$cle] = ['mois'=>$cle, 'total'=>0, 'livres'=>0];
            $mois[$cle]['total']++;
            if ($colis['statut'] === 'Livré') $mois[$cle]['livres']++;
            if ($colis['tarif_millimes'] !== null) { $tarifs += (int) $colis['tarif_millimes']; $nbTarifs++; }
            if ($colis['statut'] === 'Livré' && $colis['date_acceptation'] && $colis['date_livraison']) {
                $duree = strtotime($colis['date_livraison']) - strtotime($colis['date_acceptation']);
                if ($duree >= 0) $durees[] = $duree / 86400;
            }
        }
        ksort($mois);
        $total = count($liste);
        return [
            'stats'=>[
                ['label'=>'Colis sélectionnés','value'=>$total,'icon'=>'box'],
                ['label'=>'En attente','value'=>$compteurs['En attente'],'icon'=>'clock'],
                ['label'=>'Acceptés','value'=>$compteurs['Accepté'],'icon'=>'check-circle'],
                ['label'=>'En transit','value'=>$compteurs['En transit'],'icon'=>'truck'],
                ['label'=>'Livrés','value'=>$compteurs['Livré'],'icon'=>'check-circle'],
                ['label'=>'Annulés','value'=>$compteurs['Annulé'],'icon'=>'x-circle'],
            ],
            'indicateurs'=>['total'=>$total, 'taux_livraison'=>$total ? round($compteurs['Livré']*100/$total,1) : 0,
                'delai_moyen_jours'=>$durees ? round(array_sum($durees)/count($durees),2) : null,
                'livraisons_mesurees'=>count($durees), 'tarifs_millimes'=>$tarifs, 'tarifs_renseignes'=>$nbTarifs, 'retards'=>$retards],
            'par_bureau'=>array_values($bureaux), 'par_mois'=>array_values($mois),
        ];
    }

    private function trouverColisCitoyen($idCitoyen) {
        $id = posteId($_GET);
        $colis = $id === null ? null : $this->recupererColisCitoyen($id, $idCitoyen);
        if (!$colis) {
            http_response_code(404);
            $this->afficherMesColis(t('poste.erreur.colis_introuvable'));
            return null;
        }
        if ($colis['statut'] !== 'En attente') {
            http_response_code(409);
            $this->afficherMesColis(t('poste.erreur.colis_en_attente'));
            return null;
        }
        return $colis;
    }

    private function afficherMesColis($erreur = '', $colisASupprimer = null): void {
        $erreursFiltres = [];
        $filtres = $this->preparerFiltres($_GET, $erreursFiltres);
        $idCitoyen = (int) $_SESSION['id_citoyen'];
        $total = $this->compterRecherche($filtres, $idCitoyen);
        $nombrePages = max(1, (int) ceil($total / 10));
        $pageActuelle = min($filtres['page'], $nombrePages);
        $confirmation = isset($_SESSION['flash']['kind']) ? $_SESSION['flash'] : null;
        unset($_SESSION['flash']);
        $this->renderFront('poste/mesColis', [
            'title' => t('poste.mes_colis'), 'currentPage' => 'mes-colis', 'erreur' => $erreur,
            'liste' => $this->rechercherColis($filtres, $idCitoyen, 10, ($pageActuelle - 1) * 10),
            'filtres' => $filtres, 'erreursFiltres' => $erreursFiltres,
            'total' => $total, 'nombrePages' => $nombrePages, 'pageActuelle' => $pageActuelle,
            'bureaux' => (new BureauPostalController())->listerBureaux(),
            'confirmation' => $confirmation, 'colisASupprimer' => $colisASupprimer,
        ]);
    }

    private function introuvable(): void {
        http_response_code(404);
        $this->renderBack('commun/problem', [
            'title' => 'Colis introuvable', 'currentPage' => 'admin-colis', 'section' => 'colis',
            'message' => 'Ce colis n’existe plus ou le lien est incorrect.',
        ]);
    }

    private function appliquerTarif(Colis $colis, array $donnees): void {
        $calcul = posteCalculerTarif((int)$donnees['poids_grammes'], $donnees['type_envoi'], $donnees['zone_destination']);
        $colis->setPoidsGrammes((int)$donnees['poids_grammes']);
        $colis->setTypeEnvoi($donnees['type_envoi']);
        $colis->setZoneDestination($donnees['zone_destination']);
        $colis->setTarifMillimes($calcul['tarif_millimes']);
        $colis->setDelaiPrevuJours($calcul['delai_prevu_jours']);
    }

    private function enregistrerHistorique(int $idColis, ?string $ancien, string $nouveau): void {
        $db = Database::getConnection();
        $idAuteur = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
        $auteur = null;
        if ($idAuteur !== null) {
            $q = $db->prepare('SELECT nom, prenom FROM citoyen WHERE id_citoyen = :id');
            $q->execute(['id'=>$idAuteur]); $auteur = $q->fetch();
        }
        $evenement = new HistoriqueColis(null,$idColis,$ancien,$nouveau,$auteur ? $idAuteur : null,$auteur ? trim($auteur['prenom'].' '.$auteur['nom']) : 'Compte non disponible');
        $q = $db->prepare('INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur) VALUES (:colis,:ancien,:nouveau,:auteur,:nom)');
        $q->execute(['colis'=>$evenement->getIdColis(),'ancien'=>$evenement->getAncienStatut(),'nouveau'=>$evenement->getNouveauStatut(),'auteur'=>$evenement->getIdAuteur(),'nom'=>$evenement->getNomAuteur()]);
    }

    public function listerHistorique(int $idColis): array {
        $q = Database::getConnection()->prepare('SELECT * FROM historique_colis WHERE id_colis = :id ORDER BY created_at,id_historique');
        $q->execute(['id'=>$idColis]);
        return $q->fetchAll();
    }

    public function recu(): void { $this->afficherDocumentColis(false); }

    public function historique(): void { $this->afficherDocumentColis(true); }

    private function afficherDocumentColis(bool $historique): void {
        $user = exigerRole(['citoyen','admin']);
        $id = posteId($_GET);
        $estAdmin = $user['role'] === 'admin';
        $colis = $id === null ? null : ($estAdmin ? $this->recupererColis($id) : $this->recupererColisCitoyen($id,(int)$user['id']));
        if (!$colis) {
            http_response_code(404);
            $this->renderFront('404',['title'=>t('poste.erreur.colis_introuvable'),'currentPage'=>'404']);
            return;
        }
        $page = $historique ? 'historique-colis' : 'recu-colis';
        $this->renderFront($historique ? 'poste/historiqueColis' : 'poste/recuColis',[
            'title'=>$historique ? t('poste.historique_detail') : t('poste.recu_declaration'),
            'currentPage'=>$page,'colis'=>$colis,'estAdmin'=>$estAdmin,
            'historique'=>$historique ? $this->listerHistorique($id) : [],
        ]);
    }

    public function preparerFiltres(array $source, array &$erreurs): array {
        $f = ['q'=>posteText($source,'q'),'id_bureau'=>posteText($source,'id_bureau'),'statut'=>posteText($source,'statut'),
            'date_debut'=>posteText($source,'date_debut'),'date_fin'=>posteText($source,'date_fin'),'page'=>posteId($source,'p') ?? 1];
        if (mb_strlen($f['q']) > 120) { $erreurs['q']='La recherche est limitée à 120 caractères.'; $f['q']=mb_substr($f['q'],0,120); }
        if ($f['id_bureau'] !== '' && (posteId($source,'id_bureau') === null || !(new BureauPostalController())->recupererBureau((int)$f['id_bureau']))) { $erreurs['id_bureau']='Choisissez un bureau disponible.'; $f['id_bureau']=''; }
        if ($f['statut'] !== '' && !in_array($f['statut'],self::STATUTS,true)) { $erreurs['statut']='Choisissez un statut disponible.'; $f['statut']=''; }
        foreach (['date_debut','date_fin'] as $champ) {
            if ($f[$champ] !== '' && !(preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$f[$champ],$d) && (int)$d[1]>=1000 && checkdate((int)$d[2],(int)$d[3],(int)$d[1]))) {
                $erreurs[$champ]='Choisissez une date valide.'; $f[$champ]='';
            }
        }
        if ($f['date_debut'] !== '' && $f['date_fin'] !== '' && $f['date_debut'] > $f['date_fin']) {
            $erreurs['date_fin']='La fin de période doit suivre son début.'; $f['date_debut']=''; $f['date_fin']='';
        }
        return $f;
    }

    private function conditionsRecherche(array $f, ?int $citoyen): array {
        $conditions=[]; $params=[];
        if ($citoyen !== null) { $conditions[]='c.id_citoyen = :citoyen'; $params['citoyen']=$citoyen; }
        if (($f['q'] ?? '') !== '') {
            $conditions[]="(c.numero_suivi LIKE :numero ESCAPE '!' OR c.nom_citoyen LIKE :nom ESCAPE '!')";
            $mot='%'.str_replace(['!','%','_'],['!!','!%','!_'],$f['q']).'%';
            $params['numero']=$mot; $params['nom']=$mot;
        }
        if (($f['id_bureau'] ?? '') !== '') { $conditions[]='c.id_bureau_depart = :bureau'; $params['bureau']=(int)$f['id_bureau']; }
        if (($f['statut'] ?? '') !== '') { $conditions[]='c.statut = :statut'; $params['statut']=$f['statut']; }
        if (($f['date_debut'] ?? '') !== '') { $conditions[]='c.date_declaration >= :debut'; $params['debut']=$f['date_debut']; }
        if (($f['date_fin'] ?? '') !== '') { $conditions[]='c.date_declaration <= :fin'; $params['fin']=$f['date_fin']; }
        return [$conditions ? ' WHERE '.implode(' AND ',$conditions) : '', $params];
    }

    public function rechercherColis(array $f = [], ?int $citoyen = null, ?int $limite = null, int $offset = 0): array {
        [$where,$params]=$this->conditionsRecherche($f,$citoyen);
        $sql='SELECT c.*,b.nom AS bureau,b.ville FROM colis c JOIN bureau_postal b ON b.id_bureau=c.id_bureau_depart'.$where.' ORDER BY c.created_at DESC,c.id_colis DESC';
        if ($limite !== null) $sql .= ' LIMIT '.max(1,min(100,$limite)).' OFFSET '.max(0,$offset);
        $q=Database::getConnection()->prepare($sql); $q->execute($params);
        return $q->fetchAll();
    }

    public function compterRecherche(array $f = [], ?int $citoyen = null): int {
        [$where,$params]=$this->conditionsRecherche($f,$citoyen);
        $q=Database::getConnection()->prepare('SELECT COUNT(*) FROM colis c'.$where); $q->execute($params);
        return (int)$q->fetchColumn();
    }
}
