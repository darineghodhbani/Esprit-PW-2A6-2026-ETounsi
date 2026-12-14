-- Carte du module Transport : position des stations (latitude et longitude).
-- Uniquement des ajouts : 2 colonnes facultatives dans `station`. Rien n'est supprimé.
-- Peut être relancé sans risque (IF NOT EXISTS). Sélectionner la base du site (etounsi_validation) avant l'import.
-- Sur une installation neuve, database/etounsi-complet.sql contient déjà ces colonnes.

ALTER TABLE `station`
    ADD COLUMN IF NOT EXISTS `latitude` DECIMAL(9,6) NULL DEFAULT NULL AFTER `ordre`,
    ADD COLUMN IF NOT EXISTS `longitude` DECIMAL(9,6) NULL DEFAULT NULL AFTER `latitude`;

-- Positions approximatives (centre-ville) des 3 stations de démonstration.
-- Une station déjà placée sur la carte n'est pas modifiée.
UPDATE `station` SET `latitude` = 36.806400, `longitude` = 10.181400
    WHERE `id_station` = 1 AND `nom` = 'Tunis Centre' AND `latitude` IS NULL;
UPDATE `station` SET `latitude` = 36.862500, `longitude` = 10.195600
    WHERE `id_station` = 2 AND `nom` = 'Ariana Centre' AND `latitude` IS NULL;
UPDATE `station` SET `latitude` = 35.825000, `longitude` = 10.640000
    WHERE `id_station` = 3 AND `nom` = 'Sousse Centre' AND `latitude` IS NULL;
