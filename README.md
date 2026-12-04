# E-Tounsi — Plateforme de services publics tunisiens

## Overview

Projet Technologies Web, classe 2A6, Esprit School of Engineering, année universitaire 2026–2027. Cette version réunit les modules Municipalité, Poste, Recette des Finances, Transport et CNAM dans la structure MVC et le thème commun de la branche `integration`, avec un compte citoyen partagé et une connexion Google OAuth.

## Features

- Compte commun : inscription, connexion par mot de passe ou Google, profil, CRUD utilisateurs, activation/suspension et rôles citoyen/agent/administrateur.
- CNAM : dossier assuré, bénéficiaires avec justificatifs, demandes de remboursement en brouillon ou déposées, suivi des décisions et versements. L’administrateur, dans l’espace agent « Suivi CNAM », valide les rattachements, prend en charge les demandes, décide (à compléter, acceptée, refusée) et enregistre les versements.
- Poste : annuaire des bureaux, déclaration d’un envoi, référence unique, suivi et historique. Le citoyen saisit le nom et la date, choisit le bureau, puis peut modifier ces informations et supprimer ses propres déclarations en attente ; l’administrateur dispose du CRUD des bureaux et colis et gère leur traitement.
- Cycle des colis : En attente → Accepté → En transit → Livré ; annulation avant départ selon les règles du module.
- Finances : déclaration de propriétés, gestion des impôts, demande de paiement simulée, validation administrateur et reçus.
- Transport : lignes, stations (ordre de passage) et horaires, consultables sans compte, avec le prochain départ à l’heure de Tunis ; CRUD complet des trois entités dans le Back Office.
- Abonnements Transport payés à la Poste : le citoyen choisit une ligne, une formule (mensuelle, trimestrielle ou annuelle, prix calculé à partir du tarif de la ligne) et le bureau de poste où il paiera. La demande affiche le montant, le bureau et une référence de paiement, à l’état « En attente de paiement ». Après le paiement au guichet, l’administrateur vérifie le règlement et enregistre la référence du reçu : l’abonnement devient « Payé » et actif dès ce jour. Choisir un bureau ne valide pas le paiement.
- Audit : connexions réussies/refusées, déconnexions, opérations sur les comptes, changements de rôle et accès 403. Consultation administrateur avec filtres et pagination.

## Tech Stack

PHP 8.2+, PDO, MySQL 8+, Composer, `google/auth`, HTML5, CSS3 et JavaScript. Le code utilise les classes, les sessions, les requêtes préparées et les formulaires étudiés en cours. Les vues réutilisent les ressources Front Office et Back Office présentes dans la branche d’intégration.

## Architecture

```text
E-Tounsi/
├── index.php
├── config.php
├── README.md
├── app/
│   ├── routes.php
│   ├── i18n.php / lang/
│   ├── security.php / poste.php
│   ├── Models/
│   │   ├── Citoyen.php
│   │   ├── BureauPostal.php / Colis.php
│   │   ├── Propriete.php / Impot.php
│   │   ├── AuditLog.php
│   │   └── modèles des autres membres
│   ├── Controllers/
│   │   ├── Controller.php
│   │   ├── CitoyenController.php
│   │   ├── BureauPostalController.php / ColisController.php
│   │   ├── ProprieteController.php / ImpotController.php
│   │   ├── AuditController.php / DashboardController.php
│   │   └── contrôleurs du portail et des autres membres
│   └── Views/
│       ├── frontoffice/
│       │   ├── includes/ et layout.php
│       │   ├── home.php / login.php / signup.php / profile.php
│       │   ├── poste/
│       │   ├── finances/
│       │   └── transport/ / municipalite/ / cnam/
│       └── backoffice/
│           ├── partials/ et layout.php
│           └── pages/
│               ├── dashboard.php
│               ├── utilisateurs/
│               ├── commun/  messages partagés
│               ├── poste/
│               ├── finances/
│               ├── audit/index.php
│               └── transport/ / municipalite/ / cnam/
├── assets/
│   ├── frontoffice/  css / js / img / fonts / lib
│   └── backoffice/   css / js / img / lib
├── database/etounsi.sql
├── database/cnam-google.sql
├── docs/cnam-google.md
└── uploads/cnam/  (marqueur uniquement ; les pièces sont stockées hors du site)
```

