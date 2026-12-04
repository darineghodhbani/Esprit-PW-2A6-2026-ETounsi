-- Lien Recette des Finances -> Municipalité : exécuter une seule fois sur la base existante.
-- Relation : propriete (1) -> (N) municipalite_demande
-- Une demande « Autorisation d'occupation du domaine public » concerne une propriété du citoyen.
-- La colonne reste vide (NULL) pour les autres demandes (extrait de naissance, etc.).
USE `etounsi_validation`;

ALTER TABLE `municipalite_demande`
    ADD COLUMN `id_propriete` INT NULL DEFAULT NULL,
    ADD KEY `idx_municipalite_demande_propriete` (`id_propriete`),
    ADD CONSTRAINT `fk_municipalite_demande_propriete` FOREIGN KEY (`id_propriete`) REFERENCES `propriete` (`id`) ON DELETE SET NULL;
