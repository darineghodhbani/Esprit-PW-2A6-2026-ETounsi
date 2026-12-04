-- Métiers avancés Poste : exécuter une seule fois sur la base existante.
-- Les prix, délais et dates des anciens colis restent inconnus (NULL).
-- Aucun tarif ni historique n'est inventé pour les colis déjà enregistrés.
USE `etounsi_validation`;

ALTER TABLE `colis`
    ADD COLUMN `poids_grammes` INT NULL DEFAULT NULL,
    ADD COLUMN `type_envoi` VARCHAR(10) NULL DEFAULT NULL,
    ADD COLUMN `zone_destination` VARCHAR(15) NULL DEFAULT NULL,
    ADD COLUMN `tarif_millimes` INT NULL DEFAULT NULL,
    ADD COLUMN `delai_prevu_jours` INT NULL DEFAULT NULL,
    ADD COLUMN `date_acceptation` DATETIME NULL DEFAULT NULL,
    ADD COLUMN `date_livraison` DATETIME NULL DEFAULT NULL;

CREATE TABLE `historique_colis` (
    `id_historique` INT NOT NULL AUTO_INCREMENT,
    `id_colis` INT NOT NULL,
    `ancien_statut` VARCHAR(20) NULL DEFAULT NULL,
    `nouveau_statut` VARCHAR(20) NOT NULL,
    `id_auteur` INT NULL DEFAULT NULL,
    `nom_auteur` VARCHAR(161) NOT NULL DEFAULT '',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_historique`),
    KEY `idx_historique_colis_date` (`id_colis`, `created_at`, `id_historique`),
    KEY `fk_historique_auteur` (`id_auteur`),
    CONSTRAINT `fk_historique_colis` FOREIGN KEY (`id_colis`) REFERENCES `colis` (`id_colis`) ON DELETE CASCADE,
    CONSTRAINT `fk_historique_auteur` FOREIGN KEY (`id_auteur`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
