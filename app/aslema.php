<?php
// Fonctions communes de l'assistant Aslema : configuration, langue, recherche, jeton signé.

const ASLEMA_SEUIL = 0.55;          // en dessous, on préfère dire « je ne sais pas »
const ASLEMA_SUR = 0.66;            // entre les deux, la carte est présentée comme une simple proposition
const ASLEMA_MODELE = 'gemma4:e4b'; // rédaction
const ASLEMA_VECTEURS = 'bge-m3';   // compréhension de la question
const ASLEMA_CANDIDATS = 4;         // quand la recherche hésite, le modèle choisit parmi ces sujets
const ASLEMA_ECART = 0.05;          // la recherche hésite si les deux premiers sujets sont aussi proches
const ASLEMA_NET = 0.10;            // « Ma journée » : avec cette avance, le premier sujet d'un morceau ne peut pas être remplacé par le modèle
// Taille de contexte demandée à Ollama : la même que dans scripts/aslema/n8n/preparer.js (num_ctx).
// Si elles diffèrent, Ollama recharge le modèle à chaque changement (environ 20 s de plus sur ce PC).
const ASLEMA_CONTEXTE = 4096;

function aslemaConfig(): array {
    static $config = null;
    if ($config === null) {
        $fichier = __DIR__ . '/../config.local.php';
        $local = is_file($fichier) ? require $fichier : [];
        $config = [
            'secret' => (string) ($local['aslema_secret'] ?? ''),
            'ollama' => (string) ($local['aslema_ollama'] ?? 'http://127.0.0.1:11434'),
            'n8n' => (string) ($local['aslema_n8n'] ?? 'http://127.0.0.1:5678/webhook/aslema-chat'),
        ];
    }
    return $config;
}

function aslemaActif(): bool {
    return strlen(aslemaConfig()['secret']) >= 32;
}

/** Appel JSON local. Renvoie null en cas de panne : le site doit continuer sans l'assistant. */
function aslemaAppel(string $url, array $corps, int $delai): ?array {
    // Sans cURL : l'extension ne se charge pas sous Apache dans certaines versions de XAMPP.
    $options = ['http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\nConnection: close", 'timeout' => $delai,
        'content' => json_encode($corps, JSON_UNESCAPED_UNICODE), 'ignore_errors' => true, 'follow_location' => 0]];
    $reponse = @file_get_contents($url, false, stream_context_create($options));
    $statut = $http_response_header[0] ?? 'aucune réponse';
    if ($reponse === false || !str_contains($statut, ' 200')) {
        error_log('Aslema : ' . parse_url($url, PHP_URL_PATH) . ' indisponible (' . $statut . ')');
        return null;
    }
    $json = json_decode($reponse, true);
    return is_array($json) ? $json : null;
}

/** Vecteurs normalisés : le produit scalaire donne directement la ressemblance. */
function aslemaVecteurs(array $textes): array {
    $r = aslemaAppel(aslemaConfig()['ollama'] . '/api/embed', ['model' => ASLEMA_VECTEURS, 'input' => array_map('mb_strtolower', $textes), 'keep_alive' => '60m'], 120);
    if (!isset($r['embeddings'])) throw new RuntimeException('Ollama ou le modèle ' . ASLEMA_VECTEURS . ' est indisponible.');
    return array_map(function ($v) {
        $n = sqrt(array_sum(array_map(fn($x) => $x * $x, $v)));
        return array_map(fn($x) => $x / $n, $v);
    }, $r['embeddings']);
}

// ---------- Mode de secours : recherche sans modèle, quand Ollama ou bge-m3 manque ----------

/** Vrai si Ollama a échoué il y a moins d'une minute : on ne le réessaie pas à chaque question. */
function aslemaOllamaAbsent(): bool {
    if (aslemaConfig()['ollama'] === '') return true;
    $marque = sys_get_temp_dir() . '/aslema-ollama-absent';
    return is_file($marque) && filemtime($marque) > time() - 60;
}

function aslemaNoterPanneOllama(): void {
    @touch(sys_get_temp_dir() . '/aslema-ollama-absent');
}

