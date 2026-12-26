<?php
declare(strict_types=1);

require_once __DIR__ . '/CnamController.php';

/**
 * Historique daté d'un dossier CNAM.
 * Deux sources, sans doublon :
 *  - la table cnam_historique, pour ce qu'aucune autre table ne garde (décisions sur le dossier, pièces ajoutées,
 *    validations des bénéficiaires, prise en charge, chaque dépôt d'une demande) ;
 *  - les tables existantes, relues à l'affichage (décisions sur les demandes, versements, mandats postaux).
 *    Les dossiers créés avant l'historique ont ainsi déjà une chronologie.
 */
class CnamHistoriqueController extends CnamController {
    // Le module enregistre en UTC le dépôt des demandes et les décisions ; les autres dates sont à l'heure de Tunis.
    public static function preparerSchema(PDO $db): void {
        static $pret = false;
        if ($pret) return;
        if (!$db->query("SHOW TABLES LIKE 'cnam_historique'")->fetch()) {
            // Créée hors transaction : une instruction DDL validerait la transaction en cours.
            $db->exec("CREATE TABLE IF NOT EXISTS cnam_historique (
                id_evenement INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                id_assure INT NOT NULL,
                id_beneficiaire INT NULL,
                id_demande INT NULL,
                type VARCHAR(40) NOT NULL,
                detail VARCHAR(1000) NULL,
                id_acteur INT NULL,
                date_evenement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_cnam_historique_assure (id_assure, date_evenement),
                CONSTRAINT fk_cnam_historique_assure FOREIGN KEY (id_assure) REFERENCES assure_social (id_assure) ON DELETE CASCADE,
                CONSTRAINT fk_cnam_historique_acteur FOREIGN KEY (id_acteur) REFERENCES citoyen (id_citoyen) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
        $pret = true;
    }

    /** Note un événement. Une panne de l'historique ne bloque jamais l'action métier. */
    public static function noter(PDO $db, int $idAssure, string $type, array $detail = [], ?int $acteur = null, ?int $beneficiaire = null, ?int $demande = null): void {
        try {
            $db->prepare('INSERT INTO cnam_historique (id_assure, id_beneficiaire, id_demande, type, detail, id_acteur) VALUES (?,?,?,?,?,?)')
               ->execute([$idAssure, $beneficiaire, $demande, $type, $detail ? json_encode($detail, JSON_UNESCAPED_UNICODE) : null, $acteur]);
        } catch (Throwable $e) { error_log('Historique CNAM non enregistré : ' . get_class($e)); }
    }

    /** Assuré d'un bénéficiaire ou d'une demande, pour noter depuis les autres contrôleurs. */
    public static function assureDe(PDO $db, ?int $beneficiaire = null, ?int $demande = null): ?int {
        if ($demande !== null) {
            $q = $db->prepare('SELECT b.id_assure FROM demande_remboursement d JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire WHERE d.id_demande = ?');
            $q->execute([$demande]);
        } else {
            $q = $db->prepare('SELECT id_assure FROM beneficiaire WHERE id_beneficiaire = ?');
            $q->execute([$beneficiaire]);
        }
        $id = $q->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /**
     * Chronologie du dossier, du plus récent au plus ancien.
     * $admin : l'agent voit le nom de chaque acteur ; le citoyen voit « Vous », « Agent CNAM » ou « Guichet La Poste ».
     */
    public function chronologie(int $idAssure, bool $admin): array {
        $ar = !$admin && function_exists('et_lang') && et_lang() === 'ar';
        $t = fn(string $fr, string $arabe) => $ar ? $arabe : $fr;
        $noms = [];
        $nom = function (?int $id, string $role) use (&$noms, $admin, $t): string {
            if (!$admin) return match ($role) { 'citoyen' => $t('Vous', 'أنت'), 'poste' => $t('Guichet La Poste', 'شبّاك البريد'), default => $t('Agent CNAM', 'عون الكنام') };
            if ($id === null) return match ($role) { 'citoyen' => 'Assuré', 'poste' => 'Guichet La Poste', default => 'Agent CNAM' };
            if (!array_key_exists($id, $noms)) {
                $u = $this->one('SELECT prenom, nom, role FROM citoyen WHERE id_citoyen = ?', [$id]);
                $noms[$id] = $u ? trim($u['prenom'] . ' ' . $u['nom']) . ($u['role'] === 'citoyen' ? ' (assuré)' : '') : 'Compte supprimé';
            }
            return $noms[$id];
        };
        $citoyen = (int) ($this->one('SELECT id_citoyen FROM assure_social WHERE id_assure = ?', [$idAssure])['id_citoyen'] ?? 0);
        $lien = fn(?string $code) => $code ? mb_strtolower(cnam_lien_label($code)) : '';
        $evenements = [];
        // Le serveur MySQL tourne en UTC : les dates et heures sont ramenées à l'heure de Tunis.
        // Une date seule (versement, échéance d'un mandat) reste ce jour-là, sans heure affichée.
        $ajouter = function (string $date, bool $utc, string $type, string $titre, ?string $detail, string $acteur, string $ton) use (&$evenements) {
            $tz = new DateTimeZone('Africa/Tunis');
            $heure = strlen($date) > 10;
            $d = $heure ? (new DateTimeImmutable($date, new DateTimeZone('UTC')))->setTimezone($tz) : new DateTimeImmutable($date . ' 23:59:59', $tz);
            $evenements[] = ['date' => $d, 'heure' => $heure, 'n' => count($evenements), 'type' => $type, 'titre' => $titre, 'detail' => $detail, 'acteur' => $acteur, 'ton' => $ton];
        };

        // 1. Événements notés au fil de l'eau.
        $notes = $this->all('SELECT * FROM cnam_historique WHERE id_assure = ? ORDER BY date_evenement, id_evenement', [$idAssure]);
        $deposees = []; $dossierNote = false;
        foreach ($notes as $n) {
            $x = json_decode((string) $n['detail'], true) ?: [];
            $qui = $nom($n['id_acteur'] !== null ? (int) $n['id_acteur'] : null, (int) $n['id_acteur'] === $citoyen ? 'citoyen' : 'cnam');
            $personne = trim(($x['prenom'] ?? '') . ' ' . ($x['nom'] ?? ''));
            $motif = isset($x['motif']) && $x['motif'] !== '' ? $x['motif'] : null;
            switch ($n['type']) {
                case 'DOSSIER_DEPOSE': $dossierNote = true;
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Dossier envoyé à la CNAM', 'تمّ إرسال الملف إلى الصندوق'),
                        isset($x['matricule']) ? $t('Matricule attribué : ', 'رقم الانخراط: ') . $x['matricule'] : null, $qui, 'sent'); break;
                case 'DOSSIER_COMPLETE':
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Pièces complémentaires ajoutées', 'تمّت إضافة وثائق'),
                        isset($x['pieces']) ? implode(', ', array_map('cnam_piece_label', (array) $x['pieces'])) : null, $qui, 'sent'); break;
                case 'DOSSIER_VALIDE':
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Dossier validé', 'تمّت المصادقة على الملف'), $motif, $qui, 'ok'); break;
                case 'DOSSIER_A_COMPLETER':
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Pièces demandées par la CNAM', 'طلب الصندوق وثائق إضافية'), $motif, $qui, 'todo'); break;
                case 'DOSSIER_REFUSE':
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Dossier refusé', 'تمّ رفض الملف'), $motif, $qui, 'off'); break;
                case 'BENEFICIAIRE_DEMANDE':
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Rattachement demandé : ', 'طلب إضافة: ') . $personne,
                        $lien($x['lien'] ?? null) . (!empty($x['municipal']) ? $t(' · acte de naissance de la Municipalité', ' · مضمون ولادة من البلدية') : ''), $qui, 'sent'); break;
                case 'BENEFICIAIRE_VALIDE':
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Bénéficiaire validé : ', 'تمّت المصادقة على المستفيد: ') . $personne, $lien($x['lien'] ?? null), $qui, 'ok'); break;
                case 'BENEFICIAIRE_REFUSE':
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Rattachement refusé : ', 'رُفض طلب الإضافة: ') . $personne, $lien($x['lien'] ?? null), $qui, 'off'); break;
                case 'BENEFICIAIRE_SUPPRIME':
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Bénéficiaire retiré : ', 'تمّ حذف المستفيد: ') . $personne, null, $qui, 'draft'); break;
                case 'DEMANDE_DEPOSEE': $deposees[(int) $n['id_demande']] = true;
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Demande déposée : ', 'تمّ إيداع الطلب: ') . ($x['reference'] ?? ''),
                        trim(($x['nature'] ?? '') . (isset($x['montant']) ? ' · ' . cnam_montant($x['montant']) . ' ' . $t('TND', 'د') : '')), $qui, 'sent'); break;
                case 'DEMANDE_EN_ETUDE':
                    $ajouter($n['date_evenement'], false, $n['type'], $t('Demande prise en charge : ', 'بدأت دراسة الطلب: ') . ($x['reference'] ?? ''), null, $qui, 'study'); break;
            }
        }
        if (!$dossierNote && ($a = $this->one('SELECT matricule_cnam, date_depot_dossier FROM assure_social WHERE id_assure = ?', [$idAssure])) && $a['date_depot_dossier']) {
            $ajouter($a['date_depot_dossier'], false, 'DOSSIER_DEPOSE', $t('Dossier envoyé à la CNAM', 'تمّ إرسال الملف إلى الصندوق'),
                $t('Matricule attribué : ', 'رقم الانخراط: ') . $a['matricule_cnam'], $nom($citoyen, 'citoyen'), 'sent');
        }

