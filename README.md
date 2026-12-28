# E-Tounsi — Plateforme de services publics tunisiens

## Overview

Projet Technologies Web, classe 2A6, Esprit School of Engineering, année universitaire 2026–2027. Cette version réunit les modules Municipalité, Poste, Recette des Finances, Transport et CNAM dans la structure MVC et le thème commun de la branche `integration`, avec un compte citoyen partagé et une connexion Google OAuth.

## Features

- Compte commun : inscription, connexion par mot de passe ou Google, profil, CRUD utilisateurs, activation/suspension et rôles citoyen/agent/administrateur.
- CNAM : dossier assuré, bénéficiaires avec justificatifs, demandes de remboursement en brouillon ou déposées, suivi des décisions et versements. L’administrateur, dans l’espace agent « Suivi CNAM », valide les rattachements, prend en charge les demandes, décide (à compléter, acceptée, refusée) et enregistre les versements.
- Poste : annuaire des bureaux, déclaration d’un envoi, référence unique, suivi et historique. Le citoyen saisit le nom et la date, choisit le bureau, puis peut modifier ces informations et supprimer ses propres déclarations en attente ; l’administrateur dispose du CRUD des bureaux et colis et gère leur traitement.
- Cycle des colis : En attente → Accepté → En transit → Livré ; annulation avant départ selon les règles du module.
- Municipalité : services et demandes en ligne, rendez-vous, documents, suivi des demandes, notifications et rappel des rendez-vous confirmés dans les 24 heures, reçu imprimable ou en PDF. Paiement en ligne avec Konnect s’il est configuré, sinon paiement de démonstration. L’administrateur gère les services, filtre et traite les demandes, et consulte les statistiques et l’historique.
- Finances : le citoyen déclare, modifie et supprime ses propriétés, consulte ses impôts, demande un paiement et retrouve ses reçus. L’administrateur gère les impôts et valide les paiements.
- Calcul des impôts (Finances) : le montant est calculé à partir de la valeur de la propriété et d’un taux selon son type (maison et appartement 0,1 %, terrain 0,05 %, local commercial 0,2 %, voiture 0,3 %). Une pénalité de 10 % est ajoutée une seule fois aux impôts non payés après la date limite.
- Back Office Finances : génération des impôts d’une année pour les propriétés qui n’en ont pas encore, filtre par statut, tri par montant et statistiques par type de propriété.
- Transport : lignes, stations (ordre de passage) et horaires, consultables sans compte, avec le prochain départ à l’heure de Tunis ; CRUD complet des trois entités dans le Back Office.
- Abonnements Transport payés à la Poste : le citoyen choisit une ligne, une formule (mensuelle, trimestrielle ou annuelle, prix calculé à partir du tarif de la ligne) et le bureau de poste où il paiera. La demande affiche le montant, le bureau et une référence de paiement, à l’état « En attente de paiement ». Après le paiement au guichet, l’administrateur vérifie le règlement et enregistre la référence du reçu : l’abonnement devient « Payé » et actif dès ce jour. Choisir un bureau ne valide pas le paiement.
- Carte du Transport (Leaflet et OpenStreetMap) : les stations des lignes actives et le tracé de chaque ligne ; « Utiliser ma position » ou un clic sur la carte donne les 3 stations les plus proches (distance calculée par la formule de Haversine) avec leur prochain départ. Dans le Back Office, l’administrateur place une station d’un clic sur la carte (latitude et longitude limitées à la Tunisie). Les tuiles de la carte demandent une connexion Internet.
- Bureaux de poste sur la carte (lien Transport → Poste) : la table `position_bureau` du module Transport garde la position de chaque bureau, avec une clé étrangère vers `bureau_postal` (ON DELETE CASCADE) ; la table du module Poste n’est pas modifiée. L’administrateur place les bureaux dans Transport → « Bureaux sur la carte ». La carte des lignes affiche les bureaux et le plus proche de la position choisie ; le formulaire d’abonnement conseille le bureau le plus proche des stations de la ligne et permet de le choisir d’un clic.
- Audit : connexions réussies/refusées, déconnexions, opérations sur les comptes, changements de rôle et accès 403. Consultation administrateur avec filtres et pagination.