/** Texte comparable : minuscules, sans accents ni voyelles arabes, variantes de lettres arabes unifiées. */
function aslemaNormaliser(string $t): string {
    $t = mb_strtolower($t);
    $t = strtr($t, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i',
        'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe', '’' => ' ', "'" => ' ',
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي', 'ڨ' => 'ق', 'ڤ' => 'ف']);
    $t = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $t);
    return trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $t));
}

/** Traits d'un texte : ses mots entiers et les groupes de 3 lettres de chaque mot (tolère fautes de frappe et variantes d'écriture). */
function aslemaTraits(string $t): array {
    $traits = [];
    foreach (explode(' ', aslemaNormaliser($t)) as $mot) {
        if ($mot === '') continue;
        // L'article arabe collé au mot ne change pas le sens.
        if (mb_strlen($mot) > 4 && str_starts_with($mot, 'ال')) $mot = mb_substr($mot, 2);
        $traits['=' . $mot] = ($traits['=' . $mot] ?? 0) + 1;
        $m = ' ' . $mot . ' ';
        for ($i = 0, $n = mb_strlen($m) - 2; $i < $n; $i++) {
            $g = mb_substr($m, $i, 3);
            $traits[$g] = ($traits[$g] ?? 0) + 1;
        }
    }
    return $traits;
}

/** Vecteur TF-IDF normalisé : un trait présent partout (« comment », « je ») pèse presque rien. */
function aslemaPoids(array $traits, array $idf): array {
    $v = [];
    foreach ($traits as $trait => $nb) if (isset($idf[$trait])) $v[$trait] = (1 + log($nb)) * $idf[$trait];
    $n = sqrt(array_sum(array_map(fn($x) => $x * $x, $v))) ?: 1;
    return array_map(fn($x) => $x / $n, $v);
}

/**
 * Ressemblance sans modèle entre des questions et les phrases d'exemple déjà connues (plus les titres des sujets).
 * Le score d'un sujet mêle ses 5 phrases les plus proches : un sujet que plusieurs exemples rappellent passe devant
 * un sujet qui n'a qu'une phrase voisine par hasard (mesuré : 258 bonnes réponses sur 362 contre 232 avec la seule meilleure phrase).
 * Renvoie, pour chaque question, [id_connaissance => score brut entre 0 et 1].
 */
function aslemaRessemblances(array $questions, array $phrases): array {
    $docs = [];
    $df = [];
    foreach ($phrases as [$id, $phrase]) {
        $traits = aslemaTraits($phrase);
        $docs[] = [$id, $traits];
        foreach ($traits as $trait => $_) $df[$trait] = ($df[$trait] ?? 0) + 1;
    }
    $total = count($docs);
    $idf = array_map(fn($d) => log(($total + 1) / ($d + 0.5)), $df);
    $index = [];
    foreach ($docs as $n => [$id, $traits]) foreach (aslemaPoids($traits, $idf) as $trait => $p) $index[$trait][] = [$n, $p];
    $resultats = [];
    foreach ($questions as $question) {
        $produits = [];
        foreach (aslemaPoids(aslemaTraits($question), $idf) as $trait => $p) {
            foreach ($index[$trait] ?? [] as [$n, $q]) $produits[$n] = ($produits[$n] ?? 0) + $p * $q;
        }
        $parSujet = [];
        foreach ($produits as $n => $s) $parSujet[$docs[$n][0]][] = $s;
        $scores = [];
        foreach ($parSujet as $id => $liste) {
            rsort($liste);
            $scores[$id] = 0.4 * $liste[0] + 0.2 * ($liste[1] ?? 0) + 0.15 * ($liste[2] ?? 0) + 0.15 * ($liste[3] ?? 0) + 0.1 * ($liste[4] ?? 0);
        }
        $resultats[] = $scores;
    }
    return $resultats;
}

/**
 * Le modèle choisit, parmi des sujets proposés par la recherche, celui qui répond à la question.
 * Renvoie le code du sujet, 'hors_sujet' pour « aucun », ou null en cas de panne ou de réponse illisible.
 */
