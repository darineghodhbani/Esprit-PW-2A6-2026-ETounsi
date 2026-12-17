-- Relation Finances ↔ Municipalité.
-- Quand une propriété est supprimée, ses demandes municipales liées sont supprimées aussi
-- (ON DELETE CASCADE, comme pour les impôts de la propriété).
-- Les documents, rendez-vous, paiements et notifications de ces demandes
-- sont déjà en ON DELETE CASCADE : ils partent avec la demande.
USE `etounsi_validation`;

ALTER TABLE `municipalite_demande` DROP FOREIGN KEY `fk_municipalite_demande_propriete`;
ALTER TABLE `municipalite_demande`
  ADD CONSTRAINT `fk_municipalite_demande_propriete`
  FOREIGN KEY (`id_propriete`) REFERENCES `propriete` (`id`) ON DELETE CASCADE;