### Métiers avancés Poste

- Tarif calculé côté serveur selon le poids en grammes, le type Standard/Express et la zone locale/nationale, avec une estimation JavaScript dans le formulaire. Les montants sont stockés en millimes et affichés en TND avec trois décimales. Le barème est pédagogique et ne représente pas les tarifs officiels de la Poste.
- Récépissé de **déclaration**, consultable par le propriétaire et l’administrateur : impression ou enregistrement en PDF depuis la boîte d’impression du navigateur. Il ne constitue pas une preuve de paiement ni de dépôt physique du colis.
- Recherche combinée par référence ou nom, bureau, statut et période, avec pagination de dix colis par page ; statistiques administrateur filtrées.
- Historique des changements de statut avec date réelle et auteur, délai indicatif et signalement des retards après acceptation. Les anciens colis conservent leurs données : aucun prix, délai ou événement passé n’est inventé.

Le règlement d’un impôt peut être demandé depuis **Finances** en choisissant un bureau de poste. La table `paiement_postal` relie l’impôt, le bureau et le citoyen et fournit une référence à présenter au bureau. Le choix du bureau laisse le règlement en attente ; l’administrateur confirme ensuite le règlement avec une référence de reçu. Cette confirmation met à jour le paiement postal et le statut de l’impôt dans une même transaction. Le citoyen retrouve alors le reçu dans les Finances et le suivi dans **Poste → Paiements à la Poste**.

### Au guichet de La Poste

- Dans **Bureaux de poste**, le citoyen peut prendre un ticket ou choisir un rendez-vous. Ces deux démarches sont indépendantes.
- **File d’attente** (`file-poste`). Un ticket actif par citoyen et par jour. L’estimation utilise la durée moyenne des passages terminés au bureau et cinq minutes par personne en l’absence d’historique. La page ouverte actualise la position toutes les dix secondes. L’admin appelle le premier ticket puis termine le passage dans `admin-file-poste`.
- **Rendez-vous postal** (`rendez-vous-poste`). Les horaires de démonstration suivent l’heure de Tunis, du lundi au vendredi, par demi-heures. Une annulation libère le créneau. L’admin peut annuler ou enregistrer une présence dans `admin-rendez-vous-poste`.
- **Mes documents** (`portefeuille-poste`). Le citoyen filtre et recherche ses récépissés de colis, impôts payés, abonnements et mandats CNAM. Les liens utilisent les données des services existants. Le récapitulatif du mandat indique son état et ne vaut pas preuve de retrait.

## Tech Stack

### Frontend

HTML5, CSS3 et JavaScript. Les vues réutilisent les ressources Front Office et Back Office présentes dans la branche d’intégration.

### Backend

