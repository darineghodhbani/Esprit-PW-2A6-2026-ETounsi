<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/../Security/MunicipaliteAuthorization.php';
require_once __DIR__ . '/../Models/ChatbotTicket.php';
require_once __DIR__ . '/../Models/ChatbotNotification.php';

/*
 * Page « Qualité Aslema » du Back Office : ce que les citoyens demandent à l'assistant et comment il répond.
 * Lecture seule sur les tables chatbot_*. Les questions sont déjà masquées à l'enregistrement (courriels, numéros)
 * et les réponses sur un dossier personnel ne sont jamais conservées.
 */
class AslemaQualiteController extends Controller {
    public const PERIODES = [7 => '7 derniers jours', 30 => '30 derniers jours', 0 => 'Depuis le début'];
    public const MODULES = ['municipalite' => 'Municipalité', 'cnam' => 'CNAM', 'poste' => 'La Poste', 'transport' => 'Transport',
        'finances' => 'Finances', 'tous' => 'Toutes les administrations', 'aucun' => 'Compte et site'];
    public const LANGUES = ['fr' => 'Français', 'ar' => 'Arabe', 'derja' => 'Derja', 'arabizi' => 'Arabizi'];

    public function index(): void {
        CitoyenController::requireAdmin();
        $periode = (int) ($_GET['periode'] ?? 30);
        if (!array_key_exists($periode, self::PERIODES)) $periode = 30;

        $this->renderBack('aslema/qualite', [
            'title' => 'Qualité Aslema — E-Tounsi',
            'currentPage' => 'admin-aslema',
            'periode' => $periode,
            'aslema' => $this->indicateurs($periode),
        ]);
    }

    public const STATUTS_TICKET = ['ouvert' => 'En attente', 'repondu' => 'Répondues', 'tous' => 'Toutes'];

    /** Questions que les citoyens ont demandé de transmettre à un agent. */
    public function agents(): void {
        $equipe = $this->equipeAutorisee('consulter_demandes');
        $statut = is_string($_GET['statut'] ?? null) && isset(self::STATUTS_TICKET[$_GET['statut']]) ? $_GET['statut'] : 'ouvert';
        $module = $equipe ?? (is_string($_GET['module'] ?? null) && isset(self::MODULES[$_GET['module']]) ? $_GET['module'] : '');
        $conditions = [];
        $valeurs = [];
        if ($statut !== 'tous') { $conditions[] = 't.statut = ?'; $valeurs[] = $statut; }
        if ($module !== '') { $conditions[] = 't.module = ?'; $valeurs[] = $module; }
        $db = Database::getConnection();
        $q = $db->prepare('SELECT t.*, c.nom, c.prenom, m.langue FROM chatbot_ticket t JOIN citoyen c ON c.id_citoyen = t.id_citoyen
            JOIN chatbot_message m ON m.id_message = t.id_message' . ($conditions ? ' WHERE ' . implode(' AND ', $conditions) : '')
            . " ORDER BY t.statut = 'ouvert' DESC, t.date_creation DESC LIMIT 100");
        $q->execute($valeurs);
        $this->renderBack('aslema/agents', [
            'title' => 'Questions pour un agent — E-Tounsi',
            'currentPage' => 'admin-aslema-agents',
            'statut' => $statut,
            'module' => $module,
            'tickets' => $q->fetchAll(),
            'equipe' => $equipe,
            'compte' => array_map('intval', array_column($this->compter($equipe), 'n', 'statut')),
        ]);
    }

    private function compter(?string $equipe): array {
        $q = Database::getConnection()->prepare('SELECT statut, COUNT(*) AS n FROM chatbot_ticket WHERE ? IS NULL OR module = ? GROUP BY statut');
        $q->execute([$equipe, $equipe]);
        return $q->fetchAll();
    }

    /** Admin : toutes les administrations (null). Agent municipal : seulement la Municipalité, selon ses droits du module. */
    private function equipeAutorisee(string $permission): ?string {
        if (($_SESSION['role'] ?? '') === 'agent') {
            MunicipaliteAuthorization::requirePermission((int) ($_SESSION['user_id'] ?? 0), $permission);
            return 'municipalite';
        }
        CitoyenController::requireAdmin();
        return null;
    }

