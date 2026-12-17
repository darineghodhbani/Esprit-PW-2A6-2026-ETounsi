<?php

require_once __DIR__ . '/../aslema.php';
require_once __DIR__ . '/../Models/ChatbotMessage.php';
require_once __DIR__ . '/../Models/ChatbotFeedback.php';
require_once __DIR__ . '/../Models/ChatbotTicket.php';
require_once __DIR__ . '/../Models/ChatbotNotification.php';

/*
 * Assistant Aslema. La base fournit les faits (carte), n8n et le modèle local n'écrivent que la phrase d'explication.
 * Lecture seule sur les modules : seules les tables chatbot_* sont modifiées.
 */
class ChatbotController {
    private const PERSONNELS = ['mes_demandes', 'mes_remboursements', 'mes_colis', 'mes_impots', 'mes_dossiers'];
    private const VILLES = [
        'Tunis' => ['تونس', 'tunis|tounes|tunes|تونس'],
        'Ariana' => ['أريانة', 'ariana|aryana|أريانة|اريانة'],
        'Sousse' => ['سوسة', 'sousse|soussa|sousa|سوسة'],
        'Sfax' => ['صفاقس', 'sfax|sfa9es|sfakes|صفاقس'],
        'Nabeul' => ['نابل', 'nabeul|nabel|نابل'],
    ];
    private const STATUTS = [
        'En attente' => ['En attente', 'في الانتظار'], 'Accepté' => ['Accepté', 'مقبول'], 'En transit' => ['En transit', 'في الطريق'],
        'Livré' => ['Livré', 'تم التسليم'], 'Annulé' => ['Annulé', 'ملغى'],
        'non_paye' => ['Non payé', 'غير مدفوع'], 'en_attente_impot' => ['À régler au bureau de poste', 'يُدفع في مكتب البريد'], 'paye' => ['Payé', 'مدفوع'],
        'BROUILLON' => ['Brouillon, pas encore envoyé', 'مسودة لم ترسل بعد'], 'DEPOSEE' => ['Déposée', 'مودَع'], 'EN_ETUDE' => ['En étude', 'قيد الدراسة'],
        'A_COMPLETER' => ['À compléter', 'يجب استكماله'], 'ACCEPTEE' => ['Acceptée', 'مقبول'], 'REFUSEE' => ['Refusée', 'مرفوض'], 'PAYEE' => ['Remboursée', 'تم الاسترجاع'],
        'en_attente' => ['En attente', 'في الانتظار'], 'en_cours' => ['En cours', 'قيد المعالجة'], 'approuvee' => ['Approuvée', 'مقبول'],
        'document_pret' => ['Document prêt', 'الوثيقة جاهزة'], 'rejetee' => ['Rejetée', 'مرفوض'], 'annulee' => ['Annulée', 'ملغى'],
        'confirme' => ['Confirmé', 'مؤكد'], 'refuse' => ['Refusé', 'مرفوض'],
    ];
    /** Statuts qui méritent une notification. Une annulation faite par le citoyen lui-même n'en donne pas. */
    private const A_SIGNALER = ['Accepté', 'En transit', 'Livré', 'A_COMPLETER', 'ACCEPTEE', 'REFUSEE', 'PAYEE',
        'approuvee', 'document_pret', 'rejetee', 'confirme', 'refuse'];
    /** Équipe qui reçoit une question transmise à un agent. */
    private const EQUIPES = ['municipalite' => ['de la Municipalité', 'البلدية'], 'cnam' => ['de la CNAM', 'الكنام'], 'poste' => ['de La Poste', 'البريد'],
        'transport' => ['du Transport', 'النقل'], 'finances' => ['de la Recette des Finances', 'القباضة المالية'], 'tous' => ['d’E-Tounsi', 'إي-تونسي']];
    /** Mots sans ambiguïté : ils départagent des sujets très proches (mariage / décès, demander / suivre). */
    private const MOTS = [
        '/وفا|décès|wafet|wafat/iu' => ['mun_6', 'mun_infos_deces'],
        '/زواج|صداق|mariage|zwej|zawej/iu' => ['mun_3', 'mun_4', 'mun_5', 'mun_infos_mariage'],
        '/ولادة|naissance|wilada|wlada/iu' => ['mun_1', 'mun_2', 'mun_infos_naissance'],
        '/(حالة|وين وصل|أين وصل|win wsel|où en est).*(استرجاع|ريمبورس|remb)/iu' => ['cnam_mes'],
        '/bosta|بوسطة|مكتب البريد/iu' => ['poste_bureaux'],
    ];
    private const TERMINES = ['Livré', 'Annulé', 'paye', 'PAYEE', 'REFUSEE', 'rejetee', 'annulee'];
    /**
     * Mode de secours : score brut des mots ramené sur l'échelle de la recherche normale.
     * Mesuré sur les 362 questions des examens : brut 0,25 → ASLEMA_SEUIL (en dessous, presque tout est faux),
     * brut 0,45 → ASLEMA_SUR (au-dessus, la carte n'est plus présentée comme une simple proposition).
     */
    private const SECOURS_BASE = 0.4125;
    private const SECOURS_PENTE = 0.55;

    /** Vrai quand Ollama manque : recherche par mots, sans choix du modèle ni « Ma journée », phrase sûre à la place de la rédaction. */
    public bool $secours = false;

    // ---------- Routes ----------

