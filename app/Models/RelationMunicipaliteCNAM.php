<?php
declare(strict_types=1);

final class RelationMunicipaliteCNAM
{
    public static function lier(PDO $db, int $documentMunicipal, int $documentCnam): void
    {
        $sql = 'INSERT INTO municipalite_relation_cnam
                    (id_demande_municipale,id_document_municipal,id_document_cnam)
                SELECT m.id_demande,m.id_document,dc.id_document
                FROM municipalite_document m
                JOIN municipalite_demande d ON d.id_demande=m.id_demande
                JOIN document_cnam dc ON dc.id_document_municipal=m.id_document
                JOIN beneficiaire b ON b.id_beneficiaire=dc.id_beneficiaire
                JOIN assure_social a ON a.id_assure=b.id_assure AND a.id_citoyen=d.id_citoyen
                WHERE m.id_document=? AND dc.id_document=?
                ON DUPLICATE KEY UPDATE id_demande_municipale=VALUES(id_demande_municipale),
                    id_document_municipal=VALUES(id_document_municipal)';
        $db->prepare($sql)->execute([$documentMunicipal, $documentCnam]);
    }

    public static function lister(PDO $db): array
    {
        $sql = 'SELECT r.cree_le,d.id_demande,d.statut AS statut_demande,s.libelle AS service,
                       c.nom AS citoyen_nom,c.prenom AS citoyen_prenom,c.email,m.type_document AS document_municipal,
                       m.statut AS statut_document,dc.id_document AS id_document_cnam,
                       dc.type_document AS type_document_cnam
                FROM municipalite_relation_cnam r
                JOIN municipalite_demande d ON d.id_demande=r.id_demande_municipale
                JOIN municipalite_service s ON s.id_service=d.id_service
                JOIN citoyen c ON c.id_citoyen=d.id_citoyen
                JOIN municipalite_document m ON m.id_document=r.id_document_municipal AND m.id_demande=d.id_demande
                JOIN document_cnam dc ON dc.id_document=r.id_document_cnam AND dc.id_document_municipal=m.id_document
                JOIN beneficiaire b ON b.id_beneficiaire=dc.id_beneficiaire
                JOIN assure_social a ON a.id_assure=b.id_assure AND a.id_citoyen=d.id_citoyen
                ORDER BY r.cree_le DESC';
        return $db->query($sql)->fetchAll();
    }
}