Les dix-sept modèles suivent la classe `Impot` fournie en référence : attributs privés typés, constructeur explicite, getters et setters uniquement. Ils ne contiennent ni SQL, ni connexion PDO, ni méthodes CRUD, ni constantes métier. Les listes de rôles, statuts et actions se trouvent dans les contrôleurs.

Les contrôleurs contiennent les requêtes SQL et les traitements : `$sql`, connexion avec `Database::getConnection()`, `try/catch`, `prepare()` et `execute()`. Les objets sont transmis aux méthodes d’ajout et de modification ; leurs getters fournissent les valeurs des paramètres SQL. La connexion PDO est centralisée dans `config.php`. Les méthodes de validation `clean()` et `verifier...()` préparent les valeurs `$old` et les erreurs `$erreurs`.

Comme dans Recette des Finances, les actions `listBack()`, `addBack()`, `updateBack()` et `deleteBack()` des contrôleurs Poste et utilisateurs traitent les demandes et préparent les données des vues. Les vues de liste et de formulaire affichent le HTML, les champs, les erreurs et les boucles `foreach`. Les suppressions sont traitées directement dans le contrôleur, en POST avec CSRF ; elles redirigent ensuite avec `header('Location: ...')` et `exit`. Le bureau associé à des colis reste protégé contre la suppression. La déclaration citoyenne utilise `ColisController::declarer()`.

La gestion des utilisateurs est commune : ses vues sont dans `pages/utilisateurs/`, tandis que `pages/poste/` contient les listes et formulaires des bureaux et colis. Les contrôleurs vérifient les rôles et les sessions. Les opérations sur les comptes et leurs traces utilisent une même transaction PDO ; le journal passe par l’objet `AuditLog` et les requêtes de `AuditController`. La langue choisie est conservée lors de la déconnexion.

Les classes Transport et Municipalité reprennent les attributs des tables déjà présentes dans la base commune. Le module CNAM et la connexion Google sont intégrés ; leurs requêtes et traitements se trouvent également dans les contrôleurs. Les classes de `app/Models/` contiennent uniquement les attributs, constructeurs, getters et setters. Les contrôleurs CNAM partagent les requêtes préparées et transactions de `CnamController`, et `InstallationCNAMController` est appelé uniquement par le script de migration. Les instructions de configuration et de migration sont détaillées dans [docs/cnam-google.md](docs/cnam-google.md). Tous les modules partagent les en-têtes, menus, pieds de page et sessions ; les formulaires gardent les contrôles PHP et JavaScript, et les changements de page après traitement utilisent une redirection PHP.

## Contributors

Chef de groupe : **Mariem Kaabi**. Chaque membre a sa branche à son nom (`mariem-kaabi`, `maryem-kochbati`, `ranim`, `darine`, `samar`) ; `integration` réunit les modules et `main` porte la version de référence.

| Membre | Branche | Contribution |
|---|---|---|
| **Mariem Kaabi** (chef de groupe) | `mariem-kaabi` | Design de la template entière (Front Office et Back Office) et tout le Front Office ; module CNAM complet ; connexion Google ; intégration finale des branches |
| Maryem Kochbati | `maryem-kochbati` | Poste (bureaux, colis, acceptation et suivi des étapes) et gestion sécurisée des utilisateurs |
| Ranim Aissa | `ranim` | Transport (lignes, stations, horaires) et abonnements payés dans un bureau de poste |
| Darine Ghodbani | `darine` | Recette des Finances (propriétés, impôts, reçus), intégration des modules, contrôle d’accès par rôle et validations |
| Samar Debbichi | `samar` | Municipalité (services, demandes, rendez-vous, documents) |

### Détail des contributions de Mariem Kaabi

- **Design de la template** : identité visuelle complète, partagée par tous les modules — typographie, palette de Tunis, Liquid Glass façon Apple (blocs, boutons, connexion), Back Office relié au même design (barre latérale flottante, boutons capsules).
- **Front Office** : rue animée en 3 calques avec façades et intérieurs, entrée glissée dans chaque administration avec transition de vue, accueil en page unique (administrations et aide), ciel prolongé, hotspots animés, lumière animée WebGL, défilement fluide Lenis et optimisation des performances.
- **Module CNAM** : dossier assuré, bénéficiaires avec justificatifs, demandes de remboursement (brouillon, dépôt, à compléter), décisions et versements ; espace agent « Suivi CNAM » (chiffres clés, parcours en 5 étapes, statuts) ; filtres des listes ; script de migration CNAM et données de démonstration (`scripts/seed-cnam-demo.php`).
- **Connexion Google** (SSO OAuth) reliée au compte citoyen commun.
- **Page Activité Poste** du Back Office et pages du Back Office harmonisées.
- **Intégration** : fusion des branches de l’équipe dans `integration` et `main`, organisation des branches par membre.

