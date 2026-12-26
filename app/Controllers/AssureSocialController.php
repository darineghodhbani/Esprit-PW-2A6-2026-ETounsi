<?php
declare(strict_types=1);

require_once __DIR__ . '/CnamController.php';
require_once __DIR__ . '/../Models/AssureSocial.php';
require_once __DIR__ . '/DocumentCNAMController.php';

class AssureSocialController extends CnamController {
    /** Situations professionnelles acceptées à l’ouverture du dossier. */
    public const ACTIVITES = ['SALARIE','FONCTIONNAIRE','RETRAITE','INDEPENDANT'];
    /** Pièces du dossier : champ du formulaire => type enregistré et nombre maximum de fichiers. */
    public const PIECES = [
        'piece_cin'      => ['type'=>'DOSSIER_CIN','max'=>2,'obligatoire'=>true],
        'piece_activite' => ['type'=>'DOSSIER_ACTIVITE','max'=>2,'obligatoire'=>true],
        'piece_autre'    => ['type'=>'DOSSIER_AUTRE','max'=>3,'obligatoire'=>false],
    ];
    /** Premier numéro de la série des matricules attribués par le site. */
    private const MATRICULE_BASE = 20000000;

    public function __construct(?PDO $db = null) {
        parent::__construct($db);
        self::preparerSchema($this->db);
    }