    /** Étape 1 : comprend la question et renvoie tout de suite la carte officielle. */
    public function question(): void {
        $this->exigerActif();
        $question = trim(is_string($_POST['question'] ?? null) ? $_POST['question'] : '');
        if ($question === '' || !mb_check_encoding($question, 'UTF-8') || mb_strlen($question) > 1000) {
            $this->json(['erreur' => tr('Écrivez une question de 1 000 caractères au maximum.', 'اكتب سؤالا لا يتجاوز 1000 حرف.')], 422);
        }
        if (!$this->debitPermis()) {
            $this->json(['erreur' => tr('Trop de questions à la suite. Réessayez dans une minute.', 'أسئلة كثيرة متتالية. أعد المحاولة بعد دقيقة.')], 429);
        }
        $langue = $this->langueChoisie($question);
        try {
            [$taches, $sujets] = $this->parcours($question);
            if (count($taches) >= 2) $this->journee($question, $langue, $taches);
            [$sujet, $sujets, $confirme] = $this->comprendre($question, $sujets);
        } catch (RuntimeException $erreur) {
            error_log('Aslema : ' . $erreur->getMessage());
            $this->json(['erreur' => tr('Aslema se repose. Réessayez plus tard ou consultez la page Aide.', 'أسلامة غير متاحة الآن. أعد المحاولة لاحقا أو راجع صفحة المساعدة.')], 503);
        }
        $idCitoyen = $this->idCitoyen();
        $carte = $this->carte($sujet, $question, $langue, $idCitoyen);
        $fixe = in_array($sujet['donnees'], ['fixe', 'agent'], true);
        // « Je veux parler à un agent » : on propose de transmettre la question précédente de la conversation.
        $agent = null;
        if ($sujet['donnees'] === 'agent') {
            $precedente = $this->questionPrecedente();
            $ar = aslemaEnArabe($langue);
            if ($precedente === null) {
                $carte['texte'] = $ar ? 'اكتب سؤالك هنا أولا. إذا لم تساعدك إجابتي، يرسله زر «اسأل موظفا» إلى الإدارة المعنية.'
                    : 'Écrivez d’abord votre question ici. Si ma réponse ne vous aide pas, le bouton « Demander à un agent » la transmet à l’administration concernée.';
            } else {
                $agent = $precedente['id_message'];
                $carte['texte'] = ($ar ? 'يمكنني إرسال سؤالك السابق إلى موظف: «' : 'Je peux transmettre votre question précédente à un agent : « ')
                    . $precedente['question'] . ($ar ? '». اضغط على «اسأل موظفا».' : ' ». Appuyez sur « Demander à un agent ».');
            }
        }
        $direct = $fixe || $carte['connexion'] || $carte['direct'];
        $ar = aslemaEnArabe($langue);
        // Sans Ollama, le modèle ne peut pas rédiger : la carte officielle suffit, avec la phrase sûre habituelle.
        $secours = $this->secours && !$direct;
        $texte = $direct ? $carte['texte'] : ($secours ? ($ar ? 'هذه المعلومات الرسمية من إي-تونسي.' : 'Voici les informations officielles d’E-Tounsi.') : null);
        $conserve = $direct ? ($carte['direct'] ? '[réponse personnelle non conservée]' : $carte['texte'])
            : ($secours ? (in_array($sujet['donnees'], self::PERSONNELS, true) ? '[réponse personnelle non conservée]' : $texte) : null);
        $message = new ChatbotMessage(null, $this->conversation($idCitoyen), mb_substr(aslemaMasquer($question), 0, 1000), $langue,
            (int) $sujet['id_connaissance'], round($sujet['score'], 3), $conserve, $direct ? ($carte['connexion'] ? 'connexion' : 'fixe') : ($secours ? 'secours' : null), $direct || $secours ? 0 : null);
        $this->ajouterMessage($message);

        $suggestions = [];
        foreach (array_slice($sujets, 0, 4) as $autre) {
            if ($autre['donnees'] !== 'fixe' && $autre['code'] !== $sujet['code'] && $autre['score'] >= ASLEMA_SEUIL - 0.05) {
                $suggestions[] = $ar ? $autre['titre_ar'] : $autre['titre_fr'];
            }
        }
        $incertain = !$fixe && !$confirme && $sujet['score'] < ASLEMA_SUR;
        // Sans réponse ou réponse incertaine : le citoyen peut demander qu'un agent reprenne sa question.
        if ($sujet['code'] === 'hors_sujet' || $incertain) $agent = $message->getIdMessage();
        $this->historiser($idCitoyen, $message, $fixe ? null : array_diff_key($carte, ['texte' => 1]), $texte, $ar);
        $this->json(['id_message' => $message->getIdMessage(), 'langue' => $langue, 'sens' => $ar ? 'rtl' : 'ltr',
            'carte' => $fixe ? null : array_diff_key($carte, ['texte' => 1]), 'reponse' => $texte,
            'incertain' => $incertain, 'suggestions' => array_slice($suggestions, 0, 2), 'besoin_reponse' => !$direct && !$secours, 'agent' => $agent,
            'secours' => $this->secours]);
    }

    /** Étape 2 : demande à n8n la phrase d'explication. En cas de panne ou de doute, une phrase sûre la remplace. */
    public function reponse(): void {
        $this->exigerActif();
        $message = $this->messageDeLaSession($_POST['id_message'] ?? null);
        $sujet = $message ? $this->sujetParId($message->getIdConnaissance()) : null;
        if ($message === null || $sujet === null) $this->json(['erreur' => 'Message introuvable.'], 404);
        // Un seul appel au modèle par message, même si la requête est envoyée deux fois.
        $reserver = Database::getConnection()->prepare("UPDATE chatbot_message SET controle = 'en_cours' WHERE id_message = ? AND controle IS NULL");
        $reserver->execute([$message->getIdMessage()]);
        if ($reserver->rowCount() !== 1) $this->json(['erreur' => 'Réponse déjà demandée.'], 409);

        $idCitoyen = $this->idCitoyen();
        session_write_close(); // les autres pages du citoyen ne sont pas bloquées pendant la rédaction
        set_time_limit(150);
        $debut = microtime(true);
        $r = aslemaAppel(aslemaConfig()['n8n'], ['jeton' => aslemaSigner($message->getIdMessage(), $idCitoyen ?? 0)], 120);
        $texte = is_string($r['reponse'] ?? null) ? trim($r['reponse']) : '';
        $controle = $r === null || $texte === '' ? 'panne' : (($r['controle'] ?? '') === 'ok' && mb_strlen($texte) <= 1500 ? 'ok' : 'rejete');
        if ($controle === 'rejete') error_log('Aslema : réponse écartée, message ' . $message->getIdMessage() . ', ' . mb_substr((string) ($r['controle'] ?? ''), 0, 100));
        if ($controle !== 'ok') $texte = aslemaEnArabe($message->getLangue()) ? 'هذه المعلومات الرسمية من إي-تونسي.' : 'Voici les informations officielles d’E-Tounsi.';

        $message->setReponse(in_array($sujet['donnees'], self::PERSONNELS, true) ? '[réponse personnelle non conservée]' : $texte);
        $message->setControle($controle);
        $message->setLatenceMs((int) round((microtime(true) - $debut) * 1000));
        Database::getConnection()->prepare('UPDATE chatbot_message SET reponse = ?, controle = ?, latence_ms = ? WHERE id_message = ?')
            ->execute([$message->getReponse(), $message->getControle(), $message->getLatenceMs(), $message->getIdMessage()]);
        $this->noter($idCitoyen, $message->getIdMessage(), 'bot', $texte, aslemaEnArabe($message->getLangue()));
        $this->json(['reponse' => $texte, 'verifiee' => $controle === 'ok']);
    }

    /** Pouce levé ou baissé. */
    public function avis(): void {
        $this->exigerActif();
        $message = $this->messageDeLaSession($_POST['id_message'] ?? null);
        if ($message === null || !in_array($_POST['utile'] ?? null, ['0', '1'], true)) $this->json(['erreur' => 'Avis invalide.'], 422);
        $avis = new ChatbotFeedback($message->getIdMessage(), $_POST['utile'] === '1');
        Database::getConnection()->prepare('INSERT INTO chatbot_feedback (id_message, utile) VALUES (?, ?) ON DUPLICATE KEY UPDATE utile = VALUES(utile), date_avis = NOW()')
            ->execute([$avis->getIdMessage(), (int) $avis->getUtile()]);
        $this->json(['ok' => true]);
    }

    /** Transmet une question de la conversation à l'équipe de l'administration concernée. Le citoyen doit être connecté pour recevoir la réponse. */
    public function agent(): void {
        $this->exigerActif();
        $message = $this->messageDeLaSession($_POST['id_message'] ?? null);
        if ($message === null) $this->json(['erreur' => 'Message introuvable.'], 404);
        $ar = aslemaEnArabe($message->getLangue());
        $idCitoyen = $this->idCitoyen();
        if ($idCitoyen === null) {
            $this->json(['erreur' => $ar ? 'سجّل الدخول حتى يتمكن الموظف من الرد عليك هنا.' : 'Connectez-vous pour qu’un agent puisse vous répondre ici.'], 401);
        }
        $db = Database::getConnection();
        $ouverts = $db->prepare("SELECT COUNT(*) FROM chatbot_ticket WHERE id_citoyen = ? AND statut = 'ouvert'");
        $ouverts->execute([$idCitoyen]);
        if ((int) $ouverts->fetchColumn() >= 5) {
            $this->json(['erreur' => $ar ? 'لديك 5 أسئلة تنتظر ردّ موظف. انتظر الرد قبل إرسال سؤال آخر.' : 'Vous avez déjà 5 questions en attente d’un agent. Attendez une réponse avant d’en envoyer une autre.'], 429);
        }
        $sujet = $this->sujetParId($message->getIdConnaissance());
        $module = isset(self::EQUIPES[$sujet['module'] ?? '']) ? $sujet['module'] : 'tous';
        $ticket = new ChatbotTicket(null, $message->getIdMessage(), $idCitoyen, $module, $message->getQuestion());
        // Une seule demande par question, même si le bouton est pressé deux fois.
        $db->prepare('INSERT IGNORE INTO chatbot_ticket (id_message, id_citoyen, module, question) VALUES (?, ?, ?, ?)')
            ->execute([$ticket->getIdMessage(), $ticket->getIdCitoyen(), $ticket->getModule(), $ticket->getQuestion()]);
        $equipe = self::EQUIPES[$module][(int) $ar];
        $texte = $ar ? "تم إرسال سؤالك إلى فريق $equipe. سيظهر ردّ الموظف هنا، في أسلامة."
            : "Votre question a été transmise à l’équipe $equipe. La réponse d’un agent apparaîtra ici, dans Aslema.";
        $this->noter($idCitoyen, $message->getIdMessage(), 'bot', $texte, $ar);
        $this->json(['reponse' => $texte]);
    }

