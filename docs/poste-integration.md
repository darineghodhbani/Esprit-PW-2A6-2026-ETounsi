# Module Poste — version intégrée

Cette branche personnelle conserve son historique et l’ancienne version dans `modules/poste/`.
Les sources actuelles suivent les mêmes chemins que le projet partagé dans `app/Controllers`, `app/Models`, les vues `poste/` et les ressources `assets/`.

Pour lancer les trois nouveaux services avec le portail complet, utiliser la [version intégrée correspondante](https://github.com/darineghodhbani/Esprit-PW-2A6-2026-ETounsi/tree/333d78039dbad9d4ce95bc393d8a09a8d0aa4645). La branche personnelle sert à retrouver les sources du module. Elle dépend du projet commun pour fonctionner.

## Services au guichet et documents

| Service | Espace citoyen | Espace administration |
| --- | --- | --- |
| File d’attente | `file-poste` permet de prendre un ticket pour la journée et de suivre sa position. | `admin-file-poste` permet d’appeler le prochain numéro et de terminer le passage. |
| Rendez-vous | `rendez-vous-poste` permet de réserver ou de libérer un créneau. | `admin-rendez-vous-poste` permet de consulter les réservations, d’enregistrer une présence ou d’annuler. |
| Mes documents | `portefeuille-poste` regroupe les récépissés de colis, les reçus fiscaux, les abonnements de transport et les mandats CNAM du citoyen connecté. | Le portail réserve cet espace au citoyen. |

Un ticket et un rendez-vous sont indépendants. Le script `assets/frontoffice/js/guichet-poste.js` actualise la position du ticket toutes les dix secondes via `file-poste-etat`.

Les [modifications du portail commun](https://github.com/darineghodhbani/Esprit-PW-2A6-2026-ETounsi/commit/de6622555211c07511ac44a673123538b7795684) incluent les six routes dans `app/routes.php`, les menus dans `app/modules.php`, les scripts, les modèles de page, le contrôle des sessions dans `app/security.php` et le journal d’audit. La page « Mes documents » utilise aussi `AbonnementTransportController` et `MandatPostalController` du projet partagé.

## Sources du module

Les fichiers `app/lang/fr.php` et `app/lang/ar.php` contiennent ici uniquement les clés `poste.*`. Lors de l’intégration, conserver les clés des autres services dans les dictionnaires communs.

Fonctions : CRUD des bureaux et colis, tarif pédagogique côté serveur, recherche paginée, récépissé de déclaration imprimable/enregistrable en PDF, historique des statuts, statistiques filtrées, suivi des règlements d’impôts aux bureaux de poste. Aucun envoi de mail.

Modèles : attributs privés, constructeur, getters et setters. Les requêtes SQL sont dans les contrôleurs.
Le citoyen ne consulte et modifie que ses propres colis selon leur état. Les règlements sont confirmés par un administrateur après vérification du reçu.

## Installation dans le projet commun

Utiliser la branche `integration` avec sa structure MVC et sa connexion PDO dans `config.php`.
Utiliser la base commune `etounsi_validation` et sauvegarder les données avant une migration.
`mise-a-jour-colis.sql` sert uniquement aux anciennes bases dépourvues de `nom_citoyen`/`date_declaration`.
Appliquer ensuite une seule fois `mise-a-jour-poste-avance.sql`, puis `mise-a-jour-paiements-postaux.sql`.
Vérifier les migrations déjà appliquées avant tout import. Les anciens prix, délais et historiques restent non renseignés.
Pour une base existante qui ne contient pas encore les tables `ticket_postal` et `rendez_vous_postal`, sélectionner la base du projet puis importer `database/mise-a-jour-guichets-poste.sql`. Les tables `citoyen` et `bureau_postal` doivent déjà exister. Une installation avec le schéma complet de la version intégrée inclut déjà ces deux nouvelles tables.
Le schéma complet et les dépendances des autres services restent dans le projet partagé.

## Exemples facultatifs

Importer `database/exemples-poste.sql` dans la base commune déjà installée pour ajouter cinq colis fictifs DEMO Poste et un règlement d’impôt fictif de 100 TND en attente sur le compte citoyen@etounsi.tn. Import réexécutable sans doublons, mots de passe inchangés. Les étapes de démonstration sont datées à l’import ; aucune opération réelle n’est attestée.
