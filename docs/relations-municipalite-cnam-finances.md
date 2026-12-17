# Relations Municipalité, CNAM et Finances

Ces relations s'appuient sur les tables métier déjà présentes. Elles n'ajoutent aucune ligne de démonstration et ne remplacent pas les traitements des autres modules.

## Municipalité ↔ CNAM

Le formulaire CNAM d'ajout d'un bénéficiaire permet de choisir un extrait municipal déjà délivré et appartenant au citoyen. Le scan doit toujours être joint au dossier CNAM ; son enregistrement conserve aussi la clé étrangère nullable `document_cnam.id_document_municipal` vers `municipalite_document.id_document`. Le document CNAM est déjà rattaché à `beneficiaire` par `document_cnam.id_beneficiaire` : la chaîne relie donc le bénéficiaire à son justificatif téléversé et à la demande municipale qui a produit l'extrait. La clé est dans la table CNAM dépendante.

La contrainte `fk_document_cnam_municipalite` est additive. Si la demande municipale liée est supprimée, le fichier CNAM et le bénéficiaire restent ; seul le lien devient `NULL`.

## Municipalité ↔ Finances

`municipalite_demande.id_propriete` référence `propriete.id` par `fk_municipalite_demande_propriete`. Les impôts de cette propriété sont dans `impot`, reliés eux aussi à `propriete.id`. Pour l'autorisation municipale liée à une propriété, le contrôleur vérifie les impôts non payés avant d'accepter la demande. Si une propriété est supprimée, ses demandes municipales liées sont supprimées aussi (`ON DELETE CASCADE`), comme ses impôts. Le trajet relationnel est donc `municipalite_demande → propriete → impot`.

## Installation dans phpMyAdmin

Sélectionnez la base commune E-Tounsi, puis importez les schémas CNAM et Municipalité. Sur une installation existante, importez aussi :

1. `database/relation-cnam-municipalite.sql`
2. `database/relation-propriete-municipalite.sql` si la FK vers `propriete` n'est pas déjà présente, puis `database/mise-a-jour-demande-propriete-cascade.sql` si la FK existe encore en `SET NULL`.

Les deux scripts sont réexécutables : ils ajoutent uniquement les colonnes, index et contraintes absents. Ils ne suppriment ni table ni données. Pour vérifier dans phpMyAdmin, ouvrez **Structure → Relations** de `document_cnam` et `municipalite_demande`.
