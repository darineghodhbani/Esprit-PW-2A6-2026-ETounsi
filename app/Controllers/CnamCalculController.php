<?php
declare(strict_types=1);

require_once __DIR__ . '/CnamController.php';
require_once __DIR__ . '/../Models/CnamBareme.php';

/**
 * Calcul du remboursement selon la règle CNAM (le salaire n'y entre pas) :
 *   base            = min(montant payé, tarif conventionnel du soin)   — le montant payé si le soin n'a pas de tarif
 *   part CNAM       = base × taux du soin, limitée au forfait du soin s'il en a un
 *   plafond annuel  = 450 + 225 × min(personnes à charge, 4) + 100 × ascendants (+ majoration du soin)
 *   déjà utilisé    = montants accordés à l'assuré la même année pour des soins sous plafond
 *   montant proposé = soin hors plafond ? part CNAM : min(part CNAM, plafond − déjà utilisé)
 * Tous les calculs se font en millimes (entiers) : aucun arrondi flottant.
 */
class CnamCalculController extends CnamController {
    public const PLAFOND_BASE = 450000;
    public const PLAFOND_PAR_PERSONNE = 225000;
    public const PLAFOND_PERSONNES_MAX = 4;
    public const PLAFOND_PAR_ASCENDANT = 100000;

    public static function dinars(int $millimes): string {
        return sprintf('%d.%03d', intdiv($millimes, 1000), $millimes % 1000);
    }

    public function baremes(bool $actifsSeulement = true): array {
        return $this->all('SELECT * FROM cnam_bareme' . ($actifsSeulement ? ' WHERE actif=1' : '') . ' ORDER BY ordre, id_bareme');
    }

    public function bureaux(): array {
        return $this->all('SELECT id_bureau, nom, ville, adresse FROM bureau_postal ORDER BY ville, nom');
    }

    /** Garde le soin et le bureau choisis par l'assuré. Les deux sont exigés pour transmettre la demande. */
    public function enregistrerChoix(int $idDemande, array $data, bool $deposer): void {
        $bareme = isset($data['id_bareme']) && $data['id_bareme'] !== '' ? CnamValidation::id($data['id_bareme']) : null;
        $bureau = isset($data['id_bureau_retrait']) && $data['id_bureau_retrait'] !== '' ? CnamValidation::id($data['id_bureau_retrait']) : null;
        if ($bareme !== null && !$this->one('SELECT id_bareme FROM cnam_bareme WHERE id_bareme=? AND actif=1', [$bareme]))
            throw new DomainException('Choisissez un type de soin proposé dans la liste.', 422);
        if ($bureau !== null && !$this->one('SELECT id_bureau FROM bureau_postal WHERE id_bureau=?', [$bureau]))
            throw new DomainException('Choisissez un bureau de poste proposé dans la liste.', 422);
        if ($deposer && ($bareme === null || $bureau === null))
            throw new DomainException('Choisissez le type de soin et le bureau de poste où retirer votre remboursement.', 422);
        $this->execute('UPDATE demande_remboursement SET id_bareme=?, id_bureau_retrait=? WHERE id_demande=?', [$bareme, $bureau, $idDemande]);
    }