PHP 8.2+, PDO, MySQL 8+, Composer et `google/auth`. Le code utilise les classes, les sessions, les requêtes préparées et les formulaires étudiés en cours.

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
├── database/etounsi-complet.sql
├── database/cnam-google.sql
├── docs/cnam-google.md
└── uploads/cnam/  (marqueur uniquement ; les pièces sont stockées hors du site)
```

Les modèles suivent la classe `Impot` fournie en référence : attributs privés typés, constructeur explicite, getters et setters uniquement. Ils ne contiennent ni SQL, ni connexion PDO, ni méthodes CRUD, ni constantes métier, sauf quelques classes du module Municipalité (par exemple `MetiersMunicipalite` et `KonnectMunicipalite`) qui contiennent aussi des requêtes préparées. Les listes de rôles, statuts et actions se trouvent dans les contrôleurs.

Les contrôleurs contiennent les requêtes SQL et les traitements : `$sql`, connexion avec `Database::getConnection()`, `try/catch`, `prepare()` et `execute()`. Les objets sont transmis aux méthodes d’ajout et de modification ; leurs getters fournissent les valeurs des paramètres SQL. La connexion PDO est centralisée dans `config.php`. Les méthodes de validation `clean()` et `verifier...()` préparent les valeurs `$old` et les erreurs `$erreurs`.

Comme dans Recette des Finances, les actions `listBack()`, `addBack()`, `updateBack()` et `deleteBack()` des contrôleurs Poste et utilisateurs traitent les demandes et préparent les données des vues. Les vues de liste et de formulaire affichent le HTML, les champs, les erreurs et les boucles `foreach`. Les suppressions sont traitées directement dans le contrôleur, en POST avec CSRF ; elles redirigent ensuite avec `header('Location: ...')` et `exit`. Le bureau associé à des colis reste protégé contre la suppression. La déclaration citoyenne utilise `ColisController::declarer()`.

La gestion des utilisateurs est commune : ses vues sont dans `pages/utilisateurs/`, tandis que `pages/poste/` contient les listes et formulaires des bureaux et colis. Les contrôleurs vérifient les rôles et les sessions. Les opérations sur les comptes et leurs traces utilisent une même transaction PDO ; le journal passe par l’objet `AuditLog` et les requêtes de `AuditController`. La langue choisie est conservée lors de la déconnexion.

Les classes Transport et Municipalité reprennent les attributs des tables déjà présentes dans la base commune. Le module CNAM et la connexion Google sont intégrés ; leurs requêtes et traitements se trouvent également dans les contrôleurs. Hormis ces classes de la Municipalité, les classes de `app/Models/` contiennent uniquement les attributs, constructeurs, getters et setters. Les contrôleurs CNAM partagent les requêtes préparées et transactions de `CnamController`, et `InstallationCNAMController` est appelé uniquement par le script de migration. Les instructions de configuration et de migration sont détaillées dans [docs/cnam-google.md](docs/cnam-google.md). Tous les modules partagent les en-têtes, menus, pieds de page et sessions ; les formulaires gardent les contrôles PHP et JavaScript, et les changements de page après traitement utilisent une redirection PHP.

## Contributors

Chef de groupe : **Mariem Kaabi**. Chaque membre a sa branche à son nom (`mariem-kaabi`, `maryem-kochbati`, `ranim`, `darine`, `samar`) ; `integration` réunit les modules et `main` porte la version de référence.

| Membre | Branche | Contribution |
|---|---|---|
| **Mariem Kaabi** (chef de groupe) | `mariem-kaabi` | Design de la template entière (Front Office et Back Office) et tout le Front Office ; module CNAM complet ; connexion Google ; intégration finale des branches |
| Maryem Kochbati | `maryem-kochbati` | Poste (bureaux, colis, acceptation et suivi des étapes) et gestion sécurisée des utilisateurs |
| Ranim Aissa | `ranim` | Transport (lignes, stations, horaires), carte des lignes et abonnements payés dans un bureau de poste |
| Darine Ghodhbani | `darine` | Recette des Finances (propriétés, impôts, reçus), intégration des modules, contrôle d’accès par rôle et validations |
| Samar Debbichi | `samar` | Municipalité (services, demandes, rendez-vous, documents) |

### Détail des contributions de Mariem Kaabi

- **Design de la template** : identité visuelle complète, partagée par tous les modules — typographie, palette de Tunis, Liquid Glass façon Apple (blocs, boutons, connexion), Back Office relié au même design (barre latérale flottante, boutons capsules).
- **Front Office** : rue animée en 3 calques avec façades et intérieurs, entrée glissée dans chaque administration avec transition de vue, accueil en page unique (administrations et aide), ciel prolongé, hotspots animés, lumière animée WebGL, défilement fluide Lenis et optimisation des performances.
- **Module CNAM** : dossier assuré, bénéficiaires avec justificatifs, demandes de remboursement (brouillon, dépôt, à compléter), décisions et versements ; espace agent « Suivi CNAM » (chiffres clés, parcours en 5 étapes, statuts) ; filtres des listes ; script de migration CNAM et données de démonstration (`scripts/seed-cnam-demo.php`).
- **Connexion Google** (SSO OAuth) reliée au compte citoyen commun.
- **Page Statistiques des colis** du Back Office et pages du Back Office harmonisées.
- **Intégration** : fusion des branches de l’équipe dans `integration` et `main`, organisation des branches par membre.

## Academic Context

Développé à Esprit School of Engineering — Tunisia, dans le cadre du Projet Technologies Web de deuxième année. Les cinq modules sont réunis dans cette version.

## Getting Started

1. Pour une **installation neuve**, démarrer Apache et MySQL (XAMPP), puis importer **`database/etounsi-complet.sql`** dans phpMyAdmin (onglet Importer, sans sélectionner de base). Ce fichier installe les tables de `etounsi_validation` avec tous les modules et les comptes de démonstration ([docs/comptes-demo-cnam.md](docs/comptes-demo-cnam.md)). Il supprime et recrée les tables présentes : sur une base contenant votre travail, utiliser les migrations nécessaires plutôt que ce fichier complet.
2. Les dépendances PHP sont livrées dans `vendor/` : `composer install` n’est pas nécessaire.
3. Copier `config.local.example.php` vers `config.local.php` (base `etounsi_validation`, utilisateur `root`, mot de passe vide sous XAMPP). `app_env` reste `development`. Le CAPTCHA est toujours affiché : sans clés dans `config.local.php`, il utilise les clés de test de Google.
4. Pour activer la connexion Google, placer à la racine le fichier `google.local.php` transmis en privé par Mariem Kaabi (il n’est jamais publié sur GitHub). Son adresse de retour est en mode `auto` : il suffit d’ouvrir le site à une adresse autorisée, par exemple `http://localhost/Esprit-PW-2A6-2026-ETounsi/index.php`. La liste des adresses et la marche à suivre sont dans [docs/cnam-google.md](docs/cnam-google.md#connexion-google).
5. Ouvrir `http://localhost/NOM_DU_DOSSIER/index.php`. Avec le serveur PHP intégré : `php -S localhost:8081 -t .`, puis `http://localhost:8081/index.php`. Lors d'une mise à jour du code, conserver la base existante et appliquer uniquement les migrations requises par les changements.

