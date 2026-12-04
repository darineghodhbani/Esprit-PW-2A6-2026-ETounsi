# Module Poste — version intégrée

Cette branche personnelle conserve son historique et l’ancienne version dans `modules/poste/`.
Les sources Poste actuelles sont maintenant dans `app/Controllers`, `app/Models`, les vues `poste/` et les ressources `assets/*/poste.*` : mêmes chemins que le projet partagé.

Cette sélection contient uniquement le module Poste. L’application complète et les éléments communs (routeur, sessions, utilisateurs, templates et connexion PDO) sont sur les branches `main` et `integration`.
Les fichiers `app/lang/fr.php` et `ar.php` contiennent ici uniquement les clés `poste.*`, à réunir avec les dictionnaires communs lors d’une intégration.

Fonctions : CRUD des bureaux et colis, tarif pédagogique côté serveur, recherche paginée, récépissé de déclaration imprimable/enregistrable en PDF, historique des statuts, statistiques filtrées, suivi des règlements d’impôts aux bureaux de poste. Aucun envoi de mail.

Modèles : attributs privés, constructeur, getters et setters. Les requêtes SQL sont dans les contrôleurs.
Le citoyen ne consulte et modifie que ses propres colis selon leur état. Les règlements sont confirmés par un administrateur après vérification du reçu.

## Installation dans le projet commun

Conserver sa structure MVC et sa connexion PDO `config.php`. Les routes et les petits raccordements aux templates, au tableau de bord et au paiement Finances sont déjà intégrés dans `main` et `integration`.
Utiliser la base commune `etounsi_validation` et sauvegarder les données avant une migration.
`mise-a-jour-colis.sql` sert uniquement aux anciennes bases dépourvues de `nom_citoyen`/`date_declaration`.
Appliquer ensuite une seule fois `mise-a-jour-poste-avance.sql`, puis `mise-a-jour-paiements-postaux.sql`.
Ces migrations sont déjà appliquées sur le PC de validation. Les anciens prix, délais et historiques restent non renseignés ; aucun événement ancien n’est inventé.
Le schéma complet et les dépendances des autres services restent dans le projet partagé.

## Exemples facultatifs

Importer `database/exemples-poste.sql` dans la base commune déjà installée pour ajouter cinq colis fictifs DEMO Poste et un règlement d’impôt fictif de 100 TND en attente sur le compte citoyen@etounsi.tn. Import réexécutable sans doublons, mots de passe inchangés. Les étapes de démonstration sont datées à l’import ; aucune opération réelle n’est attestée.
