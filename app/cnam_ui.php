<?php
declare(strict_types=1);

/*
 * CNAM — readable labels and tones for the codes stored in the database.
 * Display only: the codes themselves (BROUILLON, A_COMPLETER, SOI…) never change.
 */

if (!function_exists('cnam_statut_label')) {
    function cnam_statut_label(?string $code): string {
        return match ($code) {
            'BROUILLON'   => tr('Brouillon', 'مسودة'),
            'DEPOSEE'     => tr('Déposée', 'مودَع'),
            'EN_ETUDE'    => tr('En étude', 'قيد الدراسة'),
            'A_COMPLETER' => tr('À compléter', 'يجب استكماله'),
            'ACCEPTEE'    => tr('Acceptée', 'مقبول'),
            'REFUSEE'     => tr('Refusée', 'مرفوض'),
            'PAYEE'       => tr('Remboursée', 'تمّ الاسترجاع'),
            default       => (string) $code,
        };
    }

    /** One tone per status, shared by the badges, the bar and the stepper. */
    function cnam_statut_tone(?string $code): string {
        return match ($code) {
            'BROUILLON'   => 'draft',
            'DEPOSEE'     => 'sent',
            'EN_ETUDE'    => 'study',
            'A_COMPLETER' => 'todo',
            'ACCEPTEE'    => 'ok',
            'REFUSEE'     => 'off',
            'PAYEE'       => 'paid',
            default       => 'draft',
        };
    }

    function cnam_validation_label(?string $code): string {
        return match ($code) {
            'EN_ATTENTE' => tr('En attente de vérification', 'في انتظار التحقق'),
            'VALIDE'     => tr('Validé', 'مُصادَق عليه'),
            'REFUSE'     => tr('Refusé', 'مرفوض'),
            default      => (string) $code,
        };
    }

    function cnam_validation_tone(?string $code): string {
        return match ($code) { 'VALIDE' => 'ok', 'REFUSE' => 'off', default => 'todo' };
    }

    /** Statut du dossier de l’assuré (ouverture contrôlée par la CNAM). */
    function cnam_dossier_label(?string $code): string {
        return match ($code) {
            'EN_ATTENTE'  => tr('En vérification', 'قيد التحقق'),
            'A_COMPLETER' => tr('Pièces à compléter', 'وثائق يجب استكمالها'),
            'VALIDE'      => tr('Validé', 'مُصادَق عليه'),
            'REFUSE'      => tr('Refusé', 'مرفوض'),
            default       => (string) $code,
        };
    }

    function cnam_dossier_tone(?string $code): string {
        return match ($code) { 'VALIDE' => 'ok', 'REFUSE' => 'off', 'A_COMPLETER' => 'todo', default => 'study' };
    }

    function cnam_activite_label(?string $code): string {
        return match ($code) {
            'SALARIE'       => tr('Salarié du secteur privé (CNSS)', 'أجير في القطاع الخاص (CNSS)'),
            'FONCTIONNAIRE' => tr('Agent du secteur public (CNRPS)', 'عون بالقطاع العمومي (CNRPS)'),
            'RETRAITE'      => tr('Retraité', 'متقاعد'),
            'INDEPENDANT'   => tr('Travailleur non salarié', 'عامل غير أجير'),
            default         => $code === null || $code === '' ? '—' : (string) $code,
        };
    }

    /** Nom lisible d’une pièce selon son type enregistré. */
    function cnam_piece_label(?string $type): string {
        return match ($type) {
            'DOSSIER_CIN'      => tr('Carte d’identité nationale', 'بطاقة التعريف الوطنية'),
            'DOSSIER_ACTIVITE' => tr('Justificatif d’activité', 'وثيقة تثبت النشاط'),
            'DOSSIER_AUTRE'    => tr('Pièce complémentaire', 'وثيقة إضافية'),
            'RATTACHEMENT'     => tr('Justificatif du lien', 'ما يثبت صلة القرابة'),
            default            => tr('Justificatif', 'وثيقة'),
        };
    }

    /** Lien d’un justificatif : ouvert dans le navigateur ($voir) ou téléchargé. */
    function cnam_doc_url(array $doc, bool $voir): string {
        return 'index.php?page=document-cnam&id=' . (int) $doc['id_document'] . ($voir ? '&voir=1' : '');
    }

    function cnam_lien_label(?string $code): string {
        return match ($code) {
            'SOI'      => tr('Assuré(e)', 'المؤمَّن له'),
            'CONJOINT' => tr('Conjoint(e)', 'الزوج(ة)'),
            'ENFANT'   => tr('Enfant', 'ابن / ابنة'),
            'PARENT'   => tr('Parent', 'أحد الوالدين'),
            'AUTRE'    => tr('Autre', 'آخر'),
            default    => (string) $code,
        };
    }

    /**
     * Where a demande stands in the five steps of the journey:
     * 1 préparée, 2 déposée, 3 étudiée, 4 décidée, 5 remboursée.
     */
    function cnam_etape(?string $code): int {
        return match ($code) {
            'BROUILLON' => 1,
            'DEPOSEE' => 2,
            'EN_ETUDE', 'A_COMPLETER' => 3,
            'ACCEPTEE', 'REFUSEE' => 4,
            'PAYEE' => 5,
            default => 1,
        };
    }

    function cnam_montant($valeur): string {
        return number_format((float) $valeur, 3, ',', ' ');
    }
}