Pour une base déjà installée avant l’ajout des champs de saisie des colis, sélectionner cette base dans phpMyAdmin et importer une seule fois `database/mise-a-jour-colis.sql`, uniquement si les colonnes `nom_citoyen` et `date_declaration` sont absentes. Cette mise à jour conserve les colis existants. Sur une installation neuve, `database/etounsi-complet.sql` contient déjà ces colonnes.

### Installation des guichets et du portefeuille

Après sauvegarde, sélectionner la base du site dans phpMyAdmin. Sur une installation existante, importer [mise-a-jour-guichets-poste.sql](database/mise-a-jour-guichets-poste.sql) pour ajouter les tables des tickets et rendez-vous. Une installation neuve via `etounsi-complet.sql` les inclut déjà. Si les mandats CNAM sont absents, importer aussi [cnam-poste.sql](database/cnam-poste.sql) sous MariaDB après la création des tables CNAM et Poste. Les autres documents restent consultables si un service est indisponible.

### Mise à jour Poste sur une base existante

Pour les abonnements Transport, importer aussi `database/mise-a-jour-abonnement-transport.sql` dans la base configurée. Ce script crée la table `abonnement_transport`, reliée à `citoyen`, `ligne_transport` et `bureau_postal`, sans modifier les données existantes. Cette migration est également appliquée sur ce PC.

