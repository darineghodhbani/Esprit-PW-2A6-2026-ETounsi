<?php
declare(strict_types=1);

require_once __DIR__ . '/CnamController.php';
require_once __DIR__ . '/../Models/MandatPostal.php';

/**
 * Lien CNAM -> Poste. La CNAM émet un mandat quand elle accepte un remboursement ;
 * La Poste le met à disposition au bureau choisi, puis le paie au guichet sur présentation de la CIN.
 * Le paiement passe la demande CNAM en « Remboursée » (date du jour, référence = numéro du mandat).
 */
class MandatPostalController extends CnamController {
    /** Délai de retrait laissé à l'assuré une fois le mandat disponible (choix du site). */
    public const JOURS_RETRAIT = 30;
    private const ACTIFS = ['EMIS', 'DISPONIBLE', 'PAYE'];
    private const SELECT = 'SELECT m.*, bp.nom AS bureau, bp.ville, bp.adresse AS bureau_adresse, c.nom, c.prenom, c.email,
            d.reference AS reference_cnam, d.statut AS statut_demande, d.nature_soins, b.nom AS benef_nom, b.prenom AS benef_prenom,
            (SELECT COUNT(*) FROM mandat_postal x WHERE x.id_demande = m.id_demande AND x.statut IN (\'EMIS\',\'DISPONIBLE\',\'PAYE\')) AS mandats_en_cours
        FROM mandat_postal m
        JOIN bureau_postal bp ON bp.id_bureau = m.id_bureau
        JOIN citoyen c ON c.id_citoyen = m.id_citoyen
        JOIN demande_remboursement d ON d.id_demande = m.id_demande
        JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire ';

    public static function statutLabel(?string $s, bool $ar = false): string {
        return match ($s) {
            'EMIS' => $ar ? 'صدرت الحوالة' : 'Émis par la CNAM',
            'DISPONIBLE' => $ar ? 'متوفرة بمكتب البريد' : 'Disponible au guichet',
            'PAYE' => $ar ? 'تم الدفع' : 'Payé',
            'EXPIRE' => $ar ? 'انتهت الصلاحية' : 'Expiré',
            default => (string) $s,
        };
    }

    public static function statutTone(?string $s): string {
        return match ($s) { 'EMIS' => 'sent', 'DISPONIBLE' => 'ok', 'PAYE' => 'paid', 'EXPIRE' => 'off', default => 'draft' };
    }

    /** Le mandat en cours d'une demande (le plus récent qui n'a pas expiré), ou null. */
    public function actif(int $idDemande): ?array {
        return $this->one("SELECT * FROM mandat_postal WHERE id_demande=? AND statut IN ('EMIS','DISPONIBLE','PAYE') ORDER BY id_mandat DESC LIMIT 1", [$idDemande]);
    }

    /** Dernier mandat de chaque demande, pour les pages CNAM (citoyen et Back Office). */
    public function derniersParDemandes(array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));
        if (!$ids) return [];
        $rows = $this->all(self::SELECT . 'WHERE m.id_demande IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY m.id_mandat', $ids);
        $out = [];
        foreach ($rows as $r) $out[(int) $r['id_demande']] = $r;
        return $out;
    }

