<?php
declare(strict_types=1);

require_once __DIR__ . '/CnamController.php';
require_once __DIR__ . '/../Models/Beneficiaire.php';
require_once __DIR__ . '/DocumentCNAMController.php';

class BeneficiaireController extends CnamController {
    public function documentsMunicipauxDuCitoyen(int $citoyen): array {
        return $this->all("SELECT d.id_document,d.type_document,d.date_depot,d.statut FROM municipalite_document d JOIN municipalite_demande m ON m.id_demande=d.id_demande JOIN municipalite_service s ON s.id_service=m.id_service WHERE m.id_citoyen=? AND s.type_formulaire='naissance' AND d.statut IN ('pret_a_retirer','delivre') ORDER BY d.date_depot DESC,d.id_document DESC",[$citoyen]);
    }
    /** Champs déclarés dans le formulaire municipal de l'extrait (nom, prénom, date de naissance, parents…). */
    private function donneesExtrait(int $documentMunicipal): array {
        $r = $this->one('SELECT m.precision_demande FROM municipalite_document d JOIN municipalite_demande m ON m.id_demande=d.id_demande WHERE d.id_document=?',[$documentMunicipal]);
        $x = $r ? json_decode((string)$r['precision_demande'],true) : null;
        return is_array($x) ? $x : [];
    }
    private static function memeTexte(mixed $a, mixed $b): bool {
        $n = fn($s) => mb_strtolower(trim((string)preg_replace('/\s+/u',' ',(string)$s)));
        return $n($a) !== '' && $n($a) === $n($b);
    }
    private static function memePersonne(string $prenomNom, string $prenom, string $nom): bool {
        return self::memeTexte($prenomNom,$prenom . ' ' . $nom) || self::memeTexte($prenomNom,$nom . ' ' . $prenom);
    }

