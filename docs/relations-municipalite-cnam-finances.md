# Relations Municipalité, CNAM et Finances

Ces relations s'appuient sur les tables métier déjà présentes. Elles n'ajoutent aucune ligne de démonstration et ne remplacent pas les traitements des autres modules.

## Municipalité ↔ CNAM

Un justificatif `document_cnam` peut référencer un document civil de la Municipalité avec la clé étrangère nullable `document_cnam.id_document_municipal` vers `municipalite_document.id_document`. Le document CNAM est déjà rattaché à `beneficiaire` par `document_cnam.id_beneficiaire` : la chaîne relie donc un bénéficiaire à son justificatif et à la demande municipale qui a produit l'extrait. La clé est dans la table CNAM dépendante, comme demandé.

La contrainte `fk_document_cnam_municipalite` est additive. Si la demande municipale liée est supprimée, le fichier CNAM et le bénéficiaire restent ; seul le lien devient `NULL`.

## Municipalité ↔ Finances

`municipalite_demande.id_propriete` référence `propriete.id` par `fk_municipalite_demande_propriete`. Les impôts de cette propriété sont dans `impot`, reliés eux aussi à `propriete.id`. Pour l'autorisation municipale liée à une propriété, le contrôleur vérifie les impôts non payés avant d'accepter la demande. Le trajet relationnel est donc `municipalite_demande → propriete → impot`.

## Installation dans phpMyAdmin

Sélectionnez la base commune E-Tounsi, puis importez les schémas CNAM et Municipalité. Sur une installation existante, importez aussi :

1. `database/relation-cnam-municipalite.sql`
2. `database/relation-propriete-municipalite.sql` si la FK vers `propriete` n'est pas déjà présente.

Les deux scripts sont réexécutables : ils ajoutent uniquement les colonnes, index et contraintes absents. Ils ne suppriment ni table ni données. Pour vérifier dans phpMyAdmin, ouvrez **Structure → Relations** de `document_cnam` et `municipalite_demande`.
