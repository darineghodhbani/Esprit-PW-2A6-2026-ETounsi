<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/PaiementPostal.php';

class PaiementPostalController extends Controller {

    public function demander(int $idImpot, int $idBureau, int $idCitoyen): int {
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $query = $db->prepare('SELECT i.* FROM impot i JOIN propriete p ON p.id = i.id_propriete
                WHERE i.id = :impot AND p.id_citoyen = :citoyen FOR UPDATE');
            $query->execute(['impot' => $idImpot, 'citoyen' => $idCitoyen]);
            $impot = $query->fetch();
            if (!$impot || $impot['statut'] !== 'non_paye' || (int) $impot['montant'] <= 0) {
                throw new DomainException('Cet impôt ne peut plus faire l’objet de cette demande.');
            }
            $query = $db->prepare('SELECT id_bureau FROM bureau_postal WHERE id_bureau = :bureau FOR UPDATE');
            $query->execute(['bureau' => $idBureau]);
            if (!$query->fetch()) throw new DomainException('Choisissez un bureau de poste disponible.');

            $paiement = new PaiementPostal(null, $idImpot, $idBureau, $idCitoyen,
                'PP-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(8))),
                (int) $impot['montant'] * 1000, 'en_attente', null, null, null, null);
            $query = $db->prepare('INSERT INTO paiement_postal
                (id_impot, id_bureau, id_citoyen, reference, montant_millimes, statut)
                VALUES (:impot, :bureau, :citoyen, :reference, :montant, :statut)');
            $query->execute(['impot' => $paiement->getIdImpot(), 'bureau' => $paiement->getIdBureau(),
                'citoyen' => $paiement->getIdCitoyen(), 'reference' => $paiement->getReference(),
                'montant' => $paiement->getMontantMillimes(), 'statut' => $paiement->getStatut()]);
            $id = (int) $db->lastInsertId();
            $query = $db->prepare("UPDATE impot SET statut = 'en_attente' WHERE id = :id AND statut = 'non_paye'");
            $query->execute(['id' => $idImpot]);
            if ($query->rowCount() !== 1) throw new DomainException('L’impôt a déjà été traité.');
            $db->commit();
            return $id;
        } catch (Throwable $erreur) {
            if ($db->inTransaction()) $db->rollBack();
            throw $erreur;
        }
    }

    public function confirmer(int $id, int $idAdmin, string $referenceRecu): void {
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9\/_.-]{2,63}$/D', $referenceRecu)) {
            throw new DomainException('La référence du reçu doit contenir entre 3 et 64 lettres, chiffres, /, _, . ou -.');
        }
        $db = Database::getConnection();
        $db->beginTransaction();
        try {
            $query = $db->prepare("SELECT id_citoyen FROM citoyen WHERE id_citoyen = :id AND role = 'admin' AND actif = 1");
            $query->execute(['id' => $idAdmin]);
            if (!$query->fetch()) throw new DomainException('Un administrateur actif doit confirmer le règlement.');
            $query = $db->prepare('SELECT pp.*, i.statut AS statut_impot, i.montant,
                p.id_citoyen AS proprietaire FROM paiement_postal pp
                JOIN impot i ON i.id = pp.id_impot JOIN propriete p ON p.id = i.id_propriete
                WHERE pp.id_paiement = :id FOR UPDATE');
            $query->execute(['id' => $id]);
            $paiement = $query->fetch();
            if (!$paiement || $paiement['statut'] !== 'en_attente' || $paiement['statut_impot'] !== 'en_attente') {
                throw new DomainException('Ce règlement a déjà été traité ou l’impôt a changé d’état.');
            }
            if ((int) $paiement['montant_millimes'] !== (int) $paiement['montant'] * 1000
                || (int) $paiement['id_citoyen'] !== (int) $paiement['proprietaire']) {
                throw new DomainException('Le montant ou le propriétaire de l’impôt a changé. Vérifiez le dossier aux Finances.');
            }
            $query = $db->prepare("UPDATE paiement_postal SET statut = 'paye', reference_recu = :recu,
                date_paiement = NOW(), id_admin = :admin WHERE id_paiement = :id AND statut = 'en_attente'");
            $query->execute(['recu' => $referenceRecu, 'admin' => $idAdmin, 'id' => $id]);
            if ($query->rowCount() !== 1) throw new DomainException('Le règlement a déjà été traité.');
            $query = $db->prepare("UPDATE impot SET statut = 'paye' WHERE id = :id AND statut = 'en_attente'");
            $query->execute(['id' => $paiement['id_impot']]);
            if ($query->rowCount() !== 1) throw new DomainException('L’impôt a déjà été traité.');
            $db->commit();
        } catch (Throwable $erreur) {
            if ($db->inTransaction()) $db->rollBack();
            throw $erreur;
        }
    }

    public function listerPaiements(?int $idCitoyen = null): array {
        $sql = 'SELECT pp.*, b.nom AS bureau, b.ville, i.annee, p.reference AS propriete,
            c.nom, c.prenom FROM paiement_postal pp
            JOIN bureau_postal b ON b.id_bureau = pp.id_bureau
            JOIN impot i ON i.id = pp.id_impot JOIN propriete p ON p.id = i.id_propriete
            JOIN citoyen c ON c.id_citoyen = pp.id_citoyen';
        $parametres = [];
        if ($idCitoyen !== null) {
            $sql .= ' WHERE pp.id_citoyen = :citoyen';
            $parametres['citoyen'] = $idCitoyen;
        }
        $sql .= ' ORDER BY pp.created_at DESC, pp.id_paiement DESC';
        $query = Database::getConnection()->prepare($sql);
        $query->execute($parametres);
        return $query->fetchAll();
    }

    public function mesPaiements(): void {
        $citoyen = exigerRole(['citoyen']);
        $this->renderFront('poste/paiements', [
            'title' => t('poste.paiements'), 'currentPage' => 'mes-paiements-postaux',
            'liste' => $this->listerPaiements((int) $citoyen['id']),
        ]);
    }

    public function listBack(): void {
        $admin = exigerRole(['admin']);
        $erreur = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = posteId($_POST);
            $reference = posteText($_POST, 'reference_recu');
            try {
                if ($id === null || posteText($_POST, 'reglement_verifie') !== '1') {
                    throw new DomainException('Vérifiez le règlement et renseignez la référence du reçu avant de confirmer.');
                }
                $this->confirmer($id, (int) $admin['id'], $reference);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Règlement postal confirmé. L’impôt est maintenant payé.'];
                header('Location: index.php?page=admin-paiements-postaux', true, 303);
                exit;
            } catch (DomainException $e) {
                $erreur = $e->getMessage();
                http_response_code(409);
            } catch (PDOException $e) {
                if ((int) ($e->errorInfo[1] ?? 0) !== 1062) throw $e;
                $erreur = 'Cette référence de reçu est déjà utilisée.';
                http_response_code(409);
            }
        }
        $this->renderBack('poste/paiements', [
            'title' => 'Paiements à la Poste', 'currentPage' => 'admin-paiements-postaux',
            'liste' => $this->listerPaiements(), 'erreur' => $erreur,
        ]);
    }
}
