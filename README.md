# E-Tounsi — Tunisian Public Services Platform

## Overview

Web Technologies Project, class 2A6, Esprit School of Engineering, academic year 2026–2027. This version brings together the Municipality, Post Office, Tax Office (Recette des Finances), Transport and CNAM modules in the MVC structure and shared theme of the `integration` branch, with a single citizen account and Google OAuth sign-in.

## Features

- Shared account: sign-up, sign-in with a password or Google, profile, user CRUD, activation/suspension and citizen/agent/administrator roles.
- CNAM: insured person's file, beneficiaries with supporting documents, reimbursement requests saved as drafts or submitted, tracking of decisions and payments. In the “Suivi CNAM” agent area, the administrator validates beneficiaries, takes charge of requests, makes decisions (to be completed, accepted, refused) and records payments.
- Post Office: directory of post offices, shipment declaration, unique reference, tracking and history. The citizen enters the name and date, chooses the post office, and can then edit this information and delete their own pending declarations; the administrator has full CRUD on post offices and parcels and manages their processing.
- Parcel lifecycle: Pending → Accepted → In transit → Delivered; cancellation before departure according to the module's rules.
- Municipality: online services and requests, appointments, documents, request tracking, notifications and reminders for confirmed appointments within the next 24 hours, receipt that can be printed or downloaded as a PDF. Online payment with Konnect if it is configured, otherwise a demonstration payment. The administrator manages services, filters and processes requests, and views statistics and history.
- Tax Office: the citizen declares, edits and deletes their properties, views their taxes, requests a payment and finds their receipts. The administrator manages taxes and validates payments.
- Tax calculation (Tax Office): the amount is calculated from the property value and a rate that depends on its type (house and apartment 0.1%, land 0.05%, commercial premises 0.2%, car 0.3%). A 10% penalty is added once to taxes left unpaid after the due date.
- Tax Office Back Office: generation of a year's taxes for properties that do not have one yet, filter by status, sort by amount and statistics by property type.
- Transport: lines, stations (stop order) and timetables, available without an account, with the next departure in Tunis time; full CRUD on the three entities in the Back Office.
- Transport subscriptions paid at the Post Office: the citizen chooses a line, a plan (monthly, quarterly or yearly, with a price calculated from the line's fare) and the post office where they will pay. The request shows the amount, the post office and a payment reference, with the status “En attente de paiement” (awaiting payment). After payment at the counter, the administrator checks it and records the receipt reference: the subscription becomes “Payé” (paid) and is active from that day. Choosing a post office does not validate the payment.
- Transport map (Leaflet and OpenStreetMap): the stations of active lines and the route of each line; “Utiliser ma position” (use my location) or a click on the map gives the 3 nearest stations (distance calculated with the Haversine formula) with their next departure. In the Back Office, the administrator places a station with a click on the map (latitude and longitude limited to Tunisia). Map tiles require an Internet connection.
- Post offices on the map (Transport → Post Office link): the Transport module's `position_bureau` table stores the position of each post office, with a foreign key to `bureau_postal` (ON DELETE CASCADE); the Post Office module's table is not modified. The administrator places the post offices in Transport → “Bureaux sur la carte”. The line map shows the post offices and the one nearest to the chosen position; the subscription form suggests the post office nearest to the line's stations and lets the citizen select it with one click.
- Audit: successful/refused sign-ins, sign-outs, account operations, role changes and 403 access errors. Administrator view with filters and pagination.

### Advanced Post Office features

- Rate calculated on the server from the weight in grams, the Standard/Express type and the local/national zone, with a JavaScript estimate in the form. Amounts are stored in millimes and displayed in TND with three decimals. The rate scale is for teaching purposes and does not represent the Post Office's official rates.
- **Declaration** receipt, available to the owner and the administrator: print it or save it as a PDF from the browser's print dialog. It is not proof of payment or of physical deposit of the parcel.
- Combined search by reference or name, post office, status and period, with pagination of ten parcels per page; filtered administrator statistics.
- History of status changes with the actual date and author, estimated delivery time and late-delivery alerts after acceptance. Older parcels keep their data: no past price, delivery time or event is invented.

Payment of a tax can be requested from **Finances** by choosing a post office. The `paiement_postal` table links the tax, the post office and the citizen and provides a reference to present at the counter. Choosing the post office leaves the payment pending; the administrator then confirms it with a receipt reference. This confirmation updates the postal payment and the tax status in a single transaction. The citizen can then find the receipt in Finances and the tracking in **Poste → Paiements à la Poste**.

### At the Post Office counter

- In **Bureaux de poste**, the citizen can take a ticket or book an appointment. These two procedures are independent.
- **Queue** (`file-poste`). One active ticket per citizen per day. The estimate uses the average duration of completed visits at the post office, or five minutes per person when there is no history. The open page refreshes the position every ten seconds. The administrator calls the first ticket and then completes the visit in `admin-file-poste`.
- **Postal appointment** (`rendez-vous-poste`). The demonstration schedule follows Tunis time, Monday to Friday, in half-hour slots. A cancellation frees the slot. The administrator can cancel or record attendance in `admin-rendez-vous-poste`.
- **My documents** (`portefeuille-poste`). The citizen filters and searches their receipts for parcels, paid taxes, subscriptions and CNAM money orders. The links use data from the existing services. The money order summary shows its status and is not proof of withdrawal.

## Tech Stack

### Frontend

HTML5, CSS3 and JavaScript. The views reuse the Front Office and Back Office resources from the integration branch.

### Backend

PHP 8.2+, PDO, MySQL 8+, Composer and `google/auth`. The code uses the classes, sessions, prepared statements and forms studied in class.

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
│   │   └── other members' models
│   ├── Controllers/
│   │   ├── Controller.php
│   │   ├── CitoyenController.php
│   │   ├── BureauPostalController.php / ColisController.php
│   │   ├── ProprieteController.php / ImpotController.php
│   │   ├── AuditController.php / DashboardController.php
│   │   └── portal controllers and other members' controllers
│   └── Views/
│       ├── frontoffice/
│       │   ├── includes/ and layout.php
│       │   ├── home.php / login.php / signup.php / profile.php
│       │   ├── poste/
│       │   ├── finances/
│       │   └── transport/ / municipalite/ / cnam/
│       └── backoffice/
│           ├── partials/ and layout.php
│           └── pages/
│               ├── dashboard.php
│               ├── utilisateurs/
│               ├── commun/  shared messages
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
└── uploads/cnam/  (placeholder only; files are stored outside the site)
```

The models follow the `Impot` class provided as a reference: typed private attributes, explicit constructor, getters and setters only. They contain no SQL, PDO connection, CRUD methods or business constants, except for a few classes of the Municipality module (for example `MetiersMunicipalite` and `KonnectMunicipalite`), which also contain prepared statements. The lists of roles, statuses and actions are in the controllers.

The controllers contain the SQL queries and the processing: `$sql`, connection with `Database::getConnection()`, `try/catch`, `prepare()` and `execute()`. Objects are passed to the add and update methods; their getters provide the values of the SQL parameters. The PDO connection is centralised in `config.php`. The validation methods `clean()` and `verifier...()` prepare the `$old` values and the `$erreurs` errors.

As in the Tax Office module, the `listBack()`, `addBack()`, `updateBack()` and `deleteBack()` actions of the Post Office and user controllers process the requests and prepare the data for the views. The list and form views display the HTML, fields, errors and `foreach` loops. Deletions are handled directly in the controller, using POST with CSRF; they then redirect with `header('Location: ...')` and `exit`. A post office linked to parcels remains protected against deletion. The citizen's declaration uses `ColisController::declarer()`.

User management is shared: its views are in `pages/utilisateurs/`, while `pages/poste/` contains the lists and forms for post offices and parcels. The controllers check roles and sessions. Account operations and their logs use the same PDO transaction; the log goes through the `AuditLog` object and the queries of `AuditController`. The chosen language is kept after signing out.

The Transport and Municipality classes use the attributes of the tables already present in the shared database. The CNAM module and Google sign-in are integrated; their queries and processing are also in the controllers. Apart from these Municipality classes, the classes in `app/Models/` contain only attributes, constructors, getters and setters. The CNAM controllers share the prepared statements and transactions of `CnamController`, and `InstallationCNAMController` is called only by the migration script. Configuration and migration instructions are detailed in [docs/cnam-google.md](docs/cnam-google.md). All modules share the headers, menus, footers and sessions; the forms keep their PHP and JavaScript checks, and page changes after processing use a PHP redirect.

## Contributors

Team leader: **Mariem Kaabi**. Each member has a branch in their own name (`mariem-kaabi`, `maryem-kochbati`, `ranim`, `darine`, `samar`); `integration` brings the modules together and `main` holds the reference version.

| Member | Branch | Contribution |
|---|---|---|
| **Mariem Kaabi** (team leader) | `mariem-kaabi` | Design of the entire template (Front Office and Back Office) and the whole Front Office; complete CNAM module; Google sign-in; final integration of the branches |
| Maryem Kochbati | `maryem-kochbati` | Post Office (post offices, parcels, acceptance and step tracking) and secure user management |
| Ranim Aissa | `ranim` | Transport (lines, stations, timetables), line map and subscriptions paid at a post office |
| Darine Ghodhbani | `darine` | Tax Office (properties, taxes, receipts), module integration, role-based access control and validations |
| Samar Debbichi | `samar` | Municipality (services, requests, appointments, documents) |

### Details of Mariem Kaabi's contributions

- **Template design**: complete visual identity shared by all modules — typography, Tunis colour palette, Apple-style Liquid Glass (blocks, buttons, sign-in), Back Office linked to the same design (floating sidebar, capsule buttons).
- **Front Office**: animated street in 3 layers with façades and interiors, sliding entrance into each administration with a view transition, single-page home (administrations and help), extended sky, animated hotspots, animated WebGL light, smooth Lenis scrolling and performance optimisation.
- **CNAM module**: insured person's file, beneficiaries with supporting documents, reimbursement requests (draft, submission, to be completed), decisions and payments; “Suivi CNAM” agent area (key figures, 5-step process, statuses); list filters; CNAM migration script and demonstration data (`scripts/seed-cnam-demo.php`).
- **Google sign-in** (OAuth SSO) linked to the shared citizen account.
- **Parcel statistics page** in the Back Office and harmonised Back Office pages.
- **Integration**: merging the team's branches into `integration` and `main`, organisation of branches by member.

## Academic Context

Developed at Esprit School of Engineering — Tunisia, as part of the second-year Web Technologies Project. The five modules are brought together in this version.

## Getting Started

1. For a **new installation**, start Apache and MySQL (XAMPP), then import **`database/etounsi-complet.sql`** in phpMyAdmin (Import tab, without selecting a database). This file installs the `etounsi_validation` tables with all the modules and the demonstration accounts ([docs/comptes-demo-cnam.md](docs/comptes-demo-cnam.md)). It drops and recreates the existing tables: on a database that contains your work, use the necessary migrations instead of this complete file.
2. The PHP dependencies are provided in `vendor/`: `composer install` is not needed.
3. Copy `config.local.example.php` to `config.local.php` (database `etounsi_validation`, user `root`, empty password with XAMPP). `app_env` stays `development`. The CAPTCHA is always displayed: without keys in `config.local.php`, it uses Google's test keys.
4. To enable Google sign-in, place the `google.local.php` file, sent privately by Mariem Kaabi, in the root folder (it is never published on GitHub). Its return address is in `auto` mode: just open the site at an authorised address, for example `http://localhost/Esprit-PW-2A6-2026-ETounsi/index.php`. The list of addresses and the procedure are in [docs/cnam-google.md](docs/cnam-google.md#connexion-google).
5. Open `http://localhost/NOM_DU_DOSSIER/index.php`, replacing `NOM_DU_DOSSIER` with the folder name. With PHP's built-in server: `php -S localhost:8081 -t .`, then `http://localhost:8081/index.php`. When updating the code, keep the existing database and apply only the migrations required by the changes.

For a database installed before the parcel input fields were added, select that database in phpMyAdmin and import `database/mise-a-jour-colis.sql` once, only if the `nom_citoyen` and `date_declaration` columns are missing. This update keeps the existing parcels. On a new installation, `database/etounsi-complet.sql` already contains these columns.

### Installing the counters and the document wallet

After making a backup, select the site's database in phpMyAdmin. On an existing installation, import [mise-a-jour-guichets-poste.sql](database/mise-a-jour-guichets-poste.sql) to add the ticket and appointment tables. A new installation with `etounsi-complet.sql` already includes them. If the CNAM money orders are missing, also import [cnam-poste.sql](database/cnam-poste.sql) under MariaDB after the CNAM and Post Office tables have been created. The other documents remain available if a service is unavailable.

### Updating the Post Office module on an existing database

For Transport subscriptions, also import `database/mise-a-jour-abonnement-transport.sql` into the configured database. This script creates the `abonnement_transport` table, linked to `citoyen`, `ligne_transport` and `bureau_postal`, without modifying existing data. This migration has also been applied on this PC.

For the Transport map, import `database/mise-a-jour-carte-transport.sql` into the configured database. This script adds the optional `latitude` and `longitude` columns to `station` and places the 3 demonstration stations; it can safely be run again. Then import `database/mise-a-jour-carte-bureaux.sql`, which creates `position_bureau` and places the 6 demonstration post offices, without modifying `bureau_postal`. The Leaflet 1.9.4 library is provided in `assets/frontoffice/lib/leaflet/` (BSD-2-Clause licence).

First back up `etounsi_validation` with a phpMyAdmin export, then select this database and import the Post Office migrations in this order:

1. [`database/mise-a-jour-poste-avance.sql`](database/mise-a-jour-poste-avance.sql), **once only**, if this migration has not already been applied. Its `ALTER TABLE` statements are not idempotent: running them again causes errors about columns that already exist.
2. [`database/mise-a-jour-paiements-postaux.sql`](database/mise-a-jour-paiements-postaux.sql), which creates `paiement_postal` with `CREATE TABLE IF NOT EXISTS` and can be run again without recreating an existing table.

These two migrations have already been applied on this PC. They keep the existing data; the new fields of older parcels stay `NULL` and no fictitious history is added. **Never re-import `database/etounsi-complet.sql` into an existing database: it contains `DROP TABLE` statements and replaces the data.** For a new installation only, this complete script already contains the Post Office tables and fields as well as the postal payments: the two migrations above are then not needed.

With XAMPP, place the project in `C:\xampp\htdocs\Esprit-PW-2A6-2026-ETounsi` and open it at `http://localhost/Esprit-PW-2A6-2026-ETounsi/index.php?page=home`. It uses the `etounsi_validation` database with the shared PDO connection in `config.php`. The `config.local.php` file is optional for local settings and remains ignored by Git.

`database/etounsi.sql` is an archive of the old schema and must not be used to install or update the final project. Use the complete script for a new installation and only the necessary migrations for an existing database.

The CNAM migration (`scripts/migrate-cnam.php`) creates the CNAM and Google tables and adds the Agent role. It keeps the old CNAM tables by renaming them if they are empty; if data from the old schema is detected, it stops to avoid replacing it. Details of the process, attachments and OAuth are in [docs/cnam-google.md](docs/cnam-google.md).

Agents are created with the Agent role in **Utilisateurs**, then activated by the administrator in **Habilitations CNAM**. Without configured keys, the CAPTCHA uses Google's test keys; in production, configure the real reCAPTCHA keys in `config.local.php`.

Main routes:

| Area | Address |
|---|---|
| Home | `index.php?page=home` |
| Sign-in | `index.php?page=login` |
| Post Office | `index.php?page=module&id=poste` |
| Post offices / tracking | `index.php?page=bureaux-poste` / `index.php?page=suivi-colis` |
| Declaration / my parcels | `index.php?page=declarer-envoi` / `index.php?page=mes-colis` |
| Edit / delete my parcel | `index.php?page=modifier-colis&id=ID` / `index.php?page=supprimer-colis&id=ID` |
| Transport | `index.php?page=lignes-transport` / `index.php?page=stations-transport` / `index.php?page=carte-transport` |
| My Transport subscriptions | `index.php?page=abonnements-transport` / `index.php?page=abonnement-transport-nouveau` |
| Transport back office | `index.php?page=admin-lignes` / `index.php?page=admin-stations` / `index.php?page=admin-horaires` / `index.php?page=admin-abonnements` / `index.php?page=admin-bureaux-carte` |
| Tax Office | `index.php?page=module&id=finances` |
| CNAM for citizens | `index.php?page=module&id=cnam` |
| File / beneficiaries / reimbursements | `index.php?page=mon-dossier` / `index.php?page=mes-beneficiaires` / `index.php?page=mes-remboursements` |
| CNAM back office | `index.php?page=admin-demandes-cnam` |
| Administration | `index.php?page=dashboard` |
| Users | `index.php?page=admin-utilisateurs` |
| Audit log | `index.php?page=admin-audit` |

On a new installation, the complete script provides `admin@etounsi.tn` (administrator) and `citoyen@etounsi.tn` (citizen), with the demonstration password `password`. Re-importing this script replaces the tables and accounts with the data in the file. To keep existing accounts and passwords, use only the appropriate migrations.

The OAuth flow uses `state`, `nonce`, PKCE and server-side verification of the Google identity. An existing account is linked from its profile after password confirmation; Google cannot assign the Agent or Administrator roles.

## Security and audit log

The forms use CSRF tokens, PHP validation and escaped output. Passwords are hashed. The session identifier is renewed after sign-in; the account, role and session version are checked on the server. The session expires after thirty minutes of inactivity, with a limit of eight hours.

In “Mes colis” (my parcels), editing and deleting are reserved for the owner while the status is “En attente” (pending). The citizen does not choose the owner, the reference or the status. Deletion requires confirmation and a POST request with a CSRF token. The owner and status conditions are also applied in the SQL queries to prevent a change while the administrator is accepting the parcel. A deleted reference no longer appears in the tracking.

The citizen enters the name and declaration date and chooses an existing post office. This information is stored in `colis.nom_citoyen`, `colis.date_declaration` and `colis.id_bureau_depart`. The owner account is still determined by the session (`id_citoyen`); entering a name does not change the user account. `created_at` keeps the actual date and time of the record. Only the tracking code is automatic and read-only: it is generated when the parcel is saved, protected by a UNIQUE constraint, then displayed in the confirmation and in “Mes colis”. The name, date and post office can be corrected while the parcel is pending.

`audit_logs` contains `id`, `user_id`, `action`, `target_id`, `details`, `ip_address` and `created_at`. `actor_name` keeps the author's name when an account is deleted. The address comes from `REMOTE_ADDR`; headers sent by the client are not used as proof of address. The log contains no passwords, hashes, cookies or tokens. Changes to an account and their logs are saved in the same transaction. The log administration is read-only.

For the demonstration: open Utilisateurs, change the role of a test account, then open Journal d’audit and filter by this account and “Changement de rôle” (role change). The old role, new role, author, date and IP are visible.

## Checks

Local checks cover the Post Office and user CRUD, the Tax Office process with a shared account, access, sessions, redirects, CSRF protection, and the audit filters and pagination. The log failure check uses temporary tables to verify that the account change is rolled back. Tests on the copy are cleaned up after execution. The SQL script is also checked on an empty database.

The citizen's parcel CRUD was checked with two separate accounts: entering and editing the name, date and post office, actual deletion after confirmation, form validation, refused access to another citizen's parcels and refusal after acceptance by the administrator. Impossible dates and invalid names are refused; the code, the owner account and the actual timestamp cannot be replaced by a forged form. The declaration, list, edit and delete screens were checked on desktop and mobile, in French and Arabic. The test data was removed without modifying existing data.

## Acknowledgments

Esprit School of Engineering and the teaching team for the course materials and workshops. The theme, photographs and visual identity of the integration branch are preserved. The licence notices for the Manrope, Lora and Noto Sans Arabic fonts remain in `assets/frontoffice/fonts/`. The Back Office keeps the attributions of its template and resources.

Review check of 22 November 2026: installation on an empty database verified; Post Office/Tax Office process with a shared account and audit log tested; nine interface states checked with no automated WCAG A/AA and 2.1 AA issues. These checks complement the functional and visual tests. The files and data of the original Post Office project were compared with the backup and are unchanged.

## Municipality and access control

To install the Municipality Back Office on another computer, configure the database and accounts by following the guide [docs/installation-validation-municipalite.md](docs/installation-validation-municipalite.md). The code is shared through Git; MySQL databases and accounts are specific to each installation.

The Municipality module is enabled in the portal: civil status forms, requests with appointments, tracking, printable receipt, notifications, demonstration payment and service management. The old `ServiceMunicipal` / `DemandeMunicipale` models and tables remain in place; the new flow uses its dedicated `municipalite_*` tables.

For a new installation, import `database/etounsi-complet.sql` to create the complete `etounsi_validation` database, including the Municipality module. On an existing database, import `database/municipalite-integration.sql` into the database configured by `config.local.php`, then the relational migrations described in [docs/relations-municipalite-cnam-finances.md](docs/relations-municipalite-cnam-finances.md).

The Municipality Back Office (services, fees, requests and status updates) is available to any active account whose global role is `admin`. No Agent role or separate municipal authorisation is needed. Each member must have an `admin` account in the MySQL database used on the validation machine; Git does not synchronise accounts between local databases.

Card payment stays in local demonstration mode until a payment provider is configured. No real bank card data is stored by this demonstration.

The Municipality ↔ CNAM and Municipality ↔ Tax Office relations, their foreign keys and the migration steps are described in [docs/relations-municipalite-cnam-finances.md](docs/relations-municipalite-cnam-finances.md).

The Governorate / Delegation selectors rely on `app/Data/municipalite-delegations.php` (INS administrative divisions) and `assets/frontoffice/js/municipalite.js`. To reapply the schema and reinstall the UTF-8 content of the services, run `php scripts/migrate-municipalite.php` from the project folder.

The four main business entities required for the Municipality are `MunicipaliteService`, `DemandeMunicipale`, `RendezVous` and `DocumentMunicipal`. Payment and notification are also supported as cross-cutting functions of the module. The migration creates, among others, the dedicated `municipalite_rendez_vous` and `municipalite_document` tables, without deleting data already saved. The attributes and cardinalities are described in [docs/entites-municipalite.md](docs/entites-municipalite.md).

Access control is applied on the server by `index.php` according to the rules in `app/routes.php`. The Municipality module's rules are described in [docs/controle-acces-municipalite.md](docs/controle-acces-municipalite.md): every Back Office route of the module requires the `admin` role.

## Optional Post Office examples

After installation or migrations, import `database/exemples-poste.sql` to add five fictitious “DEMO Poste” parcels with rates/histories and a fictitious pending tax payment of 100 TND. They belong to the existing `citoyen@etounsi.tn` account. The script can be re-imported without duplicates; it does not change any password or replace any existing data. The demonstration steps are dated at import and do not represent real operations.
