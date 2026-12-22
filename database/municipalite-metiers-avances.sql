-- Migration additive. Importer après le schéma Municipalité.
CREATE TABLE IF NOT EXISTS municipalite_historique (
  id_historique INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_demande INT NOT NULL,
  id_acteur INT DEFAULT NULL,
  action VARCHAR(40) NOT NULL,
  ancien_statut VARCHAR(30) DEFAULT NULL,
  nouveau_statut VARCHAR(30) NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_muni_hist_demande (id_demande, cree_le),
  CONSTRAINT fk_muni_hist_demande FOREIGN KEY (id_demande)
    REFERENCES municipalite_demande(id_demande) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS municipalite_rappel (
  id_rendez_vous INT NOT NULL PRIMARY KEY,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_muni_rappel_rdv FOREIGN KEY (id_rendez_vous)
    REFERENCES municipalite_rendez_vous(id_rendez_vous) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
