<?php
declare(strict_types=1);

/*
 * E-Tounsi — CNAM demo data (local development only).
 *
 *   php scripts/seed-cnam-demo.php          create the demo accounts and their CNAM files
 *   php scripts/seed-cnam-demo.php --reset  delete them (and only them), then create them again
 *
 * Six citizen accounts on the reserved test domain @etounsi.test cover every
 * case of the CNAM journey: dossiers, bénéficiaires waiting / validated /
 * refused, demandes in all seven statuses, decision histories (à compléter
 * then acceptée), manual payments. The dossier goes through the real
 * AssureSocialController::enregistrer; the rest is written with the same
 * rules the controllers enforce (validated bénéficiaire, ≥1 justificatif
 * before dépôt, payment after acceptance, amount ≤ requested).
 * Logins and passwords: docs/comptes-demo-cnam.md.
 */

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);
chdir($root);
require_once $root . '/config.php';
require_once $root . '/app/i18n.php';
require_once $root . '/app/Controllers/AssureSocialController.php';
require_once $root . '/app/Controllers/DocumentCNAMController.php';

const DEMO_DOMAIN = '@etounsi.test';

$db = Database::getConnection();
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$reset = in_array('--reset', $argv, true);

$q = function (string $sql, array $args = []) use ($db): PDOStatement { $s = $db->prepare($sql); $s->execute($args); return $s; };

/* ---------- reset: only the demo accounts and what hangs off them ---------- */
$existing = $q("SELECT id_citoyen FROM citoyen WHERE email LIKE ?", ['%' . DEMO_DOMAIN])->fetchAll(PDO::FETCH_COLUMN);
if ($existing && !$reset) {
    fwrite(STDERR, "Demo accounts already exist. Run with --reset to recreate them.\n");
    exit(1);
}
if ($existing) {
    $in = implode(',', array_map('intval', $existing));
    $files = $q("SELECT dc.fichier FROM document_cnam dc JOIN beneficiaire b ON b.id_beneficiaire=dc.id_beneficiaire JOIN assure_social a ON a.id_assure=b.id_assure WHERE a.id_citoyen IN ($in)")->fetchAll(PDO::FETCH_COLUMN);
    $db->beginTransaction();
    $q("DELETE dc FROM decision_cnam dc JOIN demande_remboursement d ON d.id_demande=dc.id_demande JOIN beneficiaire b ON b.id_beneficiaire=d.id_beneficiaire JOIN assure_social a ON a.id_assure=b.id_assure WHERE a.id_citoyen IN ($in)");
    $q("DELETE dc FROM document_cnam dc JOIN beneficiaire b ON b.id_beneficiaire=dc.id_beneficiaire JOIN assure_social a ON a.id_assure=b.id_assure WHERE a.id_citoyen IN ($in)");
    $q("DELETE d FROM demande_remboursement d JOIN beneficiaire b ON b.id_beneficiaire=d.id_beneficiaire JOIN assure_social a ON a.id_assure=b.id_assure WHERE a.id_citoyen IN ($in)");
    $q("DELETE b FROM beneficiaire b JOIN assure_social a ON a.id_assure=b.id_assure WHERE a.id_citoyen IN ($in)");
    $q("DELETE FROM assure_social WHERE id_citoyen IN ($in)");
    $q("DELETE FROM citoyen WHERE id_citoyen IN ($in)");
    $db->commit();
    foreach ($files as $f) if (preg_match('/^[a-f0-9]{32}\.pdf$/D', $f)) @unlink(DocumentCNAMController::directory() . '/' . $f);
    echo "Removed " . count($existing) . " demo accounts.\n";
}

$agent = (int) $q("SELECT id_citoyen FROM citoyen WHERE role='admin' AND actif=1 ORDER BY id_citoyen LIMIT 1")->fetchColumn();
if ($agent < 1) { fwrite(STDERR, "No active admin account to sign the decisions.\n"); exit(1); }

