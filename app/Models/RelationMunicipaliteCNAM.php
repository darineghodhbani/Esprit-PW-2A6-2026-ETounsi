<?php
declare(strict_types=1);

/** Relation métier dédiée entre un document municipal et une pièce CNAM. */
final class RelationMunicipaliteCNAM
{
    public static function lier(PDO $db, int $idDocumentMunicipal, int $idDocumentCNAM): void
    {
        $sql = 'INSERT INTO municipalite_relation_cnam
                    (id_demande_municipale,id_document_municipal,id_document_cnam)
                SELECT m.id_demande,m.id_document,?
                FROM municipalite_document m
                WHERE m.id_document=?
                ON DUPLICATE KEY UPDATE
                    id_demande_municipale=VALUES(id_demande_municipale),
                    id_document_municipal=VALUES(id_document_municipal)';
        $db->prepare($sql)->execute([$idDocumentCNAM, $idDocumentMunicipal]);
    }

    public static function lister(PDO $db): array
    {
        $sql = 'SELECT r.id_relation_cnam,r.cree_le,d.id_demande,d.date_depot,d.statut AS statut_demande,
                       c.nom AS citoyen_nom,c.prenom AS citoyen_prenom,c.email,s.libelle AS service,
                       md.id_document AS id_document_municipal,md.type_document AS document_municipal,
                       md.statut AS statut_document,dc.id_document AS id_document_cnam,
                       dc.type_document AS type_document_cnam,dc.nom_original
                FROM municipalite_relation_cnam r
                JOIN municipalite_demande d ON d.id_demande=r.id_demande_municipale
                JOIN municipalite_service s ON s.id_service=d.id_service
                JOIN citoyen c ON c.id_citoyen=d.id_citoyen
                JOIN municipalite_document md ON md.id_document=r.id_document_municipal
                JOIN document_cnam dc ON dc.id_document=r.id_document_cnam
                ORDER BY r.cree_le DESC,r.id_relation_cnam DESC';
        return $db->query($sql)->fetchAll();
    }
}
