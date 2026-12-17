<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuditController.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/TicketPostal.php';

class TicketPostalController extends Controller {
    private function maintenant(): string {
        $heure = new DateTime('now', new DateTimeZone('Africa/Tunis'));
        return $heure->format('Y-m-d H:i:s');
    }

    private function bureauxDuJour(string $jour): array {
        $sql = "SELECT b.id_bureau, b.nom, b.ville, COUNT(t.id_ticket) AS nb_actifs
                FROM bureau_postal b LEFT JOIN ticket_postal t
                ON b.id_bureau = t.id_bureau AND t.jour = :jour AND t.statut IN ('en_attente', 'appele')
                GROUP BY b.id_bureau, b.nom, b.ville ORDER BY b.ville, b.nom";
        $query = Database::getConnection()->prepare($sql);
        $query->execute(['jour' => $jour]);
        return $query->fetchAll();
    }

    private function historiqueGuichet(int $idBureau, string $jour): array {
        $sql = "SELECT jour, HOUR(date_prise) * 60 + MINUTE(date_prise) AS minute_prise,
                       WEEKDAY(jour) = WEEKDAY(:jour) AS meme_jour,
                       TIMESTAMPDIFF(SECOND, date_prise, date_appel) AS attente,
                       TIMESTAMPDIFF(SECOND, date_appel, date_fin) AS service
                FROM ticket_postal
                WHERE id_bureau = :bureau AND statut = 'termine'
                  AND jour >= DATE_SUB(:debut, INTERVAL 12 WEEK) AND jour < :fin
                  AND DATE(date_prise) = jour AND DATE(date_fin) = jour
                  AND date_prise <= date_appel AND date_appel < date_fin
                ORDER BY jour DESC, id_ticket DESC";
        $query = Database::getConnection()->prepare($sql);
        $query->execute(['bureau' => $idBureau, 'debut' => $jour, 'fin' => $jour, 'jour' => $jour]);
        return $query->fetchAll();
    }

    private function previsionTicket(array $ticket, string $maintenant): array {
        $devant = (int) $ticket['devant'];
        $ticket['position'] = $devant + 1;
        $ticket['minutes'] = 0;
        $ticket['calcul'] = '';
        if ($ticket['statut'] === 'appele') {
            $ticket['alerte'] = t('poste.file.tour');
            return $ticket;
        }

        $ticket['alerte'] = t($devant <= 1 ? 'poste.file.proche' : 'poste.file.patienter');
        $jour = substr($maintenant, 0, 10);
        $historique = $this->historiqueGuichet((int) $ticket['id_bureau'], $jour);

        // Seules les personnes encore devant le citoyen contribuent à son attente.
        if ($devant > 0) {
            $service = postePrevoirDuree($historique, substr($maintenant, 11, 5), 'service');
            if ($service !== null) {
                $duree = $service['minutes'];
                $ticket['calcul'] = sprintf(t('poste.file.prevision'), $duree, $service['jours']);
            } elseif ($historique) {
                $duree = (int) ceil(array_sum(array_column($historique, 'service')) / count($historique) / 60);
                $ticket['calcul'] = t('poste.file.moyenne');
            } else {
                $duree = 5;
                $ticket['calcul'] = t('poste.file.base');
            }
            $ticket['minutes'] = $devant * $duree;
        }

        // Pour la prochaine visite, comparer le délai avant l’appel dans ce même bureau.
        $attentes = [];
        foreach (['09:00', '10:30', '14:00', '15:30'] as $heure) {
            $prevision = postePrevoirDuree($historique, $heure, 'attente');
            if ($prevision !== null) $attentes[$heure] = $prevision['minutes'];
        }
        if (count($attentes) >= 2 && min($attentes) < max($attentes)) {
            $heureCalme = array_search(min($attentes), $attentes, true);
            $conseil = sprintf(t('poste.file.conseil'), $heureCalme);
            $ticket['calcul'] = trim($ticket['calcul'] . ' ' . $conseil);
        }
        return $ticket;
    }

    private function monTicket(int $idCitoyen, string $maintenant): ?array {
        $jour = substr($maintenant, 0, 10);
        $sql = "SELECT t.id_ticket, t.id_bureau, t.numero, t.statut, b.nom AS bureau, b.ville, b.adresse,
                    (SELECT COUNT(*) FROM ticket_postal avant
                     WHERE avant.id_bureau = t.id_bureau AND avant.jour = t.jour
                     AND avant.numero < t.numero AND avant.statut IN ('en_attente','appele')) AS devant
                FROM ticket_postal t JOIN bureau_postal b ON b.id_bureau = t.id_bureau
                WHERE t.id_citoyen = :citoyen AND t.jour = :jour
                AND t.statut IN ('en_attente', 'appele') LIMIT 1";
        $query = Database::getConnection()->prepare($sql);
        $query->execute(['citoyen' => $idCitoyen, 'jour' => $jour]);
        $ticket = $query->fetch();
        if (!$ticket) return null;

        return $this->previsionTicket($ticket, $maintenant);
    }

