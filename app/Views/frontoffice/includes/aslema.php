<?php
// Bulle de l'assistant Aslema. Les textes passent par data-* : aucun script en ligne (CSP).
// Les deux langues sont envoyées : le citoyen choisit la langue d'Aslema dans la bulle, indépendamment du site.
$textesAslema = [];
foreach (['fr' => false, 'ar' => true] as $codeAslema => $arAslema) {
    $l = fn(string $fr, string $ar) => $arAslema ? $ar : $fr;
    $textesAslema[$codeAslema] = [
        'attente' => $l('Aslema rédige…', 'أسلامة تكتب…'),
        'recherche' => $l('Recherche…', 'جاري البحث…'),
        'incertain' => $l('Je ne suis pas sûr d’avoir compris. Cherchez-vous ceci ?', 'لست متأكدا من فهم السؤال. هل تبحث عن هذا؟'),
        'panne' => $l('Connexion impossible. Réessayez dans un instant.', 'تعذر الاتصال. أعد المحاولة بعد قليل.'),
        'utile' => $l('Réponse utile', 'إجابة مفيدة'),
        'inutile' => $l('Réponse inutile', 'إجابة غير مفيدة'),
        'merci' => $l('Merci pour votre avis.', 'شكرا على رأيك.'),
        'aussi' => $l('Voir aussi :', 'انظر أيضا:'),
        'agent' => $l('Demander à un agent', 'اسأل موظفا'),
        'nouveautes' => $l('Du nouveau pour vous', 'جديد ملفاتك'),
        'voir' => $l('Voir', 'عرض'),
        'badge' => $l('nouvelles', 'إشعارات جديدة'),
        'titre' => $l('Aslema', 'أسلامة'),
        'sousTitre' => $l('Assistant des 5 administrations', 'مساعد الإدارات الخمس'),
        'accueil' => $l('Aslema ! Posez votre question à l’écrit ou à voix haute. Les prix, horaires et statuts viennent directement de la base E-Tounsi.',
            'عسلامة! اطرح سؤالك كتابة أو بصوتك، بالعربية أو بالدارجة. الأسعار والمواعيد والحالات تأتي مباشرة من قاعدة إي-تونسي.'),
        'exemples' => $arAslema ? ['ما ثمن مضمون ولادة؟', 'متى تنطلق الحافلة إلى سوسة؟', 'أين وصلت ملفاتي؟']
            : ['Combien coûte un extrait de naissance ?', 'À quelle heure part le bus pour Sousse ?', 'Où en sont mes dossiers ?'],
        'question' => $l('Votre question', 'سؤالك'),
        'placeholder' => $l('Votre question…', 'سؤالك…'),
        'envoyer' => $l('Envoyer', 'إرسال'),
        'fermer' => $l('Fermer l’assistant', 'إغلاق المساعد'),
        'ouvrir' => $l('Ouvrir Aslema, l’assistant', 'افتح أسلامة، المساعد'),
        'salut' => $l('Aslema ! Je vous guide.', 'عسلامة! نعاونك.'),
        'note' => $l('N’écrivez pas votre CIN ni votre mot de passe.', 'لا تكتب رقم بطاقة التعريف ولا كلمة السر.'),
        'conversation' => $l('Conversation', 'المحادثة'),
        'langues' => $l('Réponses en', 'الإجابة بـ'),
        'micro' => $l('Parler à Aslema', 'تكلم مع أسلامة'),
        'microStop' => $l('Arrêter l’écoute', 'إيقاف الاستماع'),
        'ecoute' => $l('Je vous écoute…', 'نسمع فيك…'),
        'microRefuse' => $l('Le micro est bloqué. Autorisez-le dans le navigateur, ou écrivez votre question.', 'الميكروفون محجوب. اسمح به في المتصفح، أو اكتب سؤالك.'),
        'microRien' => $l('Je n’ai rien entendu. Appuyez sur le micro et parlez.', 'لم أسمع شيئا. اضغط على الميكروفون وتكلم.'),
        'voix' => $l('Lire les réponses à voix haute', 'قراءة الإجابات بصوت عال'),
        'voixAbsente' => $l('Ce navigateur n’a pas de voix pour cette langue : la réponse reste écrite. Microsoft Edge en propose.',
            'هذا المتصفح لا يملك صوتا لهذه اللغة: تبقى الإجابة مكتوبة. متصفح Microsoft Edge يوفره.'),
        'historique' => $l('Vos échanges des dernières 24 heures', 'محادثتك في آخر 24 ساعة'),
    ];
}
$connecteAslema = !empty($_SESSION['user_id']) ? '1' : '0';
$langueAslema = et_lang() === 'ar' ? 'ar' : 'fr';
$T = $textesAslema[$langueAslema];
?>
<div class="aslema" id="aslema" data-csrf="<?= e(csrfToken()) ?>" data-connecte="<?= $connecteAslema ?>" data-langue-site="<?= $langueAslema ?>"
     data-textes="<?= e(json_encode($textesAslema, JSON_UNESCAPED_UNICODE)) ?>">
    <section class="aslema-panneau" id="aslema-panneau" role="dialog" aria-labelledby="aslema-titre" hidden>
        <header class="aslema-tete">
            <svg class="aslema-avatar" viewBox="6 0 68 62" aria-hidden="true"><use href="#aslema-robot-tete"/></svg>
            <div class="aslema-tete-texte">
                <h2 id="aslema-titre" data-texte="titre"><?= e($T['titre']) ?></h2>
                <p data-texte="sousTitre"><?= e($T['sousTitre']) ?></p>
            </div>
            <button type="button" class="aslema-fermer" data-label="fermer" aria-label="<?= e($T['fermer']) ?>"><?= et_icon('close') ?></button>
        </header>
        <div class="aslema-outils">
            <div class="aslema-langues" role="group" data-label="langues" aria-label="<?= e($T['langues']) ?>">
                <span aria-hidden="true" data-texte="langues"><?= e($T['langues']) ?></span>
                <button type="button" data-langue="fr" lang="fr" aria-pressed="<?= $langueAslema === 'fr' ? 'true' : 'false' ?>">Français</button>
                <button type="button" data-langue="ar" lang="ar" dir="rtl" aria-pressed="<?= $langueAslema === 'ar' ? 'true' : 'false' ?>">عربية</button>
            </div>
            <button type="button" class="aslema-voix" aria-pressed="false" data-label="voix" aria-label="<?= e($T['voix']) ?>" title="<?= e($T['voix']) ?>" hidden>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 5 6 9H3v6h3l5 4V5Z"/><path class="aslema-onde" d="M15.5 8.5a5 5 0 0 1 0 7"/><path class="aslema-onde" d="M18.5 5.5a9 9 0 0 1 0 13"/></svg>
            </button>
        </div>
        <div class="aslema-fil" role="log" aria-live="polite" tabindex="0" data-label="conversation" aria-label="<?= e($T['conversation']) ?>" data-lenis-prevent>
            <p class="aslema-bulle" data-texte="accueil"><?= e($T['accueil']) ?></p>
            <div class="aslema-puces aslema-exemples">
                <?php foreach ($T['exemples'] as $exemple): ?>
                <button type="button" class="aslema-puce"><?= e($exemple) ?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <form class="aslema-saisie">
            <button type="button" class="aslema-micro" aria-pressed="false" data-label="micro" aria-label="<?= e($T['micro']) ?>" title="<?= e($T['micro']) ?>" hidden>
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/></svg>
            </button>
            <label class="aslema-cache" for="aslema-question" data-texte="question"><?= e($T['question']) ?></label>
            <input type="text" id="aslema-question" name="question" maxlength="1000" autocomplete="off" dir="auto" placeholder="<?= e($T['placeholder']) ?>">
            <button type="submit" class="aslema-envoyer" data-label="envoyer" aria-label="<?= e($T['envoyer']) ?>"><?= et_icon('arrow-right') ?></button>
        </form>
        <p class="aslema-note" data-texte="note"><?= e($T['note']) ?></p>
    </section>
    <button type="button" class="aslema-ouvrir" aria-expanded="false" aria-controls="aslema-panneau" data-label="ouvrir" aria-label="<?= e($T['ouvrir']) ?>">
        <span class="aslema-dit" aria-hidden="true" data-texte="salut"><?= e($T['salut']) ?></span>
        <svg class="aslema-robot" viewBox="0 0 80 88" aria-hidden="true">
            <ellipse class="aslema-ombre" cx="40" cy="85" rx="20" ry="2.6"/>
            <g class="aslema-bras-gauche"><rect x="15" y="61" width="9" height="17" rx="4.5" transform="rotate(14 19.5 63)"/></g>
            <g class="aslema-bras-droit"><rect x="56" y="61" width="9" height="17" rx="4.5" transform="rotate(-14 60.5 63)"/></g>
            <rect class="aslema-corps" x="23" y="58" width="34" height="25" rx="12"/>
            <circle class="aslema-pin" cx="40" cy="70.5" r="6.4"/>
            <text class="aslema-pin-e" x="40" y="74.2" text-anchor="middle">e</text>
            <g id="aslema-robot-tete">
                <rect class="aslema-oreille" x="8.5" y="33" width="7" height="15" rx="3.5"/>
                <rect class="aslema-oreille" x="64.5" y="33" width="7" height="15" rx="3.5"/>
                <rect class="aslema-crane" x="13" y="21" width="54" height="39" rx="17"/>
                <rect class="aslema-ecran" x="19.5" y="28" width="41" height="25" rx="12.5"/>
                <g class="aslema-yeux">
                    <ellipse cx="32" cy="39.5" rx="3.1" ry="3.7"/>
                    <ellipse cx="48" cy="39.5" rx="3.1" ry="3.7"/>
                </g>
                <path class="aslema-bouche" d="M35.2 45.6q4.8 4 9.6 0"/>
                <circle class="aslema-joue" cx="25.5" cy="46" r="2.1"/>
                <circle class="aslema-joue" cx="54.5" cy="46" r="2.1"/>
                <path class="aslema-chechia" d="M25.5 23.5 28.4 6.2Q40 1.8 51.6 6.2l2.9 17.3Z"/>
                <path class="aslema-chechia-haut" d="M28.4 6.2Q40 1.8 51.6 6.2Q40 9.6 28.4 6.2Z"/>
                <path class="aslema-pompon" d="M40 4.6q9.5-1.4 13.4 7.6"/>
                <path class="aslema-pompon-bout" d="M51.6 11.4h3.6l1.2 8.4h-6Z"/>
                <circle class="aslema-croissant" cx="38.6" cy="15" r="4.7"/>
                <circle class="aslema-croissant-creux" cx="40.2" cy="15" r="3.8"/>
                <path class="aslema-etoile" d="m41.6 12.9.55 1.32 1.42.12-1.08.93.33 1.39-1.22-.74-1.22.74.33-1.39-1.08-.93 1.42-.12Z"/>
            </g>
        </svg>
    </button>
</div>
<script src="assets/frontoffice/js/aslema.js?v=<?= (int) @filemtime(__DIR__ . '/../../../../assets/frontoffice/js/aslema.js') ?>" defer></script>