    /** Personnes validées de la famille : à charge (conjoint, enfants, autres) et ascendants (parents). */
    public function famille(int $idAssure): array {
        $f = $this->one("SELECT COALESCE(SUM(lien_parente IN ('CONJOINT','ENFANT','AUTRE')),0) AS a_charge, COALESCE(SUM(lien_parente='PARENT'),0) AS ascendants
            FROM beneficiaire WHERE id_assure=? AND statut_validation='VALIDE'", [$idAssure]) ?? [];
        return ['a_charge' => (int) ($f['a_charge'] ?? 0), 'ascendants' => (int) ($f['ascendants'] ?? 0)];
    }

    /** Montants déjà accordés à l'assuré pour l'année, soins sous plafond seulement, sans compter la demande en cours. */
    public function dejaUtilise(int $idAssure, int $annee, int $sauf): int {
        $l = $this->one("SELECT COALESCE(SUM(dc.montant_accorde),0) AS total
            FROM demande_remboursement d
            JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire
            JOIN cnam_bareme cb ON cb.id_bareme = d.id_bareme AND cb.hors_plafond = 0
            JOIN decision_cnam dc ON dc.id_decision = (SELECT MAX(dx.id_decision) FROM decision_cnam dx WHERE dx.id_demande = d.id_demande)
            WHERE b.id_assure = ? AND d.statut IN ('ACCEPTEE','PAYEE') AND dc.resultat = 'ACCEPTEE'
              AND YEAR(d.date_soins) = ? AND d.id_demande <> ?", [$idAssure, $annee, $sauf]);
        return CnamValidation::millimes(number_format((float) ($l['total'] ?? 0), 3, '.', ''));
    }

    /** Le calcul détaillé d'une demande, ou null si l'assuré n'a pas choisi de type de soin (anciennes demandes). */
    public function proposer(int $idDemande): ?array {
        $d = $this->one('SELECT d.id_demande, d.montant_demande, d.date_soins, d.id_bareme, b.id_assure
            FROM demande_remboursement d JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire WHERE d.id_demande=?', [$idDemande]);
        if (!$d || $d['id_bareme'] === null) return null;
        $ligne = $this->one('SELECT * FROM cnam_bareme WHERE id_bareme=?', [(int) $d['id_bareme']]);
        if (!$ligne) return null;
        $soin = CnamBareme::depuisLigne($ligne);

        $paye = CnamValidation::millimes((string) $d['montant_demande']);
        $tarif = $soin->getTarifConventionnel() !== null ? CnamValidation::millimes($soin->getTarifConventionnel()) : null;
        $base = $tarif !== null ? min($paye, $tarif) : $paye;
        $tauxCentiemes = (int) round((float) $soin->getTaux() * 100);
        $part = intdiv($base * $tauxCentiemes + 5000, 10000);
        $forfait = $soin->getForfaitMax() !== null ? CnamValidation::millimes($soin->getForfaitMax()) : null;
        if ($forfait !== null) $part = min($part, $forfait);

        $famille = $this->famille((int) $d['id_assure']);
        $majoration = CnamValidation::millimes((string) ($soin->getMajorationPlafond() ?? '0.000'));
        $plafond = self::PLAFOND_BASE + self::PLAFOND_PAR_PERSONNE * min($famille['a_charge'], self::PLAFOND_PERSONNES_MAX)
            + self::PLAFOND_PAR_ASCENDANT * $famille['ascendants'] + $majoration;
        $annee = (int) substr((string) $d['date_soins'], 0, 4);
        $deja = $this->dejaUtilise((int) $d['id_assure'], $annee, $idDemande);
        $reste = max(0, $plafond - $deja);
        $propose = $soin->isHorsPlafond() ? $part : min($part, $reste);

        return [
            'id_bareme' => $soin->getId(), 'soin_fr' => $soin->getLibelleFr(), 'soin_ar' => $soin->getLibelleAr(),
            'paye' => self::dinars($paye), 'tarif' => $tarif !== null ? self::dinars($tarif) : null, 'base' => self::dinars($base),
            'taux' => number_format($tauxCentiemes / 100, 2, '.', ''), 'forfait' => $forfait !== null ? self::dinars($forfait) : null,
            'part_cnam' => self::dinars($part), 'hors_plafond' => $soin->isHorsPlafond(),
            'a_charge' => $famille['a_charge'], 'ascendants' => $famille['ascendants'], 'majoration' => self::dinars($majoration),
            'annee' => $annee, 'plafond' => self::dinars($plafond), 'deja_utilise' => self::dinars($deja), 'reste' => self::dinars($reste),
            'montant_propose' => self::dinars($propose), 'reste_patient' => self::dinars($paye - $propose),
        ];
    }

    /**
     * Jauge du plafond annuel de l'assuré, pour « Mon dossier ».
     * utilisé  = accordé cette année pour des soins sous plafond (même règle que le calcul) ;
     * en cours = part CNAM estimée des demandes déposées ou en étude, sous plafond ;
     * hors plafond = accordé cette année pour des soins qui ne consomment pas le plafond.
     * Le plafond affiché n'inclut pas les majorations propres à certains soins.
     */
    public function jauge(int $idAssure, ?int $annee = null): array {
        $annee ??= (int) (new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis')))->format('Y');
        $famille = $this->famille($idAssure);
        $personnes = min($famille['a_charge'], self::PLAFOND_PERSONNES_MAX);
        $plafond = self::PLAFOND_BASE + self::PLAFOND_PAR_PERSONNE * $personnes + self::PLAFOND_PAR_ASCENDANT * $famille['ascendants'];
        $utilise = $this->dejaUtilise($idAssure, $annee, 0);

        $enCours = 0; $demandesEnCours = 0;
        $attente = $this->all("SELECT d.id_demande FROM demande_remboursement d JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire
            WHERE b.id_assure = ? AND d.statut IN ('DEPOSEE','EN_ETUDE') AND YEAR(d.date_soins) = ?", [$idAssure, $annee]);
        foreach ($attente as $d) {
            $c = $this->proposer((int) $d['id_demande']);
            if ($c === null || $c['hors_plafond']) continue;
            $enCours += CnamValidation::millimes($c['part_cnam']);
            $demandesEnCours++;
        }
        $h = $this->one("SELECT COALESCE(SUM(dc.montant_accorde),0) AS total
            FROM demande_remboursement d
            JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire
            JOIN cnam_bareme cb ON cb.id_bareme = d.id_bareme AND cb.hors_plafond = 1
            JOIN decision_cnam dc ON dc.id_decision = (SELECT MAX(dx.id_decision) FROM decision_cnam dx WHERE dx.id_demande = d.id_demande)
            WHERE b.id_assure = ? AND d.statut IN ('ACCEPTEE','PAYEE') AND dc.resultat = 'ACCEPTEE' AND YEAR(d.date_soins) = ?", [$idAssure, $annee]);
        $horsPlafond = CnamValidation::millimes(number_format((float) ($h['total'] ?? 0), 3, '.', ''));

        $reste = max(0, $plafond - $utilise);
        $pctUtilise = $plafond > 0 ? min(100, (int) round($utilise * 100 / $plafond)) : 0;
        $pctEnCours = $plafond > 0 ? min(100 - $pctUtilise, (int) round(min($enCours, $reste) * 100 / $plafond)) : 0;
        return [
            'annee' => $annee, 'plafond' => self::dinars($plafond), 'utilise' => self::dinars($utilise),
            'reste' => self::dinars($reste), 'en_cours' => self::dinars($enCours), 'demandes_en_cours' => $demandesEnCours,
            'hors_plafond' => self::dinars($horsPlafond), 'pct_utilise' => $pctUtilise, 'pct_en_cours' => $pctEnCours,
            'base' => self::dinars(self::PLAFOND_BASE), 'a_charge' => $personnes, 'a_charge_total' => $famille['a_charge'],
            'part_personnes' => self::dinars(self::PLAFOND_PAR_PERSONNE * $personnes),
            'ascendants' => $famille['ascendants'], 'part_ascendants' => self::dinars(self::PLAFOND_PAR_ASCENDANT * $famille['ascendants']),
            'ton' => $pctUtilise >= 90 ? 'off' : ($pctUtilise >= 70 ? 'todo' : 'ok'),
        ];
    }

    /** Calcul de chaque demande « En étude », pour la page des demandes du Back Office. */
    public function propositions(array $demandes): array {
        $out = [];
        foreach ($demandes as $d) if (($d['statut'] ?? '') === 'EN_ETUDE' && ($c = $this->proposer((int) $d['id_demande']))) $out[(int) $d['id_demande']] = $c;
        return $out;
    }

    /** Copie le calcul retenu à l'acceptation (preuve). À appeler dans la transaction de la décision. */
    public function garderPreuve(int $idDemande, int $agent, string $montantAccorde): void {
        $c = $this->proposer($idDemande);
        if ($c === null) return;
        $this->execute('REPLACE INTO cnam_calcul (id_demande, id_bareme, base, taux, part_cnam, hors_plafond, plafond_annuel, deja_utilise, montant_propose, montant_accorde, id_agent)
            VALUES (?,?,?,?,?,?,?,?,?,?,?)', [$idDemande, $c['id_bareme'], $c['base'], $c['taux'], $c['part_cnam'], $c['hors_plafond'] ? 1 : 0,
            $c['plafond'], $c['deja_utilise'], $c['montant_propose'], $montantAccorde, $agent]);
    }

    public function preuves(array $ids): array {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));
        if (!$ids) return [];
        $rows = $this->all('SELECT c.*, b.libelle_fr FROM cnam_calcul c JOIN cnam_bareme b ON b.id_bareme = c.id_bareme WHERE c.id_demande IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', $ids);
        return array_column($rows, null, 'id_demande');
    }

    // ---------- Back Office : barème ----------

    public function adminBareme(): void {
        exigerRole(['admin']);
        $erreur = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                $this->modifierBareme(CnamValidation::id($_POST['id_bareme'] ?? null), $_POST);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Le barème a été mis à jour. Les demandes déjà décidées gardent leur calcul.'];
                header('Location: index.php?page=admin-bareme-cnam', true, 303);
                exit;
            } catch (DomainException $e) { $erreur = $e->getMessage(); http_response_code(422); }
        }
        $this->renderBack('cnam/bareme', ['title' => 'Barème CNAM', 'currentPage' => 'admin-bareme-cnam',
            'baremes' => $this->baremes(false), 'erreur' => $erreur]);
    }

    public function modifierBareme(int $id, array $data): void {
        if (!$this->one('SELECT id_bareme FROM cnam_bareme WHERE id_bareme=?', [$id])) throw new DomainException('Soin introuvable.', 404);
        $taux = trim((string) ($data['taux'] ?? ''));
        if (!preg_match('/^\d{1,3}(?:[.,]\d{1,2})?$/D', $taux) || (float) str_replace(',', '.', $taux) <= 0 || (float) str_replace(',', '.', $taux) > 100)
            throw new DomainException('Le taux doit être compris entre 0 et 100 %.', 422);
        $facultatif = static fn($v) => trim((string) ($v ?? '')) === '' ? null : CnamValidation::money((string) $v);
        $tarif = $facultatif($data['tarif_conventionnel'] ?? '');
        $forfait = $facultatif($data['forfait_max'] ?? '');
        $majoration = trim((string) ($data['majoration_plafond'] ?? '')) === '' ? '0.000' : CnamValidation::money((string) $data['majoration_plafond'], true);
        $this->execute('UPDATE cnam_bareme SET taux=?, tarif_conventionnel=?, forfait_max=?, majoration_plafond=?, hors_plafond=?, actif=? WHERE id_bareme=?',
            [str_replace(',', '.', $taux), $tarif, $forfait, $majoration, !empty($data['hors_plafond']) ? 1 : 0, !empty($data['actif']) ? 1 : 0, $id]);
    }
}