/* ---------- helpers ---------- */
$pdf = function (string $title, string $lines): string {
    $text = 'BT /F1 14 Tf 60 760 Td (' . addcslashes($title, '()\\') . ') Tj ET BT /F1 10 Tf 60 735 Td (' . addcslashes($lines, '()\\') . ') Tj ET';
    $objs = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
        '<< /Length ' . strlen($text) . " >>\nstream\n" . $text . "\nendstream",
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
    ];
    $out = "%PDF-1.4\n"; $offsets = [];
    foreach ($objs as $i => $o) { $offsets[] = strlen($out); $out .= ($i + 1) . " 0 obj\n$o\nendobj\n"; }
    $xref = strlen($out);
    $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
    foreach ($offsets as $off) $out .= sprintf("%010d 00000 n \n", $off);
    return $out . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
};
$document = function (int $beneficiaire, ?int $demande, string $type, string $nom, string $titre, string $date) use ($q, $pdf): void {
    $bytes = $pdf($titre, 'Document de demonstration E-Tounsi - aucune valeur reelle.');
    $fichier = bin2hex(random_bytes(16)) . '.pdf';
    $path = DocumentCNAMController::directory() . '/' . $fichier;
    file_put_contents($path, $bytes);
    chmod($path, 0600);
    $q('INSERT INTO document_cnam(id_beneficiaire,id_demande,type_document,fichier,nom_original,mime,taille,date_ajout) VALUES (?,?,?,?,?,?,?,?)',
        [$beneficiaire, $demande, $type, $fichier, $nom, 'application/pdf', strlen($bytes), $date]);
};
$beneficiaire = function (int $assure, string $nom, string $prenom, string $naissance, string $lien, string $statut, string $piece, string $date) use ($q, $db, $document): int {
    $q('INSERT INTO beneficiaire(id_assure,nom,prenom,date_naissance,lien_parente,statut_validation) VALUES (?,?,?,?,?,?)',
        [$assure, $nom, $prenom, $naissance, $lien, $statut]);
    $id = (int) $db->lastInsertId();
    $document($id, null, 'RATTACHEMENT', $piece, 'Justificatif de rattachement - ' . $prenom . ' ' . $nom, $date);
    return $id;
};
/**
 * $steps: list of ['A_COMPLETER'|'ACCEPTEE'|'REFUSEE', motif, montant|null, datetime]
 * $pay:   [date, reference] when the demande is PAYEE
 */
$demande = function (int $benef, string $statut, string $soins, string $dateSoins, string $montant, ?string $depot, array $pieces, array $steps = [], ?array $pay = null) use ($q, $db, $document, $agent): int {
    $reference = 'CNAM-2026-' . strtoupper(bin2hex(random_bytes(6)));
    $version = 1 + ($depot ? 1 : 0) + ($statut === 'BROUILLON' || $statut === 'DEPOSEE' ? 0 : 1) + count($steps) + ($pay ? 1 : 0);
    $q('INSERT INTO demande_remboursement(id_beneficiaire,reference,date_soins,nature_soins,date_depot,montant_demande,statut,date_versement,reference_versement,version,creation_token) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
        [$benef, $reference, $dateSoins, $soins, $depot, $montant, $statut, $pay[0] ?? null, $pay[1] ?? null, $version, bin2hex(random_bytes(16))]);
    $id = (int) $db->lastInsertId();
    foreach ($pieces as [$nom, $titre]) $document($benef, $id, 'JUSTIFICATIF', $nom, $titre, $depot ?? $dateSoins . ' 18:00:00');
    foreach ($steps as [$resultat, $motif, $accorde, $quand]) {
        $q('INSERT INTO decision_cnam(id_demande,id_agent,resultat,motif,montant_accorde,date_decision) VALUES (?,?,?,?,?,?)',
            [$id, $agent, $resultat, $motif, $accorde, $quand]);
    }
    return $id;
};

/* ---------- the six citizens ---------- */
$comptes = [
    ['Ben Salah', 'Rim',     'rim.bensalah',     'Rim#Cnam2026',     '+216 22 418 905'],
    ['Trabelsi',  'Hichem',  'hichem.trabelsi',  'Hichem#Cnam2026',  '+216 98 207 331'],
    ['Gharbi',    'Amel',    'amel.gharbi',      'Amel#Cnam2026',    '+216 55 640 112'],
    ['Jlassi',    'Mehdi',   'mehdi.jlassi',     'Mehdi#Cnam2026',   '+216 24 913 078'],
    ['Mejri',     'Nour',    'nour.mejri',       'Nour#Cnam2026',    '+216 50 382 664'],
    ['Haddad',    'Walid',   'walid.haddad',     'Walid#Cnam2026',   '+216 93 715 240'],
];
$ids = [];
foreach ($comptes as [$nom, $prenom, $login, $motDePasse, $tel]) {
    $q("INSERT INTO citoyen(nom,prenom,email,telephone,mot_de_passe,role,actif) VALUES (?,?,?,?,?,'citoyen',1)",
        [$nom, $prenom, $login . DEMO_DOMAIN, str_replace(' ', '', $tel), password_hash($motDePasse, PASSWORD_DEFAULT)]);
    $ids[$prenom] = (int) $db->lastInsertId();
}

