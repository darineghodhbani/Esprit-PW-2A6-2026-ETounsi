<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/BureauPostalController.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/RendezVousPostal.php';

class RendezVousPostalController extends Controller {
    // Heures de début des créneaux du projet, du lundi au vendredi.
    private const HEURES = [
        '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
        '14:00', '14:30', '15:00', '15:30', '16:00'
    ];

    private function maintenant(): DateTimeImmutable {
        return new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis'));
    }

    private function dateValide(string $date): bool {
        if (!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D', $date, $parties)) {
            return false;
        }
        return (int) $parties[1] >= 1000 && checkdate((int) $parties[2], (int) $parties[3], (int) $parties[1]);
    }

    private function prochainJour(): string {
        $jour = $this->maintenant();
        if ($jour->format('H:i') >= '16:00') {
            $jour = $jour->modify('+1 day');
        }
        while ($jour->format('N') > 5) {
            $jour = $jour->modify('+1 day');
        }
        return $jour->format('Y-m-d');
    }

    private function creneauxDisponibles(int $idBureau, int $idCitoyen, string $date): array {
        $maintenant = $this->maintenant();
        if (!$this->dateValide($date) || $date < $maintenant->format('Y-m-d')) {
            throw new DomainException(t('poste.rdv.date_invalide'));
        }
        $jour = new DateTimeImmutable($date, new DateTimeZone('Africa/Tunis'));
        if ($jour->format('N') > 5) {
            throw new DomainException(t('poste.rdv.ferme'));
        }

        // Une personne ne peut pas être attendue dans deux bureaux à la même heure.
        $sql = "SELECT heure FROM rendez_vous_postal
                WHERE date_rdv = :jour AND statut <> 'annule'
                AND (id_bureau = :bureau OR id_citoyen = :citoyen)";
        $query = Database::getConnection()->prepare($sql);
        $query->execute(['jour' => $date, 'bureau' => $idBureau, 'citoyen' => $idCitoyen]);
        $occupes = array_column($query->fetchAll(), 'heure');
        $disponibles = [];
        foreach (self::HEURES as $heure) {
            if ($date . ' ' . $heure > $maintenant->format('Y-m-d H:i')
                && !in_array($heure . ':00', $occupes, true)) {
                $disponibles[] = $heure;
            }
        }
        return $disponibles;
    }

