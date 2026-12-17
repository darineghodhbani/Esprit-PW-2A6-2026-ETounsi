-- Sépare les liens métier Municipalité–CNAM et Municipalité–Finances.
-- Migration additive : les nouvelles lignes sont reconstruites depuis les clés des modules.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS municipalite_relation_cnam (
  id_relation_cnam INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_demande_municipale INT NOT NULL,
  id_document_municipal INT NOT NULL,
  id_document_cnam INT NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_relation_cnam_document (id_document_cnam),
  KEY idx_relation_cnam_demande (id_demande_municipale),
  CONSTRAINT fk_relation_cnam_demande FOREIGN KEY (id_demande_municipale)
    REFERENCES municipalite_demande(id_demande) ON DELETE CASCADE,
  CONSTRAINT fk_relation_cnam_document_municipal FOREIGN KEY (id_document_municipal)
    REFERENCES municipalite_document(id_document) ON DELETE CASCADE,
  CONSTRAINT fk_relation_cnam_document_cnam FOREIGN KEY (id_document_cnam)
    REFERENCES document_cnam(id_document) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS municipalite_relation_finances (
  id_relation_finances INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_demande_municipale INT NOT NULL,
  id_propriete INT NOT NULL,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_relation_finances_demande (id_demande_municipale),
  KEY idx_relation_finances_propriete (id_propriete),
  CONSTRAINT fk_relation_finances_demande FOREIGN KEY (id_demande_municipale)
    REFERENCES municipalite_demande(id_demande) ON DELETE CASCADE,
  CONSTRAINT fk_relation_finances_propriete FOREIGN KEY (id_propriete)
    REFERENCES propriete(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reprise CNAM depuis les liens document_cnam -> municipalite_document existants.
INSERT IGNORE INTO municipalite_relation_cnam
  (id_demande_municipale,id_document_municipal,id_document_cnam)
SELECT m.id_demande,m.id_document,dc.id_document
FROM document_cnam dc
JOIN municipalite_document m ON m.id_document=dc.id_document_municipal;

-- Reprise Finances depuis les demandes qui référencent déjà une propriété.
INSERT IGNORE INTO municipalite_relation_finances (id_demande_municipale,id_propriete)
SELECT d.id_demande,d.id_propriete
FROM municipalite_demande d
WHERE d.id_propriete IS NOT NULL;

-- Garde le parcours de paiement au guichet Finances pour les demandes en attente.
UPDATE municipalite_paiement p
JOIN municipalite_demande d ON d.id_demande=p.id_demande
JOIN municipalite_service s ON s.id_service=d.id_service
SET p.mode_paiement='finances_guichet'
WHERE d.id_propriete IS NOT NULL
  AND s.libelle='Autorisation d’occupation du domaine public'
  AND p.statut='en_attente';

-- L'ancienne table commune n'est plus utilisée ; les liens ont été reconstruits ci-dessus.
DROP TABLE IF EXISTS municipalite_relation_interadministrative;
