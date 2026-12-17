-- Carte du module Transport : position des bureaux de poste.
-- Crée la table `position_bureau` (1 position au plus par bureau). La table `bureau_postal` du module Poste n'est pas modifiée.
-- Peut être relancé sans risque (IF NOT EXISTS, INSERT IGNORE). Sélectionner la base du site (etounsi_validation) avant l'import.
-- Sur une installation neuve, database/etounsi-complet.sql contient déjà cette table.

CREATE TABLE IF NOT EXISTS `position_bureau` (
  `id_bureau` int NOT NULL,
  `latitude` decimal(9,6) NOT NULL,
  `longitude` decimal(9,6) NOT NULL,
  PRIMARY KEY (`id_bureau`),
  CONSTRAINT `fk_position_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_postal` (`id_bureau`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Positions approximatives des 6 bureaux de démonstration (centre de la ville ou de l'avenue).
-- Un bureau absent ou renommé est ignoré ; un bureau déjà placé n'est pas modifié.
INSERT IGNORE INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`)
    SELECT `id_bureau`, 36.799000, 10.178000 FROM `bureau_postal` WHERE `id_bureau` = 1 AND `nom` = 'Bureau Central Tunis';
INSERT IGNORE INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`)
    SELECT `id_bureau`, 36.861000, 10.195000 FROM `bureau_postal` WHERE `id_bureau` = 2 AND `nom` = 'Bureau Ariana';
INSERT IGNORE INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`)
    SELECT `id_bureau`, 36.800000, 10.186000 FROM `bureau_postal` WHERE `id_bureau` = 3 AND `nom` = 'Bureau Tunis Centre';
INSERT IGNORE INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`)
    SELECT `id_bureau`, 34.740000, 10.760000 FROM `bureau_postal` WHERE `id_bureau` = 4 AND `nom` = 'Bureau Sfax Ville';
INSERT IGNORE INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`)
    SELECT `id_bureau`, 35.827000, 10.638000 FROM `bureau_postal` WHERE `id_bureau` = 5 AND `nom` = 'Bureau Sousse Centre';
INSERT IGNORE INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`)
    SELECT `id_bureau`, 36.451000, 10.735000 FROM `bureau_postal` WHERE `id_bureau` = 6 AND `nom` = 'Bureau Nabeul Ville';
