-- Sélectionner la base E-Tounsi existante dans phpMyAdmin avant cet import.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS ticket_postal (
    id_ticket INT AUTO_INCREMENT PRIMARY KEY,
    id_bureau INT NOT NULL,
    id_citoyen INT NOT NULL,
    jour DATE NOT NULL,
    numero INT NOT NULL,
    statut ENUM('en_attente','appele','termine','annule') NOT NULL DEFAULT 'en_attente',
    date_prise DATETIME NOT NULL,
    date_appel DATETIME NULL,
    date_fin DATETIME NULL,
    UNIQUE KEY uq_ticket_numero (id_bureau, jour, numero),
    KEY idx_ticket_citoyen (id_citoyen, jour, statut),
    KEY idx_ticket_guichet (id_bureau, jour, statut, numero),
    CONSTRAINT fk_ticket_bureau FOREIGN KEY (id_bureau) REFERENCES bureau_postal(id_bureau),
    CONSTRAINT fk_ticket_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen(id_citoyen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Une réservation annulée reste dans l'historique et libère son créneau.
CREATE TABLE IF NOT EXISTS rendez_vous_postal (
    id_rdv INT NOT NULL AUTO_INCREMENT,
    id_bureau INT NOT NULL,
    id_citoyen INT NOT NULL,
    reference VARCHAR(20) NOT NULL,
    date_rdv DATE NOT NULL,
    heure TIME NOT NULL,
    statut ENUM('confirme','honore','annule') NOT NULL DEFAULT 'confirme',
    actif TINYINT GENERATED ALWAYS AS (CASE WHEN statut = 'annule' THEN NULL ELSE 1 END) STORED,
    PRIMARY KEY (id_rdv),
    UNIQUE KEY uq_rdv_poste_reference (reference),
    UNIQUE KEY uq_rdv_poste_bureau (id_bureau, date_rdv, heure, actif),
    UNIQUE KEY uq_rdv_poste_citoyen (id_citoyen, date_rdv, heure, actif),
    CONSTRAINT fk_rdv_poste_bureau FOREIGN KEY (id_bureau) REFERENCES bureau_postal (id_bureau) ON DELETE RESTRICT,
    CONSTRAINT fk_rdv_poste_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen (id_citoyen) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
