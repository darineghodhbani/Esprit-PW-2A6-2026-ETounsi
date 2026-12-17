-- Mise à jour d'une base existante vers l'intégration de l'équipe du 4-5 décembre 2026.
-- Uniquement des ajouts : 3 tables, 9 colonnes, 2 index, 2 clés étrangères. Rien n'est supprimé ni modifié.
-- Peut être relancé sans risque (IF NOT EXISTS partout). Exécuter sur la base du site (pas de USE ici).
-- Définitions identiques à database/etounsi-complet.sql.

-- Poste : tarifs, délais et dates des colis (les anciens colis gardent NULL : rien n'est inventé).
ALTER TABLE `colis`
    ADD COLUMN IF NOT EXISTS `poids_grammes` INT NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `type_envoi` VARCHAR(10) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `zone_destination` VARCHAR(15) NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `tarif_millimes` INT NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `delai_prevu_jours` INT NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `date_acceptation` DATETIME NULL DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS `date_livraison` DATETIME NULL DEFAULT NULL;

-- Poste : historique des changements de statut d'un colis.
CREATE TABLE IF NOT EXISTS `historique_colis` (
  `id_historique` int(11) NOT NULL AUTO_INCREMENT,
  `id_colis` int(11) NOT NULL,
  `ancien_statut` varchar(20) DEFAULT NULL,
  `nouveau_statut` varchar(20) NOT NULL,
  `id_auteur` int(11) DEFAULT NULL,
  `nom_auteur` varchar(161) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_historique`),
  KEY `idx_historique_colis_date` (`id_colis`,`created_at`,`id_historique`),
  KEY `fk_historique_auteur` (`id_auteur`),
  CONSTRAINT `fk_historique_auteur` FOREIGN KEY (`id_auteur`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE SET NULL,
  CONSTRAINT `fk_historique_colis` FOREIGN KEY (`id_colis`) REFERENCES `colis` (`id_colis`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Finances -> Poste : impôt payé au guichet d'un bureau de poste.
CREATE TABLE IF NOT EXISTS `paiement_postal` (
  `id_paiement` int(11) NOT NULL AUTO_INCREMENT,
  `id_impot` int(11) NOT NULL,
  `id_bureau` int(11) NOT NULL,
  `id_citoyen` int(11) NOT NULL,
  `reference` varchar(32) NOT NULL,
  `montant_millimes` bigint(20) NOT NULL,
  `statut` varchar(20) NOT NULL DEFAULT 'en_attente',
  `reference_recu` varchar(64) DEFAULT NULL,
  `date_paiement` datetime DEFAULT NULL,
  `id_admin` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_paiement`),
  UNIQUE KEY `uq_paiement_postal_impot` (`id_impot`),
  UNIQUE KEY `uq_paiement_postal_reference` (`reference`),
  UNIQUE KEY `uq_paiement_postal_recu` (`reference_recu`),
  KEY `idx_paiement_postal_bureau` (`id_bureau`),
  KEY `idx_paiement_postal_citoyen` (`id_citoyen`),
  KEY `idx_paiement_postal_admin` (`id_admin`),
  CONSTRAINT `fk_paiement_postal_admin` FOREIGN KEY (`id_admin`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE SET NULL,
  CONSTRAINT `fk_paiement_postal_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_postal` (`id_bureau`),
  CONSTRAINT `fk_paiement_postal_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`),
  CONSTRAINT `fk_paiement_postal_impot` FOREIGN KEY (`id_impot`) REFERENCES `impot` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Transport -> Poste : abonnement payé dans un bureau de poste.
CREATE TABLE IF NOT EXISTS `abonnement_transport` (
  `id_abonnement` int(11) NOT NULL AUTO_INCREMENT,
  `id_citoyen` int(11) NOT NULL,
  `id_ligne` int(11) NOT NULL,
  `id_bureau` int(11) NOT NULL,
  `formule` enum('Mensuel','Trimestriel','Annuel') NOT NULL,
  `montant` decimal(8,3) NOT NULL,
  `reference_paiement` varchar(20) NOT NULL,
  `statut` enum('en_attente_paiement','paye','annule') NOT NULL DEFAULT 'en_attente_paiement',
  `reference_recu` varchar(30) DEFAULT NULL,
  `date_demande` datetime NOT NULL,
  `date_paiement` datetime DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  PRIMARY KEY (`id_abonnement`),
  UNIQUE KEY `uk_abonnement_reference` (`reference_paiement`),
  UNIQUE KEY `uk_abonnement_recu` (`reference_recu`),
  KEY `idx_abonnement_citoyen` (`id_citoyen`),
  KEY `idx_abonnement_ligne` (`id_ligne`),
  KEY `idx_abonnement_bureau` (`id_bureau`),
  CONSTRAINT `fk_abonnement_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_postal` (`id_bureau`),
  CONSTRAINT `fk_abonnement_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`),
  CONSTRAINT `fk_abonnement_ligne` FOREIGN KEY (`id_ligne`) REFERENCES `ligne_transport` (`id_ligne`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CNAM <- Municipalité : un justificatif CNAM peut pointer vers un extrait municipal délivré.
ALTER TABLE `document_cnam`
    ADD COLUMN IF NOT EXISTS `id_document_municipal` INT NULL DEFAULT NULL AFTER `id_demande`,
    ADD INDEX IF NOT EXISTS `idx_document_cnam_municipalite` (`id_document_municipal`),
    ADD CONSTRAINT `fk_document_cnam_municipalite` FOREIGN KEY IF NOT EXISTS (`id_document_municipal`)
        REFERENCES `municipalite_document` (`id_document`) ON DELETE SET NULL ON UPDATE CASCADE;

-- Municipalité <- Finances : la demande d'occupation du domaine public concerne une propriété du citoyen.
ALTER TABLE `municipalite_demande`
    ADD COLUMN IF NOT EXISTS `id_propriete` INT NULL DEFAULT NULL,
    ADD INDEX IF NOT EXISTS `idx_municipalite_demande_propriete` (`id_propriete`),
    ADD CONSTRAINT `fk_municipalite_demande_propriete` FOREIGN KEY IF NOT EXISTS (`id_propriete`)
        REFERENCES `propriete` (`id`) ON DELETE SET NULL;