function aslemaChoisir(string $question, array $candidats, int $delai = 30): ?string {
    $liste = '';
    foreach ($candidats as $i => $c) {
        $detail = $c['donnees'] === 'texte' && $c['contenu_fr'] ? ' : ' . mb_substr(strtok($c['contenu_fr'], '.'), 0, 140) : '';
        $liste .= ($i + 1) . '. [' . $c['module'] . '] ' . $c['titre_fr'] . $detail . "\n";
    }
    $liste .= '0. Aucun : autre administration ou service absent du site (passeport, carte grise, STEG, SONEDE, école, banque, police…), données d’une autre personne, ou sujet général.';
    $consigne = "Tu classes la question d'un citoyen tunisien (français, arabe, derja ou arabizi) pour le site E-Tounsi.\n"
        . "Choisis le sujet qui répond exactement à la question. Réponds seulement en JSON : {\"choix\": numéro}.\n\nSujets :\n$liste";
    $r = aslemaAppel(aslemaConfig()['ollama'] . '/api/chat', ['model' => ASLEMA_MODELE, 'stream' => false, 'think' => false, 'format' => 'json', 'keep_alive' => '60m',
        'options' => ['temperature' => 0, 'seed' => 7, 'num_ctx' => ASLEMA_CONTEXTE, 'num_predict' => 20],
        'messages' => [['role' => 'system', 'content' => $consigne], ['role' => 'user', 'content' => $question]]], $delai);
    $n = json_decode((string) ($r['message']['content'] ?? ''), true)['choix'] ?? null;
    if (!is_int($n) && !(is_string($n) && ctype_digit($n))) return null;
    $n = (int) $n;
    if ($n === 0) return 'hors_sujet';
    return $candidats[$n - 1]['code'] ?? null;
}

/**
 * Question coupée en morceaux : le modèle garde, pour chaque morceau qui demande vraiment une démarche à part,
 * le sujet qui lui correspond. $morceaux = [[texte du morceau, sujets proposés], …].
 * Renvoie les codes retenus dans l'ordre, ou null en cas de panne ou de réponse illisible.
 */
function aslemaDemarches(string $question, array $morceaux, int $delai = 30): ?array {
    $liste = '';
    foreach ($morceaux as $m => [$texte, $candidats]) {
        $liste .= 'Morceau ' . ($m + 1) . " : « $texte »\n";
        foreach ($candidats as $i => $c) $liste .= '  ' . ($i + 1) . '. [' . $c['module'] . '] ' . $c['titre_fr'] . "\n";
        $liste .= "  0. Pas une démarche à part\n";
    }
    $consigne = "Tu aides le site E-Tounsi à comprendre la question d'un citoyen tunisien (français, arabe, derja ou arabizi).\n"
        . "La question a été coupée en morceaux. Sous chaque morceau, des démarches possibles du site.\n"
        . "Pour chaque morceau, donne le numéro de la démarche qu'il demande, ou 0 si le morceau précise seulement un autre morceau "
        . "(prix, délai, documents, arrivée, suite de la même démarche), s'il n'y a pas de démarche du site, ou si c'est une salutation.\n"
        . "Un morceau qui ne nomme aucun papier, service ou administration (« que faire ? », « comment ? », « quel prix ? », « quel délai ? ») vaut toujours 0.\n"
        . "Le plus souvent, une question ne demande qu'une seule démarche.\n"
        . 'Réponds seulement en JSON, avec un numéro par morceau dans l’ordre : {"choix": [' . implode(', ', array_fill(0, count($morceaux), 'numéro')) . "]}.\n\n$liste";
    $r = aslemaAppel(aslemaConfig()['ollama'] . '/api/chat', ['model' => ASLEMA_MODELE, 'stream' => false, 'think' => false, 'format' => 'json', 'keep_alive' => '60m',
        'options' => ['temperature' => 0, 'seed' => 7, 'num_ctx' => ASLEMA_CONTEXTE, 'num_predict' => 40],
        'messages' => [['role' => 'system', 'content' => $consigne], ['role' => 'user', 'content' => $question]]], $delai);
    $choix = json_decode((string) ($r['message']['content'] ?? ''), true)['choix'] ?? null;
    if (!is_array($choix) || count($choix) !== count($morceaux)) return null;
    $retenus = [];
    foreach (array_values($choix) as $m => $n) {
        if (!is_int($n) && !(is_string($n) && ctype_digit($n))) return null;
        if ((int) $n === 0) continue;
        $candidats = $morceaux[$m][1];
        $code = $candidats[(int) $n - 1]['code'] ?? null;
        if ($code === null) return null;
        // Quand la recherche est nettement sûre de son premier sujet, le modèle peut écarter le morceau (0) mais pas changer de sujet.
        if ((int) $n > 1 && $candidats[0]['score'] >= ASLEMA_SUR && $candidats[0]['score'] - $candidats[(int) $n - 1]['score'] >= ASLEMA_NET) {
            $code = $candidats[0]['code'];
        }
        if (!in_array($code, $retenus, true)) $retenus[] = $code;
    }
    return $retenus;
}

