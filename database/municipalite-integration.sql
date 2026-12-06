-- Module Municipalité E-Tounsi (tables dédiées, sans toucher aux autres modules).
-- À importer après database/etounsi.sql dans la base de l'application.
SET NAMES utf8mb4;
ALTER TABLE citoyen MODIFY role ENUM('citoyen','agent','admin') NOT NULL DEFAULT 'citoyen';

CREATE TABLE IF NOT EXISTS municipalite_service (
  id_service INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  libelle VARCHAR(150) NOT NULL UNIQUE,
  type_formulaire VARCHAR(30) NOT NULL DEFAULT 'general',
  description TEXT NOT NULL,
  pieces_requises TEXT NOT NULL,
  frais DECIMAL(10,3) NOT NULL DEFAULT 0.000,
  mode_traitement ENUM('formulaire','rendez_vous') NOT NULL DEFAULT 'formulaire',
  actif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS municipalite_demande (
  id_demande INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_service INT NOT NULL,
  id_citoyen INT NOT NULL,
  date_depot DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  statut ENUM('en_attente','en_cours','approuvee','document_pret','rejetee','annulee') NOT NULL DEFAULT 'en_attente',
  nom_concerne VARCHAR(150) DEFAULT NULL,
  telephone_contact VARCHAR(16) NOT NULL,
  date_acte DATE DEFAULT NULL,
  lieu_acte VARCHAR(150) DEFAULT NULL,
  precision_demande JSON DEFAULT NULL,
  gouvernorat VARCHAR(100) DEFAULT NULL,
  delegation VARCHAR(150) DEFAULT NULL,
  date_souhaitee DATETIME DEFAULT NULL,
  statut_rdv ENUM('en_attente','confirme','refuse','annule') DEFAULT NULL,
  id_propriete INT DEFAULT NULL,
  CONSTRAINT fk_municipalite_demande_service FOREIGN KEY (id_service) REFERENCES municipalite_service(id_service),
  CONSTRAINT fk_municipalite_demande_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen(id_citoyen) ON DELETE CASCADE,
  CONSTRAINT fk_municipalite_demande_propriete FOREIGN KEY (id_propriete) REFERENCES propriete(id) ON DELETE SET NULL,
  INDEX idx_municipalite_demande_propriete (id_propriete),
  INDEX idx_municipalite_demande_citoyen (id_citoyen, date_depot),
  INDEX idx_municipalite_demande_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Entité RendezVous dédiée. Les rendez-vous historiques seront repris ci-dessous.
CREATE TABLE IF NOT EXISTS municipalite_rendez_vous (
  id_rendez_vous INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_demande INT NOT NULL UNIQUE,
  gouvernorat VARCHAR(100) NOT NULL,
  delegation VARCHAR(150) NOT NULL,
  date_rendez_vous DATETIME NOT NULL,
  statut ENUM('en_attente','confirme','refuse','annule') NOT NULL DEFAULT 'en_attente',
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_municipalite_rdv_demande FOREIGN KEY (id_demande) REFERENCES municipalite_demande(id_demande) ON DELETE CASCADE,
  INDEX idx_municipalite_rdv_date (date_rendez_vous, statut),
  INDEX idx_municipalite_rdv_localite (gouvernorat, delegation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pièces justificatives et documents produits pour une demande municipale.
CREATE TABLE IF NOT EXISTS municipalite_document (
  id_document INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_demande INT NOT NULL,
  type_document VARCHAR(100) NOT NULL,
  nom_original VARCHAR(255) DEFAULT NULL,
  chemin_stockage VARCHAR(500) DEFAULT NULL,
  mime_type VARCHAR(120) DEFAULT NULL,
  taille_octets INT UNSIGNED DEFAULT NULL,
  statut ENUM('en_attente_demande','en_preparation','pret_a_retirer','delivre','rejete') NOT NULL DEFAULT 'en_attente_demande',
  date_depot DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_municipalite_document_demande FOREIGN KEY (id_demande) REFERENCES municipalite_demande(id_demande) ON DELETE CASCADE,
  UNIQUE KEY uq_municipalite_document_demande (id_demande),
  INDEX idx_municipalite_document_demande (id_demande, statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE municipalite_document MODIFY statut
  ENUM('en_attente_demande','en_preparation','pret_a_retirer','delivre','rejete')
  NOT NULL DEFAULT 'en_attente_demande';

-- Préserve et relie les demandes déjà enregistrées à leur document municipal.
INSERT IGNORE INTO municipalite_document (id_demande,type_document,statut)
SELECT d.id_demande,s.libelle,
       CASE d.statut
         WHEN 'en_cours' THEN 'en_preparation'
         WHEN 'approuvee' THEN 'en_preparation'
         WHEN 'document_pret' THEN 'pret_a_retirer'
         WHEN 'rejetee' THEN 'rejete'
         ELSE 'en_attente_demande'
       END
FROM municipalite_demande d
JOIN municipalite_service s ON s.id_service=d.id_service
WHERE d.statut <> 'annulee';

-- Migration non destructive : reprend les rendez-vous déjà stockés dans la demande.
INSERT IGNORE INTO municipalite_rendez_vous (id_demande,gouvernorat,delegation,date_rendez_vous,statut)
SELECT id_demande,COALESCE(gouvernorat,''),COALESCE(delegation,''),date_souhaitee,COALESCE(statut_rdv,'en_attente')
FROM municipalite_demande
WHERE date_souhaitee IS NOT NULL;

CREATE TABLE IF NOT EXISTS municipalite_paiement (
  id_paiement INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_demande INT NOT NULL UNIQUE,
  montant DECIMAL(10,3) NOT NULL,
  devise CHAR(3) NOT NULL DEFAULT 'TND',
  statut ENUM('en_attente','payee','annulee') NOT NULL DEFAULT 'en_attente',
  mode_paiement VARCHAR(30) NOT NULL DEFAULT 'demo',
  reference VARCHAR(80) DEFAULT NULL UNIQUE,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paye_le DATETIME DEFAULT NULL,
  CONSTRAINT fk_municipalite_paiement_demande FOREIGN KEY (id_demande) REFERENCES municipalite_demande(id_demande) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS municipalite_notification (
  id_notification INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_citoyen INT NOT NULL,
  id_demande INT DEFAULT NULL,
  titre VARCHAR(150) NOT NULL,
  message TEXT NOT NULL,
  lu TINYINT(1) NOT NULL DEFAULT 0,
  cree_le DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_municipalite_notification_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen(id_citoyen) ON DELETE CASCADE,
  CONSTRAINT fk_municipalite_notification_demande FOREIGN KEY (id_demande) REFERENCES municipalite_demande(id_demande) ON DELETE CASCADE,
  INDEX idx_municipalite_notification_citoyen (id_citoyen, lu, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO municipalite_service (libelle,type_formulaire,description,pieces_requises,frais,mode_traitement) VALUES
('Extrait de naissance','naissance','Demande de délivrance d’un extrait de naissance.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',0.500,'formulaire'),
('Copie d’acte de naissance','naissance','Demande d’une copie d’acte de naissance.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',2.000,'formulaire'),
('Extrait d’acte de mariage','mariage','Demande d’un extrait d’acte de mariage.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',1.000,'formulaire'),
('Copie d’acte de mariage','mariage','Demande d’une copie d’acte de mariage.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',2.000,'formulaire'),
('Acte de mariage','mariage','Demande d’un acte de mariage.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',10.000,'formulaire'),
('Extrait de décès','deces','Demande de délivrance d’un extrait de décès.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',0.500,'formulaire'),
('Légalisation de signature','general','Rendez-vous pour légaliser une signature en présence du demandeur.','Pièce d’identité nationale ; document à signer',0.500,'rendez_vous'),
('Copie conforme de documents','general','Rendez-vous pour faire certifier conforme une copie et présenter l’original.','Pièce d’identité nationale ; original et copie',0.300,'rendez_vous'),
('Définition de signature','general','Rendez-vous municipal pour la définition de signature.','Pièce d’identité nationale ; pièces demandées par la commune',0.500,'rendez_vous'),
('Autorisation d’occupation du domaine public','general','Demande d’autorisation municipale.','Pièce d’identité nationale ; plan de situation ; description de l’activité',15.000,'formulaire')
ON DUPLICATE KEY UPDATE type_formulaire=VALUES(type_formulaire),description=VALUES(description),pieces_requises=VALUES(pieces_requises),frais=VALUES(frais),mode_traitement=VALUES(mode_traitement),actif=1;

-- Ajout non destructif de l'entité de liaison Municipalité–CNAM–Finances.
-- À exécuter une fois dans la base utilisée par l'application (ex. etounsi_validation).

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