        // 2. Ce que les tables du module gardent déjà.
        $demandes = $this->all("SELECT d.id_demande, d.reference, d.statut, d.date_depot, d.nature_soins, d.montant_demande, d.date_versement, d.reference_versement
            FROM demande_remboursement d JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire WHERE b.id_assure = ?", [$idAssure]);
        $refs = array_column($demandes, 'reference', 'id_demande');
        foreach ($demandes as $d) {
            if ($d['statut'] !== 'BROUILLON' && $d['date_depot'] && !isset($deposees[(int) $d['id_demande']])) {
                $ajouter($d['date_depot'], true, 'DEMANDE_DEPOSEE', $t('Demande déposée : ', 'تمّ إيداع الطلب: ') . $d['reference'],
                    $d['nature_soins'] . ' · ' . cnam_montant($d['montant_demande']) . ' ' . $t('TND', 'د'), $nom($citoyen, 'citoyen'), 'sent');
            }
            // Un versement par mandat postal figure déjà avec le mandat payé au guichet.
            if ($d['date_versement'] && $d['reference_versement'] && !str_starts_with((string) $d['reference_versement'], 'MDT-')) {
                $ajouter($d['date_versement'], false, 'VERSEMENT', $t('Remboursement versé : ', 'تمّ صرف المبلغ: ') . $d['reference'],
                    $t('Référence du versement : ', 'مرجع الصرف: ') . $d['reference_versement'], $nom(null, 'cnam'), 'paid');
            }
        }
        if ($refs) {
            $ids = array_keys($refs); $in = implode(',', array_fill(0, count($ids), '?'));
            foreach ($this->all("SELECT * FROM decision_cnam WHERE id_demande IN ($in) ORDER BY id_decision", $ids) as $c) {
                $ref = $refs[(int) $c['id_demande']] ?? '';
                [$titre, $ton] = match ($c['resultat']) {
                    'ACCEPTEE' => [$t('Demande acceptée : ', 'تمّ قبول الطلب: ') . $ref, 'ok'],
                    'REFUSEE' => [$t('Demande refusée : ', 'تمّ رفض الطلب: ') . $ref, 'off'],
                    default => [$t('Demande à compléter : ', 'الطلب يحتاج إلى استكمال: ') . $ref, 'todo'],
                };
                $detail = $c['resultat'] === 'ACCEPTEE' && $c['montant_accorde'] !== null
                    ? $t('Montant accordé : ', 'المبلغ المقبول: ') . cnam_montant($c['montant_accorde']) . ' ' . $t('TND', 'د') . ($c['motif'] ? ' · ' . $c['motif'] : '')
                    : ($c['motif'] ?: null);
                $ajouter($c['date_decision'], true, 'DECISION', $titre, $detail, $nom($c['id_agent'] !== null ? (int) $c['id_agent'] : null, 'cnam'), $ton);
            }
            foreach ($this->all("SELECT m.*, bp.nom AS bureau FROM mandat_postal m JOIN bureau_postal bp ON bp.id_bureau = m.id_bureau WHERE m.id_demande IN ($in) ORDER BY m.id_mandat", $ids) as $m) {
                $montant = cnam_montant($m['montant']) . ' ' . $t('TND', 'د');
                $ajouter($m['date_emission'], false, 'MANDAT_EMIS', $t('Mandat postal émis : ', 'تمّ إصدار الحوالة: ') . $m['numero'],
                    $montant . ' · ' . $m['bureau'], $nom($m['id_agent_emission'] !== null ? (int) $m['id_agent_emission'] : null, 'cnam'), 'sent');
                if ($m['date_disponible']) $ajouter($m['date_disponible'], false, 'MANDAT_DISPONIBLE', $t('Mandat disponible au guichet : ', 'الحوالة متاحة في الشبّاك: ') . $m['numero'],
                    $m['bureau'] . ($m['date_limite'] ? $t(' · à retirer avant le ', ' · تُسحب قبل ') . date('d/m/Y', strtotime($m['date_limite'])) : ''), $nom(null, 'poste'), 'study');
                if ($m['date_paiement']) $ajouter($m['date_paiement'], false, 'MANDAT_PAYE', $t('Mandat payé au guichet : ', 'تمّ صرف الحوالة: ') . $m['numero'],
                    $montant . ' · ' . $m['bureau'], $nom($m['id_agent_paiement'] !== null ? (int) $m['id_agent_paiement'] : null, 'poste'), 'paid');
                if ($m['statut'] === 'EXPIRE' && $m['date_limite']) $ajouter($m['date_limite'], false, 'MANDAT_EXPIRE', $t('Mandat expiré : ', 'انتهت صلاحية الحوالة: ') . $m['numero'],
                    $t('Non retiré dans le délai de 30 jours.', 'لم تُسحب في أجل 30 يومًا.'), $nom(null, 'poste'), 'off');
            }
        }
        usort($evenements, fn($a, $b) => [$b['date'], $b['n']] <=> [$a['date'], $a['n']]);
        return $evenements;
    }

    public function adminDossier(): void {
        $this->utilisateurCNAM();
        $id = $this->idQuery();
        $assure = $id === null ? null : $this->one('SELECT a.*, c.prenom, c.nom, c.email FROM assure_social a JOIN citoyen c ON c.id_citoyen = a.id_citoyen WHERE a.id_assure = ?', [$id]);
        if (!$assure) { http_response_code(404); exit('Dossier introuvable.'); }
        $this->renderBack('cnam/historique', ['title' => 'Historique du dossier ' . $assure['matricule_cnam'] . ' · CNAM', 'currentPage' => 'admin-assures',
            'assure' => $assure, 'evenements' => $this->chronologie($id, true)]);
    }
}
