-- Paiements d'impots au bureau de poste : migration additive.
-- Ne remplace aucune table et ne modifie aucun impot existant.
USE `etounsi_validation`;

CREATE TABLE IF NOT EXISTS `paiement_postal` (
    `id_paiement` INT NOT NULL AUTO_INCREMENT,
    `id_impot` INT NOT NULL,
    `id_bureau` INT NOT NULL,
    `id_citoyen` INT NOT NULL,
    `reference` VARCHAR(32) NOT NULL,
    `montant_millimes` BIGINT NOT NULL,
    `statut` VARCHAR(20) NOT NULL DEFAULT 'en_attente',
    `reference_recu` VARCHAR(64) NULL DEFAULT NULL,
    `date_paiement` DATETIME NULL DEFAULT NULL,
    `id_admin` INT NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_paiement`),
    UNIQUE KEY `uq_paiement_postal_impot` (`id_impot`),
    UNIQUE KEY `uq_paiement_postal_reference` (`reference`),
    UNIQUE KEY `uq_paiement_postal_recu` (`reference_recu`),
    KEY `idx_paiement_postal_bureau` (`id_bureau`),
    KEY `idx_paiement_postal_citoyen` (`id_citoyen`),
    KEY `idx_paiement_postal_admin` (`id_admin`),
    CONSTRAINT `fk_paiement_postal_impot` FOREIGN KEY (`id_impot`) REFERENCES `impot` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_paiement_postal_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_postal` (`id_bureau`) ON DELETE RESTRICT,
    CONSTRAINT `fk_paiement_postal_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE RESTRICT,
    CONSTRAINT `fk_paiement_postal_admin` FOREIGN KEY (`id_admin`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
