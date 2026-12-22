<?php
declare(strict_types=1);

/** Petit générateur PDF de récépissés texte, sans dépendance externe. */
final class RecuMunicipalPdf
{
    public static function generer(array $demande, array $details): string
    {
        $lignes = [
            'E-Tounsi - Municipalité',
            'Récépissé DM-' . str_pad((string) $demande['id_demande'], 5, '0', STR_PAD_LEFT),
            '',
            'Service : ' . $demande['libelle'],
            'Dépôt : ' . $demande['date_depot'],
            'Statut : ' . str_replace('_', ' ', $demande['statut']),
            'Frais : ' . number_format((float) $demande['frais'], 3, ',', ' ') . ' DT',
            'Paiement : ' . ($demande['paiement_statut'] ?? 'sans frais'),
        ];
        if (!empty($demande['paiement_reference'])) $lignes[] = 'Référence paiement : ' . $demande['paiement_reference'];
        if (!empty($demande['date_souhaitee'])) {
            $lignes[] = 'Rendez-vous : ' . $demande['date_souhaitee'];
            $lignes[] = $demande['delegation'] . ', ' . $demande['gouvernorat'];
        }
        $lignes[] = '';
        $lignes[] = 'Informations déclarées';
        foreach ($details as $cle => $valeur) {
            if (is_scalar($valeur) && (string) $valeur !== '') {
                $lignes[] = ucfirst(str_replace('_', ' ', (string) $cle)) . ' : ' . (string) $valeur;
            }
        }
        $texte = [];
        foreach ($lignes as $ligne) {
            $enc = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $ligne);
            foreach (explode("\n", wordwrap($enc === false ? '' : $enc, 86, "\n", true)) as $partie) {
                $texte[] = preg_replace('/[\x00-\x1F\x7F]/', ' ', $partie);
            }
        }
        $pages = array_chunk($texte, 48);
        $objets = [1 => '<< /Type /Catalog /Pages 2 0 R >>'];
        $refs = [];
        foreach ($pages as $i => $page) {
            $pageId = 4 + 2 * $i;
            $streamId = $pageId + 1;
            $refs[] = $pageId . ' 0 R';
            $stream = "BT /F1 11 Tf 48 790 Td 15 TL\n";
            foreach ($page as $ligne) {
                $ligne = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ligne);
                $stream .= '(' . $ligne . ") Tj T*\n";
            }
            $stream .= "ET\n";
            $objets[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents ' . $streamId . ' 0 R >>';
            $objets[$streamId] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . 'endstream';
        }
        $objets[2] = '<< /Type /Pages /Kids [' . implode(' ', $refs) . '] /Count ' . count($refs) . ' >>';
        $objets[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        ksort($objets);
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objets as $id => $objet) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $objet . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= 'xref' . "\n0 " . count($offsets) . "\n0000000000 65535 f \n";
        for ($i = 1; $i < count($offsets); $i++) $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        return $pdf . 'trailer' . "\n<< /Size " . count($offsets) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF\n";
    }
}
