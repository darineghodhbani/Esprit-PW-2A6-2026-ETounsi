<?php
declare(strict_types=1);

/*
 * E-Tounsi — données de démonstration du remboursement CNAM par La Poste (développement local uniquement).
 *
 *   php scripts/demo-cnam-poste.php            (re)crée la démonstration : retire d'abord l'ancienne, puis la refait
 *   php scripts/demo-cnam-poste.php --retirer  retire la démonstration et remet les demandes comme seed-cnam-demo.php les a créées
 *
 * Il s'appuie sur les comptes @etounsi.test de scripts/seed-cnam-demo.php (à lancer avant).
 * Les décisions et les mandats passent par les vrais contrôleurs (DecisionCNAMController, MandatPostalController) :
 * les montants viennent du barème, comme sur le site. On obtient un mandat dans chaque état :
 *   - Rim Ben Salah   : un mandat PAYÉ (consultation cardiologue) et un mandat DISPONIBLE au Bureau Ariana (rééducation de Karim)
 *   - Nour Mejri      : un mandat ÉMIS, à mettre à disposition en direct (hospitalisation, hors plafond)
 *   - Mehdi Jlassi    : un mandat EXPIRÉ, à réémettre en direct (analyses)
 *   - Hichem Trabelsi : l'IRM reste « En étude » pour accepter en direct avec le montant proposé
 *   - Yasmine Trabelsi: les soins dentaires restent « Déposée » pour montrer la prise en charge
 * Les mandats et calculs des autres comptes ne sont jamais touchés.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);
chdir($root);
require_once $root . '/config.php';
require_once $root . '/app/i18n.php';
require_once $root . '/app/Controllers/DecisionCNAMController.php';
require_once $root . '/app/Controllers/DocumentCNAMController.php';

const DEMO_DOMAIN = '@etounsi.test';
const NOUVELLE_SOINS = 'Consultation chez le cardiologue (contrôle annuel)';

$db = Database::getConnection();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$q = function (string $sql, array $args = []) use ($db): PDOStatement { $s = $db->prepare($sql); $s->execute($args); return $s; };

/** La demande de démonstration d'un compte @etounsi.test, retrouvée par le prénom du bénéficiaire et la nature des soins. */
$trouver = function (string $login, string $prenom, string $soins) use ($q): ?array {
    $r = $q('SELECT d.*, a.id_citoyen FROM demande_remboursement d
            JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire JOIN assure_social a ON a.id_assure = b.id_assure
            JOIN citoyen c ON c.id_citoyen = a.id_citoyen
            WHERE c.email = ? AND b.prenom = ? AND d.nature_soins = ?', [$login . DEMO_DOMAIN, $prenom, $soins])->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
};

$demandes = [
    'karim'   => ['rim.bensalah', 'Karim', 'Rééducation : 10 séances de kinésithérapie'],
    'lunettes'=> ['rim.bensalah', 'Rim', 'Lunettes de vue (monture et verres)'],
    'dentaire'=> ['hichem.trabelsi', 'Yasmine', 'Soins dentaires : détartrage et deux caries'],
    'irm'     => ['hichem.trabelsi', 'Hichem', 'IRM du genou droit'],
    'analyses'=> ['mehdi.jlassi', 'Mehdi', 'Analyses biologiques (bilan lipidique)'],
    'hopital' => ['nour.mejri', 'Nour', 'Hospitalisation de jour (appendicectomie)'],
];
$d = [];
foreach ($demandes as $cle => [$login, $prenom, $soins]) {
    $d[$cle] = $trouver($login, $prenom, $soins);
    if (!$d[$cle]) { fwrite(STDERR, "Demande de démonstration introuvable ($prenom). Lancez d'abord : php scripts/seed-cnam-demo.php\n"); exit(1); }
}

/* ---------- retrait : seulement ce que ce script a ajouté ---------- */
$retirer = function () use ($q, $db, $d, $trouver): void {
    $ids = array_map(static fn($x) => (int) $x['id_demande'], $d);
    $nouvelle = $trouver('rim.bensalah', 'Rim', NOUVELLE_SOINS);
    if ($nouvelle) $ids[] = (int) $nouvelle['id_demande'];
    $in = implode(',', $ids);
    $mandats = $q("SELECT id_mandat, id_citoyen FROM mandat_postal WHERE id_demande IN ($in)")->fetchAll(PDO::FETCH_ASSOC);
    $fichiers = $nouvelle ? $q('SELECT fichier FROM document_cnam WHERE id_demande=?', [(int) $nouvelle['id_demande']])->fetchAll(PDO::FETCH_COLUMN) : [];

    $db->beginTransaction();
    foreach ($mandats as $m) $q('DELETE FROM chatbot_notification WHERE id_citoyen=? AND cle=?', [(int) $m['id_citoyen'], 'mandat:' . $m['id_mandat'] . ':disponible']);
    $q("DELETE FROM mandat_postal WHERE id_demande IN ($in)");
    $q("DELETE FROM cnam_calcul WHERE id_demande IN ($in)");
    if ($nouvelle) {
        $q('DELETE FROM decision_cnam WHERE id_demande=?', [(int) $nouvelle['id_demande']]);
        $q('DELETE FROM document_cnam WHERE id_demande=?', [(int) $nouvelle['id_demande']]);
        $q('DELETE FROM demande_remboursement WHERE id_demande=?', [(int) $nouvelle['id_demande']]);
    }
    // les deux demandes acceptées par la démonstration redeviennent « Déposée », comme dans seed-cnam-demo.php
    foreach (['analyses', 'hopital'] as $cle) {
        $q('DELETE FROM decision_cnam WHERE id_demande=?', [(int) $d[$cle]['id_demande']]);
        $q("UPDATE demande_remboursement SET statut='DEPOSEE', version=2, date_versement=NULL, reference_versement=NULL WHERE id_demande=?", [(int) $d[$cle]['id_demande']]);
    }
    $q("UPDATE demande_remboursement SET id_bareme=NULL, id_bureau_retrait=NULL WHERE id_demande IN ($in)");
    $db->commit();
    foreach ($fichiers as $f) if (preg_match('/^[a-f0-9]{32}\.pdf$/D', (string) $f)) @unlink(DocumentCNAMController::directory() . '/' . $f);
};

$retirer();
if (in_array('--retirer', $argv, true)) { echo "Démonstration CNAM -> Poste retirée.\n"; exit(0); }

$agent = (int) $q("SELECT id_citoyen FROM citoyen WHERE role='admin' AND actif=1 ORDER BY id_citoyen LIMIT 1")->fetchColumn();
if ($agent < 1) { fwrite(STDERR, "Aucun compte admin actif pour signer les décisions.\n"); exit(1); }

$bareme = function (string $code) use ($q): int {
    $id = (int) $q('SELECT id_bareme FROM cnam_bareme WHERE code=? AND actif=1', [$code])->fetchColumn();
    if ($id < 1) throw new RuntimeException("Barème « $code » absent : appliquez database/cnam-poste.sql.");
    return $id;
};
$bureau = function (string $nom) use ($q): int {
    $id = (int) $q('SELECT id_bureau FROM bureau_postal WHERE nom=?', [$nom])->fetchColumn();
    if ($id < 1) throw new RuntimeException("Bureau « $nom » introuvable.");
    return $id;
};
$choisir = fn(array $dem, string $code, string $nomBureau) =>
    $q('UPDATE demande_remboursement SET id_bareme=?, id_bureau_retrait=? WHERE id_demande=?', [$bareme($code), $bureau($nomBureau), (int) $dem['id_demande']]);
$version = fn(int $id): int => (int) $q('SELECT version FROM demande_remboursement WHERE id_demande=?', [$id])->fetchColumn();

$calculs = new CnamCalculController($db);
$decisions = new DecisionCNAMController($db);
$mandats = new MandatPostalController($db);
$prises = new DemandeRemboursementController($db);

/** Prise en charge (si déposée) puis acceptation au montant proposé par le barème : le site émet alors le mandat. */
$accepter = function (int $id, string $motif) use ($q, $calculs, $decisions, $prises, $version, $agent): string {
    $statut = (string) $q('SELECT statut FROM demande_remboursement WHERE id_demande=?', [$id])->fetchColumn();
    if ($statut === 'DEPOSEE') $prises->prendreEnChargeDemande($id, $version($id));
    $calcul = $calculs->proposer($id);
    if ($calcul === null) throw new RuntimeException("Pas de calcul pour la demande $id.");
    $montant = (string) $calcul['montant_propose'];
    $decisions->enregistrer($agent, $id, $version($id), ['resultat' => 'ACCEPTEE', 'motif' => $motif, 'montant_accorde' => $montant]);
    return $montant;
};
$mandatDe = fn(int $id): int => (int) $q("SELECT id_mandat FROM mandat_postal WHERE id_demande=? ORDER BY id_mandat DESC LIMIT 1", [$id])->fetchColumn();

$pdf = function (string $titre): string {
    $text = 'BT /F1 14 Tf 60 760 Td (' . addcslashes($titre, '()\\') . ') Tj ET BT /F1 10 Tf 60 735 Td (Document de demonstration E-Tounsi - aucune valeur reelle.) Tj ET';
    $objs = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length ' . strlen($text) . " >>\nstream\n" . $text . "\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
    $out = "%PDF-1.4\n"; $offsets = [];
    foreach ($objs as $i => $o) { $offsets[] = strlen($out); $out .= ($i + 1) . " 0 obj\n$o\nendobj\n"; }
    $xref = strlen($out);
    $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $off) $out .= sprintf("%010d 00000 n \n", $off);
    return $out . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
};