$dossiers = new AssureSocialController($db);
$dossier = fn(string $prenom, string $nom, string $naissance, string $matricule, string $filiere, string $tel, string $adresse) =>
    $dossiers->enregistrer($ids[$prenom], ['nom' => $nom, 'prenom' => $prenom, 'date_naissance' => $naissance,
        'matricule_cnam' => $matricule, 'filiere_soins' => $filiere, 'telephone' => $tel, 'adresse' => $adresse]);
$soi = fn(int $assure): int => (int) $q("SELECT id_beneficiaire FROM beneficiaire WHERE id_assure=? AND lien_parente='SOI'", [$assure])->fetchColumn();

try {
    /* 1. Rim Ben Salah — the complete journey: paid, accepted awaiting payment, a draft */
    $a = $dossier('Rim', 'Ben Salah', '1988-04-17', '04172588-31', 'Filière publique', '+216 22 418 905', '14 rue de Marseille, Tunis');
    $adam = $beneficiaire($a, 'Ben Salah', 'Adam', '2018-09-03', 'ENFANT', 'VALIDE', 'extrait-naissance-adam.pdf', '2026-10-02 10:15:00');
    $karim = $beneficiaire($a, 'Ben Salah', 'Karim', '1985-12-11', 'CONJOINT', 'VALIDE', 'contrat-mariage.pdf', '2026-10-02 10:18:00');
    $demande($adam, 'PAYEE', 'Consultation pédiatrique et analyses sanguines', '2026-10-21', '185.500', '2026-10-23 09:40:00',
        [['ordonnance-pediatre.pdf', 'Ordonnance - Dr Ayari, pediatre'], ['facture-laboratoire.pdf', 'Facture - Laboratoire El Manar']],
        [['A_COMPLETER', 'Ajoutez la facture du laboratoire d’analyses.', null, '2026-10-25 11:02:00'],
         ['ACCEPTEE', 'Dossier complet : consultation et analyses prises en charge.', '160.000', '2026-10-29 14:30:00']],
        ['2026-11-05', 'VIR-2026-0412']);
    $demande($karim, 'ACCEPTEE', 'Rééducation : 10 séances de kinésithérapie', '2026-11-02', '300.000', '2026-11-08 16:05:00',
        [['prescription-kine.pdf', 'Prescription - 10 seances de kinesitherapie'], ['facture-kine.pdf', 'Facture - Cabinet de kinesitherapie']],
        [['ACCEPTEE', 'Séances prescrites, prise en charge à 80 %.', '240.000', '2026-11-20 10:12:00']]);
    $demande($soi($a), 'BROUILLON', 'Lunettes de vue (monture et verres)', '2026-11-24', '420.000', null, []);

    /* 2. Hichem Trabelsi — a demande to take on, one in study, a parent waiting for validation */
    $a = $dossier('Hichem', 'Trabelsi', '1979-02-26', '02267944-12', 'Filière privée', '+216 98 207 331', '7 avenue Habib Bourguiba, Sfax');
    $yasmine = $beneficiaire($a, 'Trabelsi', 'Yasmine', '2012-06-14', 'ENFANT', 'VALIDE', 'extrait-naissance-yasmine.pdf', '2026-09-18 09:00:00');
    $beneficiaire($a, 'Trabelsi', 'Mounira', '1951-11-30', 'PARENT', 'EN_ATTENTE', 'attestation-prise-en-charge-mere.pdf', '2026-11-26 15:20:00');
    $demande($yasmine, 'DEPOSEE', 'Soins dentaires : détartrage et deux caries', '2026-11-19', '90.000', '2026-11-27 18:42:00',
        [['facture-dentiste.pdf', 'Facture - Cabinet dentaire Dr Kammoun']]);
    $demande($soi($a), 'EN_ETUDE', 'IRM du genou droit', '2026-11-10', '350.000', '2026-11-14 08:55:00',
        [['prescription-irm.pdf', 'Prescription IRM - Dr Ellouze'], ['compte-rendu-irm.pdf', 'Compte rendu IRM genou'], ['facture-imagerie.pdf', 'Facture - Centre d imagerie']]);

    /* 3. Amel Gharbi — sent back to complete, and one refusal */
    $a = $dossier('Amel', 'Gharbi', '1992-07-09', '07099203-45', 'Système de remboursement', '+216 55 640 112', '22 rue Ibn Khaldoun, Sousse');
    $lina = $beneficiaire($a, 'Gharbi', 'Lina', '2021-01-22', 'ENFANT', 'VALIDE', 'extrait-naissance-lina.pdf', '2026-08-30 12:00:00');
    $demande($lina, 'A_COMPLETER', 'Vaccins et consultation de suivi', '2026-11-12', '75.250', '2026-11-15 20:10:00',
        [['carnet-vaccination.pdf', 'Carnet de vaccination - Lina']],
        [['A_COMPLETER', 'Ajoutez la facture de la pharmacie pour les vaccins.', null, '2026-11-18 09:35:00']]);
    $demande($soi($a), 'REFUSEE', 'Soins esthétiques (laser)', '2026-10-30', '600.000', '2026-11-03 13:25:00',
        [['facture-centre-esthetique.pdf', 'Facture - Centre esthetique']],
        [['REFUSEE', 'Soins esthétiques non couverts par votre filière.', null, '2026-11-07 15:48:00']]);

    /* 4. Mehdi Jlassi — a refused rattachement, a child to verify, one paid and one new demande */
    $a = $dossier('Mehdi', 'Jlassi', '1983-10-05', '10058361-07', 'Filière publique', '+216 24 913 078', '3 rue de la Liberté, Bizerte');
    $beneficiaire($a, 'Jlassi', 'Sana', '1986-03-18', 'CONJOINT', 'REFUSE', 'photo-acte-mariage-illisible.pdf', '2026-10-12 17:30:00');
    $beneficiaire($a, 'Jlassi', 'Omar', '2025-12-01', 'ENFANT', 'EN_ATTENTE', 'extrait-naissance-omar.pdf', '2026-11-28 10:05:00');
    $demande($soi($a), 'PAYEE', 'Consultation cardiologue et ECG', '2026-10-08', '120.000', '2026-10-10 11:11:00',
        [['facture-cardiologue.pdf', 'Facture - Dr Mabrouk, cardiologue'], ['trace-ecg.pdf', 'Trace ECG']],
        [['ACCEPTEE', 'Dossier complet, remboursement intégral.', '120.000', '2026-10-16 09:20:00']],
        ['2026-10-22', 'VIR-2026-0398']);
    $demande($soi($a), 'DEPOSEE', 'Analyses biologiques (bilan lipidique)', '2026-11-25', '64.800', '2026-11-29 19:02:00',
        [['resultats-analyses.pdf', 'Resultats - Laboratoire Bizerte Centre'], ['facture-analyses.pdf', 'Facture - analyses biologiques']]);

    /* 5. Nour Mejri — the oldest demande waiting to be taken on */
    $a = $dossier('Nour', 'Mejri', '1996-05-28', '05289677-60', 'Filière publique', '+216 50 382 664', '18 avenue Farhat Hached, Nabeul');
    $demande($soi($a), 'DEPOSEE', 'Hospitalisation de jour (appendicectomie)', '2026-11-01', '950.000', '2026-11-04 07:58:00',
        [['bulletin-sortie.pdf', 'Bulletin de sortie - Hopital de Nabeul'], ['facture-hopital.pdf', 'Facture - hospitalisation de jour']]);

    /* 6. Walid Haddad — an account with no CNAM dossier yet (the first-time journey) */

} catch (Throwable $e) {
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . "\nRun again with --reset to clean up and retry.\n");
    exit(1);
}

echo "Created " . count($comptes) . " demo accounts with their CNAM files.\n";
foreach ($q("SELECT statut, COUNT(*) n FROM demande_remboursement GROUP BY statut ORDER BY FIELD(statut,'BROUILLON','DEPOSEE','EN_ETUDE','A_COMPLETER','ACCEPTEE','REFUSEE','PAYEE')") as $r) {
    echo '  ' . str_pad($r['statut'], 12) . $r['n'] . "\n";
}