Pour la carte du Transport, importer `database/mise-a-jour-carte-transport.sql` dans la base configurée. Ce script ajoute les colonnes facultatives `latitude` et `longitude` à `station` et place les 3 stations de démonstration ; il peut être relancé sans risque. Importer ensuite `database/mise-a-jour-carte-bureaux.sql`, qui crée `position_bureau` et place les 6 bureaux de démonstration, sans modifier `bureau_postal`. La bibliothèque Leaflet 1.9.4 est fournie dans `assets/frontoffice/lib/leaflet/` (licence BSD-2-Clause).

Sauvegarder d’abord `etounsi_validation` par un export phpMyAdmin, puis sélectionner cette base et importer les migrations Poste dans cet ordre :

1. [`database/mise-a-jour-poste-avance.sql`](database/mise-a-jour-poste-avance.sql), **une seule fois**, si cette migration n’a pas déjà été appliquée. Ses `ALTER TABLE` ne sont pas idempotents : les réexécuter provoque des erreurs de colonnes déjà présentes.
2. [`database/mise-a-jour-paiements-postaux.sql`](database/mise-a-jour-paiements-postaux.sql), qui crée `paiement_postal` avec `CREATE TABLE IF NOT EXISTS` et peut être réexécuté sans recréer une table existante.

Ces deux migrations sont déjà appliquées sur ce PC. Elles conservent les données existantes ; les nouveaux champs des anciens colis restent à `NULL` et aucun historique fictif n’est ajouté. **Ne jamais réimporter `database/etounsi-complet.sql` sur une base existante : il contient des `DROP TABLE` et remplace les données.** Pour une installation neuve seulement, ce script complet contient déjà les tables et champs Poste ainsi que les paiements postaux : les deux migrations ci-dessus ne sont alors pas nécessaires.

Avec XAMPP, placer le projet dans `C:\xampp\htdocs\Esprit-PW-2A6-2026-ETounsi` et l’ouvrir à `http://localhost/Esprit-PW-2A6-2026-ETounsi/index.php?page=home`. Il utilise la base `etounsi_validation` avec la connexion PDO commune de `config.php`. Le fichier `config.local.php` est facultatif pour les paramètres locaux et reste ignoré par Git.

`database/etounsi.sql` est une archive de l'ancien schéma et ne doit pas être utilisé pour installer ou mettre à jour le projet final. Utiliser le script complet pour une installation neuve et uniquement les migrations nécessaires pour une base existante.

La migration CNAM (`scripts/migrate-cnam.php`) crée les tables CNAM et Google et ajoute le rôle Agent. Elle conserve les anciennes tables CNAM en les renommant si elles sont vides ; si des données du schéma historique sont détectées, elle s’arrête pour éviter de les remplacer. Les détails du parcours, des pièces jointes et de l’OAuth sont dans [docs/cnam-google.md](docs/cnam-google.md).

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
| Transport | `index.php?page=lignes-transport` / `index.php?page=stations-transport` / `index.php?page=carte-transport` |
| Mes abonnements Transport | `index.php?page=abonnements-transport` / `index.php?page=abonnement-transport-nouveau` |
| Transport back office | `index.php?page=admin-lignes` / `index.php?page=admin-stations` / `index.php?page=admin-horaires` / `index.php?page=admin-abonnements` / `index.php?page=admin-bureaux-carte` |
| Finances | `index.php?page=module&id=finances` |
| CNAM citoyen | `index.php?page=module&id=cnam` |
| Dossier / bénéficiaires / remboursements | `index.php?page=mon-dossier` / `index.php?page=mes-beneficiaires` / `index.php?page=mes-remboursements` |
| CNAM back office | `index.php?page=admin-demandes-cnam` |
| Administration | `index.php?page=dashboard` |
| Utilisateurs | `index.php?page=admin-utilisateurs` |
| Journal d’audit | `index.php?page=admin-audit` |

