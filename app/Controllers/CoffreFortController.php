<?php
declare(strict_types=1);

require_once __DIR__ . '/CnamController.php';
require_once __DIR__ . '/MandatPostalController.php';

/**
 * Coffre-fort « Mes documents » : chaque pièce, reçu ou récépissé du citoyen, tous modules confondus.
 * Lecture seule : les liens mènent aux pages existantes de chaque module, qui gardent leurs propres contrôles d'accès.
 */
final class CoffreFortController extends CnamController {
    public const MODULES = ['cnam', 'municipalite', 'finances', 'poste'];

    private function date(?string $valeur): DateTimeImmutable {
        // MySQL enregistre en UTC ; une date seule reste ce jour-là.
        $tz = new DateTimeZone('Africa/Tunis');
        try { return strlen((string) $valeur) > 10 ? (new DateTimeImmutable($valeur, new DateTimeZone('UTC')))->setTimezone($tz) : new DateTimeImmutable($valeur ?: 'now', $tz); }
        catch (Throwable $e) { return new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis')); }
    }
    private static function ko(int $octets): string {
        return $octets >= 1048576 ? number_format($octets / 1048576, 1, ',', ' ') . ' ' . tr('Mo', 'م.ب')
            : max(1, (int) round($octets / 1024)) . ' ' . tr('Ko', 'ك.ب');
    }

    /** Une source en panne (table d'un module modifiée) n'empêche pas d'afficher les autres. */
    private function lire(string $module, callable $source, array &$docs): void {
        try { foreach ($source() as $d) $docs[] = $d + ['module' => $module, 'ouvrir' => null, 'telecharger' => null, 'detail' => '']; }
        catch (Throwable $e) { error_log('Coffre-fort, source ' . $module . ' indisponible : ' . get_class($e)); }
    }

    public function documents(int $citoyen): array {
        $docs = [];
        $this->lire('cnam', function () use ($citoyen) {
            $out = [];
            foreach ($this->all('SELECT d.id_document, d.type_document, d.nom_original, d.taille, d.date_ajout, b.prenom, b.nom, r.reference
                    FROM document_cnam d JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire JOIN assure_social a ON a.id_assure = b.id_assure
                    LEFT JOIN demande_remboursement r ON r.id_demande = d.id_demande WHERE a.id_citoyen = ?', [$citoyen]) as $d) {
                $titre = match (true) {
                    str_starts_with($d['type_document'], 'DOSSIER_') => cnam_piece_label($d['type_document']) . ' · ' . tr('dossier CNAM', 'ملف الصندوق'),
                    $d['type_document'] === 'RATTACHEMENT' => tr('Justificatif du lien', 'ما يثبت صلة القرابة') . ' · ' . $d['prenom'] . ' ' . $d['nom'],
                    default => tr('Justificatif de soins', 'وثيقة العلاج') . ($d['reference'] ? ' · ' . $d['reference'] : ''),
                };
                $out[] = ['titre' => $titre, 'detail' => $d['nom_original'] . ' · ' . self::ko((int) $d['taille']), 'date' => $this->date($d['date_ajout']),
                    'ouvrir' => cnam_doc_url($d, true), 'telecharger' => cnam_doc_url($d, false), 'nature' => tr('Pièce', 'وثيقة')];
            }
            foreach ($this->all('SELECT m.numero, m.montant, m.statut, m.date_emission, bp.nom AS bureau FROM mandat_postal m
                    JOIN bureau_postal bp ON bp.id_bureau = m.id_bureau WHERE m.id_citoyen = ?', [$citoyen]) as $m) {
                $out[] = ['titre' => tr('Mandat postal', 'حوالة بريدية') . ' ' . $m['numero'],
                    'detail' => cnam_montant($m['montant']) . ' ' . tr('TND', 'د') . ' · ' . MandatPostalController::statutLabel($m['statut'], et_lang() === 'ar') . ' · ' . $m['bureau'],
                    'date' => $this->date($m['date_emission']), 'ouvrir' => 'index.php?page=mes-remboursements', 'nature' => tr('Mandat', 'حوالة')];
            }
            return $out;
        }, $docs);
        $this->lire('municipalite', function () use ($citoyen) {
            $out = [];
            foreach ($this->all('SELECT d.id_demande, d.date_depot, d.statut, s.libelle, doc.statut AS doc_statut FROM municipalite_demande d
                    JOIN municipalite_service s ON s.id_service = d.id_service LEFT JOIN municipalite_document doc ON doc.id_demande = d.id_demande
                    WHERE d.id_citoyen = ?', [$citoyen]) as $d) {
                $etat = in_array($d['doc_statut'], ['pret_a_retirer', 'delivre'], true)
                    ? ($d['doc_statut'] === 'delivre' ? tr('document délivré', 'الوثيقة مسلّمة') : tr('document prêt à retirer', 'الوثيقة جاهزة للسحب'))
                    : str_replace('_', ' ', (string) $d['statut']);
                $out[] = ['titre' => tr('Récépissé', 'وصل') . ' DM-' . str_pad((string) $d['id_demande'], 5, '0', STR_PAD_LEFT) . ' · ' . $d['libelle'],
                    'detail' => $etat, 'date' => $this->date($d['date_depot']), 'nature' => tr('Récépissé', 'وصل'),
                    'ouvrir' => 'index.php?page=municipalite-recu&id=' . (int) $d['id_demande'],
                    'telecharger' => 'index.php?page=municipalite-recu-pdf&id=' . (int) $d['id_demande']];
            }
            return $out;
        }, $docs);
        $this->lire('finances', function () use ($citoyen) {
            $out = [];
            foreach ($this->all("SELECT i.id, i.annee, i.montant, i.penalite, p.reference, COALESCE(pp.date_paiement, i.created_at) AS date_recu
                    FROM impot i JOIN propriete p ON p.id = i.id_propriete LEFT JOIN paiement_postal pp ON pp.id_impot = i.id
                    WHERE p.id_citoyen = ? AND i.statut = 'paye'", [$citoyen]) as $i) {
                $out[] = ['titre' => tr('Reçu', 'وصل') . ' REC-' . (int) $i['id'] . ' · ' . tr('impôt', 'أداء') . ' ' . $i['annee'],
                    'detail' => $i['reference'] . ' · ' . cnam_montant((float) $i['montant'] + (float) $i['penalite']) . ' ' . tr('TND', 'د'),
                    'date' => $this->date($i['date_recu']), 'ouvrir' => 'index.php?page=recu-impot&id=' . (int) $i['id'], 'nature' => tr('Reçu', 'وصل')];
            }
            return $out;
        }, $docs);
        $this->lire('poste', function () use ($citoyen) {
            $out = [];
            foreach ($this->all('SELECT id_colis, numero_suivi, statut, type_envoi, COALESCE(date_declaration, created_at) AS date_recu FROM colis WHERE id_citoyen = ?', [$citoyen]) as $c) {
                $out[] = ['titre' => tr('Reçu de dépôt', 'وصل الإيداع') . ' · ' . $c['numero_suivi'],
                    'detail' => trim($c['type_envoi'] . ' · ' . $c['statut'], ' ·'), 'date' => $this->date($c['date_recu']),
                    'ouvrir' => 'index.php?page=recu-colis&id=' . (int) $c['id_colis'], 'nature' => tr('Reçu', 'وصل')];
            }
            return $out;
        }, $docs);
        usort($docs, fn($a, $b) => $b['date'] <=> $a['date']);
        return $docs;
    }

    public function index(): void {
        $user = exigerRole(['citoyen']);
        $tous = $this->documents((int) $user['id']);
        $module = in_array($_GET['module'] ?? '', self::MODULES, true) ? $_GET['module'] : '';
        $q = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']), 0, 80) : '';
        $compteurs = array_fill_keys(self::MODULES, 0);
        foreach ($tous as $d) $compteurs[$d['module']]++;
        $documents = array_values(array_filter($tous, fn($d) => ($module === '' || $d['module'] === $module)
            && ($q === '' || mb_stripos($d['titre'] . ' ' . $d['detail'], $q) !== false)));
        $this->renderFront('cnam/coffre', ['title' => tr('Mes documents', 'وثائقي'), 'currentPage' => 'mes-documents',
            'documents' => $documents, 'total' => count($tous), 'compteurs' => $compteurs, 'module' => $module, 'q' => $q]);
    }
}