function aslemaLangue(string $t): string {
    if (preg_match('/\p{Arabic}/u', $t)) {
        return preg_match('/شنو|شنوة|قداش|وقتاش|وين|متاع|نحب|نجم|علاش|باش|نخلص|يلزم|كيفاش|فما|عليّ|البوسطة|الكولي|نطلع/u', $t) ? 'derja' : 'ar';
    }
    return preg_match('/[a-z][3579]|\b[3579][a-z]|\b(chnowa|chnoua|win|winou|kifech|nheb|n7eb|famma|bech|lezem|lezemni|yelzemni|mel|fel|mta3|mte3i|aslema|chkoun|nzid|soum|nejjem|najem|ynajem|nkhalles|nbadel|nsajjel|lel|walla|barcha|kifeh)\b/i', $t) ? 'arabizi' : 'fr';
}

/** Les réponses en arabe et en derja utilisent les données en arabe. */
function aslemaEnArabe(string $langue): bool {
    return $langue === 'ar' || $langue === 'derja';
}

/** Masque les courriels et les longues suites de chiffres (CIN, téléphone, matricule). */
function aslemaMasquer(string $t): string {
    $t = preg_replace('/[^\s@]+@[^\s@]+\.[^\s@]+/u', '[courriel]', $t);
    return preg_replace('/\d(?:[\s.\-]?\d){6,}/u', '[numéro]', $t);
}

function aslemaSigner(int $idMessage, int $idCitoyen): string {
    $corps = $idMessage . '.' . $idCitoyen . '.' . (time() + 300);
    return $corps . '.' . hash_hmac('sha256', $corps, aslemaConfig()['secret']);
}

/** Renvoie [id_message, id_citoyen] ou null si le jeton est faux ou expiré. */
function aslemaLireJeton($jeton): ?array {
    if (!aslemaActif() || !is_string($jeton) || !preg_match('/^(\d+)\.(\d+)\.(\d+)\.([0-9a-f]{64})$/', $jeton, $m)) return null;
    $attendu = hash_hmac('sha256', "$m[1].$m[2].$m[3]", aslemaConfig()['secret']);
    return hash_equals($attendu, $m[4]) && (int) $m[3] >= time() ? [(int) $m[1], (int) $m[2]] : null;
}

function aslemaDinars($montant, bool $ar): string {
    $millimes = (int) round((float) $montant * 1000);
    $d = intdiv($millimes, 1000);
    $reste = $millimes % 1000;
    $parts = [];
    if ($d > 0 || $reste === 0) $parts[] = $d . ($ar ? ' دينار' : ($d > 1 ? ' dinars' : ' dinar'));
    if ($reste > 0) $parts[] = $reste . ($ar ? ' مليم' : ' millimes');
    return implode($ar ? ' و' : ' et ', $parts);
}

function aslemaDate(?string $date, bool $ar): string {
    $t = $date ? strtotime($date) : false;
    if ($t === false) return '—';
    $fr = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    $arabe = ['جانفي', 'فيفري', 'مارس', 'أفريل', 'ماي', 'جوان', 'جويلية', 'أوت', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];
    return date('j', $t) . ' ' . ($ar ? $arabe : $fr)[(int) date('n', $t) - 1] . ' ' . date('Y', $t);
}