    private function ajouterTicket(TicketPostal $ticket): int {
        $sql = 'INSERT INTO ticket_postal (id_bureau, id_citoyen, jour, numero, date_prise)
                VALUES (:bureau, :citoyen, :jour, :numero, :date_prise)';
        $db = Database::getConnection();
        $query = $db->prepare($sql);
        $query->execute([
            'bureau' => $ticket->getIdBureau(),
            'citoyen' => $ticket->getIdCitoyen(),
            'jour' => substr($ticket->getDatePrise(), 0, 10),
            'numero' => $ticket->getNumero(),
            'date_prise' => $ticket->getDatePrise(),
        ]);
        return (int) $db->lastInsertId();
    }

    private function verrouillerBureau(int $idBureau): void {
        $sql = 'SELECT id_bureau FROM bureau_postal WHERE id_bureau = :bureau FOR UPDATE';
        $query = Database::getConnection()->prepare($sql);
        $query->execute(['bureau' => $idBureau]);
        if (!$query->fetch()) throw new DomainException(t('poste.file.impossible_bureau'));
    }

    private function prendre(int $idCitoyen, int $idBureau): void {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            // Deux onglets du même citoyen ne doivent pas créer deux tickets actifs.
            $query = $db->prepare('SELECT id_citoyen FROM citoyen WHERE id_citoyen = :id FOR UPDATE');
            $query->execute(['id' => $idCitoyen]);
            if (!$query->fetch()) throw new DomainException(t('poste.file.impossible'));
            $this->verrouillerBureau($idBureau);
            $date = $this->maintenant();
            $jour = substr($date, 0, 10);
            if ($this->monTicket($idCitoyen, $date)) {
                throw new DomainException(t('poste.file.doublon'));
            }

            // Le numéro est propre à ce bureau et à cette journée, même après une annulation.
            $query = $db->prepare('SELECT COALESCE(MAX(numero), 0) + 1 FROM ticket_postal
                                   WHERE id_bureau = :bureau AND jour = :jour');
            $query->execute(['bureau' => $idBureau, 'jour' => $jour]);
            $ticket = new TicketPostal($idBureau, $idCitoyen, (int) $query->fetchColumn(), $date);
            $id = $this->ajouterTicket($ticket);
            (new AuditController($db))->log($idCitoyen, 'TICKET_PRIS', "Ticket postal n° $id, bureau n° $idBureau.", $idCitoyen);
            $db->commit();
        } catch (Throwable $erreur) {
            if ($db->inTransaction()) $db->rollBack();
            throw $erreur;
        }
    }

