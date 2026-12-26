<?php
declare(strict_types=1);

require_once __DIR__ . '/CnamController.php';
require_once __DIR__ . '/../Models/DocumentCNAM.php';
require_once __DIR__ . '/../Models/RelationMunicipaliteCNAM.php';

final class DocumentCNAMController extends CnamController {
    private const MIMES = ['pdf'=>'application/pdf','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg'];
    public static function directory(): string {
        $project = dirname(__DIR__,2);
        $dir = getenv('CNAM_STORAGE_DIR') ?: dirname($project) . '/' . basename($project) . '-private/cnam';
        if (!is_dir($dir) && !mkdir($dir,0700,true) && !is_dir($dir)) throw new RuntimeException('Stockage CNAM indisponible.');
        $dir = realpath($dir);
        if (!$dir || str_starts_with($dir . '/',realpath($project) . '/')) throw new RuntimeException('Le stockage CNAM doit être hors de la racine web.');
        chmod($dir,0700);
        return $dir;
    }
    public static function normaliser(array $upload): array {
        if (!isset($upload['error'])) return [];
        if (!is_array($upload['error'])) return $upload['error'] === UPLOAD_ERR_NO_FILE ? [] : [$upload];
        $files = [];
        foreach ($upload['error'] as $i=>$error) {
            if ($error === UPLOAD_ERR_NO_FILE) continue;
            $file = [];
            foreach (['name','tmp_name','error','size'] as $key) $file[$key] = $upload[$key][$i]??null;
            $files[] = $file;
        }
        return $files;
    }
    public function stocker(array $files, string $type): array {
        if (count($files) > 5) throw new DomainException('Ajoutez cinq justificatifs au maximum par envoi.',422);
        $valid = []; $total = 0;
        foreach ($files as $f) {
            if (($f['error']??null) !== UPLOAD_ERR_OK || !is_string($f['tmp_name']??null) || !is_uploaded_file($f['tmp_name']))
                throw new DomainException('Un justificatif n’a pas été transmis correctement.',422);
            $size = filesize($f['tmp_name']); $total += $size;
            $ext = is_string($f['name']??null) ? strtolower(pathinfo($f['name'],PATHINFO_EXTENSION)) : '';
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if ($size < 1 || $size > 5*1024*1024 || $total > 15*1024*1024 || (self::MIMES[$ext]??null) !== $mime)
                throw new DomainException('Justificatif refusé : PDF, PNG ou JPEG, 5 Mo par fichier et 15 Mo par envoi.',422);
            if ($ext !== 'pdf') {
                $dimensions = @getimagesize($f['tmp_name']);
                if (!$dimensions || $dimensions[0]*$dimensions[1] > 40000000) throw new DomainException('Image illisible ou trop grande.',422);
            } else {
                $fp = fopen($f['tmp_name'],'rb'); $head = fread($fp,8); fseek($fp,max(0,$size-1024)); $tail = stream_get_contents($fp); fclose($fp);
                if (!str_starts_with($head,'%PDF-') || !str_contains($tail,'%%EOF')) throw new DomainException('Le document PDF est incomplet.',422);
            }
            $name = mb_substr(preg_replace('/[\x00-\x1f\x7f]/u','',basename($f['name']))??'justificatif',0,180);
            $valid[] = ['tmp'=>$f['tmp_name'],'fichier'=>bin2hex(random_bytes(16)) . '.' . ($ext==='jpeg'?'jpg':$ext),
                'nom_original'=>$name,'mime'=>$mime,'taille'=>$size,'type_document'=>$type];
        }
        $stored = [];
        try {
            foreach ($valid as $file) {
                $path = self::directory() . '/' . $file['fichier'];
                if (!move_uploaded_file($file['tmp'],$path)) throw new RuntimeException('Échec du stockage privé.');
                chmod($path,0600); unset($file['tmp']); $stored[] = $file;
            }
        } catch (Throwable $e) { self::effacerFichiers($stored); throw $e; }
        return $stored;
    }
    /**
     * Copie PDF de l'extrait de naissance tel que la Municipalité l'a enregistré.
     * L'agent CNAM l'ouvre comme n'importe quel justificatif, sans scan à fournir par le citoyen.
     */
    public function copieExtraitMunicipal(int $documentMunicipal): array {
        require_once __DIR__ . '/../Models/RecuMunicipalPdf.php';
        $m = $this->one('SELECT dm.*, s.libelle, s.frais, p.statut AS paiement_statut, p.reference AS paiement_reference
            FROM municipalite_document d JOIN municipalite_demande dm ON dm.id_demande=d.id_demande JOIN municipalite_service s ON s.id_service=dm.id_service
            LEFT JOIN municipalite_paiement p ON p.id_demande=dm.id_demande WHERE d.id_document=?',[$documentMunicipal]);
        if (!$m) throw new DomainException('Extrait municipal introuvable.',404);
        $pdf = RecuMunicipalPdf::generer($m,json_decode((string)$m['precision_demande'],true) ?: []);
        $fichier = bin2hex(random_bytes(16)) . '.pdf';
        $path = self::directory() . '/' . $fichier;
        if (file_put_contents($path,$pdf) !== strlen($pdf)) { @unlink($path); throw new RuntimeException('Échec du stockage privé.'); }
        chmod($path,0600);
        return [['fichier'=>$fichier,'nom_original'=>'extrait-naissance-DM-' . str_pad((string)$m['id_demande'],5,'0',STR_PAD_LEFT) . '.pdf',
            'mime'=>'application/pdf','taille'=>strlen($pdf),'type_document'=>'RATTACHEMENT']];
    }
    public function attacher(int $beneficiaire, ?int $demande, array $files, ?int $documentMunicipal = null): void {
        foreach ($files as $f) {
            $this->execute('INSERT INTO document_cnam(id_beneficiaire,id_demande,id_document_municipal,type_document,fichier,nom_original,mime,taille) VALUES (?,?,?,?,?,?,?,?)',
                [$beneficiaire,$demande,$documentMunicipal,$f['type_document'],$f['fichier'],$f['nom_original'],$f['mime'],$f['taille']]);
            if ($documentMunicipal !== null) {
                RelationMunicipaliteCNAM::lier($this->db, $documentMunicipal, (int) $this->db->lastInsertId());
            }
        }
    }
    public function lierDernierJustificatifMunicipal(int $beneficiaire, int $documentMunicipal): void {
        $document = $this->one('SELECT id_document FROM document_cnam WHERE id_beneficiaire=? AND id_demande IS NULL AND type_document="RATTACHEMENT" ORDER BY id_document DESC LIMIT 1 FOR UPDATE', [$beneficiaire]);
        if (!$document) throw new DomainException('Ajoutez un justificatif CNAM avant de le relier au document municipal.', 422);
        $this->execute('UPDATE document_cnam SET id_document_municipal=? WHERE id_document=?', [$documentMunicipal, $document['id_document']]);
        RelationMunicipaliteCNAM::lier($this->db, $documentMunicipal, (int) $document['id_document']);
    }
    public static function effacerFichiers(array $files): void {
        foreach ($files as $f) if (preg_match('/^[a-f0-9]{32}\.(pdf|png|jpg)$/D',$f['fichier']??'')) {
            $path = self::directory() . '/' . $f['fichier']; if (is_file($path)) unlink($path);
        }
    }
    public function beneficiaire(int $id): array { return $this->all("SELECT d.*,m.type_document AS municipal_type_document,m.statut AS municipal_statut FROM document_cnam d LEFT JOIN municipalite_document m ON m.id_document=d.id_document_municipal WHERE d.id_beneficiaire=? AND d.id_demande IS NULL AND d.type_document NOT LIKE 'DOSSIER\\_%' ORDER BY d.id_document",[$id]); }
    /** Pièces d’ouverture des dossiers (CIN, activité…), rangées par assuré. */
    public function pourDossiers(array $ids): array {
        $ids=array_values(array_unique(array_filter(array_map('intval',$ids),static fn($id)=>$id>0)));
        if (!$ids) return [];
        $rows=$this->all("SELECT d.*,b.id_assure FROM document_cnam d JOIN beneficiaire b ON b.id_beneficiaire=d.id_beneficiaire
            WHERE b.id_assure IN (".implode(',',array_fill(0,count($ids),'?')).") AND b.lien_parente='SOI' AND d.id_demande IS NULL AND d.type_document LIKE 'DOSSIER\\_%'
            ORDER BY d.id_document",$ids);
        $groupes=[];
        foreach ($rows as $row) $groupes[(int)$row['id_assure']][]=$row;
        return $groupes;
    }
    public function demande(int $id): array { return $this->all('SELECT * FROM document_cnam WHERE id_demande=? ORDER BY id_document',[$id]); }
    public function pourDemandes(array $ids): array { return $this->grouper('id_demande',$ids,false); }
    public function pourBeneficiaires(array $ids): array { return $this->grouper('id_beneficiaire',$ids,true); }
    private function grouper(string $colonne, array $ids, bool $sansDemande): array {
        if (!in_array($colonne,['id_demande','id_beneficiaire'],true)) throw new InvalidArgumentException('Colonne de regroupement invalide.');
        $ids=array_values(array_unique(array_filter(array_map('intval',$ids),static fn($id)=>$id>0)));
        if (!$ids) return [];
        $placeholders=implode(',',array_fill(0,count($ids),'?'));
        $where='WHERE d.'.$colonne.' IN ('.$placeholders.')'.($sansDemande?" AND d.id_demande IS NULL AND d.type_document NOT LIKE 'DOSSIER\\_%'":'');
        $rows=$this->all('SELECT d.*,m.type_document AS municipal_type_document,m.statut AS municipal_statut FROM document_cnam d LEFT JOIN municipalite_document m ON m.id_document=d.id_document_municipal '.$where.' ORDER BY d.id_document',$ids); $groupes=[];
        foreach ($rows as $row) $groupes[(int)$row[$colonne]][]=$row;
        return $groupes;
    }
    public function avecProprietaire(int $id): ?array {
        return $this->one('SELECT d.*,a.id_citoyen FROM document_cnam d JOIN beneficiaire b ON b.id_beneficiaire=d.id_beneficiaire JOIN assure_social a ON a.id_assure=b.id_assure WHERE d.id_document=?',[$id]);
    }

    public function telecharger(): void {
        $user=exigerRole(['citoyen','admin']);
        try { $id=CnamValidation::id($_GET['id']??null); }
        catch (DomainException $e) { http_response_code(400); exit('Identifiant invalide.'); }
        $doc=$this->avecProprietaire($id);
        if (!$doc) { http_response_code(404); exit('Document introuvable.'); }
        if ($user['role']==='citoyen' && (int)$doc['id_citoyen']!==$user['id']) { http_response_code(404); exit('Document introuvable.'); }
        if ($user['role']!=='citoyen') $this->utilisateurCNAM();
        if (!preg_match('/^[a-f0-9]{32}\.(pdf|png|jpg)$/D',$doc['fichier'])) { http_response_code(404); exit('Document introuvable.'); }
        $path=DocumentCNAMController::directory().'/'.$doc['fichier'];
        // justificatifs de démonstration livrés avec database/etounsi-complet.sql (dossier interdit au web)
        if (!is_file($path)) $path=dirname(__DIR__,2).'/database/demo-cnam/'.$doc['fichier'];
        if (!is_file($path) || !is_readable($path)) { http_response_code(404); exit('Document introuvable.'); }
        $nom='justificatif-'.$id.'.'.pathinfo($path,PATHINFO_EXTENSION);
        header('Content-Type: '.$doc['mime']); header('Content-Length: '.filesize($path));
        if (($_GET['voir']??'')==='1') {
            // Ouverture dans le navigateur. Seuls PDF, PNG et JPEG sont acceptés au dépôt ;
            // la politique autorise la visionneuse PDF intégrée mais aucun script ni requête.
            header('Content-Disposition: inline; filename="'.$nom.'"');
            header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; object-src 'self'; frame-ancestors 'none'");
        } else {
            header('Content-Disposition: attachment; filename="'.$nom.'"');
            header("Content-Security-Policy: default-src 'none'; sandbox");
        }
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store'); readfile($path); exit;
    }
}