    /** Nouvelles du citoyen connecté : statuts changés, impôt bientôt dû, réponse d'un agent. Vide pour un visiteur. */
    public function nouveautes(): void {
        $this->exigerActif();
        $idCitoyen = $this->idCitoyen();
        if ($idCitoyen === null) $this->json(['nouveautes' => []]);
        // Les dossiers sont relus au plus une fois par minute et par session.
        if (($_SESSION['aslema_scan'] ?? 0) < time() - 60) {
            $_SESSION['aslema_scan'] = time();
            $this->scanner($idCitoyen);
        }
        $ar = in_array($_POST['langue'] ?? '', ['fr', 'ar'], true) ? $_POST['langue'] === 'ar' : et_lang() === 'ar';
        $q = Database::getConnection()->prepare('SELECT * FROM chatbot_notification WHERE id_citoyen = ? AND lue = 0 ORDER BY id_notification DESC LIMIT 10');
        $q->execute([$idCitoyen]);
        $this->json(['nouveautes' => array_map(fn($n) => ['id' => (int) $n['id_notification'], 'module' => $n['module'],
            'titre' => $ar ? $n['titre_ar'] : $n['titre_fr'], 'texte' => $ar ? $n['texte_ar'] : $n['texte_fr'],
            'date' => aslemaDate($n['date_creation'], $ar), 'url' => $n['page'] ? frontUrl($n['page']) : null], $q->fetchAll())]);
    }

    /** Le citoyen a vu ses nouvelles jusqu'à ce numéro. */
    public function lues(): void {
        $this->exigerActif();
        $idCitoyen = $this->idCitoyen();
        $jusqua = $_POST['jusqua'] ?? '';
        if ($idCitoyen === null || !is_string($jusqua) || !ctype_digit($jusqua)) $this->json(['erreur' => 'Demande invalide.'], 422);
        Database::getConnection()->prepare('UPDATE chatbot_notification SET lue = 1 WHERE id_citoyen = ? AND id_notification <= ?')->execute([$idCitoyen, (int) $jusqua]);
        $this->json(['ok' => true]);
    }

