<?php
declare(strict_types=1);

final class RelationMunicipaliteFinances
{
    public static function lier(PDO $db, int $demande, int $propriete): void
    {
        $sql = 'INSERT INTO municipalite_relation_finances (id_demande_municipale,id_propriete)
                SELECT d.id_demande,p.id FROM municipalite_demande d
                JOIN propriete p ON p.id=d.id_propriete AND p.id_citoyen=d.id_citoyen
                WHERE d.id_demande=? AND p.id=?
                ON DUPLICATE KEY UPDATE id_propriete=VALUES(id_propriete)';
        $db->prepare($sql)->execute([$demande, $propriete]);
    }

    public static function lister(PDO $db): array
    {
        $sql = 'SELECT r.cree_le,d.id_demande,d.statut AS statut_demande,s.libelle AS service,
                       c.nom AS citoyen_nom,c.prenom AS citoyen_prenom,c.email,p.reference AS propriete_reference,p.adresse,
                       mp.statut AS paiement_statut,mp.montant
                FROM municipalite_relation_finances r
                JOIN municipalite_demande d ON d.id_demande=r.id_demande_municipale
                JOIN municipalite_service s ON s.id_service=d.id_service
                JOIN citoyen c ON c.id_citoyen=d.id_citoyen
                JOIN propriete p ON p.id=r.id_propriete AND p.id=d.id_propriete AND p.id_citoyen=d.id_citoyen
                LEFT JOIN municipalite_paiement mp ON mp.id_demande=d.id_demande
                ORDER BY r.cree_le DESC';
        return $db->query($sql)->fetchAll();
    }
}