try {
    /* 1. Les choix du citoyen (type de soins + bureau de retrait) sur les demandes existantes */
    $q('UPDATE demande_remboursement SET id_bureau_retrait=? WHERE id_demande=?', [$bureau('Bureau Ariana'), (int) $d['karim']['id_demande']]); // ancienne décision à 80 % : pas de barème
    $choisir($d['lunettes'], 'lunettes', 'Bureau Tunis Centre');
    $choisir($d['dentaire'], 'dentaire', 'Bureau Sfax Ville');
    $choisir($d['irm'], 'imagerie_lourde', 'Bureau Sfax Ville');
    $choisir($d['analyses'], 'analyses', 'Bureau Central Tunis');
    $choisir($d['hopital'], 'hospitalisation', 'Bureau Nabeul Ville');

    /* 2. Rim : le mandat de la rééducation de Karim (déjà acceptée) attend au guichet d'Ariana */
    $idKarim = (int) $d['karim']['id_demande'];
    $db->beginTransaction();
    $mandats->emettre($idKarim, $agent);
    $db->commit();
    $mandats->mettreADisposition($mandatDe($idKarim));

    /* 3. Rim : une consultation chez le cardiologue, remboursée par mandat (parcours complet jusqu'au paiement) */
    $soi = (int) $q("SELECT b.id_beneficiaire FROM beneficiaire b JOIN assure_social a ON a.id_assure=b.id_assure JOIN citoyen c ON c.id_citoyen=a.id_citoyen
            WHERE c.email=? AND b.lien_parente='SOI'", ['rim.bensalah' . DEMO_DOMAIN])->fetchColumn();
    $q("INSERT INTO demande_remboursement (id_beneficiaire, reference, date_soins, nature_soins, id_bareme, id_bureau_retrait, date_depot, montant_demande, statut, version, creation_token)
        VALUES (?,?,?,?,?,?,?,?, 'DEPOSEE', 2, ?)",
        [$soi, 'CNAM-2026-' . strtoupper(bin2hex(random_bytes(6))), '2026-11-12', NOUVELLE_SOINS, $bareme('consultation_specialiste'),
         $bureau('Bureau Tunis Centre'), '2026-11-14 10:20:00', '80.000', bin2hex(random_bytes(16))]);
    $idCardio = (int) $db->lastInsertId();
    $bytes = $pdf('Facture - Dr Ben Romdhane, cardiologue');
    $fichier = bin2hex(random_bytes(16)) . '.pdf';
    file_put_contents(DocumentCNAMController::directory() . '/' . $fichier, $bytes);
    $q("INSERT INTO document_cnam (id_beneficiaire, id_demande, type_document, fichier, nom_original, mime, taille, date_ajout) VALUES (?,?, 'JUSTIFICATIF', ?, 'facture-cardiologue.pdf', 'application/pdf', ?, '2026-11-14 10:18:00')",
        [$soi, $idCardio, $fichier, strlen($bytes)]);
    $accepter($idCardio, 'Consultation de spécialiste : tarif conventionnel 60 DT, remboursé à 70 %.');
    $idMandat = $mandatDe($idCardio);
    $mandats->mettreADisposition($idMandat);
    $mandats->payer($idMandat, $agent);

    /* 4. Nour : hospitalisation acceptée, mandat émis (à mettre à disposition pendant la soutenance) */
    $accepter((int) $d['hopital']['id_demande'], 'Hospitalisation prise en charge à 100 %, hors plafond annuel.');

    /* 5. Mehdi : mandat non retiré dans les 30 jours, donc expiré (à réémettre pendant la soutenance) */
    $idAnalyses = (int) $d['analyses']['id_demande'];
    $accepter($idAnalyses, 'Analyses biologiques remboursées à 75 %.');
    $idMandat = $mandatDe($idAnalyses);
    $mandats->mettreADisposition($idMandat);
    // on recule les dates pour que le délai de retrait soit dépassé, comme un mandat d'octobre jamais retiré
    $q("UPDATE decision_cnam SET date_decision = NOW() - INTERVAL 38 DAY WHERE id_demande=? AND resultat='ACCEPTEE'", [$idAnalyses]);
    $q("UPDATE cnam_calcul SET date_calcul = NOW() - INTERVAL 38 DAY WHERE id_demande=?", [$idAnalyses]);
    $q("UPDATE mandat_postal SET date_emission = NOW() - INTERVAL 38 DAY, date_disponible = NOW() - INTERVAL 36 DAY,
            date_limite = CURDATE() - INTERVAL 6 DAY WHERE id_mandat=?", [$idMandat]);
    $mandats->expirer($idMandat);
} catch (Throwable $e) {
    if ($db->inTransaction()) $db->rollBack();
    fwrite(STDERR, 'Échec : ' . $e->getMessage() . "\nRelancez le script : il retire d'abord ce qu'il a créé.\n");
    exit(1);
}

echo "Démonstration CNAM -> Poste prête.\n";
foreach ($q("SELECT m.numero, m.statut, m.montant, bp.nom AS bureau, c.prenom, c.nom FROM mandat_postal m
        JOIN bureau_postal bp ON bp.id_bureau=m.id_bureau JOIN citoyen c ON c.id_citoyen=m.id_citoyen
        WHERE c.email LIKE ? ORDER BY m.id_mandat", ['%' . DEMO_DOMAIN]) as $m) {
    printf("  %-18s %-10s %9s DT  %-20s %s %s\n", $m['numero'], $m['statut'], $m['montant'], $m['bureau'], $m['prenom'], $m['nom']);
}