    /**
     * Émet le mandat d'une demande acceptée. À appeler dans la transaction de la décision (la demande y est déjà verrouillée).
     * Rien n'est émis sans bureau de retrait (anciennes demandes) ni pour un montant nul : le versement manuel reste alors possible.
     */
    public function emettre(int $idDemande, int $agent): ?int {
        $d = $this->one("SELECT d.id_demande, d.id_bureau_retrait, d.statut, a.id_citoyen,
                (SELECT dc.montant_accorde FROM decision_cnam dc WHERE dc.id_demande=d.id_demande AND dc.resultat='ACCEPTEE' ORDER BY dc.id_decision DESC LIMIT 1) AS montant
            FROM demande_remboursement d JOIN beneficiaire b ON b.id_beneficiaire=d.id_beneficiaire JOIN assure_social a ON a.id_assure=b.id_assure
            WHERE d.id_demande=?", [$idDemande]);
        if (!$d || $d['statut'] !== 'ACCEPTEE' || $d['id_bureau_retrait'] === null || $d['montant'] === null) return null;
        if (CnamValidation::millimes((string) $d['montant']) === 0) return null;
        if ($this->actif($idDemande)) throw new DomainException('Un mandat est déjà en cours pour cette demande.', 409);
        $mandat = new MandatPostal(null, 'MDT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4))), $idDemande, (int) $d['id_citoyen'],
            (int) $d['id_bureau_retrait'], (string) $d['montant'], 'EMIS', null, null, null, null, $agent);
        $this->execute('INSERT INTO mandat_postal (numero, id_demande, id_citoyen, id_bureau, montant, statut, id_agent_emission) VALUES (?,?,?,?,?,?,?)',
            [$mandat->getNumero(), $mandat->getIdDemande(), $mandat->getIdCitoyen(), $mandat->getIdBureau(), $mandat->getMontant(), $mandat->getStatut(), $mandat->getIdAgentEmission()]);
        return (int) $this->db->lastInsertId();
    }

    private function verrouiller(int $id): array {
        $m = $this->one('SELECT * FROM mandat_postal WHERE id_mandat=? FOR UPDATE', [$id]);
        if (!$m) throw new DomainException('Mandat introuvable.', 404);
        return $m;
    }

    /** La Poste a reçu les fonds : le mandat peut être retiré au guichet pendant JOURS_RETRAIT jours. */
    public function mettreADisposition(int $id): void {
        $this->transaction(function () use ($id) {
            $m = $this->verrouiller($id);
            if ($m['statut'] !== 'EMIS') throw new DomainException('Seul un mandat émis peut être mis à disposition.', 409);
            $this->execute("UPDATE mandat_postal SET statut='DISPONIBLE', date_disponible=NOW(), date_limite=CURDATE() + INTERVAL ? DAY WHERE id_mandat=?",
                [self::JOURS_RETRAIT, $id]);
        });
    }

    /** Paiement au guichet : le mandat est payé et la demande CNAM devient « Remboursée », dans la même transaction. */
    public function payer(int $id, int $agent): void {
        $this->transaction(function () use ($id, $agent) {
            $m = $this->verrouiller($id);
            if ($m['statut'] !== 'DISPONIBLE') throw new DomainException('Seul un mandat disponible au guichet peut être payé.', 409);
            if ($m['date_limite'] !== null && $m['date_limite'] < date('Y-m-d')) throw new DomainException('Le délai de retrait est dépassé : marquez le mandat expiré.', 409);
            $d = $this->one('SELECT * FROM demande_remboursement WHERE id_demande=? FOR UPDATE', [(int) $m['id_demande']]);
            if (!$d || $d['statut'] !== 'ACCEPTEE') throw new DomainException('La demande CNAM n’est plus en attente de versement.', 409);
            $last = $this->one('SELECT * FROM decision_cnam WHERE id_demande=? ORDER BY id_decision DESC LIMIT 1', [(int) $m['id_demande']]);
            if (!$last || $last['resultat'] !== 'ACCEPTEE' || CnamValidation::millimes((string) $last['montant_accorde']) !== CnamValidation::millimes((string) $m['montant']))
                throw new DomainException('Le montant accordé par la CNAM a changé. Le mandat ne peut pas être payé.', 409);
            $this->execute("UPDATE mandat_postal SET statut='PAYE', date_paiement=NOW(), id_agent_paiement=? WHERE id_mandat=? AND statut='DISPONIBLE'", [$agent, $id]);
            $this->execute("UPDATE demande_remboursement SET statut='PAYEE', date_versement=CURDATE(), reference_versement=?, version=version+1 WHERE id_demande=? AND statut='ACCEPTEE'",
                [$m['numero'], (int) $m['id_demande']]);
        });
    }

    /** Délai de retrait dépassé : l'argent revient à la CNAM, qui pourra réémettre. */
    public function expirer(int $id): void {
        $this->transaction(function () use ($id) {
            $m = $this->verrouiller($id);
            if ($m['statut'] !== 'DISPONIBLE' || $m['date_limite'] === null || $m['date_limite'] >= date('Y-m-d'))
                throw new DomainException('Seul un mandat disponible dont le délai est dépassé peut expirer.', 409);
            $this->execute("UPDATE mandat_postal SET statut='EXPIRE' WHERE id_mandat=?", [$id]);
        });
    }

    /** La CNAM réémet un mandat expiré, au même bureau et pour le même montant. */
    public function reemettre(int $id, int $agent): int {
        return $this->transaction(function () use ($id, $agent) {
            $m = $this->verrouiller($id);
            if ($m['statut'] !== 'EXPIRE') throw new DomainException('Seul un mandat expiré peut être réémis.', 409);
            $this->one('SELECT id_demande FROM demande_remboursement WHERE id_demande=? FOR UPDATE', [(int) $m['id_demande']]);
            $nouveau = $this->emettre((int) $m['id_demande'], $agent);
            if ($nouveau === null) throw new DomainException('La demande n’est plus acceptée : aucun mandat à réémettre.', 409);
            return $nouveau;
        });
    }

    public function liste(?string $statut, ?int $bureau): array {
        $where = []; $args = [];
        if ($statut !== null && in_array($statut, MandatPostal::STATUTS, true)) { $where[] = 'm.statut=?'; $args[] = $statut; }
        if ($bureau !== null) { $where[] = 'm.id_bureau=?'; $args[] = $bureau; }
        return $this->all(self::SELECT . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY FIELD(m.statut,"EMIS","DISPONIBLE","EXPIRE","PAYE"), m.id_mandat DESC LIMIT 500', $args);
    }

    public function compteurs(): array {
        $c = array_fill_keys(MandatPostal::STATUTS, 0);
        foreach ($this->all('SELECT statut, COUNT(*) AS n FROM mandat_postal GROUP BY statut') as $l) $c[$l['statut']] = (int) $l['n'];
        return $c;
    }

    // ---------- Back Office Poste ----------

    public function adminListe(): void {
        exigerRole(['admin']);
        $statut = isset($_GET['statut']) && is_string($_GET['statut']) && in_array($_GET['statut'], MandatPostal::STATUTS, true) ? $_GET['statut'] : null;
        $bureau = isset($_GET['bureau']) && $_GET['bureau'] !== '' ? (filter_var($_GET['bureau'], FILTER_VALIDATE_INT) ?: null) : null;
        $this->renderBack('poste/mandats', ['title' => 'Mandats CNAM', 'currentPage' => 'admin-mandats-cnam',
            'liste' => $this->liste($statut, $bureau), 'compteurs' => $this->compteurs(), 'statut' => $statut, 'bureau' => $bureau,
            'bureaux' => $this->all('SELECT id_bureau, nom, ville FROM bureau_postal ORDER BY ville, nom')]);
    }

    public function action(): void {
        $admin = exigerRole(['admin']);
        $retour = ($_POST['retour'] ?? '') === 'admin-demandes-cnam' ? 'admin-demandes-cnam' : 'admin-mandats-cnam';
        try {
            $id = CnamValidation::id($_POST['id_mandat'] ?? null);
            switch ($_POST['action'] ?? '') {
                case 'disponible':
                    $this->mettreADisposition($id);
                    $message = 'Le mandat est disponible au guichet pendant ' . self::JOURS_RETRAIT . ' jours.';
                    break;
                case 'payer':
                    if (($_POST['identite_verifiee'] ?? '') !== '1') throw new DomainException('Vérifiez la CIN de l’assuré avant de payer le mandat.', 422);
                    $this->payer($id, (int) $admin['id']);
                    $message = 'Mandat payé. La demande CNAM est maintenant remboursée.';
                    break;
                case 'expirer':
                    $this->expirer($id);
                    $message = 'Le mandat est expiré. La CNAM peut le réémettre.';
                    break;
                case 'reemettre':
                    $this->reemettre($id, (int) $admin['id']);
                    $message = 'Un nouveau mandat a été émis au même bureau.';
                    break;
                default:
                    throw new DomainException('Action inconnue.', 400);
            }
            $_SESSION['flash'] = ['type' => 'success', 'message' => $message];
        } catch (DomainException $e) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => $e->getMessage()];
        }
        header('Location: index.php?page=' . $retour, true, 303);
        exit;
    }
}