    /**
     * Compare les dossiers du citoyen à leur dernier statut connu et crée une notification pour chaque changement utile.
     * Au premier passage, les statuts sont seulement mémorisés : pas d'avalanche de vieilles nouvelles.
     * Lecture seule sur les modules ; seules les tables chatbot_* sont écrites. Renvoie le nombre de nouvelles créées.
     */
    public function scanner(int $idCitoyen): int {
        $db = Database::getConnection();
        $lire = function (string $sql) use ($db, $idCitoyen): array {
            $q = $db->prepare($sql);
            $q->execute([$idCitoyen]);
            return $q->fetchAll();
        };
        $actuels = [];
        foreach ($lire('SELECT id_colis, numero_suivi, statut FROM colis WHERE id_citoyen = ?') as $c) {
            $actuels['colis:' . $c['id_colis']] = [$c['statut'], 'poste', 'mes-colis', 'Votre colis ' . $c['numero_suivi'], 'طردك ' . $c['numero_suivi']];
        }
        foreach ($lire('SELECT d.id_demande, d.reference, d.statut FROM demande_remboursement d JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire
                JOIN assure_social a ON a.id_assure = b.id_assure WHERE a.id_citoyen = ?') as $d) {
            $actuels['remb:' . $d['id_demande']] = [$d['statut'], 'cnam', 'mes-remboursements', 'Remboursement CNAM ' . $d['reference'], 'استرجاع الكنام ' . $d['reference']];
        }
        foreach ($lire("SELECT d.id_demande, d.statut, d.statut_rdv, s.libelle, c.titre_ar FROM municipalite_demande d JOIN municipalite_service s ON s.id_service = d.id_service
                LEFT JOIN chatbot_connaissance c ON c.donnees = 'service_municipal' AND c.parametre = s.id_service WHERE d.id_citoyen = ?") as $d) {
            $nomAr = $d['titre_ar'] ?? $d['libelle'];
            $actuels['mun:' . $d['id_demande']] = [$d['statut'], 'municipalite', 'municipalite-suivi', 'Demande : ' . $d['libelle'], 'مطلب: ' . $nomAr];
            if ($d['statut_rdv'] !== null) {
                $actuels['rdv:' . $d['id_demande']] = [$d['statut_rdv'], 'municipalite', 'municipalite-suivi', 'Rendez-vous : ' . $d['libelle'], 'موعد: ' . $nomAr];
            }
        }
        $connus = array_column($lire('SELECT cle, statut FROM chatbot_etat WHERE id_citoyen = ?'), 'statut', 'cle');
        $dejaVu = isset($connus['init']);
        $memoriser = $db->prepare('INSERT INTO chatbot_etat (id_citoyen, cle, statut) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE statut = VALUES(statut)');
        $nouvelles = 0;
        foreach ($actuels as $cle => [$statut, $module, $page, $nomFr, $nomAr]) {
            $avant = $connus[$cle] ?? null;
            if ($avant === $statut) continue;
            $memoriser->execute([$idCitoyen, $cle, $statut]);
            // Un dossier apparu depuis le dernier passage compte aussi : il a pu être traité entre deux visites.
            if (($avant !== null || $dejaVu) && in_array($statut, self::A_SIGNALER, true)) {
                $nouvelles += $this->notifier(new ChatbotNotification(null, $idCitoyen, "$cle:$statut", $module, $nomFr, $nomAr,
                    'Nouveau statut : ' . $this->statut($statut, false) . '.', 'الحالة الجديدة: ' . $this->statut($statut, true) . '.', $page));
            }
        }
        if (!$dejaVu) $memoriser->execute([$idCitoyen, 'init', 'ok']);
        // Rappel unique pour chaque impôt non payé dont la date limite tombe dans les 7 prochains jours.
        foreach ($lire("SELECT i.id, i.annee, i.montant, i.date_limite, p.reference FROM impot i JOIN propriete p ON p.id = i.id_propriete
                WHERE p.id_citoyen = ? AND i.statut = 'non_paye' AND i.date_limite BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY") as $i) {
            $nouvelles += $this->notifier(new ChatbotNotification(null, $idCitoyen, 'impot:' . $i['id'] . ':rappel', 'finances',
                'Impôt ' . $i['annee'] . ' (' . $i['reference'] . ')', 'أداء سنة ' . $i['annee'] . ' (' . $i['reference'] . ')',
                'À payer avant le ' . aslemaDate($i['date_limite'], false) . ' : ' . aslemaDinars($i['montant'], false) . '.',
                'يجب خلاصه قبل ' . aslemaDate($i['date_limite'], true) . ': ' . aslemaDinars($i['montant'], true) . '.', 'payer-impot'));
        }
        // CNAM -> Poste : une nouvelle unique quand le mandat de remboursement attend l'assuré au guichet.
        foreach ($lire("SELECT m.id_mandat, m.numero, m.montant, m.date_limite, bp.nom AS bureau FROM mandat_postal m JOIN bureau_postal bp ON bp.id_bureau = m.id_bureau
                WHERE m.id_citoyen = ? AND m.statut = 'DISPONIBLE'") as $m) {
            $nouvelles += $this->notifier(new ChatbotNotification(null, $idCitoyen, 'mandat:' . $m['id_mandat'] . ':disponible', 'cnam',
                'Mandat CNAM ' . $m['numero'], 'حوالة الكنام ' . $m['numero'],
                aslemaDinars($m['montant'], false) . ' à retirer au ' . $m['bureau'] . ' avant le ' . aslemaDate($m['date_limite'], false) . ', avec votre CIN.',
                aslemaDinars($m['montant'], true) . ' للسحب من ' . $m['bureau'] . ' قبل ' . aslemaDate($m['date_limite'], true) . ' بتقديم بطاقة التعريف.', 'mes-remboursements'));
        }
        return $nouvelles;
    }

    /** Enregistre une nouvelle, une seule fois par clé. Renvoie 1 si elle est nouvelle. */
    private function notifier(ChatbotNotification $n): int {
        $q = Database::getConnection()->prepare('INSERT IGNORE INTO chatbot_notification (id_citoyen, cle, module, titre_fr, titre_ar, texte_fr, texte_ar, page) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $q->execute([$n->getIdCitoyen(), $n->getCle(), $n->getModule(), $n->getTitreFr(), $n->getTitreAr(), $n->getTexteFr(), $n->getTexteAr(), $n->getPage()]);
        return $q->rowCount();
    }

    /** Dernière vraie question de la conversation en cours (ni salutation, ni demande d'agent). */
    private function questionPrecedente(): ?array {
        $q = Database::getConnection()->prepare("SELECT m.id_message, m.question FROM chatbot_message m LEFT JOIN chatbot_connaissance c ON c.id_connaissance = m.id_connaissance
            WHERE m.id_conversation = ? AND COALESCE(c.donnees, '') NOT IN ('agent') AND COALESCE(c.code, '') <> 'salutation' ORDER BY m.id_message DESC LIMIT 1");
        $q->execute([$_SESSION['aslema_conversation'] ?? 0]);
        return $q->fetch() ?: null;
    }

    /** Appelé par n8n seulement : le jeton signé (5 minutes) désigne le message et le citoyen. */
    public function contexte(): void {
        if (empty($_COOKIE[session_name()])) session_destroy(); // n8n n'a pas besoin d'une session
        $jeton = aslemaLireJeton($_SERVER['HTTP_X_ASLEMA_JETON'] ?? null);
        $message = $jeton ? $this->trouverMessage($jeton[0]) : null;
        $sujet = $message ? $this->sujetParId($message->getIdConnaissance()) : null;
        if ($message === null || $sujet === null) $this->json(['erreur' => 'Accès refusé.'], 403);
        $carte = $this->carte($sujet, $message->getQuestion(), $message->getLangue(), $jeton[1] ?: null);
        $this->json(['modele' => ASLEMA_MODELE, 'langue' => $message->getLangue(), 'question' => $message->getQuestion(), 'contexte' => $carte['texte']]);
    }

    // ---------- Recherche du sujet ----------

    /**
     * Sujet retenu pour la question : celui de la recherche, sauf si elle hésite ; le modèle choisit alors parmi les plus proches.
     * Renvoie [sujet, sujets triés, choix confirmé par le modèle]. Si le modèle est en panne, la recherche seule décide.
     */
    public function comprendre(string $question, ?array $sujets = null): array {
        $sujets ??= $this->chercher($question);
        $premier = $sujets[0];
        $doute = $premier['score'] < ASLEMA_SUR || $premier['score'] - $sujets[1]['score'] < ASLEMA_ECART;
        if ($doute && $premier['code'] !== 'salutation' && !$this->secours) {
            $candidats = array_slice(array_values(array_filter($sujets, fn($s) => $s['donnees'] !== 'fixe')), 0, ASLEMA_CANDIDATS);
            @set_time_limit(90);
            $code = aslemaChoisir($question, $candidats);
            if ($code !== null) {
                $choisi = current(array_filter($sujets, fn($s) => $s['code'] === $code));
                return [$choisi, $sujets, true];
            }
            error_log('Aslema : choix du sujet indisponible, recherche seule.');
        }
        $sujet = $premier['score'] < ASLEMA_SEUIL ? ['score' => $premier['score']] + $this->sujet('hors_sujet') : $premier;
        return [$sujet, $sujets, false];
    }

    /** Sujets triés par ressemblance avec la question. */
    public function chercher(string $question): array {
        return $this->chercherTous([$question])[0];
    }

    /** Même recherche pour plusieurs textes à la fois : un seul appel au modèle de vecteurs, une seule lecture des exemples. */
    public function chercherTous(array $questions): array {
        $vecteurs = null;
        if (!$this->secours && !aslemaOllamaAbsent()) {
            try {
                $vecteurs = aslemaVecteurs(array_values($questions));
            } catch (RuntimeException $erreur) {
                error_log('Aslema : ' . $erreur->getMessage() . ' Recherche de secours par mots.');
                aslemaNoterPanneOllama();
            }
        }
        $this->secours = $vecteurs === null;
        $scores = $this->secours ? $this->scoresSansModele(array_values($questions)) : array_fill(0, count($vecteurs), []);
        if (!$this->secours) foreach (Database::getConnection()->query('SELECT id_connaissance, vecteur FROM chatbot_exemple') as $exemple) {
            $e = json_decode($exemple['vecteur']);
            $id = $exemple['id_connaissance'];
            foreach ($vecteurs as $n => $v) {
                $s = 0.0;
                foreach ($e as $i => $x) $s += $x * $v[$i];
                $scores[$n][$id] = max($scores[$n][$id] ?? -1, $s);
            }
        }
        $tous = Database::getConnection()->query('SELECT * FROM chatbot_connaissance')->fetchAll();
        $resultats = [];
        foreach (array_values($questions) as $n => $question) {
            $cites = [];
            foreach (self::MOTS as $mots => $codes) if (preg_match($mots, $question)) array_push($cites, ...$codes);
            $sujets = [];
            foreach ($tous as $sujet) {
                $score = $scores[$n][$sujet['id_connaissance']] ?? null;
                if ($score !== null) $sujets[] = $sujet + ['score' => min(1, $score + (in_array($sujet['code'], $cites, true) ? 0.1 : 0))];
            }
            if (!$sujets) throw new RuntimeException('Aucun sujet indexé : lancez scripts/aslema/installer.php.');
            usort($sujets, fn($a, $b) => $b['score'] <=> $a['score']);
            $resultats[] = $sujets;
        }
        return $resultats;
    }

    /**
     * Mode de secours, sans Ollama : ressemblance des mots avec les phrases d'exemple et les titres.
     * Le score est ramené sur l'échelle de la recherche normale, pour que les mêmes seuils s'appliquent.
     */
    private function scoresSansModele(array $questions): array {
        $phrases = [];
        foreach (Database::getConnection()->query('SELECT id_connaissance, phrase FROM chatbot_exemple') as $e) $phrases[] = [$e['id_connaissance'], $e['phrase']];
        foreach (Database::getConnection()->query('SELECT id_connaissance, titre_fr, titre_ar FROM chatbot_connaissance') as $c) {
            $phrases[] = [$c['id_connaissance'], $c['titre_fr']];
            $phrases[] = [$c['id_connaissance'], $c['titre_ar']];
        }
        return array_map(fn($scores) => array_map(fn($s) => self::SECOURS_BASE + self::SECOURS_PENTE * $s, $scores),
            aslemaRessemblances($questions, $phrases));
    }

    // ---------- « Ma journée administrative » : plusieurs démarches dans une seule question ----------

    /** Coupe la question aux mots de liaison (et, puis, w, ba3d, ثم، و…) ; les morceaux sans contenu sont écartés. */
    public function decouper(string $question): array {
        // Le « و » collé au mot suivant sert de liaison en arabe, sauf dans les mots qui commencent par cette lettre.
        $texte = preg_replace_callback('/(?<!\p{L})و(\p{L}{2,})/u', fn($m) =>
            preg_match('/^(?:لاد|لد|فا|فى|في|ين|قت|ثي|ص|زار|حد|احد|رق|راق|طن|كال|ضع|جه|راء|لي)/u', $m[1]) ? $m[0] : ' | ' . $m[1], $question);
        $parties = preg_split('/(?:[,;:،؛?؟!|]|(?<!\p{L})(?:et|puis|ensuite|ainsi que|après|apres|w|ba3d|mba3d|zeda|zada|ثم|بعد|من بعد|كذلك|زادة)(?!\p{L}))/iu', $texte);
        $parties = array_map(fn($p) => trim($p, " \t\n\r.-'’"), $parties);
        return array_values(array_filter($parties, fn($p) => preg_match_all('/\p{L}/u', $p) >= 4));
    }

    /**
     * Démarches distinctes demandées dans la question. La recherche propose, pour chaque morceau, les sujets proches ;
     * si au moins deux morceaux pointent vers des sujets différents, le modèle confirme lesquels sont de vraies démarches à part.
     * Renvoie [démarches (sujet + morceau), sujets triés pour la question entière]. En cas de panne du modèle : pas de journée.
     */
    public function parcours(string $question): array {
        $parties = $this->decouper($question);
        $listes = $this->chercherTous(count($parties) > 1 ? array_merge([$question], $parties) : [$question]);
        $morceaux = [];
        foreach (array_slice($listes, 1) as $n => $sujets) {
            // « Mes dossiers » résume tout et la liste des services municipaux n'est qu'un catalogue : ce ne sont pas des étapes de la journée.
            $candidats = array_values(array_filter($sujets, fn($s) => !in_array($s['donnees'], ['fixe', 'mes_dossiers', 'agent', 'services_municipaux'], true) && $s['code'] !== 'journee' && $s['score'] >= ASLEMA_SEUIL));
            if ($candidats) $morceaux[] = [$parties[$n], array_slice($candidats, 0, 3)];
        }
        // Le modèle n'est appelé que si la recherche est sûre d'au moins deux démarches bien séparées :
        // deux morceaux dont les sujets se retrouvent l'un chez l'autre parlent de la même démarche.
        $surs = array_values(array_filter($morceaux, fn($m) => $m[1][0]['score'] >= ASLEMA_SUR));
        $separes = false;
        foreach ($surs as $i => $a) foreach (array_slice($surs, $i + 1) as $b) {
            $codesA = array_column($a[1], 'code');
            $codesB = array_column($b[1], 'code');
            if (!in_array($codesA[0], $codesB, true) && !in_array($codesB[0], $codesA, true)) $separes = true;
        }
        if (!$separes || $this->secours) return [[], $listes[0]];
        @set_time_limit(90);
        $codes = aslemaDemarches($question, $morceaux);
        if ($codes === null) error_log('Aslema : découpage en démarches indisponible, réponse simple.');
        $codes ??= [];
        $taches = [];
        foreach ($codes as $code) {
            foreach ($morceaux as [$texte, $candidats]) {
                $sujet = current(array_filter($candidats, fn($s) => $s['code'] === $code));
                if ($sujet) { $taches[] = [$sujet, $texte]; break; }
            }
        }
        return [$taches, $listes[0]];
    }

    /** Réponse « Ma journée » : une étape par démarche, chacune construite depuis la base comme une carte normale. */
    private function journee(string $question, string $langue, array $taches): never {
        $idCitoyen = $this->idCitoyen();
        $carte = $this->carteJournee($taches, $question, $langue, $idCitoyen);
        $sujet = $this->sujet('journee');
        $message = new ChatbotMessage(null, $this->conversation($idCitoyen), mb_substr(aslemaMasquer($question), 0, 1000), $langue,
            (int) $sujet['id_connaissance'], round(min(array_map(fn($t) => $t[0]['score'], $taches)), 3),
            '[journée : ' . implode(', ', array_map(fn($t) => $t[0]['code'], $taches)) . ']', 'fixe', 0);
        $this->ajouterMessage($message);
        $ar = aslemaEnArabe($langue);
        $this->historiser($idCitoyen, $message, array_diff_key($carte, ['texte' => 1]), $carte['texte'], $ar);
        $this->json(['id_message' => $message->getIdMessage(), 'langue' => $langue, 'sens' => $ar ? 'rtl' : 'ltr',
            'carte' => array_diff_key($carte, ['texte' => 1]), 'reponse' => $carte['texte'], 'incertain' => false, 'suggestions' => [], 'besoin_reponse' => false]);
    }

    public function carteJournee(array $taches, string $question, string $langue, ?int $idCitoyen): array {
        $ar = aslemaEnArabe($langue);
        $lignes = [];
        $action = null;
        foreach ($taches as $n => [$sujet, $partie]) {
            $sous = $this->carte($sujet, $partie, $langue, $idCitoyen);
            if ($action === null && $sous['action']) $action = ['texte' => ($ar ? 'ابدأ: ' : 'Commencer : ') . $sous['titre'], 'url' => $sous['action']['url']];
            $lignes[] = [($ar ? 'الخطوة ' : 'Étape ') . ($n + 1) . ' · ' . $sous['titre'], $this->resume($sous)];
        }
        // Payer un impôt ou envoyer un colis se fait au guichet : on ajoute les bureaux de poste de la ville citée.
        $modules = array_map(fn($t) => $t[0]['module'], $taches);
        $villes = $this->villesCitees($question);
        if ($villes && array_intersect($modules, ['poste', 'finances']) && !in_array('bureaux', array_map(fn($t) => $t[0]['donnees'], $taches), true)) {
            $bureaux = array_map(fn($b) => $b[0] . ', ' . $b[1], $this->bureaux($question, $ar));
            $lignes[] = [$ar ? 'مكاتب البريد' : 'Bureaux de poste', implode(' · ', $bureaux)];
        }
        $n = count($taches);
        return ['module' => 'tous', 'titre' => $ar ? 'يومي الإداري' : 'Ma journée administrative', 'lignes' => $lignes, 'connexion' => false, 'direct' => true,
            'source' => $ar ? 'المصدر: قاعدة إي-تونسي' : 'Source : base E-Tounsi', 'action' => $action,
            'texte' => $ar ? "هذه خطواتك ($n) بالترتيب. ابدأ بالأولى من الزر، ثم واصل بالخطوات الأخرى." : "Voici vos $n démarches, dans l’ordre. Commencez par la première avec le bouton, puis passez aux suivantes."];
    }

    /** Quelques lignes d'une carte, assez pour préparer la démarche ; la page complète reste à un clic. */
    private function resume(array $carte): string {
        if ($carte['connexion'] || !$carte['lignes']) return $carte['texte'];
        $morceaux = array_map(fn($l) => ($l[0] !== '' ? $l[0] . ' : ' : '') . $l[1], array_slice($carte['lignes'], 0, 3));
        $reste = count($carte['lignes']) - 3;
        return implode(' · ', $morceaux) . ($reste > 0 ? ' (+' . $reste . ')' : '');
    }

    private function sujet(string $code): array {
        $q = Database::getConnection()->prepare('SELECT * FROM chatbot_connaissance WHERE code = ?');
        $q->execute([$code]);
        return $q->fetch();
    }

    private function sujetParId(?int $id): ?array {
        $q = Database::getConnection()->prepare('SELECT * FROM chatbot_connaissance WHERE id_connaissance = ?');
        $q->execute([$id]);
        return $q->fetch() ?: null;
    }

    // ---------- Carte officielle : les faits viennent toujours de la base ----------

    public function carte(array $sujet, string $question, string $langue, ?int $idCitoyen): array {
        $ar = aslemaEnArabe($langue);
        $titre = $ar ? $sujet['titre_ar'] : $sujet['titre_fr'];
        $carte = ['module' => $sujet['module'], 'titre' => $titre, 'lignes' => [], 'connexion' => false, 'direct' => false,
            'source' => $sujet['donnees'] === 'texte' ? ($ar ? 'المصدر: قواعد موقع إي-تونسي' : 'Source : règles du site E-Tounsi') : ($ar ? 'المصدر: قاعدة إي-تونسي' : 'Source : base E-Tounsi'),
            'action' => $sujet['page'] ? ['texte' => $ar ? 'افتح الصفحة' : 'Ouvrir la page', 'url' => frontUrl($sujet['page'])] : null];
        if (in_array($sujet['donnees'], ['fixe', 'agent'], true)) return $carte + ['texte' => $ar ? $sujet['contenu_ar'] : $sujet['contenu_fr']];
        if ($idCitoyen === null && in_array($sujet['donnees'], self::PERSONNELS, true)) {
            $carte['connexion'] = true;
            $carte['action'] = ['texte' => $ar ? 'تسجيل الدخول' : 'Se connecter', 'url' => frontUrl('login')];
            return $carte + ['texte' => $ar ? 'هذه معلومات شخصية. سجّل الدخول ثم أعد طرح السؤال.' : 'Cette information est personnelle. Connectez-vous, puis reposez votre question.'];
        }
        $carte['lignes'] = match ($sujet['donnees']) {
            'service_municipal' => $this->serviceMunicipal($sujet, $ar),
            'services_municipaux' => $this->servicesMunicipaux($ar),
            'bureaux' => $this->bureaux($question, $ar),
            'lignes' => $this->lignes($question, $ar),
            'stations' => $this->stations($ar),
            'mes_demandes' => $this->mesDemandes($idCitoyen, $ar),
            'mes_remboursements' => $this->mesRemboursements($idCitoyen, $ar),
            'mes_colis' => $this->mesColis($idCitoyen, $ar),
            'mes_impots' => $this->mesImpots($idCitoyen, $ar),
            'mes_dossiers' => array_merge($this->mesImpots($idCitoyen, $ar, true), $this->mesRemboursements($idCitoyen, $ar, true),
                $this->mesColis($idCitoyen, $ar, true), $this->mesDemandes($idCitoyen, $ar, true)),
            default => [['', $ar ? $sujet['contenu_ar'] : $sujet['contenu_fr']]],
        };
        if (!$carte['lignes']) {
            $carte['direct'] = true;
            return $carte + ['texte' => $ar ? 'لا يوجد أي ملف مسجل هنا باسمك.' : 'Aucun dossier n’est enregistré ici à votre nom.'];
        }
        if ($sujet['donnees'] === 'mes_dossiers') {
            // Résumé de toutes les administrations : aucun dossier ne doit être oublié, donc pas de rédaction par le modèle.
            $carte['direct'] = true;
            return $carte + ['texte' => $ar ? 'هذه كل ملفاتك التي لم تنته بعد، في جميع الإدارات.' : 'Voici vos dossiers en cours, toutes administrations réunies.'];
        }
        $texte = $titre . "\n";
        foreach ($carte['lignes'] as [$nom, $valeur]) $texte .= '- ' . ($nom !== '' ? $nom . ' : ' : '') . $valeur . "\n";
        return $carte + ['texte' => trim($texte)];
    }

    private function statut(string $code, bool $ar): string {
        return isset(self::STATUTS[$code]) ? self::STATUTS[$code][(int) $ar] : $code;
    }

    private function ville(string $ville, bool $ar): string {
        return $ar ? (self::VILLES[$ville][0] ?? $ville) : $ville;
    }

    private function villesCitees(string $question): array {
        return array_keys(array_filter(self::VILLES, fn($v) => preg_match('/' . $v[1] . '/iu', $question) === 1));
    }

    private function serviceMunicipal(array $sujet, bool $ar): array {
        $q = Database::getConnection()->prepare('SELECT * FROM municipalite_service WHERE id_service = ? AND actif = 1');
        $q->execute([(int) $sujet['parametre']]);
        $s = $q->fetch();
        if (!$s) return [['', $ar ? 'هذه الخدمة غير متاحة حاليا.' : 'Ce service n’est pas disponible actuellement.']];
        // La traduction n'est utilisée que si les pièces n'ont pas changé en base depuis.
        $pieces = $ar && $s['pieces_requises'] === $sujet['contenu_fr'] ? $sujet['contenu_ar'] : $s['pieces_requises'];
        $rdv = $s['mode_traitement'] === 'rendez_vous';
        return [
            [$ar ? 'المعلوم' : 'Prix', aslemaDinars($s['frais'], $ar)],
            [$ar ? 'الوثائق' : 'Pièces', $pieces],
            [$ar ? 'الطريقة' : 'Comment', $rdv ? ($ar ? 'بموعد يُطلب على الإنترنت' : 'Sur rendez-vous, à demander en ligne') : ($ar ? 'استمارة على الإنترنت' : 'Formulaire en ligne')],
        ];
    }

    private function servicesMunicipaux(bool $ar): array {
        $lignes = [];
        $sql = "SELECT s.libelle, s.frais, c.titre_ar FROM municipalite_service s
            LEFT JOIN chatbot_connaissance c ON c.donnees = 'service_municipal' AND c.parametre = s.id_service WHERE s.actif = 1 ORDER BY s.id_service";
        foreach (Database::getConnection()->query($sql) as $s) $lignes[] = [$ar ? ($s['titre_ar'] ?? $s['libelle']) : $s['libelle'], aslemaDinars($s['frais'], $ar)];
        return $lignes;
    }

    private function bureaux(string $question, bool $ar): array {
        $bureaux = Database::getConnection()->query('SELECT nom, adresse, ville FROM bureau_postal ORDER BY ville, nom')->fetchAll();
        $villes = $this->villesCitees($question);
        $choisis = array_filter($bureaux, fn($b) => in_array($b['ville'], $villes, true));
        return array_map(fn($b) => [$b['nom'], $b['adresse'] . ' (' . $this->ville((string) $b['ville'], $ar) . ')'], array_values($choisis ?: $bureaux));
    }

    private function lignes(string $question, bool $ar): array {
        $sql = 'SELECT l.numero, l.nom, l.tarif, h.sens, h.heure_depart, h.jours FROM ligne_transport l
            LEFT JOIN horaire h ON h.id_ligne = l.id_ligne WHERE l.actif = 1 ORDER BY l.numero, h.sens, h.heure_depart';
        $lignes = [];
        foreach (Database::getConnection()->query($sql) as $h) $lignes[$h['numero']][] = $h;
        // Tunis est sur toutes les lignes : seule l'autre ville permet de choisir.
        $villes = array_diff($this->villesCitees($question), ['Tunis']);
        $choisies = array_filter($lignes, fn($hs) => array_filter($villes, fn($v) => str_contains($hs[0]['nom'], $v)));
        $resultat = [];
        foreach ($choisies ?: $lignes as $numero => $horaires) {
            [$depart, $arrivee] = array_pad(array_map(fn($v) => $this->ville(trim($v), $ar), explode(' - ', $horaires[0]['nom'], 2)), 2, '');
            $resultat[] = [($ar ? 'الخط ' : 'Ligne ') . $numero . ' ' . $depart . ' - ' . $arrivee, ($ar ? 'التذكرة ' : 'ticket ') . aslemaDinars($horaires[0]['tarif'], $ar)];
            foreach (['Aller' => [$depart, $arrivee], 'Retour' => [$arrivee, $depart]] as $sens => [$de, $vers]) {
                // Les départs « tous les jours » sont répétés en semaine et le week-end : rien à déduire, donc rien à oublier.
                $semaine = $weekend = [];
                foreach ($horaires as $h) {
                    if ($h['sens'] !== $sens) continue;
                    $heure = substr($h['heure_depart'], 0, 5);
                    if ($h['jours'] !== 'Week-end') $semaine[] = $heure;
                    if ($h['jours'] !== 'Lundi - Vendredi') $weekend[] = $heure;
                }
                if (!$semaine && !$weekend) continue;
                $et = $ar ? ' و' : ' et ';
                $aucun = $ar ? 'لا يوجد' : 'aucun départ';
                $valeur = $semaine === $weekend ? ($ar ? 'كل يوم: ' : 'tous les jours : ') . implode($et, $semaine)
                    : ($ar ? 'من الاثنين إلى الجمعة: ' : 'du lundi au vendredi : ') . (implode($et, $semaine) ?: $aucun)
                        . ($ar ? '؛ السبت والأحد: ' : ' ; samedi et dimanche : ') . (implode($et, $weekend) ?: $aucun);
                $resultat[] = [$ar ? "من $de إلى $vers" : "De $de vers $vers", $valeur];
            }
        }
        return $resultat;
    }

    private function stations(bool $ar): array {
        $sql = 'SELECT l.numero, l.nom AS ligne, s.nom FROM station s JOIN ligne_transport l ON l.id_ligne = s.id_ligne WHERE l.actif = 1 ORDER BY l.numero, s.ordre';
        $lignes = [];
        foreach (Database::getConnection()->query($sql) as $s) $lignes[($ar ? 'الخط ' : 'Ligne ') . $s['numero'] . ' (' . $s['ligne'] . ')'][] = $s['nom'];
        return array_map(fn($ligne, $noms) => [$ligne, implode(', ', $noms)], array_keys($lignes), $lignes);
    }

    /** Lecture des dossiers d'un seul citoyen, toujours filtrée par son identifiant. */
    private function dossiers(string $sql, int $idCitoyen, bool $enCours): array {
        $q = Database::getConnection()->prepare($sql);
        $q->execute([$idCitoyen]);
        $lignes = array_filter($q->fetchAll(), fn($l) => !$enCours || !in_array($l['statut'], self::TERMINES, true));
        return array_slice(array_values($lignes), 0, 5);
    }

    private function mesDemandes(int $idCitoyen, bool $ar, bool $enCours = false): array {
        $sql = "SELECT d.statut, d.date_depot, s.libelle, c.titre_ar FROM municipalite_demande d JOIN municipalite_service s ON s.id_service = d.id_service
            LEFT JOIN chatbot_connaissance c ON c.donnees = 'service_municipal' AND c.parametre = s.id_service WHERE d.id_citoyen = ? ORDER BY d.date_depot DESC";
        return array_map(fn($d) => [$ar ? ($d['titre_ar'] ?? $d['libelle']) : $d['libelle'], $this->statut($d['statut'], $ar) . ($ar ? '، أودع يوم ' : ', déposée le ') . aslemaDate($d['date_depot'], $ar)],
            $this->dossiers($sql, $idCitoyen, $enCours));
    }

    private function mesRemboursements(int $idCitoyen, bool $ar, bool $enCours = false): array {
        $sql = 'SELECT d.reference, d.nature_soins, d.montant_demande, d.statut,
                (SELECT motif FROM decision_cnam x WHERE x.id_demande = d.id_demande ORDER BY x.id_decision DESC LIMIT 1) AS motif,
                (SELECT CONCAT_WS("|", m.statut, m.numero, m.montant, COALESCE(m.date_limite, ""), bp.nom) FROM mandat_postal m JOIN bureau_postal bp ON bp.id_bureau = m.id_bureau
                    WHERE m.id_demande = d.id_demande ORDER BY m.id_mandat DESC LIMIT 1) AS mandat
            FROM demande_remboursement d JOIN beneficiaire b ON b.id_beneficiaire = d.id_beneficiaire JOIN assure_social a ON a.id_assure = b.id_assure
            WHERE a.id_citoyen = ? ORDER BY d.id_demande DESC';
        return array_map(function ($d) use ($ar) {
            $valeur = $this->statut($d['statut'], $ar) . ($ar ? '، المبلغ المطلوب ' : ', montant demandé ') . aslemaDinars($d['montant_demande'], $ar);
            if ($d['motif'] && in_array($d['statut'], ['A_COMPLETER', 'REFUSEE'], true)) $valeur .= ($ar ? '، السبب: ' : ', motif : ') . $d['motif'];
            if (!empty($d['mandat']) && $d['statut'] === 'ACCEPTEE') {
                [$etat, $numero, $montant, $limite, $bureau] = array_pad(explode('|', $d['mandat']), 5, '');
                $valeur .= match ($etat) {
                    'EMIS' => $ar ? '، الحوالة ' . $numero . ' في طريقها إلى ' . $bureau : ', mandat ' . $numero . ' en préparation pour le ' . $bureau,
                    'DISPONIBLE' => $ar ? '، الحوالة ' . $numero . ' (' . aslemaDinars($montant, true) . ') متوفرة في ' . $bureau . ' حتى ' . aslemaDate($limite, true)
                        : ', mandat ' . $numero . ' (' . aslemaDinars($montant, false) . ') disponible au ' . $bureau . ' jusqu’au ' . aslemaDate($limite, false) . ', avec votre CIN',
                    'EXPIRE' => $ar ? '، انتهى أجل سحب الحوالة ' . $numero : ', le mandat ' . $numero . ' a expiré : la CNAM va le réémettre',
                    default => '',
                };
            }
            return [($ar ? 'استرجاع الكنام ' : 'Remboursement CNAM ') . $d['reference'] . ' (' . $d['nature_soins'] . ')', $valeur];
        }, $this->dossiers($sql, $idCitoyen, $enCours));
    }

    private function mesColis(int $idCitoyen, bool $ar, bool $enCours = false): array {
        $sql = 'SELECT numero_suivi, statut FROM colis WHERE id_citoyen = ? ORDER BY id_colis DESC';
        return array_map(fn($c) => [($ar ? 'الطرد ' : 'Colis ') . $c['numero_suivi'], $this->statut($c['statut'], $ar)],
            $this->dossiers($sql, $idCitoyen, $enCours));
    }

    private function mesImpots(int $idCitoyen, bool $ar, bool $enCours = false): array {
        $sql = 'SELECT i.annee, i.montant, i.date_limite, i.statut, p.reference FROM impot i JOIN propriete p ON p.id = i.id_propriete WHERE p.id_citoyen = ? ORDER BY i.date_limite DESC';
        $impots = $this->dossiers($sql, $idCitoyen, $enCours);
        // Le total est calculé ici : le modèle ne fait jamais de calcul.
        $du = array_sum(array_map(fn($i) => $i['statut'] !== 'paye' ? (int) $i['montant'] : 0, $impots));
        $total = $du > 0 ? [[$ar ? 'مجموع الأداءات غير المدفوعة' : 'Total des impôts à payer', aslemaDinars($du, $ar)]] : [];
        return array_merge($total, array_map(function ($i) use ($ar) {
            $valeur = aslemaDinars($i['montant'], $ar) . ($ar ? '، ' : ', ') . $this->statut($i['statut'] === 'en_attente' ? 'en_attente_impot' : $i['statut'], $ar);
            if ($i['statut'] !== 'paye') $valeur .= ($ar ? '، آخر أجل ' : ', date limite ') . aslemaDate($i['date_limite'], $ar);
            return [($ar ? 'أداء سنة ' : 'Impôt ') . $i['annee'] . ' (' . $i['reference'] . ')', $valeur];
        }, $impots));
    }

    // ---------- Langue choisie et historique de 24 heures ----------

    /**
     * Langue de la réponse. Sans choix dans la bulle, elle suit la question (comme avant).
     * « fr » : toujours en français. « ar » : en arabe, ou en derja si la question est en derja ou en arabizi.
     */
    private function langueChoisie(string $question): string {
        $detectee = aslemaLangue($question);
        return match ($_POST['langue'] ?? '') {
            'fr' => 'fr',
            'ar' => in_array($detectee, ['derja', 'arabizi'], true) ? 'derja' : 'ar',
            default => $detectee,
        };
    }

    /** Conversation du citoyen connecté sur les dernières 24 heures, dans l'ordre. Un visiteur n'a pas d'historique. */
    public function historique(): void {
        $this->exigerActif();
        $idCitoyen = $this->idCitoyen();
        if ($idCitoyen === null) $this->json(['elements' => []]);
        $this->purger();
        $q = Database::getConnection()->prepare('SELECT genre, contenu, sens FROM chatbot_historique WHERE id_citoyen = ? ORDER BY id_historique LIMIT 200');
        $q->execute([$idCitoyen]);
        $this->json(['elements' => array_map(fn($l) => ['genre' => $l['genre'], 'sens' => $l['sens'],
            'contenu' => $l['genre'] === 'carte' ? json_decode($l['contenu'], true) : $l['contenu']], $q->fetchAll())]);
    }

    /** Question, carte et réponse immédiate d'un message, pour le citoyen connecté seulement. */
    private function historiser(?int $idCitoyen, ChatbotMessage $message, ?array $carte, ?string $reponse, bool $ar): void {
        if ($idCitoyen === null) return;
        $this->noter($idCitoyen, $message->getIdMessage(), 'moi', $message->getQuestion(), null);
        if ($carte) $this->noter($idCitoyen, $message->getIdMessage(), 'carte', json_encode($carte, JSON_UNESCAPED_UNICODE), $ar);
        if ($reponse !== null && $reponse !== '') $this->noter($idCitoyen, $message->getIdMessage(), 'bot', $reponse, $ar);
    }

    private function noter(?int $idCitoyen, int $idMessage, string $genre, string $contenu, ?bool $ar): void {
        if ($idCitoyen === null) return;
        try {
            Database::getConnection()->prepare('INSERT INTO chatbot_historique (id_citoyen, id_message, genre, contenu, sens) VALUES (?, ?, ?, ?, ?)')
                ->execute([$idCitoyen, $idMessage, $genre, $contenu, $ar === null ? 'auto' : ($ar ? 'rtl' : 'ltr')]);
            $this->purger();
        } catch (PDOException $e) {
            error_log('Aslema : historique non enregistré (' . $e->getMessage() . ')');   // la réponse part quand même
        }
    }

    /** Tout ce qui a plus de 24 heures est effacé, pour tous les citoyens. */
    private function purger(): void {
        Database::getConnection()->exec('DELETE FROM chatbot_historique WHERE date_creation < NOW() - INTERVAL 24 HOUR');
    }

    // ---------- Conversation et messages ----------

    private function idCitoyen(): ?int {
        return !empty($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    private function conversation(?int $idCitoyen): int {
        $db = Database::getConnection();
        // La conversation peut avoir été supprimée de la base pendant la session : on en ouvre alors une autre.
        $q = $db->prepare('SELECT 1 FROM chatbot_conversation WHERE id_conversation = ?');
        $q->execute([$_SESSION['aslema_conversation'] ?? 0]);
        if (!$q->fetchColumn()) {
            $db->prepare('INSERT INTO chatbot_conversation (id_citoyen) VALUES (?)')->execute([$idCitoyen]);
            $_SESSION['aslema_conversation'] = (int) $db->lastInsertId();
        }
        return $_SESSION['aslema_conversation'];
    }

    private function ajouterMessage(ChatbotMessage $m): void {
        $db = Database::getConnection();
        $db->prepare('INSERT INTO chatbot_message (id_conversation, question, langue, id_connaissance, score, reponse, controle, latence_ms) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$m->getIdConversation(), $m->getQuestion(), $m->getLangue(), $m->getIdConnaissance(), $m->getScore(), $m->getReponse(), $m->getControle(), $m->getLatenceMs()]);
        $m->setIdMessage((int) $db->lastInsertId());
    }

    private function trouverMessage(int $id): ?ChatbotMessage {
        $q = Database::getConnection()->prepare('SELECT * FROM chatbot_message WHERE id_message = ?');
        $q->execute([$id]);
        $l = $q->fetch();
        return $l ? new ChatbotMessage((int) $l['id_message'], (int) $l['id_conversation'], $l['question'], $l['langue'], $l['id_connaissance'] === null ? null : (int) $l['id_connaissance'],
            $l['score'] === null ? null : (float) $l['score'], $l['reponse'], $l['controle'], $l['latence_ms'] === null ? null : (int) $l['latence_ms']) : null;
    }

    /** Un visiteur ne peut agir que sur les messages de sa propre conversation. */
    private function messageDeLaSession($id): ?ChatbotMessage {
        $message = is_string($id) && ctype_digit($id) ? $this->trouverMessage((int) $id) : null;
        return $message && $message->getIdConversation() === ($_SESSION['aslema_conversation'] ?? null) ? $message : null;
    }

    /** 20 questions par minute et par session, 60 pour tout le site. */
    private function debitPermis(): bool {
        $recentes = array_filter($_SESSION['aslema_debit'] ?? [], fn($t) => $t > time() - 60);
        $total = (int) Database::getConnection()->query('SELECT COUNT(*) FROM chatbot_message WHERE date_envoi > NOW() - INTERVAL 1 MINUTE')->fetchColumn();
        if (count($recentes) >= 20 || $total >= 60) return false;
        $_SESSION['aslema_debit'] = [...$recentes, time()];
        return true;
    }

    private function exigerActif(): void {
        if (!aslemaActif()) $this->json(['erreur' => 'Assistant désactivé.'], 404);
    }

    private function json(array $donnees, int $code = 200): never {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($donnees, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
