# E-Tounsi — Tunisian Public Services Platform

## Overview

E-Tounsi is a web application for completing Tunisian administrative procedures online. It was developed as part of the Web Technologies Project (class 2A6) at **Esprit School of Engineering**, academic year 2026–2027.

- **Goal**: bring several public services together on one website, with a single citizen account.
- **Problem solved**: citizens have to travel and queue at several offices. E-Tounsi lets them submit requests and track them from home.
- **Users**: the citizen (Front Office) and the administrator (Back Office).

## Table of Contents

- [Features](#features)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Contributors](#contributors)
- [Academic Context](#academic-context)
- [Getting Started](#getting-started)
- [Acknowledgments](#acknowledgments)
- [License](#license)

## Features

- **User accounts**: sign-up, sign-in with a password or Google, profile, user management and roles.
- **Municipality**: online requests, appointments, documents, tracking and receipts.
- **CNAM**: insured person's file, beneficiaries, reimbursement requests and tracking of decisions.
- **Post Office**: post office directory, parcel declaration and tracking, queue tickets and appointments.
- **Tax Office (Recette des Finances)**: property declaration, tax calculation, payment requests, late penalty and receipts.
- **Transport**: lines, stations, timetables, map and subscriptions.
- **Back Office**: management of each module, statistics and audit log.

## Tech Stack

### Frontend

- HTML5, CSS3
- JavaScript
- Leaflet (Transport map)

### Backend

- PHP 8.2+ (object-oriented, MVC)
- MySQL with PDO
- `google/auth` (Google sign-in)

## Architecture

The project follows the **MVC** (Model – View – Controller) pattern:

```text
E-Tounsi/
├── index.php          entry point
├── config.php         database connection (PDO)
├── app/
│   ├── routes.php     list of pages
│   ├── Models/        classes (Propriete, Impot, Colis...)
│   ├── Controllers/   processing and SQL queries
│   └── Views/
│       ├── frontoffice/   citizen pages
│       └── backoffice/    administrator pages
├── assets/            CSS, JavaScript, images
├── database/          SQL files
└── docs/              detailed documentation
```

## Contributors

| Member | Contribution |
|---|---|
| **Mariem Kaabi** (team leader) | CNAM, template design, Front Office, Google sign-in and final integration |
| **Maryem Kochbati** | Post Office and user management |
| **Ranim Aissa** | Transport |
| **Darine Ghodhbani** | Tax Office (Recette des Finances), module integration and role-based access control |
| **Samar Debbichi** | Municipality |

### How to contribute

1. **Fork** the project on GitHub and clone your fork.
2. Create a new branch:
   ```bash
   git checkout -b my-branch
   ```
3. Commit and push your changes, then open a **pull request**.

## Academic Context

Developed at **Esprit School of Engineering – Tunisia**

Web Technologies Project – 2A6 | 2026–2027 | Tutor: Mounira Hamdi

## Getting Started

### Installation

1. Install [XAMPP](https://www.apachefriends.org/) with PHP 8.2 or later.
2. Clone the repository into the `htdocs` folder:
   ```bash
   git clone -b integration https://github.com/darineghodhbani/Esprit-PW-2A6-2026-ETounsi.git
   ```
3. Start **Apache** and **MySQL** from XAMPP.
4. In phpMyAdmin, import `database/etounsi-complet.sql`. It creates the `etounsi_validation` database.

   **Warning**: this file deletes and recreates the tables. Do not import it into a database that contains your work.
5. Copy `config.local.example.php` to `config.local.php` and check the database settings.

Composer is not needed: the dependencies are already in `vendor/`. Google sign-in is optional and explained in [docs/cnam-google.md](docs/cnam-google.md).

### Usage

Open `http://localhost/Esprit-PW-2A6-2026-ETounsi/index.php` and sign in with a demonstration account:

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@etounsi.tn` | `password` |
| Citizen | `citoyen@etounsi.tn` | `password` |

## Acknowledgments

We thank our tutor, Mounira Hamdi, and the teaching team at Esprit School of Engineering for their guidance and workshops.

## License

This is an academic project. No open-source license has been chosen yet.