## Academic Context

Développé à Esprit School of Engineering — Tunisia, dans le cadre du Projet Technologies Web de deuxième année. Les emplacements des autres modules ne signifient pas que leurs fonctionnalités sont intégrées ou validées dans cette version.

## Getting Started

1. Démarrer Apache et MySQL (XAMPP), puis importer **`database/etounsi-complet.sql`** dans phpMyAdmin (onglet Importer, sans sélectionner de base). Ce fichier recrée la base `etounsi_validation` complète : tous les modules, CNAM, Google, Municipalité et les comptes de démonstration ([docs/comptes-demo-cnam.md](docs/comptes-demo-cnam.md)).
2. Les dépendances PHP sont livrées dans `vendor/` : `composer install` n’est pas nécessaire.
3. Copier `config.local.example.php` vers `config.local.php` (base `etounsi_validation`, utilisateur `root`, mot de passe vide sous XAMPP). `app_env` reste `development`. Le CAPTCHA est toujours affiché : sans clés dans `config.local.php`, il utilise les clés de test de Google.
4. Pour activer la connexion Google, placer à la racine le fichier `google.local.php` transmis en privé par Mariem Kaabi (il n’est jamais publié sur GitHub). Son adresse de retour est en mode `auto` : il suffit d’ouvrir le site à une adresse autorisée, par exemple `http://localhost/Esprit-PW-2A6-2026-ETounsi/index.php`. La liste des adresses et la marche à suivre sont dans [docs/cnam-google.md](docs/cnam-google.md#connexion-google).
5. Ouvrir `http://localhost/NOM_DU_DOSSIER/index.php`. Avec le serveur PHP intégré : `php -S localhost:8081 -t .`, puis `http://localhost:8081/index.php`. Après chaque `git pull` qui modifie `database/etounsi-complet.sql`, le réimporter pour retrouver exactement les mêmes données.

Pour une base déjà installée avant l’ajout des champs de saisie des colis, sélectionner cette base dans phpMyAdmin et importer une seule fois `database/mise-a-jour-colis.sql`. Cette mise à jour ajoute le nom saisi et la date choisie sans remplacer les colis existants. Sur une installation neuve, `database/etounsi.sql` contient déjà ces colonnes.

Sur ce PC, le projet est dans `C:\xampp\htdocs\ETounsi-Integration-Preview` et s’ouvre à `http://localhost/ETounsi-Integration-Preview/`. Il utilise la base commune `etounsi`, définie dans `config.php`. Les données de `etounsi_integration_preview` y ont été conservées, avec les mêmes identifiants, mots de passe hachés et relations. L’ancienne base de prévisualisation et le projet Poste d’origine sont conservés séparément. Le fichier privé `config.local.php` active les clés publiques de démonstration reCAPTCHA sur cette machine ; il est ignoré par Git.

Pour une base déjà installée avant les abonnements Transport, sélectionner cette base dans phpMyAdmin et importer une seule fois `database/mise-a-jour-abonnement-transport.sql`. Ce script ajoute la table `abonnement_transport`, reliée à `citoyen`, `ligne_transport` et `bureau_postal`, sans modifier les données existantes.

Une réimportation crée les tables absentes ; elle ne modifie pas les colonnes d’une table déjà installée. Utiliser la mise à jour ci-dessus uniquement pour une ancienne base qui ne contient pas encore les deux champs de déclaration des colis.

La migration crée les tables CNAM et Google et ajoute le rôle Agent. Elle conserve les anciennes tables CNAM en les renommant si elles sont vides ; si des données du schéma historique sont détectées, elle s’arrête pour éviter de les remplacer. Les détails du parcours, des pièces jointes et de l’OAuth sont dans [docs/cnam-google.md](docs/cnam-google.md).

Les agents sont créés avec le rôle Agent dans **Utilisateurs**, puis activés par l’administrateur dans **Habilitations CNAM**. Sans clés configurées, le CAPTCHA utilise les clés de test de Google ; en production, configurez les vraies clés reCAPTCHA dans `config.local.php`.

Routes principales :

| Espace | Adresse |
|---|---|
| Accueil | `index.php?page=home` |
| Connexion | `index.php?page=login` |
| Poste | `index.php?page=module&id=poste` |
| Bureaux / suivi | `index.php?page=bureaux-poste` / `index.php?page=suivi-colis` |
| Déclaration / mes colis | `index.php?page=declarer-envoi` / `index.php?page=mes-colis` |
| Modifier / supprimer mon colis | `index.php?page=modifier-colis&id=ID` / `index.php?page=supprimer-colis&id=ID` |
| Transport | `index.php?page=lignes-transport` / `index.php?page=stations-transport` |
| Mes abonnements Transport | `index.php?page=abonnements-transport` / `index.php?page=abonnement-transport-nouveau` |
| Transport back office | `index.php?page=admin-lignes` / `index.php?page=admin-stations` / `index.php?page=admin-horaires` / `index.php?page=admin-abonnements` |
| Finances | `index.php?page=module&id=finances` |
| CNAM citoyen | `index.php?page=module&id=cnam` |
| Dossier / bénéficiaires / remboursements | `index.php?page=mon-dossier` / `index.php?page=mes-beneficiaires` / `index.php?page=mes-remboursements` |
| CNAM back office | `index.php?page=admin-demandes-cnam` |
| Administration | `index.php?page=dashboard` |
| Utilisateurs | `index.php?page=admin-utilisateurs` |
| Journal d’audit | `index.php?page=admin-audit` |

Sur une installation vide, le script crée `admin@etounsi.tn` (administrateur) et `citoyen@etounsi.tn` (citoyen), avec le mot de passe de démonstration `password`. Lors d’une réimportation sur une base remplie, les comptes et mots de passe existants sont conservés.

Le flux OAuth utilise `state`, `nonce`, PKCE et la vérification serveur de l’identité Google. Un compte déjà existant se lie depuis son profil après confirmation du mot de passe ; Google ne peut pas attribuer les rôles Agent ou Administrateur.

## Sécurité et journal d’audit

Les formulaires utilisent des jetons CSRF, des validations PHP et des sorties échappées. Les mots de passe sont hachés. L’identifiant de session est renouvelé après connexion ; le compte, le rôle et la version de session sont vérifiés côté serveur. La session expire après trente minutes d’inactivité, avec une limite de huit heures.

Dans « Mes colis », la modification et la suppression sont réservées au propriétaire tant que le statut est « En attente ». Le citoyen ne choisit ni le propriétaire, ni la référence, ni le statut. La suppression demande une confirmation et une requête POST avec un jeton CSRF. Les conditions de propriétaire et de statut sont également appliquées dans les requêtes SQL pour éviter une modification pendant l’acceptation par l’administrateur. Une référence supprimée n’apparaît plus dans le suivi.

Le citoyen saisit le nom et la date de déclaration et choisit un bureau existant. Ces informations sont enregistrées dans `colis.nom_citoyen`, `colis.date_declaration` et `colis.id_bureau_depart`. Le compte propriétaire reste déterminé par la session (`id_citoyen`) ; saisir un nom ne modifie pas le compte utilisateur. `created_at` conserve la date et l’heure réelles de l’enregistrement. Seul le code de suivi est automatique et en lecture seule : il est généré à l’enregistrement, protégé par une contrainte UNIQUE, puis affiché dans la confirmation et dans « Mes colis ». La modification permet de corriger le nom, la date et le bureau tant que le colis est en attente.

`audit_logs` contient `id`, `user_id`, `action`, `target_id`, `details`, `ip_address` et `created_at`. `actor_name` conserve le nom de l’auteur lorsqu’un compte est supprimé. L’adresse provient de `REMOTE_ADDR` ; les en-têtes transmis par le client ne sont pas utilisés comme preuve d’adresse. Le journal ne contient aucun mot de passe, hash, cookie ou jeton. Les changements d’un compte et leurs traces sont enregistrés dans une même transaction. L’administration du journal est en lecture seule.

Pour la démonstration : ouvrir Utilisateurs, modifier le rôle d’un compte de test, puis ouvrir Journal d’audit et filtrer sur ce compte et « Changement de rôle ». L’ancien rôle, le nouveau, l’auteur, la date et l’IP sont visibles.

## Vérifications

Les vérifications locales couvrent les CRUD Poste et utilisateurs, le parcours Finances avec un compte commun, les accès, les sessions, les redirections, la protection CSRF, les filtres et la pagination de l’audit. Le contrôle d’une panne du journal utilise des tables temporaires pour vérifier l’annulation de la modification du compte. Les essais sur la copie sont nettoyés après exécution. Le script SQL est aussi vérifié sur une base vide.

Le CRUD citoyen des colis a été vérifié avec deux comptes distincts : saisie et modification du nom, de la date et du bureau, suppression réelle après confirmation, validation des formulaires, refus d’accès aux colis d’un autre citoyen et refus après acceptation par l’administrateur. Les dates impossibles et les noms invalides sont refusés ; le code, le compte propriétaire et l’horodatage réel ne peuvent pas être remplacés par un formulaire falsifié. Les écrans de déclaration, liste, modification et suppression ont été contrôlés sur ordinateur et mobile, en français et en arabe. Les données de test ont été retirées sans modifier les données existantes.

## Acknowledgments

Esprit School of Engineering et l’équipe pédagogique pour les supports et ateliers. Le thème, les photographies et l’identité visuelle de la branche d’intégration sont conservés. Les notices des polices Manrope, Lora et Noto Sans Arabic restent dans `assets/frontoffice/fonts/`. Le Back Office conserve les attributions de son template et de ses ressources.

Contrôle de revue du 22 novembre 2026 : installation sur base vide vérifiée ; parcours Poste/Finances avec un compte commun et journal d’audit testés ; neuf états d’interface contrôlés sans anomalie automatisée WCAG A/AA et 2.1 AA. Ces contrôles complètent les essais fonctionnels et visuels. Les fichiers et les données du projet Poste d’origine ont été comparés à la sauvegarde et sont inchangés.

## Municipalité et habilitations par rôle

Pour installer le Back Office Municipalité sur un autre ordinateur, configurer la base, les comptes et les droits agents, suivre le guide [docs/installation-validation-municipalite.md](docs/installation-validation-municipalite.md). Le code est partagé par Git ; les bases MySQL, comptes et habilitations restent propres à chaque installation.

Le module Municipalité est activé dans le portail : formulaires d’état civil, demandes avec rendez-vous, suivi, récépissé imprimable, notifications, paiement de démonstration et gestion des services. Les anciens modèles et tables `ServiceMunicipal` / `DemandeMunicipale` restent en place ; le nouveau flux utilise ses tables `municipalite_*` dédiées.

Pour une installation neuve, importez database/etounsi-complet.sql pour créer la base complète etounsi_validation, Municipalité incluse. Sur une base existante, importez uniquement database/municipalite-integration.sql dans la base configurée par config.local.php.

Un administrateur peut créer ou modifier un compte avec le rôle global Agent, puis lui attribuer les droits municipaux « consultation » et « traitement » depuis **Back Office → Municipalité → Accès des agents municipaux**. Le traitement inclut la consultation. Les permissions sont vérifiées côté serveur et leurs changements sont inscrits au journal d’audit. Les Agents CNAM ne reçoivent aucun droit municipal automatiquement.

Le paiement par carte reste en mode de démonstration locale tant qu’un fournisseur de paiement n’est pas configuré. Aucune donnée de carte bancaire réelle n’est enregistrée par cette démonstration.

Les sélecteurs Gouvernorat / Délégation reposent sur `app/Data/municipalite-delegations.php` (découpage INS) et `assets/frontoffice/js/municipalite.js`. Pour réappliquer le schéma et réinstaller le contenu UTF-8 des services, lancez `php scripts/migrate-municipalite.php` depuis le dossier du projet.

Les quatre entités métier principales demandées pour la Municipalité sont `MunicipaliteService`, `DemandeMunicipale`, `RendezVous` et `DocumentMunicipal`. Paiement et notification restent aussi pris en charge comme fonctions transversales du module. La migration crée notamment les tables dédiées `municipalite_rendez_vous` et `municipalite_document`, sans supprimer les données déjà enregistrées. Les attributs et cardinalités sont décrits dans [docs/entites-municipalite.md](docs/entites-municipalite.md).

Le contrôle d'accès global par rôle est appliqué dans `index.php` à partir des règles de `app/routes.php` ; chaque route est publique, réservée aux utilisateurs connectés ou limitée à un ou plusieurs rôles. Les habilitations métier supplémentaires de la Municipalité sont centralisées dans `app/Security/MunicipaliteAuthorization.php` et expliquées dans [docs/controle-acces-municipalite.md](docs/controle-acces-municipalite.md). Un Agent sans habilitation n'accède à aucune demande municipale ; l'administrateur attribue lecture ou traitement depuis le Back Office.