    /** L'agent répond : la question est close et le citoyen reçoit la réponse dans sa bulle Aslema. */
    public function repondre(): void {
        $equipe = $this->equipeAutorisee('traiter_demandes');
        $id = $_POST['id_ticket'] ?? '';
        $reponse = trim(is_string($_POST['reponse'] ?? null) ? str_replace("\r\n", "\n", $_POST['reponse']) : '');
        $retour = 'index.php?page=admin-aslema-agents';
        if (!is_string($id) || !ctype_digit($id) || !mb_check_encoding($reponse, 'UTF-8') || mb_strlen($reponse) < 2 || mb_strlen($reponse) > 1500) {
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Écrivez une réponse de 2 à 1 500 caractères.'];
            header('Location: ' . $retour, true, 303);
            exit;
        }
        $db = Database::getConnection();
        $db->beginTransaction();
        $q = $db->prepare("UPDATE chatbot_ticket SET statut = 'repondu', reponse = ?, date_reponse = NOW() WHERE id_ticket = ? AND statut = 'ouvert' AND (? IS NULL OR module = ?)");
        $q->execute([$reponse, (int) $id, $equipe, $equipe]);
        if ($q->rowCount() !== 1) {
            $db->rollBack();
            $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Cette question a déjà reçu une réponse ou n’existe plus.'];
            header('Location: ' . $retour, true, 303);
            exit;
        }
        $t = $db->prepare('SELECT * FROM chatbot_ticket WHERE id_ticket = ?');
        $t->execute([(int) $id]);
        $t = $t->fetch();
        $ticket = new ChatbotTicket((int) $t['id_ticket'], (int) $t['id_message'], (int) $t['id_citoyen'], $t['module'], $t['question'], $t['statut'], $t['reponse']);
        $rappel = mb_strimwidth($ticket->getQuestion(), 0, 160, '…');
        $n = new ChatbotNotification(null, $ticket->getIdCitoyen(), 'ticket:' . $ticket->getIdTicket(), $ticket->getModule(), 'Réponse d’un agent', 'ردّ موظف',
            '« ' . $rappel . ' » — ' . $ticket->getReponse(), '«' . $rappel . '» — ' . $ticket->getReponse());
        $db->prepare('INSERT IGNORE INTO chatbot_notification (id_citoyen, cle, module, titre_fr, titre_ar, texte_fr, texte_ar, page) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$n->getIdCitoyen(), $n->getCle(), $n->getModule(), $n->getTitreFr(), $n->getTitreAr(), $n->getTexteFr(), $n->getTexteAr(), $n->getPage()]);
        $db->commit();
        $_SESSION['flash'] = ['type' => 'success', 'message' => 'Réponse envoyée. Le citoyen la verra dans sa bulle Aslema.'];
        header('Location: ' . $retour, true, 303);
        exit;
    }

    /** Rapport de la semaine : à imprimer ou enregistrer en PDF depuis le navigateur. */
    public function rapport(): void {
        CitoyenController::requireAdmin();
        $this->renderBack('aslema/rapport', [
            'title' => 'Rapport Aslema de la semaine — E-Tounsi',
            'currentPage' => 'admin-aslema',
            'semaine' => $this->indicateurs(7) + $this->suivi(7),
            'avant' => $this->indicateurs(7, 7) + $this->suivi(7, 7),
        ]);
    }

    /** Journées, questions transmises et réponses des agents sur une période. */
    public function suivi(int $periode, int $decalage = 0): array {
        $db = Database::getConnection();
        $fenetre = fn(string $colonne) => $colonne . ' >= NOW() - INTERVAL ' . ($periode + $decalage) . ' DAY'
            . ($decalage > 0 ? ' AND ' . $colonne . ' < NOW() - INTERVAL ' . $decalage . ' DAY' : '');
        $delais = array_map('intval', array_column($db->query("SELECT TIMESTAMPDIFF(MINUTE, date_creation, date_reponse) AS d FROM chatbot_ticket
            WHERE statut = 'repondu' AND " . $fenetre('date_reponse') . ' ORDER BY d')->fetchAll(), 'd'));
        return [
            'journees' => (int) $db->query("SELECT COUNT(*) FROM chatbot_message m JOIN chatbot_connaissance c ON c.id_connaissance = m.id_connaissance
                WHERE c.code = 'journee' AND m.controle = 'fixe' AND " . $fenetre('m.date_envoi'))->fetchColumn(),
            'transmises' => (int) $db->query('SELECT COUNT(*) FROM chatbot_ticket WHERE ' . $fenetre('date_creation'))->fetchColumn(),
            'repondues' => count($delais),
            'delai_min' => $delais ? $delais[intdiv(count($delais), 2)] : null,
            'en_attente' => (int) $db->query("SELECT COUNT(*) FROM chatbot_ticket WHERE statut = 'ouvert'")->fetchColumn(),
        ];
    }

    /** Tous les chiffres de la page, pour la période choisie (0 = depuis le début), éventuellement décalée dans le passé. */
    public function indicateurs(int $periode, int $decalage = 0): array {
        $db = Database::getConnection();
        // Filtre de période sur chatbot_message m. Les nombres de jours sont des entiers validés, jamais une saisie brute.
        $depuis = $periode > 0 ? 'm.date_envoi >= NOW() - INTERVAL ' . ((int) $periode + (int) $decalage) . ' DAY'
            . ($decalage > 0 ? ' AND m.date_envoi < NOW() - INTERVAL ' . (int) $decalage . ' DAY' : '') : '1 = 1';
        $un = fn(string $sql) => $db->query($sql)->fetch();
        $tous = fn(string $sql) => $db->query($sql)->fetchAll();

        $total = $un("SELECT COUNT(*) AS questions, COUNT(DISTINCT m.id_conversation) AS conversations FROM chatbot_message m WHERE $depuis");
        $avis = $un("SELECT COUNT(*) AS n, COALESCE(SUM(f.utile), 0) AS utiles FROM chatbot_feedback f JOIN chatbot_message m ON m.id_message = f.id_message WHERE $depuis");
        $controles = array_column($tous("SELECT COALESCE(m.controle, 'sans') AS controle, COUNT(*) AS n FROM chatbot_message m WHERE $depuis GROUP BY 1"), 'n', 'controle');
        $sansReponse = (int) $un("SELECT COUNT(*) AS n FROM chatbot_message m JOIN chatbot_connaissance c ON c.id_connaissance = m.id_connaissance
            WHERE c.code = 'hors_sujet' AND $depuis")['n'];

        // Temps de rédaction : médiane, moins trompeuse qu'une moyenne quand le premier appel charge le modèle.
        $latences = array_map('intval', array_column($tous("SELECT m.latence_ms FROM chatbot_message m WHERE m.controle = 'ok' AND $depuis ORDER BY m.latence_ms"), 'latence_ms'));
        $mediane = $latences ? $latences[intdiv(count($latences), 2)] : null;

        // « secours » : Ollama absent, la question a reçu la carte seule ; c'est une panne de rédaction.
        $controles['panne'] = (int) ($controles['panne'] ?? 0) + (int) ($controles['secours'] ?? 0);
        $rediges = (int) ($controles['ok'] ?? 0) + (int) ($controles['rejete'] ?? 0) + (int) ($controles['panne'] ?? 0);
        $modules = array_column($tous("SELECT CASE WHEN c.code = 'hors_sujet' THEN 'hors_sujet' WHEN c.code = 'salutation' THEN 'salutation' ELSE COALESCE(c.module, 'aucun') END AS module,
            COUNT(*) AS n FROM chatbot_message m LEFT JOIN chatbot_connaissance c ON c.id_connaissance = m.id_connaissance WHERE $depuis GROUP BY 1 ORDER BY n DESC"), 'n', 'module');

        return [
            'questions' => (int) $total['questions'],
            'conversations' => (int) $total['conversations'],
            'avis' => (int) $avis['n'],
            'satisfaction' => $avis['n'] > 0 ? (int) round($avis['utiles'] / $avis['n'] * 100) : null,
            'verifiees' => $rediges > 0 ? (int) round(($controles['ok'] ?? 0) / $rediges * 100) : null,
            'rediges' => $rediges,
            'mediane_ms' => $mediane,
            'sans_reponse' => $sansReponse,
            'controles' => [
                'ok' => (int) ($controles['ok'] ?? 0),
                'rejete' => (int) ($controles['rejete'] ?? 0),
                'panne' => (int) ($controles['panne'] ?? 0),
                'direct' => (int) ($controles['fixe'] ?? 0) + (int) ($controles['connexion'] ?? 0),
                'sans' => (int) ($controles['sans'] ?? 0) + (int) ($controles['en_cours'] ?? 0),
            ],
            'modules' => array_map('intval', $modules),
            'langues' => array_map('intval', array_column($tous("SELECT m.langue, COUNT(*) AS n FROM chatbot_message m WHERE $depuis GROUP BY m.langue ORDER BY n DESC"), 'n', 'langue')),
            'sujets' => $tous("SELECT c.titre_fr, c.module, COUNT(*) AS n FROM chatbot_message m JOIN chatbot_connaissance c ON c.id_connaissance = m.id_connaissance
                WHERE c.donnees <> 'fixe' AND $depuis GROUP BY c.id_connaissance ORDER BY n DESC, c.titre_fr LIMIT 8"),
            'inconnues' => $tous("SELECT m.question, m.langue, m.date_envoi FROM chatbot_message m JOIN chatbot_connaissance c ON c.id_connaissance = m.id_connaissance
                WHERE c.code = 'hors_sujet' AND $depuis ORDER BY m.date_envoi DESC LIMIT 12"),
            'inutiles' => $tous("SELECT m.question, m.langue, f.date_avis, c.titre_fr FROM chatbot_feedback f JOIN chatbot_message m ON m.id_message = f.id_message
                LEFT JOIN chatbot_connaissance c ON c.id_connaissance = m.id_connaissance WHERE f.utile = 0 AND $depuis ORDER BY f.date_avis DESC LIMIT 12"),
        ];
    }
}
