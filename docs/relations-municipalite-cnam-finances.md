# Relations de la Municipalité

Dans le Back Office, ouvrez **Municipalité → Relation CNAM** ou **Relation Finances**.
Chaque page présente les dossiers liés et leur état.

## CNAM

Le citoyen choisit un extrait de naissance municipal disponible dans le formulaire
de bénéficiaire CNAM et joint le justificatif demandé. Le lien est enregistré dans
`municipalite_relation_cnam`. La jointure relie la demande municipale, son document
et le justificatif CNAM. Le compte propriétaire est vérifié.

## Finances

Lors d’une demande d’autorisation d’occupation du domaine public, le citoyen choisit
une de ses propriétés. Le contrôleur vérifie les impôts non payés avant le dépôt.
Le lien est enregistré dans `municipalite_relation_finances`. La page affiche la
demande, la propriété et l’état des frais municipaux.

## Installation

Sur une base existante contenant les modules Municipalité, CNAM et Finances,
sélectionnez la base utilisée par le site dans phpMyAdmin et importez
`database/municipalite-relations-separees.sql`. Ce script crée les tables absentes
et reprend les liens existants. Il peut être réexécuté.

Une installation neuve avec `database/etounsi-complet.sql` inclut cette migration.
