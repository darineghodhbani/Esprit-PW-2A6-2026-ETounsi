-- Relation CNAM -> Poste : calcul automatique du remboursement et versement par mandat postal.
-- Uniquement des ajouts : 3 tables, 2 colonnes facultatives, leurs index et clés étrangères. Rien n'est supprimé ni modifié.
-- Peut être relancé sans risque (IF NOT EXISTS partout). Exécuter sur la base du site (pas de USE ici).
-- Règle suivie : celle de la CNAM (taux du soin, tarif conventionnel, plafond annuel selon la famille). Le salaire n'entre pas dans le calcul.

-- Barème des soins : taux de prise en charge, tarif de référence, place par rapport au plafond annuel.
CREATE TABLE IF NOT EXISTS `cnam_bareme` (
  `id_bareme` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `libelle_fr` varchar(120) NOT NULL,
  `libelle_ar` varchar(120) NOT NULL,
  `tarif_conventionnel` decimal(12,3) DEFAULT NULL COMMENT 'NULL : le montant payé sert de base',
  `taux` decimal(5,2) NOT NULL COMMENT 'Pourcentage pris en charge par la CNAM',
  `hors_plafond` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 : ne consomme pas le plafond annuel',
  `forfait_max` decimal(12,3) DEFAULT NULL COMMENT 'Remboursement maximum par acte (ex. lunettes)',
  `majoration_plafond` decimal(12,3) NOT NULL DEFAULT 0.000 COMMENT 'Ajout au plafond pour ce soin (ex. dentaire)',
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `ordre` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_bareme`),
  UNIQUE KEY `uq_cnam_bareme_code` (`code`),
  CONSTRAINT `ck_cnam_bareme_taux` CHECK (`taux` > 0 AND `taux` <= 100),
  CONSTRAINT `ck_cnam_bareme_tarif` CHECK (`tarif_conventionnel` IS NULL OR `tarif_conventionnel` > 0),
  CONSTRAINT `ck_cnam_bareme_forfait` CHECK (`forfait_max` IS NULL OR `forfait_max` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Taux publiés (presse tunisienne, mai 2026) ; tarifs de référence indicatifs, modifiables dans le Back Office.
INSERT IGNORE INTO `cnam_bareme` (`code`,`libelle_fr`,`libelle_ar`,`tarif_conventionnel`,`taux`,`hors_plafond`,`forfait_max`,`majoration_plafond`,`ordre`) VALUES
('consultation_generaliste','Consultation de médecin généraliste','عيادة طبيب عام',45.000,70.00,0,NULL,0.000,10),
('consultation_specialiste','Consultation de médecin spécialiste','عيادة طبيب مختص',60.000,70.00,0,NULL,0.000,20),
('actes_medicaux','Actes médicaux (petite chirurgie, ECG…)','أعمال طبية',NULL,80.00,0,NULL,0.000,30),
('actes_paramedicaux','Actes paramédicaux (infirmier, orthophonie…)','أعمال شبه طبية',NULL,70.00,0,NULL,0.000,40),
('analyses','Analyses biologiques','تحاليل بيولوجية',NULL,75.00,0,NULL,0.000,50),
('radiologie','Radiologie et échographie','أشعة وتصوير بالصدى',NULL,75.00,0,NULL,0.000,60),
('dentaire','Soins dentaires','علاج الأسنان',NULL,60.00,0,NULL,150.000,70),
('medicaments_vitaux','Médicaments vitaux','أدوية حياتية',NULL,100.00,0,NULL,0.000,80),
('medicaments_essentiels','Médicaments essentiels','أدوية أساسية',NULL,85.00,0,NULL,0.000,90),
('medicaments_intermediaires','Médicaments intermédiaires','أدوية وسيطة',NULL,40.00,0,NULL,0.000,100),
('imagerie_lourde','IRM, scanner ou scintigraphie','رنين مغناطيسي أو سكانر',NULL,75.00,1,NULL,0.000,110),
('reeducation','Rééducation fonctionnelle','إعادة التأهيل الوظيفي',NULL,100.00,1,NULL,0.000,120),
('hospitalisation','Hospitalisation','الإقامة بالمستشفى',NULL,100.00,1,NULL,0.000,130),
('maladie_chronique','Maladie chronique reconnue (APCI)','مرض مزمن معترف به',NULL,100.00,1,NULL,0.000,140),
('lunettes','Lunettes (une paire)','نظارات طبية',NULL,100.00,1,200.000,0.000,150);

-- La demande garde le soin choisi et le bureau de poste où l'assuré retirera son argent (facultatifs : les anciennes demandes restent valides).
ALTER TABLE `demande_remboursement`
    ADD COLUMN IF NOT EXISTS `id_bareme` int(11) DEFAULT NULL AFTER `nature_soins`,
    ADD COLUMN IF NOT EXISTS `id_bureau_retrait` int(11) DEFAULT NULL AFTER `id_bareme`,
    ADD INDEX IF NOT EXISTS `idx_demande_bareme` (`id_bareme`),
    ADD INDEX IF NOT EXISTS `idx_demande_bureau_retrait` (`id_bureau_retrait`),
    ADD CONSTRAINT `fk_demande_bareme` FOREIGN KEY IF NOT EXISTS (`id_bareme`)
        REFERENCES `cnam_bareme` (`id_bareme`) ON UPDATE CASCADE,
    ADD CONSTRAINT `fk_demande_bureau_retrait` FOREIGN KEY IF NOT EXISTS (`id_bureau_retrait`)
        REFERENCES `bureau_postal` (`id_bureau`) ON DELETE SET NULL ON UPDATE CASCADE;

-- Calcul retenu au moment de l'acceptation, gardé comme preuve (le barème peut changer ensuite).
CREATE TABLE IF NOT EXISTS `cnam_calcul` (
  `id_demande` int(11) NOT NULL,
  `id_bareme` int(11) NOT NULL,
  `base` decimal(12,3) NOT NULL,
  `taux` decimal(5,2) NOT NULL,
  `part_cnam` decimal(12,3) NOT NULL,
  `hors_plafond` tinyint(1) NOT NULL,
  `plafond_annuel` decimal(12,3) NOT NULL,
  `deja_utilise` decimal(12,3) NOT NULL,
  `montant_propose` decimal(12,3) NOT NULL,
  `montant_accorde` decimal(12,3) NOT NULL,
  `id_agent` int(11) NOT NULL,
  `date_calcul` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_demande`),
  KEY `idx_cnam_calcul_bareme` (`id_bareme`),
  KEY `idx_cnam_calcul_agent` (`id_agent`),
  CONSTRAINT `fk_cnam_calcul_demande` FOREIGN KEY (`id_demande`) REFERENCES `demande_remboursement` (`id_demande`) ON DELETE CASCADE,
  CONSTRAINT `fk_cnam_calcul_bareme` FOREIGN KEY (`id_bareme`) REFERENCES `cnam_bareme` (`id_bareme`),
  CONSTRAINT `fk_cnam_calcul_agent` FOREIGN KEY (`id_agent`) REFERENCES `citoyen` (`id_citoyen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Le lien CNAM -> Poste : la CNAM émet un mandat, La Poste le met à disposition puis le paie au guichet.
CREATE TABLE IF NOT EXISTS `mandat_postal` (
  `id_mandat` int(11) NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) NOT NULL,
  `id_demande` int(11) NOT NULL,
  `id_citoyen` int(11) NOT NULL COMMENT 'L’assuré qui encaisse',
  `id_bureau` int(11) NOT NULL,
  `montant` decimal(12,3) NOT NULL,
  `statut` enum('EMIS','DISPONIBLE','PAYE','EXPIRE') NOT NULL DEFAULT 'EMIS',
  `date_emission` datetime NOT NULL DEFAULT current_timestamp(),
  `date_disponible` datetime DEFAULT NULL,
  `date_limite` date DEFAULT NULL,
  `date_paiement` datetime DEFAULT NULL,
  `id_agent_emission` int(11) NOT NULL,
  `id_agent_paiement` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_mandat`),
  UNIQUE KEY `uq_mandat_numero` (`numero`),
  KEY `idx_mandat_demande` (`id_demande`),
  KEY `idx_mandat_citoyen` (`id_citoyen`),
  KEY `idx_mandat_bureau_statut` (`id_bureau`,`statut`),
  KEY `idx_mandat_agent_emission` (`id_agent_emission`),
  KEY `idx_mandat_agent_paiement` (`id_agent_paiement`),
  CONSTRAINT `fk_mandat_demande` FOREIGN KEY (`id_demande`) REFERENCES `demande_remboursement` (`id_demande`),
  CONSTRAINT `fk_mandat_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`),
  CONSTRAINT `fk_mandat_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_postal` (`id_bureau`),
  CONSTRAINT `fk_mandat_agent_emission` FOREIGN KEY (`id_agent_emission`) REFERENCES `citoyen` (`id_citoyen`),
  CONSTRAINT `fk_mandat_agent_paiement` FOREIGN KEY (`id_agent_paiement`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE SET NULL,
  CONSTRAINT `ck_mandat_montant` CHECK (`montant` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
