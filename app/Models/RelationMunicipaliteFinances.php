<?php
declare(strict_types=1);

/** Relation métier dédiée entre une demande municipale et une propriété des Finances. */
final class RelationMunicipaliteFinances
{
    public static function lier(PDO $db, int $idDemande, int $idPropriete): void
    {
        $sql = 'INSERT INTO municipalite_relation_finances (id_demande_municipale,id_propriete)
                VALUES (?,?)
                ON DUPLICATE KEY UPDATE id_propriete=VALUES(id_propriete)';
        $db->prepare($sql)->execute([$idDemande, $idPropriete]);
    }

    public static function lister(PDO $db): array
    {
        $sql = 'SELECT r.id_relation_finances,r.cree_le,d.id_demande,d.date_depot,
                       d.statut AS statut_demande,s.libelle AS service,
                       c.nom AS citoyen_nom,c.prenom AS citoyen_prenom,c.email,
                       p.id AS id_propriete,p.reference AS propriete_reference,p.adresse,
                       mp.statut AS paiement_statut,mp.reference AS paiement_reference,mp.montant
                FROM municipalite_relation_finances r
                JOIN municipalite_demande d ON d.id_demande=r.id_demande_municipale
                JOIN municipalite_service s ON s.id_service=d.id_service
                JOIN citoyen c ON c.id_citoyen=d.id_citoyen
                JOIN propriete p ON p.id=r.id_propriete
                LEFT JOIN municipalite_paiement mp ON mp.id_demande=d.id_demande
                ORDER BY r.cree_le DESC,r.id_relation_finances DESC';
        return $db->query($sql)->fetchAll();
    }
}
