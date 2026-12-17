<?php
declare(strict_types=1);

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';

/** Encaissement au guichet Finances des frais des demandes municipales liées à une propriété. */
final class PaiementMunicipalFinancesController extends Controller
{
    private function db(): PDO
    {
        return Database::getConnection();
    }

    public function adminListe(): void
    {
        CitoyenController::requireAdmin();
        $db = $this->db();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $idPaiement = filter_var($_POST['id_paiement'] ?? null, FILTER_VALIDATE_INT);
            $referenceInput = $_POST['reference_recu'] ?? '';
            $reference = is_string($referenceInput) ? trim($referenceInput) : '';
            if (!$idPaiement || !preg_match('/^[A-Za-z0-9][A-Za-z0-9\/_.-]{2,63}$/D', $reference)
                || ($_POST['reglement_verifie'] ?? '') !== '1') {
                $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Vérifiez le règlement au guichet et saisissez une référence de reçu valide.'];
                header('Location: index.php?page=admin-paiements-municipalite', true, 303);
                exit;
            }

            try {
                $db->beginTransaction();
                $query = $db->prepare("SELECT p.id_paiement,p.id_demande,p.montant,p.statut,p.mode_paiement,
                        d.id_citoyen,d.id_propriete,s.libelle
                    FROM municipalite_paiement p
                    JOIN municipalite_demande d ON d.id_demande=p.id_demande
                    JOIN municipalite_service s ON s.id_service=d.id_service
                    JOIN municipalite_relation_finances r
                      ON r.id_demande_municipale=d.id_demande AND r.id_propriete=d.id_propriete
                    WHERE p.id_paiement=? FOR UPDATE");
                $query->execute([$idPaiement]);
                $payment = $query->fetch();
                if (!$payment || $payment['libelle'] !== MunicipaliteModuleController::SERVICE_DOMAINE_PUBLIC
                    || $payment['mode_paiement'] !== 'finances_guichet'
                    || $payment['statut'] !== 'en_attente' || (float) $payment['montant'] <= 0) {
                    throw new DomainException('Ce paiement municipal est introuvable, déjà traité ou ne relève pas du guichet Finances.');
                }

                $update = $db->prepare("UPDATE municipalite_paiement
                    SET statut='payee',reference=?,paye_le=NOW()
                    WHERE id_paiement=? AND statut='en_attente' AND mode_paiement='finances_guichet'");
                $update->execute([$reference, $idPaiement]);
                if ($update->rowCount() !== 1) {
                    throw new DomainException('Ce paiement a déjà été confirmé. Rechargez la liste.');
                }

                $notification = $db->prepare('INSERT INTO municipalite_notification (id_citoyen,id_demande,titre,message) VALUES (?,?,?,?)');
                $notification->execute([
                    $payment['id_citoyen'], $payment['id_demande'], 'Paiement confirmé par les Finances',
                    'Le règlement de ' . number_format((float) $payment['montant'], 3, ',', ' ') . ' DT pour votre autorisation d’occupation du domaine public est confirmé. Référence du reçu : ' . $reference . '. La municipalité peut maintenant traiter votre dossier.',
                ]);
                $db->commit();
                auditEvenement('MUNICIPALITE_FINANCES_PAYMENT_CONFIRMED', 'Règlement des frais municipaux confirmé aux Finances.', (int) $idPaiement);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Règlement confirmé. Le citoyen a reçu une notification.'];
            } catch (DomainException $e) {
                if ($db->inTransaction()) $db->rollBack();
                $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
            } catch (PDOException $e) {
                if ($db->inTransaction()) $db->rollBack();
                if ((int) ($e->errorInfo[1] ?? 0) === 1062) {
                    $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Cette référence de reçu est déjà utilisée.'];
                } else {
                    throw $e;
                }
            }
            header('Location: index.php?page=admin-paiements-municipalite', true, 303);
            exit;
        }

        $sql = "SELECT p.id_paiement,p.id_demande,p.montant,p.statut,p.reference,p.cree_le,p.paye_le,
                       d.nom_concerne,d.id_propriete,d.statut AS statut_demande,
                       c.nom,c.prenom,c.email,pr.reference AS propriete_reference,pr.adresse,
                       s.libelle
                FROM municipalite_paiement p
                JOIN municipalite_demande d ON d.id_demande=p.id_demande
                JOIN municipalite_service s ON s.id_service=d.id_service
                JOIN citoyen c ON c.id_citoyen=d.id_citoyen
                JOIN propriete pr ON pr.id=d.id_propriete AND pr.id_citoyen=d.id_citoyen
                JOIN municipalite_relation_finances r
                  ON r.id_demande_municipale=d.id_demande AND r.id_propriete=d.id_propriete
                WHERE s.libelle=? AND p.mode_paiement='finances_guichet'
                ORDER BY (p.statut='en_attente') DESC,p.cree_le DESC,p.id_paiement DESC";
        $query = $db->prepare($sql);
        $query->execute([MunicipaliteModuleController::SERVICE_DOMAINE_PUBLIC]);
        $liste = $query->fetchAll();
        $title = 'Frais municipaux · Finances';
        $currentPage = 'admin-paiements-municipalite';
        $this->renderBack('finances/paiements-municipalite', compact('liste','title','currentPage'));
    }
}
