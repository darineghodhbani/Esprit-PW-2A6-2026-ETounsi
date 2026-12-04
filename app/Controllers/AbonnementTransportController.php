<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/AbonnementTransport.php';
require_once __DIR__ . '/LigneTransportController.php';
require_once __DIR__ . '/BureauPostalController.php';

// Lien Transport -> Poste : le citoyen demande un abonnement sur une ligne et choisit le bureau de poste
// où il paiera. Choisir un bureau ne valide pas le paiement : l'administrateur vérifie le règlement,
// enregistre la référence du reçu, et l'abonnement devient « payé » et actif à partir de ce jour.
class AbonnementTransportController extends Controller {

    // Jointures : la ligne couverte, le bureau de poste choisi et le citoyen demandeur.
    private const SELECT_ABONNEMENT = "SELECT a.*, l.numero, l.nom AS ligne_nom, l.tarif,
                   b.nom AS bureau_nom, b.adresse AS bureau_adresse, b.ville AS bureau_ville,
                   c.nom AS citoyen_nom, c.prenom AS citoyen_prenom, c.email AS citoyen_email
            FROM abonnement_transport a
            INNER JOIN ligne_transport l ON l.id_ligne = a.id_ligne
            INNER JOIN bureau_postal b ON b.id_bureau = a.id_bureau
            INNER JOIN citoyen c ON c.id_citoyen = a.id_citoyen";

    private const FORMAT_RECU = '/^[A-Za-z0-9][A-Za-z0-9\/-]{3,29}$/';

    // ==============================================================
    // REQUÊTES SQL
    // ==============================================================