Sur une installation neuve, le script complet fournit `admin@etounsi.tn` (administrateur) et `citoyen@etounsi.tn` (citoyen), avec le mot de passe de démonstration `password`. Réimporter ce script remplace les tables et les comptes par les données du fichier. Pour conserver les comptes et mots de passe existants, utiliser uniquement les migrations adaptées.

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

## Municipalité et contrôle d’accès

Pour installer le Back Office Municipalité sur un autre ordinateur, configurer la base et les comptes selon le guide [docs/installation-validation-municipalite.md](docs/installation-validation-municipalite.md). Le code est partagé par Git ; les bases MySQL et les comptes restent propres à chaque installation.

Le module Municipalité est activé dans le portail : formulaires d’état civil, demandes avec rendez-vous, suivi, récépissé imprimable, notifications, paiement de démonstration et gestion des services. Les anciens modèles et tables `ServiceMunicipal` / `DemandeMunicipale` restent en place ; le nouveau flux utilise ses tables `municipalite_*` dédiées.

Pour une installation neuve, importez `database/etounsi-complet.sql` pour créer la base complète `etounsi_validation`, Municipalité incluse. Sur une base existante, importez `database/municipalite-integration.sql` dans la base configurée par `config.local.php`, puis les migrations relationnelles décrites dans [docs/relations-municipalite-cnam-finances.md](docs/relations-municipalite-cnam-finances.md).

Le Back Office Municipalité (services, tarifs, demandes et mise à jour des statuts) est accessible à tout compte actif dont le rôle global est `admin`. Aucun rôle Agent ni autorisation municipale séparée n’est nécessaire. Chaque membre doit avoir un compte `admin` dans la base MySQL utilisée sur la machine de validation ; Git ne synchronise pas les comptes entre bases locales.

Le paiement par carte reste en mode de démonstration locale tant qu’un fournisseur de paiement n’est pas configuré. Aucune donnée de carte bancaire réelle n’est enregistrée par cette démonstration.

Les relations Municipalité ↔ CNAM et Municipalité ↔ Finances, leurs clés étrangères et les étapes de migration sont décrites dans [docs/relations-municipalite-cnam-finances.md](docs/relations-municipalite-cnam-finances.md).

Les sélecteurs Gouvernorat / Délégation reposent sur `app/Data/municipalite-delegations.php` (découpage INS) et `assets/frontoffice/js/municipalite.js`. Pour réappliquer le schéma et réinstaller le contenu UTF-8 des services, lancez `php scripts/migrate-municipalite.php` depuis le dossier du projet.

Les quatre entités métier principales demandées pour la Municipalité sont `MunicipaliteService`, `DemandeMunicipale`, `RendezVous` et `DocumentMunicipal`. Paiement et notification restent aussi pris en charge comme fonctions transversales du module. La migration crée notamment les tables dédiées `municipalite_rendez_vous` et `municipalite_document`, sans supprimer les données déjà enregistrées. Les attributs et cardinalités sont décrits dans [docs/entites-municipalite.md](docs/entites-municipalite.md).

Le contrôle d’accès est appliqué côté serveur par `index.php` selon les règles de `app/routes.php`. Les règles du module Municipalité sont décrites dans [docs/controle-acces-municipalite.md](docs/controle-acces-municipalite.md) : toute route Back Office du module exige le rôle `admin`.

## Exemples Poste facultatifs

Après installation ou migrations, importer `database/exemples-poste.sql` pour ajouter cinq colis fictifs « DEMO Poste » avec tarifs/historiques et un règlement d’impôt fictif de 100 TND en attente. Ils appartiennent au compte `citoyen@etounsi.tn` déjà présent. Le script peut être réimporté sans doublons ; il ne modifie aucun mot de passe et ne remplace aucune donnée existante. Les étapes de démonstration sont datées à l’import et ne représentent pas des opérations réelles.
