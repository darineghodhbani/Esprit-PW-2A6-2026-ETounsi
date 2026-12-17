# Relations Municipalité, CNAM et Finances

Ces relations s'appuient sur les tables métier déjà présentes. Elles n'ajoutent aucune ligne de démonstration et ne remplacent pas les traitements des autres modules.

Les liens sont stockés dans deux entités et deux tables distinctes : `RelationMunicipaliteCNAM` (`municipalite_relation_cnam`) et `RelationMunicipaliteFinances` (`municipalite_relation_finances`). Le Back Office affiche aussi deux pages séparées. Les clés étrangères métier déjà présentes restent en place.

## Municipalité ↔ CNAM

Le formulaire CNAM d'ajout d'un bénéficiaire permet de choisir un extrait municipal déjà délivré et appartenant au citoyen. Le scan doit toujours être joint au dossier CNAM. `municipalite_relation_cnam` relie explicitement la demande, le document municipal et la pièce CNAM, en complément de la clé CNAM existante `document_cnam.id_document_municipal`.

La contrainte `fk_document_cnam_municipalite` est additive. Si la demande municipale liée est supprimée, le fichier CNAM et le bénéficiaire restent ; seul le lien devient `NULL`.

## Municipalité ↔ Finances

`municipalite_relation_finances` relie une demande municipale à la propriété déclarée. `municipalite_demande.id_propriete` référence aussi `propriete.id`. Les impôts du bien restent reliés à `propriete.id` dans `impot`.

À l'enregistrement d'une demande concernant une propriété, la même transaction crée une ligne dans `municipalite_relation_finances`. Les frais propres à l'autorisation (15 DT) restent dans `municipalite_paiement`, avec le canal `finances_guichet`; ils sont distincts des impôts fonciers et ne sont pas ajoutés à `impot`.

Le citoyen dépose sa demande puis présente sa référence `DM-xxxxx` et règle les 15 DT au guichet des Finances. Dans le Back Office, l'administrateur va à **Finances → Frais municipaux**, vérifie l'encaissement et saisit la référence du reçu. La confirmation met le paiement à l'état `payee` et envoie une notification au citoyen. Le Back Office Municipalité bloque le démarrage du traitement tant que ce reçu n'est pas confirmé. Ce parcours s'inspire de la confirmation des paiements postaux, sans détourner les impôts fonciers ni le module CNAM.

Si une propriété est supprimée, ses demandes municipales liées sont supprimées aussi (`ON DELETE CASCADE`), comme ses impôts.

## Installation dans phpMyAdmin

Sélectionnez la base commune E-Tounsi, puis importez les schémas CNAM et Municipalité. Sur une installation existante, importez aussi :

1. `database/relation-cnam-municipalite.sql`
2. `database/relation-propriete-municipalite.sql` si la FK vers `propriete` n'est pas déjà présente.
3. `database/municipalite-relations-separees.sql` pour créer les deux nouvelles tables, reprendre les relations depuis les clés métier, puis retirer l'ancienne table commune.
4. `database/mise-a-jour-demande-propriete-cascade.sql` si la FK `fk_municipalite_demande_propriete` est encore en `SET NULL`.

Cette migration oriente aussi les paiements encore en attente des anciennes demandes d'occupation du domaine public vers le guichet Finances.

La migration conserve les lignes des demandes et justificatifs sources, recrée les liens dans les deux nouvelles tables et supprime uniquement l'ancienne table de liaison commune. Consultez **Back Office → Municipalité → Relation avec la CNAM** et **Relation avec les Finances**.