    private function enregistrer(RendezVousPostal $rdv): void {
        $sql = 'INSERT INTO rendez_vous_postal (id_bureau, id_citoyen, reference, date_rdv, heure, statut)
                VALUES (:bureau, :citoyen, :reference, :jour, :heure, :statut)';
        $query = Database::getConnection()->prepare($sql);
        try {
            $query->execute([
                'bureau' => $rdv->getIdBureau(),
                'citoyen' => $rdv->getIdCitoyen(),
                'reference' => $rdv->getReference(),
                'jour' => $rdv->getDateRdv(),
                'heure' => $rdv->getHeure(),
                'statut' => $rdv->getStatut(),
            ]);
        } catch (PDOException $e) {
            // Les contraintes uniques protègent aussi deux réservations simultanées.
            if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException(t('poste.rdv.indisponible'));
            }
            if ((int) ($e->errorInfo[1] ?? 0) === 1452) {
                throw new DomainException(t('poste.rdv.bureau_invalide'));
            }
            throw $e;
        }
        auditEvenement('RDV_POSTE_RESERVE', 'Rendez-vous postal réservé : ' . $rdv->getReference());
    }

    private function changerStatut(?int $id, string $action, ?int $idCitoyen): void {
        $annulation = $action === 'annuler';
        if (!$id || (!$annulation && ($action !== 'honorer' || $idCitoyen !== null))) {
            throw new DomainException(t('poste.rdv.action_invalide'));
        }
        $sql = "UPDATE rendez_vous_postal SET statut = :statut WHERE id_rdv = :id AND statut = 'confirme'";
        $params = ['statut' => $annulation ? 'annule' : 'honore', 'id' => $id];
        if ($idCitoyen !== null) {
            $sql .= ' AND id_citoyen = :citoyen AND TIMESTAMP(date_rdv, heure) > :maintenant';
            $params['citoyen'] = $idCitoyen;
            $params['maintenant'] = $this->maintenant()->format('Y-m-d H:i:s');
        } elseif (!$annulation) {
            $sql .= ' AND TIMESTAMP(date_rdv, heure) <= :maintenant';
            $params['maintenant'] = $this->maintenant()->format('Y-m-d H:i:s');
        }
        $query = Database::getConnection()->prepare($sql);
        $query->execute($params);
        if ($query->rowCount() !== 1) {
            throw new DomainException(t('poste.rdv.action_invalide'));
        }
        $evenement = $annulation ? 'RDV_POSTE_ANNULE' : 'RDV_POSTE_HONORE';
        auditEvenement($evenement, 'Rendez-vous postal n° ' . $id . ' : ' . $params['statut']);
    }

    private function lister(?int $idCitoyen, ?int $idBureau = null, string $date = ''): array {
        $sql = 'SELECT r.*, b.nom AS bureau, b.ville, b.adresse, c.nom, c.prenom
                FROM rendez_vous_postal r
                JOIN bureau_postal b ON b.id_bureau = r.id_bureau
                JOIN citoyen c ON c.id_citoyen = r.id_citoyen WHERE 1 = 1';
        $params = [];
        if ($idCitoyen !== null) {
            $sql .= ' AND r.id_citoyen = :citoyen';
            $params['citoyen'] = $idCitoyen;
        }
        if ($idBureau !== null) {
            $sql .= ' AND r.id_bureau = :bureau';
            $params['bureau'] = $idBureau;
        }
        if ($date !== '') {
            $sql .= ' AND r.date_rdv = :jour';
            $params['jour'] = $date;
        }
        $sql .= " ORDER BY (r.statut = 'confirme') DESC, r.date_rdv, r.heure, r.id_rdv DESC";
        $query = Database::getConnection()->prepare($sql);
        $query->execute($params);
        return $query->fetchAll();
    }

    public function citoyen(): void {
        $citoyen = exigerRole(['citoyen']);
        $idCitoyen = (int) $citoyen['id'];
        $envoi = $_SERVER['REQUEST_METHOD'] === 'POST';
        $source = $envoi ? $_POST : $_GET;
        $idBureau = posteId($source, 'id_bureau');
        $date = posteText($source, 'date_rdv');
        if (!$envoi && !isset($_GET['date_rdv'])) $date = $this->prochainJour();

        $erreur = '';
        $message = $_SESSION['rdv_poste'] ?? '';
        unset($_SESSION['rdv_poste']);
        $bureaux = $liste = $creneaux = [];
        $bureauChoisi = null;
        $bureauC = new BureauPostalController();
        try {
            $bureaux = $bureauC->listerBureaux();
            try {
                if ($envoi && posteText($_POST, 'action') === 'annuler') {
                    $this->changerStatut(posteId($_POST), 'annuler', $idCitoyen);
                    $_SESSION['rdv_poste'] = t('poste.rdv.annulation_ok');
                    header('Location: ' . frontUrl('rendez-vous-poste'), true, 303);
                    exit;
                }
                if ($envoi || isset($_GET['id_bureau'])) {
                    if (!$idBureau || !($bureauChoisi = $bureauC->recupererBureau($idBureau))) {
                        throw new DomainException(t('poste.rdv.bureau_invalide'));
                    }
                    $creneaux = $this->creneauxDisponibles($idBureau, $idCitoyen, $date);
                }
                if ($envoi) {
                    $heure = posteText($_POST, 'heure');
                    if (posteText($_POST, 'action') !== 'reserver' || !in_array($heure, $creneaux, true)) {
                        throw new DomainException(t('poste.rdv.indisponible'));
                    }
                    $reference = 'RDV-' . strtoupper(bin2hex(random_bytes(6)));
                    $rdv = new RendezVousPostal(null, $idBureau, $idCitoyen, $reference, $date, $heure, 'confirme');
                    $this->enregistrer($rdv);
                    $_SESSION['rdv_poste'] = t('poste.rdv.reservation_ok') . ' ' . $reference;
                    header('Location: ' . frontUrl('rendez-vous-poste'), true, 303);
                    exit;
                }
            } catch (DomainException $e) {
                $erreur = $e->getMessage();
                http_response_code($envoi ? 409 : 422);
            }
            $liste = $this->lister($idCitoyen);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $erreur = t('poste.rdv.indisponible_service');
            http_response_code(503);
        }
        $this->renderFront('poste/rendezVous', [
            'title' => t('poste.rdv.titre'), 'currentPage' => 'rendez-vous-poste',
            'bureaux' => $bureaux, 'bureauChoisi' => $bureauChoisi, 'idBureau' => $idBureau,
            'date' => $date, 'creneaux' => $creneaux, 'liste' => $liste,
            'maintenant' => $this->maintenant()->format('Y-m-d H:i:s'),
            'message' => $message, 'erreur' => $erreur,
        ]);
    }

    public function admin(): void {
        exigerRole(['admin']);
        $date = posteText($_GET, 'date_rdv');
        $idBureau = posteId($_GET, 'id_bureau');
        $erreur = '';
        $bureaux = $liste = [];
        try {
            $bureaux = (new BureauPostalController())->listerBureaux();
            if (($date !== '' && !$this->dateValide($date))
                || (isset($_GET['date_rdv']) && !is_string($_GET['date_rdv']))) {
                $date = '';
                throw new DomainException(t('poste.rdv.filtre_invalide'));
            }
            if (isset($_GET['id_bureau']) && $_GET['id_bureau'] !== ''
                && (!$idBureau || !in_array($idBureau, array_column($bureaux, 'id_bureau')))) {
                throw new DomainException(t('poste.rdv.bureau_invalide'));
            }
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $action = posteText($_POST, 'action');
                $this->changerStatut(posteId($_POST), $action, null);
                $message = $action === 'annuler' ? t('poste.rdv.annulation_ok') : t('poste.rdv.presence_ok');
                $_SESSION['flash'] = ['type' => 'success', 'message' => $message];
                header('Location: ' . frontUrl('admin-rendez-vous-poste', [
                    'id_bureau' => $idBureau, 'date_rdv' => $date,
                ]), true, 303);
                exit;
            }
            $liste = $this->lister(null, $idBureau, $date);
        } catch (DomainException $e) {
            http_response_code($_SERVER['REQUEST_METHOD'] === 'POST' ? 409 : 422);
            $erreur = $e->getMessage();
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $erreur = t('poste.rdv.indisponible_service');
            http_response_code(503);
        }
        $this->renderBack('poste/rendezVous', [
            'title' => t('poste.rdv.admin'), 'currentPage' => 'admin-rendez-vous-poste',
            'bureaux' => $bureaux, 'idBureau' => $idBureau, 'date' => $date, 'liste' => $liste,
            'maintenant' => $this->maintenant()->format('Y-m-d H:i:s'), 'erreur' => $erreur,
        ]);
    }
}