    // Filtres possibles : id_citoyen, statut, id_bureau, recherche (référence, nom du citoyen ou numéro de ligne).
    public function listerAbonnements(array $filtres = []) {
        $sql = self::SELECT_ABONNEMENT . " WHERE 1 = 1";
        $parametres = [];
        if (!empty($filtres['id_citoyen'])) {
            $sql .= " AND a.id_citoyen = :id_citoyen";
            $parametres['id_citoyen'] = $filtres['id_citoyen'];
        }
        if (!empty($filtres['statut'])) {
            $sql .= " AND a.statut = :statut";
            $parametres['statut'] = $filtres['statut'];
        }
        if (!empty($filtres['id_bureau'])) {
            $sql .= " AND a.id_bureau = :id_bureau";
            $parametres['id_bureau'] = $filtres['id_bureau'];
        }
        if (($filtres['recherche'] ?? '') !== '') {
            $sql .= " AND (a.reference_paiement LIKE :motif1 OR c.nom LIKE :motif2 OR c.prenom LIKE :motif3 OR l.numero LIKE :motif4)";
            foreach (['motif1', 'motif2', 'motif3', 'motif4'] as $cle) {
                $parametres[$cle] = '%' . $filtres['recherche'] . '%';
            }
        }
        $sql .= " ORDER BY a.date_demande DESC, a.id_abonnement DESC";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute($parametres);
            return $query->fetchAll();
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    // $idCitoyen limite la recherche aux abonnements de ce citoyen (Front Office).
    public function recupererAbonnement($id, $idCitoyen = null) {
        $sql = self::SELECT_ABONNEMENT . " WHERE a.id_abonnement = :id";
        $parametres = ['id' => $id];
        if ($idCitoyen !== null) {
            $sql .= " AND a.id_citoyen = :id_citoyen";
            $parametres['id_citoyen'] = $idCitoyen;
        }
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute($parametres);
            $abonnement = $query->fetch();
            return $abonnement === false ? null : $abonnement;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    // Compteurs du Back Office : demandes en attente, abonnements actifs aujourd'hui, montant encaissé.
    public function statistiques($aujourdhui) {
        $sql = "SELECT COUNT(*) AS total,
                       COALESCE(SUM(CASE WHEN statut = 'en_attente_paiement' THEN 1 ELSE 0 END), 0) AS en_attente,
                       COALESCE(SUM(CASE WHEN statut = 'paye' AND date_debut <= :jour1 AND date_fin >= :jour2 THEN 1 ELSE 0 END), 0) AS actifs,
                       COALESCE(SUM(CASE WHEN statut = 'paye' THEN montant ELSE 0 END), 0) AS encaisse
                FROM abonnement_transport";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['jour1' => $aujourdhui, 'jour2' => $aujourdhui]);
            return $query->fetch();
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    // Une seule demande à la fois par ligne : en attente de paiement, ou payée et pas encore terminée.
    public function demandeEnCours($idCitoyen, $idLigne, $aujourdhui) {
        $sql = "SELECT COUNT(*) FROM abonnement_transport
                WHERE id_citoyen = :id_citoyen AND id_ligne = :id_ligne
                  AND (statut = 'en_attente_paiement' OR (statut = 'paye' AND date_fin >= :jour))";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id_citoyen' => $idCitoyen, 'id_ligne' => $idLigne, 'jour' => $aujourdhui]);
            return (int) $query->fetchColumn() > 0;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function referenceExiste($colonne, $reference) {
        if (!in_array($colonne, ['reference_paiement', 'reference_recu'], true)) {
            throw new InvalidArgumentException('Colonne de référence inconnue.');
        }
        $sql = "SELECT COUNT(*) FROM abonnement_transport WHERE " . $colonne . " = :reference";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['reference' => $reference]);
            return (int) $query->fetchColumn() > 0;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    public function ajouterAbonnement(AbonnementTransport $abonnement) {
        $sql = "INSERT INTO abonnement_transport (id_citoyen, id_ligne, id_bureau, formule, montant, reference_paiement, statut, date_demande)
                VALUES (:id_citoyen, :id_ligne, :id_bureau, :formule, :montant, :reference, :statut, :date_demande)";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'id_citoyen' => $abonnement->getIdCitoyen(),
                'id_ligne' => $abonnement->getIdLigne(),
                'id_bureau' => $abonnement->getIdBureau(),
                'formule' => $abonnement->getFormule(),
                'montant' => $abonnement->getMontant(),
                'reference' => $abonnement->getReferencePaiement(),
                'statut' => $abonnement->getStatut(),
                'date_demande' => $abonnement->getDateDemande(),
            ]);
            return (int) $db->lastInsertId();
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    // Seule une demande encore en attente peut être payée : un double envoi du formulaire ne fait rien.
    public function enregistrerPaiement(AbonnementTransport $abonnement) {
        $sql = "UPDATE abonnement_transport
                SET statut = 'paye', reference_recu = :recu, date_paiement = :date_paiement, date_debut = :debut, date_fin = :fin
                WHERE id_abonnement = :id AND statut = 'en_attente_paiement'";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute([
                'recu' => $abonnement->getReferenceRecu(),
                'date_paiement' => $abonnement->getDatePaiement(),
                'debut' => $abonnement->getDateDebut(),
                'fin' => $abonnement->getDateFin(),
                'id' => $abonnement->getIdAbonnement(),
            ]);
            return $query->rowCount() === 1;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    // $idCitoyen : un citoyen ne peut annuler que ses propres demandes.
    public function annulerAbonnement($id, $idCitoyen = null) {
        $sql = "UPDATE abonnement_transport SET statut = 'annule' WHERE id_abonnement = :id AND statut = 'en_attente_paiement'";
        $parametres = ['id' => $id];
        if ($idCitoyen !== null) {
            $sql .= " AND id_citoyen = :id_citoyen";
            $parametres['id_citoyen'] = $idCitoyen;
        }
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute($parametres);
            return $query->rowCount() === 1;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    // Seule une demande annulée est supprimée. Un abonnement payé est une trace du règlement : il est conservé.
    public function supprimerAbonnement($id) {
        $sql = "DELETE FROM abonnement_transport WHERE id_abonnement = :id AND statut = 'annule'";
        $db = Database::getConnection();
        try {
            $query = $db->prepare($sql);
            $query->execute(['id' => $id]);
            return $query->rowCount() === 1;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw $e;
        }
    }

    // ==============================================================
    // RÈGLES DU MODULE TRANSPORT
    // ==============================================================

    public static function maintenant(): DateTimeImmutable {
        return new DateTimeImmutable('now', new DateTimeZone('Africa/Tunis'));
    }

    // Prix de la formule = tarif de la ligne × coefficient de la formule.
    public static function montant($tarif, string $formule): float {
        return round((float) $tarif * AbonnementTransport::FORMULES[$formule]['coefficient'], 3);
    }

    // L'abonnement commence le jour du paiement et dure le nombre de jours de la formule (jour de début compris).
    public static function periode(DateTimeImmutable $debut, string $formule): array {
        $jours = AbonnementTransport::FORMULES[$formule]['jours'];
        return [$debut->format('Y-m-d'), $debut->modify('+' . ($jours - 1) . ' days')->format('Y-m-d')];
    }

    // État affiché : en attente de paiement, actif, expiré ou annulé.
    public static function etat(array $abonnement, ?DateTimeImmutable $maintenant = null): string {
        if ($abonnement['statut'] !== 'paye') return $abonnement['statut'];
        $aujourdhui = ($maintenant ?? self::maintenant())->format('Y-m-d');
        if ($abonnement['date_debut'] > $aujourdhui) return 'a_venir';
        return $abonnement['date_fin'] >= $aujourdhui ? 'actif' : 'expire';
    }

    public static function libelleEtat(string $etat): string {
        $libelles = [
            'en_attente_paiement' => tr('En attente de paiement', 'في انتظار الدفع'),
            'actif' => tr('Payé · actif', 'مدفوع · ساري'),
            'a_venir' => tr('Payé · commence bientôt', 'مدفوع · يبدأ قريبًا'),
            'expire' => tr('Payé · expiré', 'مدفوع · منتهٍ'),
            'annule' => tr('Annulé', 'ملغى'),
        ];
        return $libelles[$etat] ?? $etat;
    }

    public static function libelleFormule(string $formule): string {
        $libelles = [
            'Mensuel' => tr('Mensuel', 'شهري'),
            'Trimestriel' => tr('Trimestriel', 'ثلاثي'),
            'Annuel' => tr('Annuel', 'سنوي'),
        ];
        return ($libelles[$formule] ?? $formule) . ' · ' . AbonnementTransport::FORMULES[$formule]['jours'] . ' ' . tr('jours', 'يومًا');
    }

    public static function date($valeur): string {
        if ($valeur === null || $valeur === '') return '—';
        return date('d/m/Y', strtotime((string) $valeur));
    }

    public static function dinars($montant): string {
        return number_format((float) $montant, 3, '.', ' ') . ' DT';
    }

    // Référence à présenter au guichet, par exemple ABT-3FA9C21B.
    private function genererReference(): string {
        do {
            $reference = 'ABT-' . strtoupper(bin2hex(random_bytes(4)));
        } while ($this->referenceExiste('reference_paiement', $reference));
        return $reference;
    }

    // ==============================================================
    // VALIDATION
    // ==============================================================

    public static function cleanDemande(array $post): array {
        return [
            'id_ligne' => posteText($post, 'id_ligne'),
            'formule' => posteText($post, 'formule'),
            'id_bureau' => posteText($post, 'id_bureau'),
        ];
    }

    // Renvoie les erreurs, la ligne et le bureau trouvés en base.
    public function verifierDemande(array $d, int $idCitoyen): array {
        $erreurs = [];
        $ligne = ctype_digit($d['id_ligne']) ? (new LigneTransportController())->recupererLigne((int) $d['id_ligne']) : null;
        if ($ligne === null || (int) $ligne['actif'] !== 1) {
            $erreurs['id_ligne'] = tr('Choisissez une ligne active.', 'اختر خطًّا نشطًا.');
        } elseif ($this->demandeEnCours($idCitoyen, (int) $ligne['id_ligne'], self::maintenant()->format('Y-m-d'))) {
            $erreurs['id_ligne'] = tr('Vous avez déjà une demande en attente ou un abonnement en cours sur cette ligne.',
                'لديك بالفعل طلب في الانتظار أو اشتراك ساري على هذا الخطّ.');
        }
        if (!isset(AbonnementTransport::FORMULES[$d['formule']])) {
            $erreurs['formule'] = tr('Choisissez une formule.', 'اختر صيغة الاشتراك.');
        }
        $bureau = ctype_digit($d['id_bureau']) ? (new BureauPostalController())->recupererBureau((int) $d['id_bureau']) : null;
        if ($bureau === null) {
            $erreurs['id_bureau'] = tr('Choisissez le bureau de poste où vous paierez.', 'اختر مكتب البريد الذي ستدفع فيه.');
        }
        return [$erreurs, $ligne, $bureau];
    }

    public static function cleanPaiement(array $post): array {
        return [
            'reference_recu' => strtoupper(posteText($post, 'reference_recu')),
            'verifie' => posteText($post, 'verifie'),
        ];
    }

    public function verifierPaiement(array $d): array {
        $erreurs = [];
        if ($d['reference_recu'] === '') {
            $erreurs['reference_recu'] = 'La référence du reçu est obligatoire.';
        } elseif (!preg_match(self::FORMAT_RECU, $d['reference_recu'])) {
            $erreurs['reference_recu'] = 'La référence du reçu contient 4 à 30 caractères : lettres, chiffres, - ou /.';
        } elseif ($this->referenceExiste('reference_recu', $d['reference_recu'])) {
            $erreurs['reference_recu'] = 'Ce reçu est déjà enregistré pour un autre abonnement.';
        }
        if ($d['verifie'] !== '1') {
            $erreurs['verifie'] = 'Cochez la case après avoir vérifié le règlement au bureau de poste.';
        }
        return $erreurs;
    }

    // ==============================================================
    // FRONT OFFICE (citoyen connecté)
    // ==============================================================

    private static function idCitoyen(): int {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    public function mesAbonnements(): void {
        $maintenant = self::maintenant();
        $abonnements = [];
        foreach ($this->listerAbonnements(['id_citoyen' => self::idCitoyen()]) as $abonnement) {
            $abonnement['etat'] = self::etat($abonnement, $maintenant);
            $abonnements[] = $abonnement;
        }

        $this->renderFront('transport/abonnements', [
            'title' => tr('Mes abonnements', 'اشتراكاتي'),
            'currentPage' => 'abonnements-transport',
            'abonnements' => $abonnements,
        ]);
    }

    public function nouveau(): void {
        $lignes = (new LigneTransportController())->listerLignes('', true);
        $bureaux = (new BureauPostalController())->listerBureaux();
        $erreurs = [];
        $ligneDemandee = posteId($_GET, 'ligne');
        $old = ['id_ligne' => $ligneDemandee === null ? '' : (string) $ligneDemandee, 'formule' => '', 'id_bureau' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::cleanDemande($_POST);
            $ligne = null;
            if (!csrfValide($_POST['csrf'] ?? '')) {
                $erreurs['global'] = tr('Jeton de sécurité invalide. Rechargez la page.', 'رمز الأمان غير صالح. أعد تحميل الصفحة.');
            } else {
                [$erreurs, $ligne] = $this->verifierDemande($old, self::idCitoyen());
            }
            if (count($erreurs) == 0) {
                $abonnement = new AbonnementTransport(null, self::idCitoyen(), (int) $ligne['id_ligne'], (int) $old['id_bureau'],
                    $old['formule'], self::montant($ligne['tarif'], $old['formule']), $this->genererReference(),
                    'en_attente_paiement', null, self::maintenant()->format('Y-m-d H:i:s'), null, null, null);
                $id = $this->ajouterAbonnement($abonnement);
                $_SESSION['flash'] = ['type' => 'success', 'message' => tr(
                    'Demande enregistrée. Présentez la référence au guichet du bureau de poste choisi pour payer.',
                    'تمّ تسجيل الطلب. قدّم المرجع في شبّاك مكتب البريد المختار للدفع.')];
                header('Location: index.php?page=abonnement-transport&id=' . $id, true, 303);
                exit;
            }
            http_response_code(isset($erreurs['global']) ? 403 : 422);
        }

        // Grille des prix : chaque ligne active avec le prix de chaque formule.
        $grille = [];
        foreach ($lignes as $ligne) {
            $prix = [];
            foreach (array_keys(AbonnementTransport::FORMULES) as $formule) {
                $prix[$formule] = self::montant($ligne['tarif'], $formule);
            }
            $grille[] = ['ligne' => $ligne, 'prix' => $prix];
        }

        $this->renderFront('transport/abonnementForm', [
            'title' => tr('Nouvel abonnement', 'اشتراك جديد'),
            'currentPage' => 'abonnement-transport-nouveau',
            'lignes' => $lignes,
            'bureaux' => $bureaux,
            'grille' => $grille,
            'old' => $old,
            'erreurs' => $erreurs,
        ]);
    }

    public function detail(): void {
        $id = posteId($_GET);
        $abonnement = $id === null ? null : $this->recupererAbonnement($id, self::idCitoyen());
        if ($abonnement === null) {
            http_response_code(404);
            $this->renderFront('404', ['title' => tr('Abonnement introuvable', 'الاشتراك غير موجود'), 'currentPage' => '404']);
            return;
        }
        $abonnement['etat'] = self::etat($abonnement);

        $this->renderFront('transport/abonnement', [
            'title' => tr('Mon abonnement', 'اشتراكي'),
            'currentPage' => 'abonnement-transport',
            'abonnement' => $abonnement,
        ]);
    }

    public function annuler(): void {
        if (csrfValide($_POST['csrf'] ?? '')) {
            $id = posteId($_POST);
            $annule = $id !== null && $this->annulerAbonnement($id, self::idCitoyen());
            $_SESSION['flash'] = $annule
                ? ['type' => 'success', 'message' => tr('La demande d’abonnement a été annulée.', 'تمّ إلغاء طلب الاشتراك.')]
                : ['type' => 'danger', 'message' => tr('Seule une demande en attente de paiement peut être annulée.', 'لا يمكن إلغاء إلّا طلب في انتظار الدفع.')];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => tr('Action refusée (jeton de sécurité invalide).', 'تمّ رفض العملية (رمز الأمان غير صالح).')];
        }
        header('Location: index.php?page=abonnements-transport', true, 303);
        exit;
    }

    // ==============================================================
    // BACK OFFICE (administrateur)
    // ==============================================================

    public function listBack(): void {
        CitoyenController::requireAdmin();

        $statut = posteText($_GET, 'statut');
        if (!in_array($statut, AbonnementTransport::STATUTS, true)) $statut = '';
        $idBureau = posteId($_GET, 'bureau') ?? 0;
        $recherche = mb_substr(posteText($_GET, 'q'), 0, 100);
        $maintenant = self::maintenant();

        $liste = [];
        foreach ($this->listerAbonnements(['statut' => $statut, 'id_bureau' => $idBureau, 'recherche' => $recherche]) as $abonnement) {
            $abonnement['etat'] = self::etat($abonnement, $maintenant);
            $liste[] = $abonnement;
        }

        $this->renderBack('transport/abonnementList', [
            'title' => 'E-Tounsi Admin - Abonnements de transport',
            'currentPage' => 'admin-abonnements',
            'section' => 'admin-abonnements',
            'csrfToken' => csrfToken(),
            'liste' => $liste,
            'stats' => $this->statistiques($maintenant->format('Y-m-d')),
            'bureaux' => (new BureauPostalController())->listerBureaux(),
            'statut' => $statut,
            'idBureau' => $idBureau,
            'recherche' => $recherche,
        ]);
    }

    // L'administrateur vérifie le règlement et enregistre la référence du reçu : l'abonnement devient payé.
    public function paiementBack(): void {
        CitoyenController::requireAdmin();

        $id = posteId($_GET) ?? posteId($_POST);
        $abonnement = $id === null ? null : $this->recupererAbonnement($id);
        if ($abonnement === null) {
            http_response_code(404);
            $this->renderBack('commun/problem', ['title' => 'Abonnement introuvable', 'currentPage' => 'admin-abonnements',
                'section' => 'admin-abonnements', 'message' => 'Cet abonnement n’existe plus ou le lien est incorrect.']);
            return;
        }
        if ($abonnement['statut'] !== 'en_attente_paiement') {
            $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Cet abonnement n’est plus en attente de paiement.'];
            header('Location: index.php?page=admin-abonnements', true, 303);
            exit;
        }

        $maintenant = self::maintenant();
        [$debut, $fin] = self::periode($maintenant, $abonnement['formule']);
        $erreurs = [];
        $old = ['reference_recu' => '', 'verifie' => ''];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = self::cleanPaiement($_POST);
            if (!csrfValide($_POST['csrf'] ?? '')) {
                $erreurs['global'] = 'Jeton de sécurité invalide. Veuillez réessayer.';
            } else {
                $erreurs = $this->verifierPaiement($old);
            }
            if (count($erreurs) == 0) {
                $paiement = new AbonnementTransport($id, null, null, null, null, null, null, 'paye', $old['reference_recu'],
                    null, $maintenant->format('Y-m-d H:i:s'), $debut, $fin);
                if ($this->enregistrerPaiement($paiement)) {
                    auditEvenement('ABONNEMENT_PAYE', 'Abonnement ' . $abonnement['reference_paiement'] . ' payé (reçu ' . $old['reference_recu'] . ').', $id);
                    $_SESSION['flash'] = ['type' => 'success', 'message' => 'Paiement enregistré : l’abonnement ' . $abonnement['reference_paiement']
                        . ' est actif du ' . self::date($debut) . ' au ' . self::date($fin) . '.'];
                } else {
                    $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Cet abonnement n’est plus en attente de paiement.'];
                }
                header('Location: index.php?page=admin-abonnements', true, 303);
                exit;
            }
            http_response_code(isset($erreurs['global']) ? 403 : 422);
        }

        $this->renderBack('transport/abonnementPaiement', [
            'title' => 'Enregistrer un paiement',
            'currentPage' => 'admin-abonnements',
            'section' => 'admin-abonnements',
            'csrfToken' => csrfToken(),
            'abonnement' => $abonnement,
            'debut' => $debut,
            'fin' => $fin,
            'old' => $old,
            'erreurs' => $erreurs,
        ]);
    }

    public function annulerBack(): void {
        CitoyenController::requireAdmin();

        if (csrfValide($_POST['csrf'] ?? '')) {
            $id = posteId($_POST);
            $annule = $id !== null && $this->annulerAbonnement($id);
            $_SESSION['flash'] = [
                'type' => $annule ? 'success' : 'warning',
                'message' => $annule ? 'La demande d’abonnement a été annulée.' : 'Seule une demande en attente de paiement peut être annulée.',
            ];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Action refusée (jeton de sécurité invalide).'];
        }
        header('Location: index.php?page=admin-abonnements', true, 303);
        exit;
    }

    public function deleteBack(): void {
        CitoyenController::requireAdmin();

        if (csrfValide($_POST['csrf'] ?? '')) {
            $id = posteId($_POST);
            $supprime = $id !== null && $this->supprimerAbonnement($id);
            $_SESSION['flash'] = [
                'type' => $supprime ? 'success' : 'warning',
                'message' => $supprime ? 'La demande annulée a été supprimée.' : 'Seule une demande annulée peut être supprimée. Un abonnement payé est conservé.',
            ];
        } else {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Action refusée (jeton de sécurité invalide).'];
        }
        header('Location: index.php?page=admin-abonnements', true, 303);
        exit;
    }
}
