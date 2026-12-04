-- Relation CNAM -> Municipalité : un justificatif CNAM peut référencer
-- le document civil officiel délivré par la Municipalité.
-- Sélectionner la base commune dans phpMyAdmin après l'installation
-- des tables `document_cnam` et `municipalite_document`.
-- Migration additive et réexécutable : aucune donnée ou table n'est supprimée.
SET @relation_schema = DATABASE();

SET @relation_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = @relation_schema
     AND TABLE_NAME = 'document_cnam'
     AND COLUMN_NAME = 'id_document_municipal') = 0,
  'ALTER TABLE `document_cnam` ADD COLUMN `id_document_municipal` INT NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE relation_stmt FROM @relation_sql;
EXECUTE relation_stmt;
DEALLOCATE PREPARE relation_stmt;

SET @relation_sql = IF(
  (SELECT COUNT(*) FROM information_schema.STATISTICS
   WHERE TABLE_SCHEMA = @relation_schema
     AND TABLE_NAME = 'document_cnam'
     AND INDEX_NAME = 'idx_document_cnam_municipalite') = 0,
  'ALTER TABLE `document_cnam` ADD INDEX `idx_document_cnam_municipalite` (`id_document_municipal`)',
  'SELECT 1'
);
PREPARE relation_stmt FROM @relation_sql;
EXECUTE relation_stmt;
DEALLOCATE PREPARE relation_stmt;

SET @relation_sql = IF(
  (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
   WHERE CONSTRAINT_SCHEMA = @relation_schema
     AND TABLE_NAME = 'document_cnam'
     AND CONSTRAINT_NAME = 'fk_document_cnam_municipalite'
     AND CONSTRAINT_TYPE = 'FOREIGN KEY') = 0,
  'ALTER TABLE `document_cnam` ADD CONSTRAINT `fk_document_cnam_municipalite` FOREIGN KEY (`id_document_municipal`) REFERENCES `municipalite_document` (`id_document`) ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE relation_stmt FROM @relation_sql;
EXECUTE relation_stmt;
DEALLOCATE PREPARE relation_stmt;
