-- Pénalités de retard des impôts (Recette des Finances).
-- Ajoute la colonne penalite : partie du montant qui vient du retard (10 %).
USE `etounsi_validation`;

ALTER TABLE `impot` ADD COLUMN `penalite` INT NOT NULL DEFAULT 0 AFTER `montant`;