    /** Ajoute une seule fois les colonnes du contrôle des dossiers (bases déjà installées). */
    public static function preparerSchema(PDO $db): void {
        static $pret = false;
        if ($pret) return;
        if (!$db->query("SHOW COLUMNS FROM assure_social LIKE 'statut_dossier'")->fetch()) {
            // Les dossiers existants restent valides ; les nouveaux attendent la vérification de la CNAM.
            $db->exec("ALTER TABLE assure_social
                ADD COLUMN type_activite VARCHAR(20) NULL AFTER filiere_soins,
                ADD COLUMN statut_dossier ENUM('EN_ATTENTE','A_COMPLETER','VALIDE','REFUSE') NOT NULL DEFAULT 'VALIDE',
                ADD COLUMN motif_dossier VARCHAR(500) NULL,
                ADD COLUMN date_depot_dossier DATETIME NULL,
                ADD COLUMN date_decision_dossier DATETIME NULL");
            $db->exec("ALTER TABLE assure_social ALTER statut_dossier SET DEFAULT 'EN_ATTENTE'");
        }
        $pret = true;
    }

    /** Matricule à 8 chiffres suivi d’une clé de contrôle (modulo 97), dans l’ordre de création. */
    public static function matricule(int $idAssure): string {
        $numero = self::MATRICULE_BASE + $idAssure;
        return sprintf('%08d-%02d', $numero, 97 - ($numero % 97));
    }

    public function citoyen(int $id): ?array { return $this->one('SELECT * FROM assure_social WHERE id_citoyen=?',[$id]); }
    public function tous(): array {
        return $this->all("SELECT a.*,c.nom,c.prenom,c.email FROM assure_social a JOIN citoyen c ON c.id_citoyen=a.id_citoyen
            ORDER BY FIELD(a.statut_dossier,'EN_ATTENTE','A_COMPLETER','VALIDE','REFUSE'),a.id_assure DESC LIMIT 500");
    }

    /** Range les fichiers envoyés par champ ; $requis exige les pièces obligatoires. */
    private function piecesEnvoyees(array $uploads, bool $requis): array {
        $pieces = [];
        foreach (self::PIECES as $champ=>$regle) {
            $fichiers = DocumentCNAMController::normaliser($uploads[$champ] ?? []);
            if (count($fichiers) > $regle['max']) throw new DomainException('Trop de fichiers pour une même pièce (' . $regle['max'] . ' au maximum).',422);
            if ($requis && $regle['obligatoire'] && !$fichiers)
                throw new DomainException($regle['type']==='DOSSIER_CIN'
                    ? 'Ajoutez la copie de votre carte d’identité nationale.'
                    : 'Ajoutez le justificatif de votre situation professionnelle (attestation de travail, de pension ou d’affiliation).',422);
            if ($fichiers) $pieces[$regle['type']] = $fichiers;
        }
        return $pieces;
    }

    private function stockerPieces(DocumentCNAMController $documents, array $pieces, array &$stockes): array {
        $parType = [];
        foreach ($pieces as $type=>$fichiers) {
            $parType[$type] = $documents->stocker($fichiers,$type);
            array_push($stockes, ...$parType[$type]);
        }
        return $parType;
    }

    public function enregistrer(int $citoyen, array $data, array $uploads = []): int {
        $stockes = []; $documents = new DocumentCNAMController($this->db);
        try {
            return $this->transaction(function () use ($citoyen,$data,$uploads,$documents,&$stockes) {
                if (!$this->one("SELECT id_citoyen FROM citoyen WHERE id_citoyen=? AND actif=1 AND role='citoyen' FOR UPDATE",[$citoyen]))
                    throw new DomainException('Un compte citoyen actif est nécessaire.',403);
                $existing = $this->citoyen($citoyen);
                $d = CnamValidation::assure($data,$existing===null);
                if ($existing) {
                    $this->execute('UPDATE assure_social SET filiere_soins=?,telephone=?,adresse=? WHERE id_assure=?',
                        [$d['filiere_soins'],$d['telephone'],$d['adresse'],$existing['id_assure']]);
                    return (int)$existing['id_assure'];
                }
                $pieces = $this->piecesEnvoyees($uploads,true);
                // Le matricule définitif dépend de l’identifiant : une valeur provisoire unique le précède.
                $this->execute("INSERT INTO assure_social(id_citoyen,matricule_cnam,filiere_soins,type_activite,telephone,adresse,statut_dossier,date_depot_dossier) VALUES (?,?,?,?,?,?,'EN_ATTENTE',NOW())",
                    [$citoyen,'TMP' . bin2hex(random_bytes(8)),$d['filiere_soins'],$d['type_activite'],$d['telephone'],$d['adresse']]);
                $id = (int)$this->db->lastInsertId();
                $this->execute('UPDATE assure_social SET matricule_cnam=? WHERE id_assure=?',[self::matricule($id),$id]);
                // Le titulaire attend, comme le dossier, la vérification de la CNAM.
                $this->execute("INSERT INTO beneficiaire(id_assure,nom,prenom,date_naissance,lien_parente,statut_validation) VALUES (?,?,?,?,'SOI','EN_ATTENTE')",
                    [$id,$d['nom'],$d['prenom'],$d['date_naissance']]);
                $titulaire = (int)$this->db->lastInsertId();
                foreach ($this->stockerPieces($documents,$pieces,$stockes) as $fichiers) $documents->attacher($titulaire,null,$fichiers);
                CnamHistoriqueController::noter($this->db,$id,'DOSSIER_DEPOSE',['matricule'=>self::matricule($id),'pieces'=>array_keys($pieces)],$citoyen,$titulaire);
                return $id;
            });
        } catch (PDOException $e) {
            DocumentCNAMController::effacerFichiers($stockes);
            if (($e->errorInfo[1]??0)===1062) throw new DomainException('Ce dossier CNAM existe déjà.',409,$e);
            throw $e;
        } catch (Throwable $e) { DocumentCNAMController::effacerFichiers($stockes); throw $e; }
    }

    /** Le citoyen ajoute les pièces demandées : le dossier repart en vérification. */
    public function completer(int $citoyen, array $uploads): void {
        $stockes = []; $documents = new DocumentCNAMController($this->db);
        try {
            $this->transaction(function () use ($citoyen,$uploads,$documents,&$stockes) {
                $a = $this->one('SELECT * FROM assure_social WHERE id_citoyen=? FOR UPDATE',[$citoyen]);
                if (!$a) throw new DomainException('Créez d’abord votre dossier CNAM.',422);
                if ($a['statut_dossier']!=='A_COMPLETER') throw new DomainException('Votre dossier n’attend aucune pièce complémentaire.',409);
                $pieces = $this->piecesEnvoyees($uploads,false);
                if (!$pieces) throw new DomainException('Ajoutez au moins une pièce pour compléter votre dossier.',422);
                $titulaire = $this->one("SELECT id_beneficiaire FROM beneficiaire WHERE id_assure=? AND lien_parente='SOI'",[$a['id_assure']]);
                if (!$titulaire) throw new DomainException('Le titulaire du dossier est introuvable.',409);
                foreach ($this->stockerPieces($documents,$pieces,$stockes) as $fichiers) $documents->attacher((int)$titulaire['id_beneficiaire'],null,$fichiers);
                $this->execute("UPDATE assure_social SET statut_dossier='EN_ATTENTE',date_depot_dossier=NOW() WHERE id_assure=?",[$a['id_assure']]);
                CnamHistoriqueController::noter($this->db,(int)$a['id_assure'],'DOSSIER_COMPLETE',['pieces'=>array_keys($pieces)],$citoyen);
            });
        } catch (Throwable $e) { DocumentCNAMController::effacerFichiers($stockes); throw $e; }
    }

    /** Décision de l’agent : valider, demander des pièces ou refuser. */
    public function decider(int $idAssure, string $statut, mixed $motif, ?int $agent = null): array {
        if (!in_array($statut,['VALIDE','A_COMPLETER','REFUSE'],true)) throw new DomainException('Choisissez une décision proposée.',422);
        $motif = is_string($motif) ? trim($motif) : '';
        if ($statut!=='VALIDE') {
            $motif = CnamValidation::text($motif,$statut==='A_COMPLETER' ? 'La liste des pièces à compléter' : 'Le motif du refus',500);
            if (mb_strlen($motif) < 3) throw new DomainException('Expliquez la décision en 3 caractères au moins.',422);
        } elseif ($motif!=='') $motif = CnamValidation::text($motif,'Le commentaire',500);
        return $this->transaction(function () use ($idAssure,$statut,$motif,$agent) {
            $a = $this->one('SELECT * FROM assure_social WHERE id_assure=? FOR UPDATE',[$idAssure]);
            if (!$a) throw new DomainException('Dossier introuvable.',404);
            if (!in_array($a['statut_dossier'],['EN_ATTENTE','A_COMPLETER'],true)) throw new DomainException('Ce dossier a déjà été traité.',409);
            $this->execute('UPDATE assure_social SET statut_dossier=?,motif_dossier=?,date_decision_dossier=NOW() WHERE id_assure=?',
                [$statut,$motif!=='' ? $motif : null,$idAssure]);
            if ($statut!=='A_COMPLETER')
                $this->execute("UPDATE beneficiaire SET statut_validation=? WHERE id_assure=? AND lien_parente='SOI'",[$statut,$idAssure]);
            CnamHistoriqueController::noter($this->db,$idAssure,'DOSSIER_' . $statut,$motif!=='' ? ['motif'=>$motif] : [],$agent);
            return $a;
        });
    }

    /** Message dans la bulle Aslema du citoyen ; une panne de notification n’annule pas la décision. */
    private function notifierDecision(array $a, string $statut, string $motif): void {
        try {
            [$tf,$ta,$xf,$xa] = match ($statut) {
                'VALIDE' => ['Dossier CNAM validé','تمّت المصادقة على ملفّك',
                    'Votre dossier CNAM ' . $a['matricule_cnam'] . ' est validé. Vous pouvez ajouter vos bénéficiaires et demander vos remboursements.',
                    'تمّت المصادقة على ملفّك ' . $a['matricule_cnam'] . '. يمكنك الآن إضافة المستفيدين وطلب استرجاع المصاريف.'],
                'A_COMPLETER' => ['Dossier CNAM à compléter','ملفّك يحتاج إلى استكمال',
                    'La CNAM demande des pièces pour votre dossier : ' . $motif,'يطلب الصندوق وثائق لملفّك: ' . $motif],
                default => ['Dossier CNAM refusé','تمّ رفض ملفّك',
                    'Votre dossier CNAM est refusé : ' . $motif,'تمّ رفض ملفّك لدى الصندوق: ' . $motif],
            };
            $this->execute('INSERT IGNORE INTO chatbot_notification (id_citoyen,cle,module,titre_fr,titre_ar,texte_fr,texte_ar,page) VALUES (?,?,?,?,?,?,?,?)',
                [(int)$a['id_citoyen'],'dossier-cnam:' . $a['id_assure'] . ':' . date('YmdHis'),'cnam',$tf,$ta,mb_substr($xf,0,1600),mb_substr($xa,0,1600),'mon-dossier']);
        } catch (Throwable $e) { error_log('Notification du dossier CNAM non envoyée : ' . get_class($e)); }
    }

    public function dossier(): void {
        $user = exigerRole(['citoyen']);

        $dossier = $this->citoyen($user['id']);
        $old = $_POST ?: ($dossier ?? []);
        if ($dossier===null) $old += ['nom'=>$user['nom'],'prenom'=>$user['prenom']];
        $erreurs = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $completer = ($_POST['action'] ?? '') === 'completer';
            try {
                if ($completer) {
                    $this->completer($user['id'],$_FILES);
                    $message = tr('Vos pièces sont transmises. La CNAM vérifie à nouveau votre dossier.','تمّ إرسال وثائقك. يعيد الصندوق دراسة ملفّك.');
                } else {
                    $this->enregistrer($user['id'],$_POST,$_FILES);
                    $message = $dossier ? tr('Votre dossier CNAM est enregistré.','تمّ حفظ ملفّك لدى الصندوق.')
                        : tr('Votre dossier est transmis à la CNAM. Vous serez notifié après la vérification de vos pièces.','تمّ إرسال ملفّك إلى الصندوق. سيصلك إشعار بعد التثبت من وثائقك.');
                }
                $_SESSION['flash'] = ['type'=>'success','message'=>$message];
                header('Location: index.php?page=mon-dossier',true,303); exit;
            } catch (DomainException $e) { $erreurs[] = $e->getMessage(); http_response_code($e->getCode() ?: 422); }
            catch (Throwable $e) { error_log('Dossier CNAM indisponible : ' . get_class($e)); $erreurs[] = tr('Le dossier n’a pas pu être enregistré. Réessayez plus tard.','تعذّر حفظ الملف. حاول مجددًا لاحقًا.'); http_response_code(503); }
            $dossier = $this->citoyen($user['id']);
        }
        // lecture seule : le résumé affiché en tête du dossier
        require_once __DIR__ . '/DemandeRemboursementController.php';
        $beneficiaires = $dossier ? (new BeneficiaireController())->duCitoyen($user['id']) : [];
        $demandes = $dossier ? (new DemandeRemboursementController())->duCitoyen($user['id']) : [];
        $pieces = $dossier ? ((new DocumentCNAMController())->pourDossiers([(int)$dossier['id_assure']])[(int)$dossier['id_assure']] ?? []) : [];
        $jauge = null;
        if ($dossier && ($dossier['statut_dossier'] ?? 'VALIDE') === 'VALIDE') {
            require_once __DIR__ . '/CnamCalculController.php';
            try { $jauge = (new CnamCalculController($this->db))->jauge((int)$dossier['id_assure']); }
            catch (Throwable $e) { error_log('Jauge du plafond CNAM indisponible : ' . get_class($e)); }
        }
        $historique = [];
        if ($dossier) {
            try { $historique = (new CnamHistoriqueController($this->db))->chronologie((int)$dossier['id_assure'],false); }
            catch (Throwable $e) { error_log('Historique du dossier CNAM indisponible : ' . get_class($e)); }
        }
        $this->renderFront('cnam/monDossier',['title'=>tr('Mon dossier CNAM','ملفي لدى الصندوق'),'currentPage'=>'mon-dossier',
            'dossier'=>$dossier,'old'=>$old,'erreurs'=>$erreurs,'resumeBeneficiaires'=>$beneficiaires,'resumeDemandes'=>$demandes,'piecesDossier'=>$pieces,'jauge'=>$jauge,
            'historique'=>$historique]);
    }

    public function assures(): void {
        $this->utilisateurCNAM();
        $assures = $this->tous();
        $this->renderBack('cnam/assures',['title'=>'Dossiers assurés · CNAM','currentPage'=>'admin-assures',
            'assures'=>$assures,'piecesParDossier'=>(new DocumentCNAMController())->pourDossiers(array_column($assures,'id_assure'))]);
    }

    public function traiterDecision(): void {
        $agent = $this->utilisateurCNAM();
        $retour = 'index.php?page=admin-assures';
        try {
            $id = CnamValidation::id($_POST['id_assure'] ?? null);
            $statut = is_string($_POST['statut'] ?? null) ? $_POST['statut'] : '';
            $a = $this->decider($id,$statut,$_POST['motif'] ?? '',(int)$agent['id']);
            $motif = is_string($_POST['motif'] ?? null) ? trim($_POST['motif']) : '';
            $this->notifierDecision($a,$statut,$motif);
            auditEvenement('CNAM_DOSSIER', 'Dossier ' . $a['matricule_cnam'] . ' : ' . $statut . '.');
            $_SESSION['flash'] = ['type'=>'success','message'=>match ($statut) {
                'VALIDE' => 'Le dossier ' . $a['matricule_cnam'] . ' est validé.',
                'A_COMPLETER' => 'Le citoyen est invité à compléter le dossier ' . $a['matricule_cnam'] . '.',
                default => 'Le dossier ' . $a['matricule_cnam'] . ' est refusé.',
            }];
        } catch (DomainException $e) { $_SESSION['flash'] = ['type'=>'danger','message'=>$e->getMessage()]; }
        header('Location: ' . $retour,true,303); exit;
    }
}
