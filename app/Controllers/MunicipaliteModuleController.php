<?php
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../Models/DemandeMunicipale.php';
require_once __DIR__ . '/../Models/MunicipaliteService.php';
require_once __DIR__ . '/../Models/RendezVous.php';
require_once __DIR__ . '/../Models/DocumentMunicipal.php';
require_once __DIR__ . '/../Models/PaiementMunicipal.php';
require_once __DIR__ . '/../Models/NotificationMunicipale.php';
require_once __DIR__ . '/../Models/RelationMunicipaliteCNAM.php';
require_once __DIR__ . '/../Models/RelationMunicipaliteFinances.php';
require_once __DIR__ . '/../Models/MetiersMunicipalite.php';
require_once __DIR__ . '/../Models/RecuMunicipalPdf.php';
require_once __DIR__ . '/../Models/KonnectMunicipalite.php';
require_once __DIR__ . '/ProprieteController.php';
require_once __DIR__ . '/ImpotController.php';

/**
 * Contrôleur MVC du module Municipalité.
 * Il reçoit les routes, vérifie les entrées et les droits, appelle la base,
 * puis transmet les données aux vues Front Office ou Back Office.
 */
class MunicipaliteModuleController extends Controller
{
    // ce service concerne une propriété du citoyen.
    public const SERVICE_DOMAINE_PUBLIC = 'Autorisation d’occupation du domaine public';

    private function db(): PDO
    {
        return Database::getConnection();
    }

    private function citoyenId(): int
    {
        return (int) ($_SESSION['id_citoyen'] ?? 0);
    }

    private function redirect(string $page, array $query = []): never
    {
        header('Location: index.php?' . http_build_query(['page' => $page] + $query));
        exit;
    }

