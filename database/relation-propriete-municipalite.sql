-- Migration additive et réexécutable pour les bases déjà installées.
-- Sélectionner la base E-Tounsi dans phpMyAdmin avant l'import.
-- La table propriete doit exister. Aucun dossier existant n'est supprimé.
SET @municipalite_schema = DATABASE();

SET @municipalite_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @municipalite_schema
     AND TABLE_NAME = 'municipalite_demande'
     AND COLUMN_NAME = 'id_propriete') = 0,
  'ALTER TABLE `municipalite_demande` ADD COLUMN `id_propriete` INT NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE municipalite_stmt FROM @municipalite_sql;
EXECUTE municipalite_stmt;
DEALLOCATE PREPARE municipalite_stmt;

SET @municipalite_sql = IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = @municipalite_schema
     AND TABLE_NAME = 'municipalite_demande'
     AND INDEX_NAME = 'idx_municipalite_demande_propriete') = 0,
  'ALTER TABLE `municipalite_demande` ADD INDEX `idx_municipalite_demande_propriete` (`id_propriete`)',
  'SELECT 1'
);
PREPARE municipalite_stmt FROM @municipalite_sql;
EXECUTE municipalite_stmt;
DEALLOCATE PREPARE municipalite_stmt;

SET @municipalite_sql = IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = @municipalite_schema
     AND TABLE_NAME = 'municipalite_demande'
     AND CONSTRAINT_NAME = 'fk_municipalite_demande_propriete'
     AND CONSTRAINT_TYPE = 'FOREIGN KEY') = 0,
  'ALTER TABLE `municipalite_demande` ADD CONSTRAINT `fk_municipalite_demande_propriete` FOREIGN KEY (`id_propriete`) REFERENCES `propriete` (`id`) ON DELETE SET NULL',
  'SELECT 1'
);
PREPARE municipalite_stmt FROM @municipalite_sql;
EXECUTE municipalite_stmt;
DEALLOCATE PREPARE municipalite_stmt;