    /**
     * Extraits de naissance délivrés par la Municipalité au citoyen et pas encore rattachés :
     * le formulaire de rattachement est proposé déjà rempli.
     */
    public function extraitsProposes(int $citoyen): array {
        $moi = $this->one('SELECT prenom, nom FROM citoyen WHERE id_citoyen=?',[$citoyen]) ?? ['prenom'=>'','nom'=>''];
        $deja = $this->duCitoyen($citoyen);
        $lies = array_map('intval',array_column($this->all('SELECT d.id_document_municipal FROM document_cnam d JOIN beneficiaire b ON b.id_beneficiaire=d.id_beneficiaire
            JOIN assure_social a ON a.id_assure=b.id_assure WHERE a.id_citoyen=? AND d.id_document_municipal IS NOT NULL',[$citoyen]),'id_document_municipal'));
        $proposes = [];
        foreach ($this->documentsMunicipauxDuCitoyen($citoyen) as $doc) {
            $id = (int)$doc['id_document'];
            if (in_array($id,$lies,true)) continue;
            $x = $this->donneesExtrait($id);
            $prenom = trim((string)($x['prenom'] ?? '')); $nom = trim((string)($x['nom'] ?? '')); $date = (string)($x['date_naissance'] ?? '');
            if ($prenom === '' || $nom === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)) continue;
            // L'extrait du citoyen lui-même ou d'une personne déjà rattachée n'est pas proposé.
            if (self::memeTexte($prenom,$moi['prenom']) && self::memeTexte($nom,$moi['nom'])) continue;
            foreach ($deja as $b) if (self::memeTexte($prenom,$b['prenom']) && self::memeTexte($nom,$b['nom']) && $b['date_naissance']===$date) continue 2;
            $parent = self::memePersonne((string)($x['pere_nom_prenom'] ?? ''),$moi['prenom'],$moi['nom'])
                || self::memePersonne((string)($x['mere_nom_prenom'] ?? ''),$moi['prenom'],$moi['nom']);
            $titre = fn(string $s) => mb_convert_case($s, MB_CASE_TITLE, 'UTF-8');
            $proposes[] = ['id_document'=>$id,'prenom'=>$titre($prenom),'nom'=>$titre($nom),'date_naissance'=>$date,
                'lieu'=>$titre(trim((string)($x['lieu_naissance'] ?? ''))),'lien'=>$parent ? 'ENFANT' : '','date_depot'=>$doc['date_depot']];
        }
        return $proposes;
    }

    public function duCitoyen(int $citoyen): array {
        return $this->all('SELECT b.* FROM beneficiaire b JOIN assure_social a ON a.id_assure=b.id_assure WHERE a.id_citoyen=? ORDER BY b.id_beneficiaire',[$citoyen]);
    }
    public function tous(): array {
        return $this->all('SELECT b.*,a.matricule_cnam FROM beneficiaire b JOIN assure_social a ON a.id_assure=b.id_assure ORDER BY b.id_beneficiaire DESC LIMIT 500');
    }
    public function trouver(int $id): ?array { return $this->one('SELECT * FROM beneficiaire WHERE id_beneficiaire=?',[$id]); }
    public function enregistrer(int $citoyen, ?int $id, array $data, array $files): int {
        $stored = []; $documents = new DocumentCNAMController($this->db);
        try {
            return $this->transaction(function () use ($citoyen,$id,$data,$files,$documents,&$stored) {
                $a = $this->one('SELECT * FROM assure_social WHERE id_citoyen=? FOR UPDATE',[$citoyen]);
                if (!$a) throw new DomainException('Créez d’abord votre dossier CNAM.',422);
                if (($a['statut_dossier'] ?? 'VALIDE') !== 'VALIDE')
                    throw new DomainException('Votre dossier CNAM doit d’abord être validé par la CNAM avant d’y rattacher des bénéficiaires.',409);
                if ($id !== null) {
                    $b = $this->one('SELECT * FROM beneficiaire WHERE id_beneficiaire=? AND id_assure=? FOR UPDATE',[$id,$a['id_assure']]);
                    if (!$b) throw new DomainException('Bénéficiaire introuvable.',404);
                    if ($b['lien_parente']==='SOI' || $b['statut_validation']==='VALIDE') throw new DomainException('Ce bénéficiaire ne peut plus être modifié.',409);
                }
                $d = CnamValidation::beneficiaire($data);
                $documentMunicipal = null;
                if (isset($data['id_document_municipal']) && $data['id_document_municipal'] !== '') {
                    $documentMunicipal = CnamValidation::id($data['id_document_municipal']);
                    $document = $this->one("SELECT d.id_document FROM municipalite_document d JOIN municipalite_demande m ON m.id_demande=d.id_demande JOIN municipalite_service s ON s.id_service=m.id_service WHERE d.id_document=? AND m.id_citoyen=? AND s.type_formulaire='naissance' AND d.statut IN ('pret_a_retirer','delivre') FOR UPDATE",[$documentMunicipal,$citoyen]);
                    if (!$document) throw new DomainException('Choisissez un extrait municipal délivré qui appartient à votre compte.',422);
                    if ($this->one('SELECT id_document FROM document_cnam WHERE id_document_municipal=? AND id_beneficiaire<>? LIMIT 1',[$documentMunicipal,$id ?? 0]))
                        throw new DomainException('Cet extrait de naissance est déjà rattaché à un autre bénéficiaire.',409);
                }
                $stored = $documents->stocker($files,'RATTACHEMENT');
                if (!$stored && $documentMunicipal !== null && ($id===null || !$documents->beneficiaire($id))) {
                    // L'extrait délivré par la Municipalité sert de justificatif quand il désigne bien cette personne.
                    $x = $this->donneesExtrait($documentMunicipal);
                    if (!self::memeTexte($x['prenom'] ?? '',$d['prenom']) || !self::memeTexte($x['nom'] ?? '',$d['nom']) || ($x['date_naissance'] ?? '')!==$d['date_naissance'])
                        throw new DomainException('Le prénom, le nom ou la date de naissance ne correspondent pas à l’extrait choisi. Corrigez-les ou joignez un justificatif.',422);
                    $stored = $documents->copieExtraitMunicipal($documentMunicipal);
                }
                if (!$stored && ($id===null || !$documents->beneficiaire($id)))
                    throw new DomainException('Ajoutez un justificatif de rattachement ou choisissez l’extrait de naissance délivré par la Municipalité.',422);
                if ($id===null) {
                    $this->execute('INSERT INTO beneficiaire(id_assure,nom,prenom,date_naissance,lien_parente) VALUES (?,?,?,?,?)',
                        [$a['id_assure'],$d['nom'],$d['prenom'],$d['date_naissance'],$d['lien_parente']]);
                    $id = (int)$this->db->lastInsertId();
                } else $this->execute("UPDATE beneficiaire SET nom=?,prenom=?,date_naissance=?,lien_parente=?,statut_validation='EN_ATTENTE' WHERE id_beneficiaire=?",
                    [$d['nom'],$d['prenom'],$d['date_naissance'],$d['lien_parente'],$id]);
                $documents->attacher($id,null,$stored,$stored ? $documentMunicipal : null);
                if (!$stored && $documentMunicipal !== null) $documents->lierDernierJustificatifMunicipal($id,$documentMunicipal);
                CnamHistoriqueController::noter($this->db,(int)$a['id_assure'],'BENEFICIAIRE_DEMANDE',
                    ['prenom'=>$d['prenom'],'nom'=>$d['nom'],'lien'=>$d['lien_parente'],'municipal'=>$documentMunicipal !== null],$citoyen,$id);
                return $id;
            });
        } catch (Throwable $e) { DocumentCNAMController::effacerFichiers($stored); throw $e; }
    }
    public function valider(int $id, string $statut, ?int $agent = null): void {
        if (!in_array($statut,['VALIDE','REFUSE'],true)) throw new DomainException('Choisissez une validation proposée.',422);
        $this->transaction(function () use ($id,$statut,$agent) {
            $b = $this->one('SELECT * FROM beneficiaire WHERE id_beneficiaire=? FOR UPDATE',[$id]);
            if (!$b) throw new DomainException('Bénéficiaire introuvable.',404);
            if ($b['statut_validation']!=='EN_ATTENTE') throw new DomainException('Le rattachement a déjà été traité.',409);
            $this->execute('UPDATE beneficiaire SET statut_validation=? WHERE id_beneficiaire=?',[$statut,$id]);
            CnamHistoriqueController::noter($this->db,(int)$b['id_assure'],'BENEFICIAIRE_' . $statut,
                ['prenom'=>$b['prenom'],'nom'=>$b['nom'],'lien'=>$b['lien_parente']],$agent,$id);
        });
    }
    public function supprimerBeneficiaire(int $citoyen, int $id): void {
        $files = $this->transaction(function () use ($citoyen,$id) {
            $b = $this->one('SELECT b.* FROM beneficiaire b JOIN assure_social a ON a.id_assure=b.id_assure WHERE b.id_beneficiaire=? AND a.id_citoyen=? FOR UPDATE',[$id,$citoyen]);
            if (!$b) throw new DomainException('Bénéficiaire introuvable.',404);
            if ($b['lien_parente']==='SOI' || $b['statut_validation']==='VALIDE' || $this->one('SELECT id_demande FROM demande_remboursement WHERE id_beneficiaire=? LIMIT 1',[$id]))
                throw new DomainException('Conservez ce bénéficiaire : il est validé ou lié à un historique.',409);
            $files = (new DocumentCNAMController($this->db))->beneficiaire($id);
            $this->execute('DELETE FROM document_cnam WHERE id_beneficiaire=?',[$id]);
            $this->execute('DELETE FROM beneficiaire WHERE id_beneficiaire=?',[$id]);
            CnamHistoriqueController::noter($this->db,(int)$b['id_assure'],'BENEFICIAIRE_SUPPRIME',['prenom'=>$b['prenom'],'nom'=>$b['nom']],$citoyen);
            return $files;
        });
        DocumentCNAMController::effacerFichiers($files);
    }

    public function liste(): void {
        $user=exigerRole(['citoyen']);
        $liste=$this->duCitoyen($user['id']);
        $documents=(new DocumentCNAMController())->pourBeneficiaires(array_column($liste,'id_beneficiaire'));
        $assure=$this->one('SELECT * FROM assure_social WHERE id_citoyen=?',[$user['id']]);
        $this->renderFront('cnam/beneficiaires',['title'=>tr('Mes bénéficiaires','المستفيدون'),'currentPage'=>'mes-beneficiaires',
            'liste'=>$liste,'documentsParBeneficiaire'=>$documents,'statutDossier'=>$assure ? ($assure['statut_dossier'] ?? 'VALIDE') : null,
            'extraitsProposes'=>$assure && ($assure['statut_dossier'] ?? 'VALIDE')==='VALIDE' ? $this->extraitsProposes($user['id']) : []]);
    }

    public function formulaire(): void {
        $user=exigerRole(['citoyen']);
        $id=$this->idQuery();
        $owned=$this->duCitoyen($user['id']); $old=[];
        if ($id!==null) foreach ($owned as $beneficiaire) if ((int)$beneficiaire['id_beneficiaire']===$id) $old=$beneficiaire;
        if ($id!==null && !$old) { http_response_code(404); exit('Bénéficiaire introuvable.'); }
        $erreurs=[];
        $documentsMunicipaux=$this->documentsMunicipauxDuCitoyen($user['id']);
        // Rattachement proposé depuis un extrait de naissance : le formulaire arrive rempli.
        $extrait=null;
        if ($id===null && isset($_GET['extrait']) && is_string($_GET['extrait']) && ctype_digit($_GET['extrait'])) {
            foreach ($this->extraitsProposes($user['id']) as $p) if ($p['id_document']===(int)$_GET['extrait']) $extrait=$p;
            if ($extrait) $old=['prenom'=>$extrait['prenom'],'nom'=>$extrait['nom'],'date_naissance'=>$extrait['date_naissance'],
                'lien_parente'=>$extrait['lien'],'id_document_municipal'=>$extrait['id_document']];
        }
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            try {
                $idPost=isset($_POST['id_beneficiaire']) && $_POST['id_beneficiaire']!==''?CnamValidation::id($_POST['id_beneficiaire']):null;
                $this->enregistrer($user['id'],$idPost,$_POST,DocumentCNAMController::normaliser($_FILES['justificatifs']??[]));
                $_SESSION['flash']=['type'=>'success','message'=>tr('Votre demande de rattachement est transmise à la CNAM.','تمّ إرسال طلب الإضافة إلى الصندوق.')];
                header('Location: index.php?page=mes-beneficiaires',true,303); exit;
            } catch (DomainException $e) { $erreurs[]=$e->getMessage(); http_response_code($e->getCode()?:422); }
            catch (Throwable $e) { error_log('Rattachement CNAM indisponible : '.get_class($e)); $erreurs[]=tr('Le rattachement n’a pas pu être enregistré.','تعذّر تسجيل الإضافة.'); http_response_code(503); }
            $old=array_merge($old,$_POST);
        }
        $this->renderFront('cnam/beneficiaireForm',['title'=>tr('Ajouter un bénéficiaire','إضافة مستفيد'),'currentPage'=>'beneficiaire-form',
            'old'=>$old,'erreurs'=>$erreurs,'documents'=>$id? (new DocumentCNAMController())->beneficiaire($id):[],'documentsMunicipaux'=>$documentsMunicipaux,'extrait'=>$extrait]);
    }

    public function supprimer(): void {
        $user=exigerRole(['citoyen']);
        try { $this->supprimerBeneficiaire($user['id'],CnamValidation::id($_POST['id_beneficiaire']??null));
            $_SESSION['flash']=['type'=>'success','message'=>tr('Le bénéficiaire a été supprimé.','تمّ حذف المستفيد.')];
        } catch (DomainException $e) { $_SESSION['flash']=['type'=>'danger','message'=>$e->getMessage()]; }
        header('Location: index.php?page=mes-beneficiaires',true,303); exit;
    }

    public function adminListe(): void {
        $this->utilisateurCNAM();
        $liste=$this->tous();
        $documents=(new DocumentCNAMController())->pourBeneficiaires(array_column($liste,'id_beneficiaire'));
        $this->renderBack('cnam/beneficiaires',['title'=>'Bénéficiaires CNAM','currentPage'=>'admin-beneficiaires',
            'liste'=>$liste,'documentsParBeneficiaire'=>$documents,'peutTraiter'=>true]);
    }

    public function traiterValidation(): void {
        $agent=exigerRole(['admin']);
        try { $this->valider(CnamValidation::id($_POST['id_beneficiaire']??null),is_string($_POST['statut']??null)?$_POST['statut']:'',(int)$agent['id']);
            $_SESSION['flash']=['type'=>'success','message'=>'Le rattachement a été traité.'];
        } catch (DomainException $e) { $_SESSION['flash']=['type'=>'danger','message'=>$e->getMessage()]; }
        header('Location: index.php?page=admin-beneficiaires',true,303); exit;
    }
}