    private function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
    }

    private function phone(string $raw): string
    {
        if (!preg_match('/^\+?[0-9 () .-]+$/', trim($raw))) {
            return '';
        }

        $digits = preg_replace('/\D/', '', $raw) ?? '';
        if (str_starts_with($digits, '216') && strlen($digits) === 11) {
            $digits = substr($digits, 3);
        }

        return preg_match('/^[2-9][0-9]{7}$/', $digits) ? $digits : '';
    }

    /** Valide les champs métier et renvoie les données nettoyées et le nom affiché. */
    private function details(string $type, array $p): array
    {
        $fields = match ($type) {
            'naissance' => ['nom', 'prenom', 'date_naissance', 'lieu_naissance', 'sexe', 'pere_nom_prenom', 'pere_profession', 'mere_nom_prenom', 'mere_profession', 'type_acte', 'date_declaration', 'declarant', 'profession_declarant', 'tribunal', 'officier_etat_civil', 'observations'],
            'mariage' => ['epoux', 'epouse', 'date_acte', 'lieu_acte', 'celebration', 'notaire1', 'notaire2', 'numero_acte', 'observations'],
            'deces' => ['nom', 'prenom', 'date_acte', 'lieu_acte', 'declarant', 'profession_declarant', 'observations'],
            default => ['nom_concerne', 'precision_demande'],
        };

        $details = [];
        foreach ($fields as $field) {
            $details[$field] = trim((string) ($p[$field] ?? ''));
        }

        $errors = [];
        $required = match ($type) {
            'naissance' => ['nom', 'prenom', 'date_naissance', 'lieu_naissance', 'sexe', 'pere_nom_prenom', 'pere_profession', 'mere_nom_prenom', 'mere_profession', 'type_acte', 'date_declaration'],
            'mariage' => ['epoux', 'epouse', 'date_acte', 'lieu_acte', 'celebration'],
            'deces' => ['nom', 'prenom', 'date_acte', 'lieu_acte'],
            default => ['nom_concerne', 'precision_demande'],
        };

        foreach ($required as $field) {
            if ($details[$field] === '') {
                $errors[] = 'Complétez le champ obligatoire : ' . str_replace('_', ' ', $field) . '.';
            }
        }

        if ($type === 'naissance' && !in_array($details['sexe'], ['Féminin', 'Masculin'], true)) {
            $errors[] = 'Choisissez le sexe dans la liste.';
        }
        if ($type === 'naissance' && !in_array($details['type_acte'], ['original', 'declaration', 'jugement'], true)) {
            $errors[] = 'Choisissez l’origine de l’acte.';
        }
        if ($type === 'naissance' && $details['type_acte'] === 'jugement' && $details['tribunal'] === '') {
            $errors[] = 'Précisez le tribunal.';
        }
        if ($type === 'naissance' && $details['type_acte'] !== 'jugement' && ($details['declarant'] === '' || $details['profession_declarant'] === '')) {
            $errors[] = 'Précisez le déclarant et sa profession.';
        }
        if ($type === 'mariage' && !in_array($details['celebration'], ['municipalite', 'notaires', 'municipalite_et_notaires'], true)) {
            $errors[] = 'Choisissez le ou les modes de célébration.';
        }
        if ($type === 'mariage' && in_array($details['celebration'], ['notaires', 'municipalite_et_notaires'], true) && ($details['notaire1'] === '' || $details['notaire2'] === '')) {
            $errors[] = 'Indiquez le nom des deux notaires.';
        }

        foreach (['date_naissance', 'date_declaration', 'date_acte'] as $field) {
            if (empty($details[$field])) {
                continue;
            }

            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $details[$field]);
            $dateErrors = \DateTimeImmutable::getLastErrors();
            if (!$date || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count'])) || $date > new \DateTimeImmutable('today')) {
                $errors[] = 'Vérifiez la date saisie.';
            }
        }

        foreach ($details as $value) {
            if (mb_strlen($value, 'UTF-8') > 1000) {
                $errors[] = 'Un champ dépasse la longueur autorisée.';
            }
        }

        $name = match ($type) {
            'naissance', 'deces' => trim(($details['prenom'] ?? '') . ' ' . ($details['nom'] ?? '')),
            'mariage' => trim(($details['epoux'] ?? '') . ' / ' . ($details['epouse'] ?? '')),
            default => $details['nom_concerne'] ?? '',
        };

        return [$details, $errors, $name];
    }

    /** Métier citoyen : rechercher et consulter le catalogue des services actifs. */
    public function services(): void
    {
        $recherche = mb_substr(posteText($_GET, 'q'), 0, 100);
        $services = $this->rechercherServices(null, $recherche);
        $currentPage = 'municipalite-services';
        $title = 'Services municipaux · E-Tounsi';
        $this->renderFront('municipalite/services', compact('services', 'currentPage', 'title', 'recherche'));
    }

    /** Métier citoyen : afficher les démarches dont le parcours exige un rendez-vous. */
    public function rendezVous(): void
    {
        $recherche = mb_substr(posteText($_GET, 'q'), 0, 100);
        $services = $this->rechercherServices('rendez_vous', $recherche);
        $currentPage = 'municipalite-rendez-vous';
        $title = 'Rendez-vous municipaux · E-Tounsi';
        $this->renderFront('municipalite/services', compact('services', 'currentPage', 'title', 'recherche'));
    }

    private function rechercherServices(?string $modeTraitement, string $recherche): array
    {
        // R (Read) : catalogue des services actifs, filtré si une recherche est saisie.
        $sql = 'SELECT * FROM municipalite_service WHERE actif = 1';
        $parametres = [];

        if ($modeTraitement !== null) {
            $sql .= ' AND mode_traitement = :mode_traitement';
            $parametres['mode_traitement'] = $modeTraitement;
        }
        if ($recherche !== '') {
            $sql .= ' AND (libelle LIKE :libelle OR description LIKE :description OR pieces_requises LIKE :pieces)';
            $motif = '%' . $recherche . '%';
            $parametres['libelle'] = $motif;
            $parametres['description'] = $motif;
            $parametres['pieces'] = $motif;
        }

        $sql .= ' ORDER BY id_service';
        $statement = $this->db()->prepare($sql);
        $statement->execute($parametres);
        return $statement->fetchAll();
    }

    /** Métier citoyen : consulter uniquement les documents rattachés à son compte. */
    public function documents(): void
    {
        $recherche = mb_substr(posteText($_GET, 'q'), 0, 100);
        // JOINTURE : chaque document est rattaché à sa demande ; le WHERE limite aux demandes du citoyen connecté.
        $sql = 'SELECT doc.id_document, doc.id_demande, doc.type_document, doc.statut AS document_statut, doc.date_depot, d.date_depot AS date_demande, d.statut AS demande_statut FROM municipalite_document doc JOIN municipalite_demande d ON d.id_demande = doc.id_demande WHERE d.id_citoyen = :citoyen';
        $parametres = ['citoyen' => $this->citoyenId()];
        if ($recherche !== '') {
            $sql .= ' AND (doc.type_document LIKE :type_document OR CAST(doc.id_demande AS CHAR) LIKE :numero_demande OR doc.statut LIKE :statut_document OR d.statut LIKE :statut_demande)';
            $motif = '%' . $recherche . '%';
            $parametres['type_document'] = $motif;
            $parametres['numero_demande'] = $motif;
            $parametres['statut_document'] = $motif;
            $parametres['statut_demande'] = $motif;
        }
        $sql .= ' ORDER BY doc.date_depot DESC, doc.id_document DESC';
        $query = $this->db()->prepare($sql);
        $query->execute($parametres);
        $documents = $query->fetchAll();
        $currentPage = 'municipalite-documents';
        $title = 'Mes documents municipaux · E-Tounsi';
        $this->renderFront('municipalite/documents', compact('documents', 'currentPage', 'title', 'recherche'));
    }
    /** Affiche le formulaire adapté au service choisi (naissance, mariage, décès, etc.). */
    public function nouveau(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $statement = $this->db()->prepare('SELECT * FROM municipalite_service WHERE id_service = ? AND actif = 1');
        $statement->execute([$id]);
        $service = $statement->fetch();

        if (!$service) {
            $this->flash('danger', 'Service municipal introuvable.');
            $this->redirect('municipalite-services');
        }

        $currentPage = 'municipalite-services';
        $title = $service['libelle'] . ' · E-Tounsi';
        $delegations = require __DIR__ . '/../Data/municipalite-delegations.php';

        // Liste des propriétés du citoyen (seulement pour l'autorisation du domaine public)
        $proprietes = [];
        if ($service['libelle'] === self::SERVICE_DOMAINE_PUBLIC) {
            $proprieteController = new ProprieteController();
            $proprietes = $proprieteController->listerProprietesCitoyen($this->citoyenId());
        }
        $this->renderFront('municipalite/formulaire', compact('service', 'delegations', 'currentPage', 'title', 'proprietes'));
    }
    /**
     * Métier citoyen : valide puis enregistre la demande.
     * Une transaction SQL regroupe demande, document, rendez-vous éventuel,
     * paiement éventuel et notification initiale : tout est validé ou annulé ensemble.
     */
    public function enregistrer(): void
    {
        $id = (int) ($_POST['id_service'] ?? 0);
        $statement = $this->db()->prepare('SELECT * FROM municipalite_service WHERE id_service = ? AND actif = 1');
        $statement->execute([$id]);
        $service = $statement->fetch();

        if (!$service) {
            $this->flash('danger', 'Service municipal introuvable.');
            $this->redirect('municipalite-services');
        }

        $telephone = $this->phone((string) ($_POST['telephone_contact'] ?? ''));
        $errors = [];
        if (!$telephone) {
            $errors[] = 'Téléphone tunisien invalide : utilisez 8 chiffres, par exemple 20123456.';
        }

        // Lien avec la Recette des Finances : la propriété doit appartenir au citoyen
        // et ne doit avoir aucun impôt non payé
        $idPropriete = null;
        if ($service['libelle'] === self::SERVICE_DOMAINE_PUBLIC) {
            $idPropriete = (int) ($_POST['id_propriete'] ?? 0);
            $proprieteController = new ProprieteController();
            $impotController = new ImpotController();
            if (!$proprieteController->recupererProprieteCitoyen($idPropriete, $this->citoyenId())) {
                $errors[] = 'Choisissez une de vos propriétés.';
            } elseif ($impotController->compterImpotsNonPayesPropriete($idPropriete) > 0) {
                $errors[] = 'Cette propriété a des impôts non payés. Réglez-les dans la Recette des Finances avant de demander cette autorisation.';
            }

            $nomConcerne = trim($_POST['nom_concerne'] ?? '');
            if (strlen($nomConcerne) < 3) {
                $errors[] = 'Le nom et prénom doit contenir au moins 3 caractères.';
            } elseif (is_numeric($nomConcerne)) {
                $errors[] = 'Le nom et prénom doit être un texte, pas un nombre.';
            }
        }

        [$details, $detailErrors, $name] = $this->details($service['type_formulaire'], $_POST);
        $errors = array_merge($errors, $detailErrors);
        $governorate = '';
        $delegation = '';
        $appointmentDate = null;

        if ($service['mode_traitement'] === 'rendez_vous') {
            $map = require __DIR__ . '/../Data/municipalite-delegations.php';
            $governorate = trim((string) ($_POST['gouvernorat'] ?? ''));
            $delegation = trim((string) ($_POST['delegation'] ?? ''));
            $rawDate = trim((string) ($_POST['date_souhaitee'] ?? ''));
            $appointmentDate = \DateTimeImmutable::createFromFormat('Y-m-d\\TH:i', $rawDate);
            $dateErrors = \DateTimeImmutable::getLastErrors();

            if (!isset($map[$governorate]) || !in_array($delegation, $map[$governorate] ?? [], true)) {
                $errors[] = 'Choisissez une délégation du gouvernorat sélectionné.';
            }
            if (!$appointmentDate || ($dateErrors && ($dateErrors['warning_count'] || $dateErrors['error_count'])) || $appointmentDate <= new \DateTimeImmutable()) {
                $errors[] = 'Choisissez une date de rendez-vous future.';
            }

            $name = trim((string) ($_SESSION['prenom'] ?? '') . ' ' . (string) ($_SESSION['nom'] ?? ''));
        }

        if ($errors) {
            $this->flash('danger', implode(' ', $errors));
            $this->redirect('municipalite-demande', ['id' => $id]);
        }

        $details['telephone_contact'] = $telephone;
        $birthDate = $details['date_naissance'] ?? $details['date_acte'] ?? null;
        $birthPlace = $details['lieu_naissance'] ?? $details['lieu_acte'] ?? null;
        $request = new DemandeMunicipale(
            $id,
            $this->citoyenId(),
            $telephone,
            $name ?: null,
            $birthDate ?: null,
            $birthPlace ?: null,
            json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $governorate ?: null,
            $delegation ?: null,
            $appointmentDate?->format('Y-m-d H:i:s'),
            $idPropriete,
        );

        $db = $this->db();
        $db->beginTransaction();
        try {
            // C (Create) : création de la demande principale, puis des éléments métier associés ci-dessous.
            //finances
            $insertRequest = $db->prepare('INSERT INTO municipalite_demande (id_service,id_citoyen,nom_concerne,telephone_contact,date_acte,lieu_acte,precision_demande,gouvernorat,delegation,date_souhaitee,statut_rdv,id_propriete) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $insertRequest->execute([
                $request->getServiceId(),
                $request->getCitoyenId(),
                $request->getNomConcerne(),
                $request->getTelephone(),
                $request->getDateActe(),
                $request->getLieuActe(),
                $request->getDetailsJson(),
                $request->getGouvernorat(),
                $request->getDelegation(),
                $request->getDateSouhaitee(),
                $request->getDateSouhaitee() ? 'en_attente' : null,
                $request->getIdPropriete(),
            ]);
            $requestId = (int) $db->lastInsertId();
            MetiersMunicipalite::historique($db, $requestId, $this->citoyenId(), 'Depot', null, 'en_attente');
            if ($request->getIdPropriete() !== null) {
                RelationMunicipaliteFinances::lier($db, $requestId, $request->getIdPropriete());
            }


            $document = new DocumentMunicipal(null, $requestId, (string) $service['libelle'], null, null, null, null, 'en_attente_demande');
            $db->prepare('INSERT INTO municipalite_document (id_demande,type_document,statut) VALUES (?,?,?)')
                ->execute([$document->getIdDemande(), $document->getTypeDocument(), $document->getStatut()]);

            if ($appointmentDate) {
                // C (Create) conditionnel : un rendez-vous n'est créé que pour un parcours au guichet.
                $appointment = new RendezVous(null, $requestId, $governorate, $delegation, $appointmentDate->format('Y-m-d H:i:s'));
                $insertAppointment = $db->prepare('INSERT INTO municipalite_rendez_vous (id_demande,gouvernorat,delegation,date_rendez_vous,statut) VALUES (?,?,?,?,?)');
                $insertAppointment->execute([
                    $appointment->getIdDemande(),
                    $appointment->getGouvernorat(),
                    $appointment->getDelegation(),
                    $appointment->getDateSouhaitee(),
                    $appointment->getStatut(),
                ]);
            }

            if ((float) $service['frais'] > 0) {
                $canal = $request->getIdPropriete() !== null ? 'finances_guichet' : 'demo';
                $insertPayment = $db->prepare('INSERT INTO municipalite_paiement (id_demande,montant,mode_paiement) VALUES (?,?,?)');
                $insertPayment->execute([$requestId, $service['frais'], $canal]);
            }

            $message = $request->getIdPropriete() !== null
                ? 'Votre demande est reçue. Réglez les frais de ' . number_format((float) $service['frais'], 3, ',', ' ') . ' DT au guichet de l’administration des Finances avec la référence DM-' . str_pad((string) $requestId, 5, '0', STR_PAD_LEFT) . '. La municipalité traitera le dossier après confirmation du paiement.'
                : ($appointmentDate
                ? 'Votre demande de rendez-vous est reçue et attend la confirmation de la municipalité.'
                : 'Votre demande a été enregistrée. Vous recevrez une notification lorsque son état changera.');
            $insertNotification = $db->prepare('INSERT INTO municipalite_notification (id_citoyen,id_demande,titre,message) VALUES (?,?,?,?)');
            $insertNotification->execute([$this->citoyenId(), $requestId, 'Demande reçue', $message]);
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            error_log($exception->getMessage());
            $this->flash('danger', 'La demande n’a pas pu être enregistrée. Vérifiez que le schéma municipal est installé dans la base utilisée.');
            $this->redirect('municipalite-services');
        }

        $this->flash('success', 'Votre demande a été envoyée. Vous pouvez imprimer son récépissé.');
        $this->redirect('municipalite-recu', ['id' => $requestId]);
    }
    /** Métier citoyen : retrouver ses demandes et notifications, sans voir celles d'autrui. */
    public function suivi(): void
    {
        MetiersMunicipalite::envoyerRappels($this->db(), $this->citoyenId());
        $query = $this->db()->prepare('SELECT d.*, s.libelle, s.frais, s.mode_traitement, p.statut AS paiement_statut, p.mode_paiement, p.id_paiement, p.reference AS paiement_reference, doc.statut AS document_statut, doc.type_document AS document_type FROM municipalite_demande d JOIN municipalite_service s ON s.id_service = d.id_service LEFT JOIN municipalite_paiement p ON p.id_demande = d.id_demande LEFT JOIN municipalite_document doc ON doc.id_demande = d.id_demande WHERE d.id_citoyen = ? ORDER BY d.date_depot DESC, d.id_demande DESC');
        $query->execute([$this->citoyenId()]);
        $demandes = $query->fetchAll();

        $notificationQuery = $this->db()->prepare('SELECT * FROM municipalite_notification WHERE id_citoyen = ? ORDER BY cree_le DESC LIMIT 30');
        $notificationQuery->execute([$this->citoyenId()]);
        $notifications = $notificationQuery->fetchAll();

        $currentPage = 'municipalite-suivi';
        $title = 'Mes demandes municipales · E-Tounsi';
        $configPath = __DIR__ . '/../../config.local.php';
        $config = is_file($configPath) ? require $configPath : [];
        $carteActive = !empty($config['konnect_api_key']) && !empty($config['konnect_wallet_id']);
        $demoActive = ($config['app_env'] ?? 'production') === 'development';

        $this->renderFront('municipalite/suivi', compact('demandes', 'notifications', 'currentPage', 'title', 'carteActive', 'demoActive'));
    }

    /** Affiche le récépissé appartenant au citoyen connecté ; la vue propose son impression. */
    public function recu(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $query = $this->db()->prepare('SELECT d.*, s.libelle, s.frais, s.mode_traitement, p.statut AS paiement_statut, p.mode_paiement, p.id_paiement, p.reference AS paiement_reference, doc.statut AS document_statut, doc.type_document AS document_type FROM municipalite_demande d JOIN municipalite_service s ON s.id_service = d.id_service LEFT JOIN municipalite_paiement p ON p.id_demande = d.id_demande LEFT JOIN municipalite_document doc ON doc.id_demande = d.id_demande WHERE d.id_demande = ? AND d.id_citoyen = ?');
        $query->execute([$id, $this->citoyenId()]);
        $demande = $query->fetch();

        if (!$demande) {
            $this->flash('danger', 'Récépissé introuvable.');
            $this->redirect('municipalite-suivi');
        }

        $details = json_decode((string) $demande['precision_demande'], true) ?: [];
        $currentPage = 'municipalite-suivi';
        $title = 'Récépissé DM-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT) . ' · E-Tounsi';
        $configPath = __DIR__ . '/../../config.local.php';
        $config = is_file($configPath) ? require $configPath : [];
        $carteActive = !empty($config['konnect_api_key']) && !empty($config['konnect_wallet_id']);
        $demoActive = ($config['app_env'] ?? 'production') === 'development';

        $this->renderFront('municipalite/recu', compact('demande', 'details', 'currentPage', 'title', 'carteActive', 'demoActive'));
    }
    /** Télécharge le récépissé du citoyen connecté. */
    public function recuPdf(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $query = $this->db()->prepare('SELECT d.*,s.libelle,s.frais,p.statut AS paiement_statut,
            p.reference AS paiement_reference FROM municipalite_demande d
            JOIN municipalite_service s ON s.id_service=d.id_service
            LEFT JOIN municipalite_paiement p ON p.id_demande=d.id_demande
            WHERE d.id_demande=? AND d.id_citoyen=?');
        $query->execute([$id, $this->citoyenId()]);
        $demande = $query->fetch();
        if (!$demande) {
            http_response_code(404);
            exit('Récépissé introuvable.');
        }
        $details = json_decode((string) $demande['precision_demande'], true) ?: [];
        $pdf = RecuMunicipalPdf::generer($demande, $details);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="municipalite-DM-' . $id . '.pdf"');
        header('Cache-Control: private, no-store');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }

    /** Tableau de bord réservé aux administrateurs. */
    public function statistiquesAdmin(): void
    {
        CitoyenController::requireAdmin();
        $statistiques = MetiersMunicipalite::statistiques($this->db());
        $historique = MetiersMunicipalite::listeHistorique($this->db());
        $currentPage = 'admin-municipalite-statistiques';
        $title = 'Pilotage municipal · Back Office';
        $this->renderBack('municipalite/statistiques', compact('statistiques', 'historique', 'currentPage', 'title'));
    }

    /** Initialise le paiement en ligne si Konnect est configuré dans config.local.php. */
    public function payer(): void
    {
        $id = (int) ($_POST['id_demande'] ?? 0);
        $query = $this->db()->prepare('SELECT p.* FROM municipalite_paiement p
            JOIN municipalite_demande d ON d.id_demande=p.id_demande
            WHERE p.id_demande=? AND d.id_citoyen=? AND p.statut="en_attente"');
        $query->execute([$id, $this->citoyenId()]);
        $paiement = $query->fetch();
        if (!$paiement) {
            $this->flash('warning', 'Aucun paiement en attente pour cette demande.');
            $this->redirect('municipalite-suivi');
        }
        if (($paiement['mode_paiement'] ?? '') === 'finances_guichet') {
            $this->flash('info', 'Ces frais sont à régler au guichet des Finances.');
            $this->redirect('municipalite-suivi');
        }
        try {
            $config = KonnectMunicipalite::config();
            $root = rtrim((string) ($config['public_url'] ?? ''), '/');
            if (!$root || empty($config['konnect_wallet_id'])) {
                throw new RuntimeException('Configuration Konnect incomplète.');
            }
            $payload = [
                'receiverWalletId' => $config['konnect_wallet_id'], 'token' => 'TND',
                'amount' => (int) round((float) $paiement['montant'] * 1000),
                'type' => 'immediate', 'description' => 'Frais municipaux #' . $id,
                'acceptedPaymentMethods' => ['bank_card'], 'lifespan' => 20,
                'checkoutForm' => true, 'addPaymentFeesToAmount' => false,
                'orderId' => 'ETM-' . $id . '-' . $paiement['id_paiement'],
                'successUrl' => $root . '/index.php?page=municipalite-paiement-retour&id=' . $id,
                'failUrl' => $root . '/index.php?page=municipalite-paiement-retour&id=' . $id . '&cancel=1',
            ];
            if (str_starts_with($root, 'https://')) {
                $payload['webhook'] = $root . '/index.php?page=municipalite-konnect-webhook';
            }
            $response = KonnectMunicipalite::api($config, '/payments/init-payment', $payload);
            $url = $response['payUrl'] ?? '';
            $reference = $response['paymentRef'] ?? '';
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            if (parse_url($url, PHP_URL_SCHEME) !== 'https'
                || ($host !== 'konnect.network' && !str_ends_with($host, '.konnect.network'))
                || !preg_match('/^[a-f0-9]{24}$/i', $reference)) {
                throw new RuntimeException('Réponse de paiement invalide.');
            }
            $this->db()->prepare('UPDATE municipalite_paiement SET mode_paiement="konnect",reference=?
                WHERE id_paiement=? AND statut="en_attente"')->execute([$reference, $paiement['id_paiement']]);
            header('Location: ' . $url);
            exit;
        } catch (Throwable $e) {
            error_log('Konnect municipalité : ' . $e->getMessage());
            $this->flash('danger', 'Paiement Konnect indisponible. Vérifiez la configuration.');
            $this->redirect('municipalite-suivi');
        }
    }

    public function retourPaiement(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $query = $this->db()->prepare('SELECT p.reference FROM municipalite_paiement p
            JOIN municipalite_demande d ON d.id_demande=p.id_demande
            WHERE p.id_demande=? AND d.id_citoyen=? AND p.mode_paiement="konnect"');
        $query->execute([$id, $this->citoyenId()]);
        $reference = $query->fetchColumn();
        if (!$reference) $this->redirect('municipalite-suivi');
        try {
            $ok = KonnectMunicipalite::confirmer($this->db(), (string) $reference, KonnectMunicipalite::config());
            $this->flash($ok ? 'success' : 'warning', $ok ? 'Paiement confirmé.' : 'Paiement non confirmé.');
        } catch (Throwable $e) {
            $this->flash('warning', 'La confirmation est momentanément indisponible.');
        }
        $this->redirect('municipalite-recu', ['id' => $id]);
    }

    public function webhookKonnect(): void
    {
        $reference = $_GET['payment_ref'] ?? '';
        if (!is_string($reference) || !preg_match('/^[a-f0-9]{24}$/i', $reference)) {
            http_response_code(400);
            exit('Référence invalide.');
        }
        try {
            $ok = KonnectMunicipalite::confirmer($this->db(), $reference, KonnectMunicipalite::config());
            if ($ok && $this->citoyenId() > 0) {
                $query = $this->db()->prepare('SELECT p.id_demande FROM municipalite_paiement p
                    JOIN municipalite_demande d ON d.id_demande=p.id_demande
                    WHERE p.reference=? AND d.id_citoyen=?');
                $query->execute([$reference, $this->citoyenId()]);
                $id = $query->fetchColumn();
                if ($id) $this->redirect('municipalite-recu', ['id' => $id]);
            }
            http_response_code($ok ? 200 : 409);
            echo $ok ? 'Paiement confirmé.' : 'Paiement non confirmé.';
        } catch (Throwable $e) {
            error_log('Webhook municipal : ' . $e->getMessage());
            http_response_code(503);
            echo 'Confirmation indisponible.';
        }
    }
    /** Paiement fictif réservé au développement : aucune carte ni somme réelle n'est débitée. */
    public function payerDemo(): void {
        $cfg=is_file(__DIR__.'/../../config.local.php')?require __DIR__.'/../../config.local.php':[];
        if(($cfg['app_env']??'production')!=='development'){$this->flash('danger','Le paiement de démonstration est désactivé hors du mode développement.');$this->redirect('municipalite-suivi');}
        $id=(int)($_POST['id_demande']??0);$q=$this->db()->prepare('SELECT p.id_paiement,p.mode_paiement FROM municipalite_paiement p JOIN municipalite_demande d ON d.id_demande=p.id_demande WHERE p.id_demande=? AND d.id_citoyen=? AND p.statut="en_attente"');$q->execute([$id,$this->citoyenId()]);$p=$q->fetch();if(!$p){$this->flash('warning','Aucun paiement en attente.');$this->redirect('municipalite-suivi');}if(($p['mode_paiement']??'')==='finances_guichet'){$this->flash('info','Ces frais doivent être réglés au guichet des Finances.');$this->redirect('municipalite-suivi');}
        $ref='DEMO-ETM-'.$id.'-'.bin2hex(random_bytes(4));$this->db()->prepare('UPDATE municipalite_paiement SET statut="payee",mode_paiement="demo",reference=?,paye_le=NOW() WHERE id_paiement=?')->execute([$ref,$p['id_paiement']]);$this->db()->prepare('INSERT INTO municipalite_notification (id_citoyen,id_demande,titre,message) VALUES (?,?,?,?)')->execute([$this->citoyenId(),$id,'Paiement de démonstration','Le paiement de démonstration a été enregistré. Aucune transaction bancaire réelle n’a eu lieu.']);$this->flash('info','Paiement de démonstration enregistré. Aucune somme n’a été débitée.');$this->redirect('municipalite-recu',['id'=>$id]);
    }
    /** Back Office : liste les demandes, rendez-vous et états de paiement pour l'admin. */
    public function demandesAdmin(): void
    {
        CitoyenController::requireAdmin();
        // R (Read) + JOINTURES : associe chaque demande à son service et son citoyen ; le paiement peut être absent.
        $filtres = ['q' => mb_substr(posteText($_GET, 'q'), 0, 100),
            'statut' => posteText($_GET, 'statut'), 'du' => posteText($_GET, 'du'), 'au' => posteText($_GET, 'au')];
        if (!in_array($filtres['statut'], ['', 'en_attente', 'en_cours', 'approuvee', 'document_pret', 'rejetee', 'annulee'], true)) $filtres['statut'] = '';
        foreach (['du', 'au'] as $cle) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $filtres[$cle]);
            if (!$date || $date->format('Y-m-d') !== $filtres[$cle]) $filtres[$cle] = '';
        }
        $demandes = MetiersMunicipalite::rechercher($this->db(), $filtres);
        $currentPage = 'admin-demandes-municipales';
        $title = 'Demandes municipales · Back Office';
        $peutTraiter = true;

        $this->renderBack('municipalite/demandes', compact('demandes', 'filtres', 'currentPage', 'title', 'peutTraiter'));
    }
    /** Back Office : met à jour l'état d'un dossier et avertit le citoyen du changement. */
    public function relationsCNAMAdmin(): void
    {
        CitoyenController::requireAdmin();
        $relations = RelationMunicipaliteCNAM::lister($this->db());
        $currentPage = 'admin-municipalite-relations-cnam';
        $title = 'Relation Municipalité–CNAM · Back Office';
        $this->renderBack('municipalite/relations-cnam', compact('relations', 'currentPage', 'title'));
    }

    public function relationsFinancesAdmin(): void
    {
        CitoyenController::requireAdmin();
        $relations = RelationMunicipaliteFinances::lister($this->db());
        $currentPage = 'admin-municipalite-relations-finances';
        $title = 'Relation Municipalité–Finances · Back Office';
        $this->renderBack('municipalite/relations-finances', compact('relations', 'currentPage', 'title'));
    }
    public function statutAdmin(): void
    {
        CitoyenController::requireAdmin();
        $id = (int) ($_POST['id_demande'] ?? 0);
        $status = (string) ($_POST['statut'] ?? '');
        $allowedStatuses = ['en_attente', 'en_cours', 'approuvee', 'document_pret', 'rejetee'];

        if (!in_array($status, $allowedStatuses, true)) {
            $this->flash('danger', 'Statut invalide.');
            $this->redirect('admin-demandes-municipales');
        }

        $db = $this->db();
        $query = $db->prepare('SELECT d.id_citoyen, d.statut, d.id_propriete, s.libelle, p.statut AS paiement_statut FROM municipalite_demande d JOIN municipalite_service s ON s.id_service = d.id_service LEFT JOIN municipalite_paiement p ON p.id_demande=d.id_demande WHERE d.id_demande = ?');
        $query->execute([$id]);
        $before = $query->fetch();

        if (!$before) {
            $this->flash('danger', 'Demande introuvable.');
            $this->redirect('admin-demandes-municipales');
        }

        if ($before['libelle'] === self::SERVICE_DOMAINE_PUBLIC
            && in_array($status, ['en_cours', 'approuvee', 'document_pret'], true)
            && ($before['paiement_statut'] ?? '') !== 'payee') {
            $this->flash('warning', 'La demande ne peut pas être traitée avant la confirmation du règlement par l’administration des Finances.');
            $this->redirect('admin-demandes-municipales');
        }

        $db->prepare('UPDATE municipalite_demande SET statut = ?, statut_rdv = CASE WHEN date_souhaitee IS NULL THEN statut_rdv WHEN ? = "approuvee" THEN "confirme" WHEN ? = "rejetee" THEN "refuse" ELSE statut_rdv END WHERE id_demande = ?')
            ->execute([$status, $status, $status, $id]);

        $documentStatus = match ($status) {
            'en_cours', 'approuvee' => 'en_preparation',
            'document_pret' => 'pret_a_retirer',
            'rejetee' => 'rejete',
            default => null,
        };

        if ($documentStatus !== null) {
            $document = new DocumentMunicipal(null, $id, (string) $before['libelle'], null, null, null, null, $documentStatus);
            $db->prepare('INSERT INTO municipalite_document (id_demande,type_document,statut) VALUES (?,?,?) ON DUPLICATE KEY UPDATE type_document=VALUES(type_document),statut=VALUES(statut)')
                ->execute([$document->getIdDemande(), $document->getTypeDocument(), $document->getStatut()]);
        }

        $db->prepare('UPDATE municipalite_rendez_vous SET statut = CASE WHEN ? = "approuvee" THEN "confirme" WHEN ? = "rejetee" THEN "refuse" ELSE statut END WHERE id_demande = ?')
            ->execute([$status, $status, $id]);

        if ($before['statut'] !== $status) {
            MetiersMunicipalite::historique($db, $id, $this->citoyenId(), 'Changement de statut', $before['statut'], $status);
            $messages = [
                'en_cours' => 'Votre demande est en cours de traitement.',
                'approuvee' => 'Votre demande a été approuvée.',
                'document_pret' => 'Votre document est prêt à retirer au guichet municipal.',
                'rejetee' => 'Votre demande a été refusée. Contactez la municipalité pour les précisions.',
            ];
            $message = $messages[$status] ?? 'Le statut de votre demande a été mis à jour.';
            $db->prepare('INSERT INTO municipalite_notification (id_citoyen,id_demande,titre,message) VALUES (?,?,?,?)')
                ->execute([$before['id_citoyen'], $id, 'Mise à jour municipale', $message]);
        }

        $this->flash('success', 'Statut de la demande mis à jour.');
        $this->redirect('admin-demandes-municipales');
    }

    /** Back Office / lecture : affiche les services et tarifs configurés. */
    public function servicesAdmin(): void
    {
        CitoyenController::requireAdmin();
        // R (Read) admin : afficher aussi les services inactifs pour permettre leur réactivation/modification.
        $services = $this->db()->query('SELECT s.*,
            (SELECT COUNT(*) FROM municipalite_demande d WHERE d.id_service=s.id_service) AS nombre_demandes
            FROM municipalite_service s ORDER BY s.actif DESC,s.id_service')->fetchAll();
        $currentPage = 'admin-services-municipaux';
        $title = 'Services municipaux · Back Office';
        $this->renderBack('municipalite/services-admin', compact('services', 'currentPage', 'title'));
    }

    /** Actions réservées à l'administrateur sur la publication des services. */
    public function gererServiceAdmin(): void
    {
        CitoyenController::requireAdmin();
        $id = filter_var($_POST['id_service'] ?? null, FILTER_VALIDATE_INT) ?: 0;
        $action = is_string($_POST['action_service'] ?? null) ? $_POST['action_service'] : '';
        try {
            $resultat = MunicipaliteService::gerer($this->db(), $id, $action);
        } catch (PDOException $e) {
            error_log('Gestion service municipal : ' . $e->getMessage());
            $this->flash('danger', 'Action impossible. Le service a été conservé.');
            $this->redirect('admin-services');
        }
        if ($resultat === 'utilise') {
            $this->flash('warning', 'Ce service possède des demandes. Archivez-le pour conserver leur historique.');
        } elseif ($resultat !== 'ok') {
            $this->flash('danger', 'Service ou action invalide.');
        } else {
            $messages = ['activer' => 'Service publié.', 'archiver' => 'Service archivé.', 'supprimer' => 'Service supprimé.'];
            auditEvenement('MUNICIPALITE_SERVICE_ACTION', $messages[$action], $id);
            $this->flash('success', $messages[$action]);
        }
        $this->redirect('admin-services');
    }

    /**
     * Back Office / Create-Update : ajoute ou modifie un service après validation.
     * Un service peut être désactivé (actif = 0) pour préserver l'historique des demandes.
     */
    public function enregistrerServiceAdmin(): void
    {
        CitoyenController::requireAdmin();

        $id = filter_var($_POST['id_service'] ?? '0', FILTER_VALIDATE_INT);
        $libelle = trim((string) ($_POST['libelle'] ?? ''));
        $type = trim((string) ($_POST['type_formulaire'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $pieces = trim((string) ($_POST['pieces_requises'] ?? ''));
        $fraisBrut = str_replace(',', '.', trim((string) ($_POST['frais'] ?? '')));
        $mode = (string) ($_POST['mode_traitement'] ?? '');
        $actifBrut = (string) ($_POST['actif'] ?? '1');
        $types = ['general', 'naissance', 'mariage', 'deces'];
        $modes = ['formulaire', 'rendez_vous'];

        $valide = $id !== false && $id >= 0
            && mb_strlen($libelle) >= 2 && mb_strlen($libelle) <= 150
            && in_array($type, $types, true)
            && $description !== '' && mb_strlen($description) <= 5000
            && $pieces !== '' && mb_strlen($pieces) <= 5000
            && preg_match('/^(?:\d{1,8})(?:\.\d{1,3})?$/', $fraisBrut) === 1
            && in_array($mode, $modes, true)
            && in_array($actifBrut, ['0', '1'], true);

        if (!$valide) {
            $this->flash('danger', 'Vérifiez le nom, le type, la description, les pièces, le tarif et le parcours du service.');
            $this->redirect('admin-services');
        }

        $db = $this->db();
        try {
            if ($id === 0) {
                // C (Create) : id_service absent ou égal à 0 => insertion d'un nouveau service.
                $sql = 'INSERT INTO municipalite_service
                        (libelle, type_formulaire, description, pieces_requises, frais, mode_traitement, actif)
                        VALUES (?, ?, ?, ?, ?, ?, ?)';
                $db->prepare($sql)->execute([$libelle, $type, $description, $pieces, $fraisBrut, $mode, (int) $actifBrut]);
                $savedId = (int) $db->lastInsertId();
                $action = 'créé';
            } else {
                // U (Update) : un identifiant existant sélectionne le service à modifier.
                $exists = $db->prepare('SELECT id_service FROM municipalite_service WHERE id_service = ?');
                $exists->execute([$id]);
                if (!$exists->fetchColumn()) {
                    $this->flash('danger', 'Le service demandé n’existe plus.');
                    $this->redirect('admin-services');
                }
                $sql = 'UPDATE municipalite_service
                        SET libelle = ?, type_formulaire = ?, description = ?, pieces_requises = ?,
                            frais = ?, mode_traitement = ?, actif = ?
                        WHERE id_service = ?';
                $db->prepare($sql)->execute([$libelle, $type, $description, $pieces, $fraisBrut, $mode, (int) $actifBrut, $id]);
                $savedId = $id;
                $action = 'modifié';
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $this->flash('danger', 'Un service porte déjà ce nom. Choisissez un libellé différent.');
                $this->redirect('admin-services');
            }
            throw $exception;
        }

        auditEvenement('MUNICIPALITE_SERVICE_SAVED', 'Service municipal ' . $action . ' : ' . $libelle . '.', $savedId);
        $this->flash('success', 'Le service municipal a été enregistré.');
        $this->redirect('admin-services');
    }

}