    private function annuler(int $idCitoyen, int $idTicket): void {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $date = $this->maintenant();
            $sql = "UPDATE ticket_postal SET statut = 'annule', date_fin = :date
                    WHERE id_ticket = :id AND id_citoyen = :citoyen AND jour = :jour AND statut = 'en_attente'";
            $query = $db->prepare($sql);
            $query->execute(['date' => $date, 'id' => $idTicket, 'citoyen' => $idCitoyen, 'jour' => substr($date, 0, 10)]);
            if ($query->rowCount() !== 1) throw new DomainException(t('poste.file.non_annulable'));
            (new AuditController($db))->log($idCitoyen, 'TICKET_ANNULE', "Ticket postal n° $idTicket annulé.", $idCitoyen);
            $db->commit();
        } catch (Throwable $erreur) {
            if ($db->inTransaction()) $db->rollBack();
            throw $erreur;
        }
    }

    private function fileDuBureau(int $idBureau, string $jour): array {
        $sql = "SELECT id_ticket, id_citoyen, numero, statut, date_prise, date_appel
                FROM ticket_postal WHERE id_bureau = :bureau AND jour = :jour
                AND statut IN ('en_attente', 'appele') ORDER BY numero";
        $query = Database::getConnection()->prepare($sql);
        $query->execute(['bureau' => $idBureau, 'jour' => $jour]);
        return $query->fetchAll();
    }

    private function traiter(int $idAdmin, int $idBureau, int $idTicket, string $action): void {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            // Le premier numéro est le seul qu’on peut appeler ou terminer.
            $this->verrouillerBureau($idBureau);
            $date = $this->maintenant();
            $file = $this->fileDuBureau($idBureau, substr($date, 0, 10));
            if (!$file || (int) $file[0]['id_ticket'] !== $idTicket) {
                throw new DomainException(t('poste.file.modifiee'));
            }
            if ($action === 'appeler') {
                $sql = "UPDATE ticket_postal SET statut = 'appele', date_appel = :date
                        WHERE id_ticket = :id AND statut = 'en_attente'";
                $evenement = 'TICKET_APPELE';
            } elseif ($action === 'terminer') {
                $sql = "UPDATE ticket_postal SET statut = 'termine', date_fin = :date
                        WHERE id_ticket = :id AND statut = 'appele'";
                $evenement = 'TICKET_TERMINE';
            } else {
                throw new DomainException(t('poste.file.impossible'));
            }
            $query = $db->prepare($sql);
            $query->execute(['id' => $idTicket, 'date' => $date]);
            if ($query->rowCount() !== 1) throw new DomainException(t('poste.file.modifiee'));
            (new AuditController($db))->log($idAdmin, $evenement,
                "Ticket postal n° $idTicket, bureau n° $idBureau.", (int) $file[0]['id_citoyen']);
            $db->commit();
        } catch (Throwable $erreur) {
            if ($db->inTransaction()) $db->rollBack();
            throw $erreur;
        }
    }

    public function citoyen(): void {
        $citoyen = exigerRole(['citoyen']);
        $idCitoyen = (int) $citoyen['id'];
        $idBureau = posteId($_GET, 'id_bureau');
        $erreur = '';
        $message = $_SESSION['message_file'] ?? '';
        unset($_SESSION['message_file']);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = posteText($_POST, 'action');
            $idBureau = posteId($_POST, 'id_bureau');
            $idTicket = posteId($_POST, 'id_ticket');
            try {
                if ($action === 'prendre' && $idBureau !== null) {
                    $this->prendre($idCitoyen, $idBureau);
                } elseif ($action === 'annuler' && $idTicket !== null) {
                    $this->annuler($idCitoyen, $idTicket);
                    $_SESSION['message_file'] = t('poste.file.annule');
                } else {
                    throw new DomainException(t('poste.file.impossible'));
                }
                header('Location: ' . frontUrl('file-poste'), true, 303);
                exit;
            } catch (DomainException $e) {
                $erreur = $e->getMessage();
                http_response_code(409);
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $erreur = t('poste.file.indisponible');
                http_response_code(500);
            }
        }
        $maintenant = $this->maintenant();
        $jour = substr($maintenant, 0, 10);
        $ticket = $this->monTicket($idCitoyen, $maintenant);
        $this->renderFront('poste/fileAttente', [
            'title' => t('poste.file.titre'), 'currentPage' => 'file-poste',
            'ticket' => $ticket, 'idBureau' => $idBureau,
            'bureaux' => $ticket ? [] : $this->bureauxDuJour($jour),
            'erreur' => $erreur, 'message' => $message,
        ]);
    }

    public function etat(): void {
        $citoyen = exigerRole(['citoyen']);
        header('Content-Type: application/json; charset=utf-8');
        try {
            $ticket = $this->monTicket((int) $citoyen['id'], $this->maintenant());
            echo json_encode(['ticket' => $ticket], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            http_response_code(500);
            echo json_encode(['erreur' => t('poste.file.indisponible')]);
        }
    }

    public function admin(): void {
        $admin = exigerRole(['admin']);
        $erreur = '';
        $idBureau = posteId($_GET, 'id_bureau');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idBureau = posteId($_POST, 'id_bureau');
            $idTicket = posteId($_POST, 'id_ticket');
            $action = posteText($_POST, 'action');
            try {
                if (!$idBureau || !$idTicket) throw new DomainException(t('poste.file.impossible'));
                $this->traiter((int) $admin['id'], $idBureau, $idTicket, $action);
                $_SESSION['flash'] = ['type' => 'success', 'message' => t($action === 'appeler' ? 'poste.file.appel_ok' : 'poste.file.fin_ok')];
                header('Location: index.php?page=admin-file-poste&id_bureau=' . $idBureau, true, 303);
                exit;
            } catch (DomainException $e) {
                $erreur = $e->getMessage();
                http_response_code(409);
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $erreur = t('poste.file.indisponible');
                http_response_code(500);
            }
        }

        $jour = substr($this->maintenant(), 0, 10);
        $bureaux = $this->bureauxDuJour($jour);
        if ($idBureau === null && !isset($_GET['id_bureau']) && $bureaux) {
            $idBureau = (int) $bureaux[0]['id_bureau'];
            foreach ($bureaux as $bureau) {
                if ((int) $bureau['nb_actifs'] > 0) {
                    $idBureau = (int) $bureau['id_bureau'];
                    break;
                }
            }
        }
        $nomsBureaux = array_column($bureaux, 'nom', 'id_bureau');
        if ($bureaux && !isset($nomsBureaux[$idBureau])) {
            $erreur = t('poste.file.impossible_bureau');
            $idBureau = null;
            http_response_code(422);
        }
        $this->renderBack('poste/fileAttente', [
            'title' => t('poste.file.admin'), 'currentPage' => 'admin-file-poste',
            'idBureau' => $idBureau, 'bureaux' => $bureaux, 'erreur' => $erreur,
            'nomBureau' => $nomsBureaux[$idBureau] ?? '',
            'file' => $idBureau ? $this->fileDuBureau($idBureau, $jour) : [],
        ]);
    }
}
