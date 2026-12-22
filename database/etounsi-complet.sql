-- E-Tounsi : base complète (tous les modules, CNAM, Google, Municipalité, abonnements Transport) avec les données de démonstration.
-- Import : phpMyAdmin > Importer ce fichier (aucune base à sélectionner). Il recrée la base `etounsi_validation`.
-- Comptes : voir docs/comptes-demo-cnam.md et le README. Aucune donnée personnelle réelle.
CREATE DATABASE IF NOT EXISTS `etounsi_validation` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `etounsi_validation`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS municipalite_relation_interadministrative;
DROP TABLE IF EXISTS municipalite_relation_cnam;
DROP TABLE IF EXISTS municipalite_relation_finances;
DROP TABLE IF EXISTS `paiement_postal`;
DROP TABLE IF EXISTS `abonnement_transport`;
CREATE TABLE `abonnement_transport` (
  `id_abonnement` int NOT NULL AUTO_INCREMENT,
  `id_citoyen` int NOT NULL,
  `id_ligne` int NOT NULL,
  `id_bureau` int NOT NULL,
  `formule` enum('Mensuel','Trimestriel','Annuel') COLLATE utf8mb4_unicode_ci NOT NULL,
  `montant` decimal(8,3) NOT NULL,
  `reference_paiement` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `statut` enum('en_attente_paiement','paye','annule') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente_paiement',
  `reference_recu` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
  CONSTRAINT `fk_abonnement_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`),
  CONSTRAINT `fk_abonnement_ligne` FOREIGN KEY (`id_ligne`) REFERENCES `ligne_transport` (`id_ligne`),
  CONSTRAINT `fk_abonnement_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_postal` (`id_bureau`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
DROP TABLE IF EXISTS `assure_social`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `assure_social` (
  `id_assure` int NOT NULL AUTO_INCREMENT,
  `id_citoyen` int NOT NULL,
  `matricule_cnam` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `filiere_soins` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(25) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `adresse` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_assure`),
  UNIQUE KEY `id_citoyen` (`id_citoyen`),
  UNIQUE KEY `matricule_cnam` (`matricule_cnam`),
  CONSTRAINT `cnam_assure_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `assure_social` WRITE;
/*!40000 ALTER TABLE `assure_social` DISABLE KEYS */;
INSERT INTO `assure_social` (`id_assure`, `id_citoyen`, `matricule_cnam`, `filiere_soins`, `telephone`, `adresse`) VALUES (7,15,'04172588-31','Filière publique','+216 22 418 905','14 rue de Marseille, Tunis');
INSERT INTO `assure_social` (`id_assure`, `id_citoyen`, `matricule_cnam`, `filiere_soins`, `telephone`, `adresse`) VALUES (8,16,'02267944-12','Filière privée','+216 98 207 331','7 avenue Habib Bourguiba, Sfax');
INSERT INTO `assure_social` (`id_assure`, `id_citoyen`, `matricule_cnam`, `filiere_soins`, `telephone`, `adresse`) VALUES (9,17,'07099203-45','Système de remboursement','+216 55 640 112','22 rue Ibn Khaldoun, Sousse');
INSERT INTO `assure_social` (`id_assure`, `id_citoyen`, `matricule_cnam`, `filiere_soins`, `telephone`, `adresse`) VALUES (10,18,'10058361-07','Filière publique','+216 24 913 078','3 rue de la Liberté, Bizerte');
INSERT INTO `assure_social` (`id_assure`, `id_citoyen`, `matricule_cnam`, `filiere_soins`, `telephone`, `adresse`) VALUES (11,19,'05289677-60','Filière publique','+216 50 382 664','18 avenue Farhat Hached, Nabeul');
/*!40000 ALTER TABLE `assure_social` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `actor_name` varchar(161) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_id` int DEFAULT NULL,
  `details` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`,`created_at`),
  KEY `idx_audit_target` (`target_id`,`created_at`),
  KEY `idx_audit_action_date` (`action`,`created_at`),
  KEY `idx_audit_created` (`created_at`,`id`),
  CONSTRAINT `fk_audit_actor` FOREIGN KEY (`user_id`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=191 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `beneficiaire`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `beneficiaire` (
  `id_beneficiaire` int NOT NULL AUTO_INCREMENT,
  `id_assure` int NOT NULL,
  `nom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_naissance` date NOT NULL,
  `lien_parente` enum('SOI','CONJOINT','ENFANT','PARENT','AUTRE') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `statut_validation` enum('EN_ATTENTE','VALIDE','REFUSE') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'EN_ATTENTE',
  `soi_unique` int GENERATED ALWAYS AS ((case when (`lien_parente` = _utf8mb4'SOI') then `id_assure` else NULL end)) STORED,
  PRIMARY KEY (`id_beneficiaire`),
  UNIQUE KEY `soi_unique` (`soi_unique`),
  KEY `cnam_beneficiaire_assure` (`id_assure`),
  CONSTRAINT `cnam_beneficiaire_assure` FOREIGN KEY (`id_assure`) REFERENCES `assure_social` (`id_assure`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `beneficiaire` WRITE;
/*!40000 ALTER TABLE `beneficiaire` DISABLE KEYS */;
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (15,7,'Ben Salah','Rim','1988-04-17','SOI','VALIDE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (16,7,'Ben Salah','Adam','2018-09-03','ENFANT','VALIDE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (17,7,'Ben Salah','Karim','1985-12-11','CONJOINT','VALIDE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (18,8,'Trabelsi','Hichem','1979-02-26','SOI','VALIDE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (19,8,'Trabelsi','Yasmine','2012-06-14','ENFANT','VALIDE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (20,8,'Trabelsi','Mounira','1951-11-30','PARENT','EN_ATTENTE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (21,9,'Gharbi','Amel','1992-07-09','SOI','VALIDE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (22,9,'Gharbi','Lina','2021-01-22','ENFANT','VALIDE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (23,10,'Jlassi','Mehdi','1983-10-05','SOI','VALIDE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (24,10,'Jlassi','Sana','1986-03-18','CONJOINT','REFUSE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (25,10,'Jlassi','Omar','2025-12-01','ENFANT','EN_ATTENTE');
INSERT INTO `beneficiaire` (`id_beneficiaire`, `id_assure`, `nom`, `prenom`, `date_naissance`, `lien_parente`, `statut_validation`) VALUES (26,11,'Mejri','Nour','1996-05-28','SOI','VALIDE');
/*!40000 ALTER TABLE `beneficiaire` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `bureau_postal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bureau_postal` (
  `id_bureau` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `adresse` varchar(250) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `gouvernorat` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telephone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ville` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  PRIMARY KEY (`id_bureau`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `bureau_postal` WRITE;
/*!40000 ALTER TABLE `bureau_postal` DISABLE KEYS */;
INSERT INTO `bureau_postal` (`id_bureau`, `nom`, `adresse`, `gouvernorat`, `telephone`, `ville`) VALUES (1,'Bureau Central Tunis','Rue Charles de Gaulle, Tunis',NULL,NULL,'Tunis');
INSERT INTO `bureau_postal` (`id_bureau`, `nom`, `adresse`, `gouvernorat`, `telephone`, `ville`) VALUES (2,'Bureau Ariana','Avenue de l’Independance, Ariana',NULL,NULL,'Ariana');
INSERT INTO `bureau_postal` (`id_bureau`, `nom`, `adresse`, `gouvernorat`, `telephone`, `ville`) VALUES (3,'Bureau Tunis Centre','Avenue Habib Bourguiba',NULL,NULL,'Tunis');
INSERT INTO `bureau_postal` (`id_bureau`, `nom`, `adresse`, `gouvernorat`, `telephone`, `ville`) VALUES (4,'Bureau Sfax Ville','Avenue Hedi Chaker',NULL,NULL,'Sfax');
INSERT INTO `bureau_postal` (`id_bureau`, `nom`, `adresse`, `gouvernorat`, `telephone`, `ville`) VALUES (5,'Bureau Sousse Centre','Avenue de la Republique',NULL,NULL,'Sousse');
INSERT INTO `bureau_postal` (`id_bureau`, `nom`, `adresse`, `gouvernorat`, `telephone`, `ville`) VALUES (6,'Bureau Nabeul Ville','Avenue Habib Thameur',NULL,NULL,'Nabeul');
/*!40000 ALTER TABLE `bureau_postal` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `position_bureau`;
CREATE TABLE `position_bureau` (
  `id_bureau` int NOT NULL,
  `latitude` decimal(9,6) NOT NULL,
  `longitude` decimal(9,6) NOT NULL,
  PRIMARY KEY (`id_bureau`),
  CONSTRAINT `fk_position_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_postal` (`id_bureau`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`) VALUES (1,36.799000,10.178000);
INSERT INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`) VALUES (2,36.861000,10.195000);
INSERT INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`) VALUES (3,36.800000,10.186000);
INSERT INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`) VALUES (4,34.740000,10.760000);
INSERT INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`) VALUES (5,35.827000,10.638000);
INSERT INTO `position_bureau` (`id_bureau`, `latitude`, `longitude`) VALUES (6,36.451000,10.735000);
DROP TABLE IF EXISTS `citoyen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `citoyen` (
  `id_citoyen` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prenom` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `telephone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mot_de_passe` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('citoyen','agent','admin') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'citoyen',
  `date_inscription` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  `version_session` int unsigned NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_citoyen`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `citoyen` WRITE;
/*!40000 ALTER TABLE `citoyen` DISABLE KEYS */;
INSERT INTO `citoyen` (`id_citoyen`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `date_inscription`, `actif`, `version_session`, `created_at`) VALUES (1,'Demonstration','Admin','admin@etounsi.tn','22123456','$2y$10$Yz1t/EbsJ1FGFj7sbkeavOOfFXow/AeLvKLVOTDiJ5YNcm4zQQqF.','admin','2026-11-22 18:52:49',1,1,'2026-11-22 18:52:49');
INSERT INTO `citoyen` (`id_citoyen`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `date_inscription`, `actif`, `version_session`, `created_at`) VALUES (2,'Demonstration','Citoyen','citoyen@etounsi.tn','22123457','$2y$10$8tfsYiJQAyEezu2FtR3OUul8SJO5SEITC6QayiJ1S3ChlIZVxOl.m','citoyen','2026-11-22 18:52:49',1,1,'2026-11-22 18:52:49');
INSERT INTO `citoyen` (`id_citoyen`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `date_inscription`, `actif`, `version_session`, `created_at`) VALUES (15,'Ben Salah','Rim','rim.bensalah@etounsi.test','+21622418905','$2y$12$NMvYPT8Wu06nO08BeBvFu.AogZlJxNi6uY63k/lR7gJUUgyTPMg66','citoyen','2026-11-30 09:37:53',1,1,'2026-11-30 09:37:53');
INSERT INTO `citoyen` (`id_citoyen`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `date_inscription`, `actif`, `version_session`, `created_at`) VALUES (16,'Trabelsi','Hichem','hichem.trabelsi@etounsi.test','+21698207331','$2y$12$kEbqz9U2XVz3VT/szw53dOvEp/y9qeYeZfRjzRoyw5hSA48LYBvbe','citoyen','2026-11-30 09:37:53',1,1,'2026-11-30 09:37:53');
INSERT INTO `citoyen` (`id_citoyen`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `date_inscription`, `actif`, `version_session`, `created_at`) VALUES (17,'Gharbi','Amel','amel.gharbi@etounsi.test','+21655640112','$2y$12$TVXMYeX8RnddJ59lqVSn1uiiVI1uKYjWc59gv23aTVBhE4yFqqEZC','citoyen','2026-11-30 09:37:53',1,1,'2026-11-30 09:37:53');
INSERT INTO `citoyen` (`id_citoyen`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `date_inscription`, `actif`, `version_session`, `created_at`) VALUES (18,'Jlassi','Mehdi','mehdi.jlassi@etounsi.test','+21624913078','$2y$12$GQeFZ96ti9LwIWWMN0/GSOsKXp.VHkB7VIr4d9EUA7zNNVMvCkN5a','citoyen','2026-11-30 09:37:54',1,1,'2026-11-30 09:37:54');
INSERT INTO `citoyen` (`id_citoyen`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `date_inscription`, `actif`, `version_session`, `created_at`) VALUES (19,'Mejri','Nour','nour.mejri@etounsi.test','+21650382664','$2y$12$PAhrkS3AdiSU0pO9qpzPy.sqdrLeGVbVohVl4ZJWJ9wmQRabsmprm','citoyen','2026-11-30 09:37:54',1,1,'2026-11-30 09:37:54');
INSERT INTO `citoyen` (`id_citoyen`, `nom`, `prenom`, `email`, `telephone`, `mot_de_passe`, `role`, `date_inscription`, `actif`, `version_session`, `created_at`) VALUES (20,'Haddad','Walid','walid.haddad@etounsi.test','+21693715240','$2y$12$Kfsl1mLECPBKVpptwNN01.hvV2G.8fqjEfQHp5n2LHRGp501HOfIu','citoyen','2026-11-30 09:37:54',1,1,'2026-11-30 09:37:54');
/*!40000 ALTER TABLE `citoyen` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cnam_habilitations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cnam_habilitations` (
  `id_citoyen` int NOT NULL,
  PRIMARY KEY (`id_citoyen`),
  CONSTRAINT `cnam_habilitation_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cnam_habilitations` WRITE;
/*!40000 ALTER TABLE `cnam_habilitations` DISABLE KEYS */;
/*!40000 ALTER TABLE `cnam_habilitations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cnam_schema_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cnam_schema_versions` (
  `version` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `sha256` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cnam_schema_versions` WRITE;
/*!40000 ALTER TABLE `cnam_schema_versions` DISABLE KEYS */;
INSERT INTO `cnam_schema_versions` (`version`, `sha256`, `applied_at`) VALUES ('20261122-cnam-google','37f38f59dce56747f656ee5cce7a48b83b2ba481519ffa1b52fa6ef8d46e98d9','2026-11-22 19:23:40');
/*!40000 ALTER TABLE `cnam_schema_versions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `ticket_postal`;
DROP TABLE IF EXISTS `rendez_vous_postal`;
-- Guichets de La Poste
CREATE TABLE IF NOT EXISTS ticket_postal (
    id_ticket INT AUTO_INCREMENT PRIMARY KEY,
    id_bureau INT NOT NULL,
    id_citoyen INT NOT NULL,
    jour DATE NOT NULL,
    numero INT NOT NULL,
    statut ENUM('en_attente','appele','termine','annule') NOT NULL DEFAULT 'en_attente',
    date_prise DATETIME NOT NULL,
    date_appel DATETIME NULL,
    date_fin DATETIME NULL,
    UNIQUE KEY uq_ticket_numero (id_bureau, jour, numero),
    KEY idx_ticket_citoyen (id_citoyen, jour, statut),
    KEY idx_ticket_guichet (id_bureau, jour, statut, numero),
    CONSTRAINT fk_ticket_bureau FOREIGN KEY (id_bureau) REFERENCES bureau_postal(id_bureau),
    CONSTRAINT fk_ticket_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen(id_citoyen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Une réservation annulée reste dans l'historique et libère son créneau.
CREATE TABLE IF NOT EXISTS rendez_vous_postal (
    id_rdv INT NOT NULL AUTO_INCREMENT,
    id_bureau INT NOT NULL,
    id_citoyen INT NOT NULL,
    reference VARCHAR(20) NOT NULL,
    date_rdv DATE NOT NULL,
    heure TIME NOT NULL,
    statut ENUM('confirme','honore','annule') NOT NULL DEFAULT 'confirme',
    actif TINYINT GENERATED ALWAYS AS (CASE WHEN statut = 'annule' THEN NULL ELSE 1 END) STORED,
    PRIMARY KEY (id_rdv),
    UNIQUE KEY uq_rdv_poste_reference (reference),
    UNIQUE KEY uq_rdv_poste_bureau (id_bureau, date_rdv, heure, actif),
    UNIQUE KEY uq_rdv_poste_citoyen (id_citoyen, date_rdv, heure, actif),
    CONSTRAINT fk_rdv_poste_bureau FOREIGN KEY (id_bureau) REFERENCES bureau_postal (id_bureau) ON DELETE RESTRICT,
    CONSTRAINT fk_rdv_poste_citoyen FOREIGN KEY (id_citoyen) REFERENCES citoyen (id_citoyen) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `historique_colis`;
DROP TABLE IF EXISTS `colis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `colis` (
  `id_colis` int NOT NULL AUTO_INCREMENT,
  `id_bureau_depart` int NOT NULL,
  `id_citoyen` int NOT NULL,
  `numero_suivi` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `statut` enum('En attente','Accepté','En transit','Livré','Annulé') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'En attente',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nom_citoyen` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `date_declaration` date NOT NULL,
  `poids_grammes` int DEFAULT NULL,
  `type_envoi` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zone_destination` varchar(15) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tarif_millimes` int DEFAULT NULL,
  `delai_prevu_jours` int DEFAULT NULL,
  `date_acceptation` datetime DEFAULT NULL,
  `date_livraison` datetime DEFAULT NULL,
  PRIMARY KEY (`id_colis`),
  UNIQUE KEY `numero_suivi` (`numero_suivi`),
  KEY `fk_poste_bureau` (`id_bureau_depart`),
  KEY `fk_poste_citoyen` (`id_citoyen`),
  CONSTRAINT `fk_poste_bureau` FOREIGN KEY (`id_bureau_depart`) REFERENCES `bureau_postal` (`id_bureau`),
  CONSTRAINT `fk_poste_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `colis` WRITE;
/*!40000 ALTER TABLE `colis` DISABLE KEYS */;
INSERT INTO `colis` (`id_colis`, `id_bureau_depart`, `id_citoyen`, `numero_suivi`, `statut`, `created_at`, `nom_citoyen`, `date_declaration`) VALUES (1,1,2,'ET000001TN','En attente','2026-11-22 18:52:49','Citoyen Demonstration','2026-11-20');
INSERT INTO `colis` (`id_colis`, `id_bureau_depart`, `id_citoyen`, `numero_suivi`, `statut`, `created_at`, `nom_citoyen`, `date_declaration`) VALUES (2,2,2,'ET000002TN','En transit','2026-11-22 18:52:49','Citoyen Demonstration','2026-11-20');
INSERT INTO `colis` (`id_colis`, `id_bureau_depart`, `id_citoyen`, `numero_suivi`, `statut`, `created_at`, `nom_citoyen`, `date_declaration`) VALUES (3,3,2,'ET000003TN','Livré','2026-11-22 18:52:49','Citoyen Demonstration','2026-11-20');
/*!40000 ALTER TABLE `colis` ENABLE KEYS */;
UNLOCK TABLES;
CREATE TABLE `historique_colis` (
    `id_historique` INT NOT NULL AUTO_INCREMENT,
    `id_colis` INT NOT NULL,
    `ancien_statut` VARCHAR(20) NULL DEFAULT NULL,
    `nouveau_statut` VARCHAR(20) NOT NULL,
    `id_auteur` INT NULL DEFAULT NULL,
    `nom_auteur` VARCHAR(161) NOT NULL DEFAULT '',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_historique`),
    KEY `idx_historique_colis_date` (`id_colis`, `created_at`, `id_historique`),
    KEY `fk_historique_auteur` (`id_auteur`),
    CONSTRAINT `fk_historique_colis` FOREIGN KEY (`id_colis`) REFERENCES `colis` (`id_colis`) ON DELETE CASCADE,
    CONSTRAINT `fk_historique_auteur` FOREIGN KEY (`id_auteur`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `decision_cnam`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `decision_cnam` (
  `id_decision` int NOT NULL AUTO_INCREMENT,
  `id_demande` int NOT NULL,
  `id_agent` int NOT NULL,
  `resultat` enum('A_COMPLETER','ACCEPTEE','REFUSEE') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `motif` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `montant_accorde` decimal(12,3) DEFAULT NULL,
  `date_decision` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_decision`),
  KEY `cnam_decision_demande` (`id_demande`),
  KEY `cnam_decision_agent` (`id_agent`),
  CONSTRAINT `cnam_decision_agent` FOREIGN KEY (`id_agent`) REFERENCES `citoyen` (`id_citoyen`),
  CONSTRAINT `cnam_decision_demande` FOREIGN KEY (`id_demande`) REFERENCES `demande_remboursement` (`id_demande`),
  CONSTRAINT `cnam_accord` CHECK (((`montant_accorde` is null) or (`montant_accorde` >= 0)))
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `decision_cnam` WRITE;
/*!40000 ALTER TABLE `decision_cnam` DISABLE KEYS */;
INSERT INTO `decision_cnam` (`id_decision`, `id_demande`, `id_agent`, `resultat`, `motif`, `montant_accorde`, `date_decision`) VALUES (9,12,1,'A_COMPLETER','Ajoutez la facture du laboratoire d’analyses.',NULL,'2026-10-25 11:02:00');
INSERT INTO `decision_cnam` (`id_decision`, `id_demande`, `id_agent`, `resultat`, `motif`, `montant_accorde`, `date_decision`) VALUES (10,12,1,'ACCEPTEE','Dossier complet : consultation et analyses prises en charge.',160.000,'2026-10-29 14:30:00');
INSERT INTO `decision_cnam` (`id_decision`, `id_demande`, `id_agent`, `resultat`, `motif`, `montant_accorde`, `date_decision`) VALUES (11,13,1,'ACCEPTEE','Séances prescrites, prise en charge à 80 %.',240.000,'2026-11-20 10:12:00');
INSERT INTO `decision_cnam` (`id_decision`, `id_demande`, `id_agent`, `resultat`, `motif`, `montant_accorde`, `date_decision`) VALUES (12,17,1,'A_COMPLETER','Ajoutez la facture de la pharmacie pour les vaccins.',NULL,'2026-11-18 09:35:00');
INSERT INTO `decision_cnam` (`id_decision`, `id_demande`, `id_agent`, `resultat`, `motif`, `montant_accorde`, `date_decision`) VALUES (13,18,1,'REFUSEE','Soins esthétiques non couverts par votre filière.',NULL,'2026-11-07 15:48:00');
INSERT INTO `decision_cnam` (`id_decision`, `id_demande`, `id_agent`, `resultat`, `motif`, `montant_accorde`, `date_decision`) VALUES (14,19,1,'ACCEPTEE','Dossier complet, remboursement intégral.',120.000,'2026-10-16 09:20:00');
/*!40000 ALTER TABLE `decision_cnam` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `demande_municipale`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `demande_municipale` (
  `id_demande` int NOT NULL AUTO_INCREMENT,
  `objet` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `statut` enum('en_attente','en_cours','acceptee','refusee') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `date_demande` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_citoyen` int NOT NULL,
  `id_service` int NOT NULL,
  PRIMARY KEY (`id_demande`),
  KEY `id_citoyen` (`id_citoyen`),
  KEY `id_service` (`id_service`),
  CONSTRAINT `demande_municipale_ibfk_1` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`),
  CONSTRAINT `demande_municipale_ibfk_2` FOREIGN KEY (`id_service`) REFERENCES `service_municipal` (`id_service`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `demande_municipale` WRITE;
/*!40000 ALTER TABLE `demande_municipale` DISABLE KEYS */;
/*!40000 ALTER TABLE `demande_municipale` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `demande_remboursement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `demande_remboursement` (
  `id_demande` int NOT NULL AUTO_INCREMENT,
  `id_beneficiaire` int NOT NULL,
  `reference` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_soins` date NOT NULL,
  `nature_soins` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_depot` datetime DEFAULT NULL,
  `montant_demande` decimal(12,3) NOT NULL,
  `statut` enum('BROUILLON','DEPOSEE','EN_ETUDE','A_COMPLETER','ACCEPTEE','REFUSEE','PAYEE') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'BROUILLON',
  `date_versement` date DEFAULT NULL,
  `reference_versement` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `version` int unsigned NOT NULL DEFAULT '1',
  `creation_token` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  PRIMARY KEY (`id_demande`),
  UNIQUE KEY `reference` (`reference`),
  UNIQUE KEY `creation_token` (`creation_token`),
  UNIQUE KEY `cnam_demande_beneficiaire` (`id_demande`,`id_beneficiaire`),
  KEY `cnam_demande_beneficiaire_fk` (`id_beneficiaire`),
  CONSTRAINT `cnam_demande_beneficiaire_fk` FOREIGN KEY (`id_beneficiaire`) REFERENCES `beneficiaire` (`id_beneficiaire`),
  CONSTRAINT `cnam_montant_positif` CHECK ((`montant_demande` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `demande_remboursement` WRITE;
/*!40000 ALTER TABLE `demande_remboursement` DISABLE KEYS */;
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (12,16,'CNAM-2026-23EAF92B1047','2026-10-21','Consultation pédiatrique et analyses sanguines','2026-10-23 09:40:00',185.500,'PAYEE','2026-11-05','VIR-2026-0412',6,'a45ec5e6f1d970e1d5535465c9579663');
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (13,17,'CNAM-2026-C8FB30E26A18','2026-11-02','Rééducation : 10 séances de kinésithérapie','2026-11-08 16:05:00',300.000,'ACCEPTEE',NULL,NULL,4,'a231302136411a9e2d2e528cd09794d2');
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (14,15,'CNAM-2026-E097B8DCC9C9','2026-11-24','Lunettes de vue (monture et verres)',NULL,420.000,'BROUILLON',NULL,NULL,1,'268e256a13afd609962643c5eed8939c');
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (15,19,'CNAM-2026-98A33143E58C','2026-11-19','Soins dentaires : détartrage et deux caries','2026-11-27 18:42:00',90.000,'DEPOSEE',NULL,NULL,2,'b30f73e3895828e65c3b863cf970d07c');
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (16,18,'CNAM-2026-EFC1285C2560','2026-11-10','IRM du genou droit','2026-11-14 08:55:00',350.000,'EN_ETUDE',NULL,NULL,3,'417c3e91e8715a16d607c5030229aa83');
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (17,22,'CNAM-2026-5F8D33BD4885','2026-11-12','Vaccins et consultation de suivi','2026-11-15 20:10:00',75.250,'A_COMPLETER',NULL,NULL,4,'e505efb9c329703ad8737b15b464736c');
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (18,21,'CNAM-2026-EB5136200249','2026-10-30','Soins esthétiques (laser)','2026-11-03 13:25:00',600.000,'REFUSEE',NULL,NULL,4,'7ecbe649ec5d644d319802fd71f64a48');
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (19,23,'CNAM-2026-DE0528934AA8','2026-10-08','Consultation cardiologue et ECG','2026-10-10 11:11:00',120.000,'PAYEE','2026-10-22','VIR-2026-0398',5,'76ad62065d415ba22350e18a91e49297');
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (20,23,'CNAM-2026-40B225D62E2E','2026-11-25','Analyses biologiques (bilan lipidique)','2026-11-29 19:02:00',64.800,'DEPOSEE',NULL,NULL,2,'5678e854d1556bdea9f1529af43f06d4');
INSERT INTO `demande_remboursement` (`id_demande`, `id_beneficiaire`, `reference`, `date_soins`, `nature_soins`, `date_depot`, `montant_demande`, `statut`, `date_versement`, `reference_versement`, `version`, `creation_token`) VALUES (21,26,'CNAM-2026-33C4BD8E0044','2026-11-01','Hospitalisation de jour (appendicectomie)','2026-11-04 07:58:00',950.000,'DEPOSEE',NULL,NULL,2,'064a481cf25c18c2a3cc4f7368f1c85b');
/*!40000 ALTER TABLE `demande_remboursement` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `document_cnam`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `document_cnam` (
  `id_document` int NOT NULL AUTO_INCREMENT,
  `id_beneficiaire` int NOT NULL,
  `id_demande` int DEFAULT NULL,
  `id_document_municipal` int DEFAULT NULL,
  `type_document` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `fichier` varchar(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `date_ajout` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `nom_original` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `taille` int unsigned NOT NULL,
  PRIMARY KEY (`id_document`),
  UNIQUE KEY `fichier` (`fichier`),
  KEY `cnam_document_beneficiaire` (`id_beneficiaire`),
  KEY `cnam_document_coherent` (`id_demande`,`id_beneficiaire`),
  KEY `idx_document_cnam_municipalite` (`id_document_municipal`),
  CONSTRAINT `cnam_document_beneficiaire` FOREIGN KEY (`id_beneficiaire`) REFERENCES `beneficiaire` (`id_beneficiaire`),
  CONSTRAINT `cnam_document_coherent` FOREIGN KEY (`id_demande`, `id_beneficiaire`) REFERENCES `demande_remboursement` (`id_demande`, `id_beneficiaire`)
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `document_cnam` WRITE;
/*!40000 ALTER TABLE `document_cnam` DISABLE KEYS */;
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (27,16,NULL,'RATTACHEMENT','ac42e52dc1d29699912e0fb1caa2b80e.pdf','2026-10-02 10:15:00','extrait-naissance-adam.pdf','application/pdf',711);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (28,17,NULL,'RATTACHEMENT','7b83daf121290a8ea637b16ea0983771.pdf','2026-10-02 10:18:00','contrat-mariage.pdf','application/pdf',712);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (29,16,12,'JUSTIFICATIF','90da6b42ce7c2c50297590595291dbee.pdf','2026-10-23 09:40:00','ordonnance-pediatre.pdf','application/pdf',697);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (30,16,12,'JUSTIFICATIF','e7c63ea71dfdd43cf3a28ecf456b2a35.pdf','2026-10-23 09:40:00','facture-laboratoire.pdf','application/pdf',696);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (31,17,13,'JUSTIFICATIF','e6262b356a22fec235f60e63b972c229.pdf','2026-11-08 16:05:00','prescription-kine.pdf','application/pdf',709);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (32,17,13,'JUSTIFICATIF','c4d169d13e3e7ac48b0b01eb3a9b4c34.pdf','2026-11-08 16:05:00','facture-kine.pdf','application/pdf',701);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (33,19,NULL,'RATTACHEMENT','24545d32e0571cd8002273ca1a7aa64a.pdf','2026-09-18 09:00:00','extrait-naissance-yasmine.pdf','application/pdf',713);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (34,20,NULL,'RATTACHEMENT','12246fb34567596dee0f2896e4988c28.pdf','2026-11-26 15:20:00','attestation-prise-en-charge-mere.pdf','application/pdf',713);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (35,19,15,'JUSTIFICATIF','ac802b967a6f603c6aedc4bcb3f8136c.pdf','2026-11-27 18:42:00','facture-dentiste.pdf','application/pdf',703);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (36,18,16,'JUSTIFICATIF','06fc424e1e3ed6d6de17408603f7118e.pdf','2026-11-14 08:55:00','prescription-irm.pdf','application/pdf',695);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (37,18,16,'JUSTIFICATIF','cda05ccf5385869013c40ac8f7ea8e99.pdf','2026-11-14 08:55:00','compte-rendu-irm.pdf','application/pdf',688);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (38,18,16,'JUSTIFICATIF','52c58059fe2e4513599bb78e14276822.pdf','2026-11-14 08:55:00','facture-imagerie.pdf','application/pdf',693);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (39,22,NULL,'RATTACHEMENT','9fdecd3a6c466d9503c6a904f95be839.pdf','2026-08-30 12:00:00','extrait-naissance-lina.pdf','application/pdf',708);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (40,22,17,'JUSTIFICATIF','30a93b44c58a533d01c7c021c3621c69.pdf','2026-11-15 20:10:00','carnet-vaccination.pdf','application/pdf',694);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (41,21,18,'JUSTIFICATIF','30886e390a6df5c6a4e723a3cfb795cd.pdf','2026-11-03 13:25:00','facture-centre-esthetique.pdf','application/pdf',693);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (42,24,NULL,'RATTACHEMENT','a1de0dfaee75ca476a38a564fc9ff084.pdf','2026-10-12 17:30:00','photo-acte-mariage-illisible.pdf','application/pdf',708);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (43,25,NULL,'RATTACHEMENT','24702a3e3d38504411a42345e6d8f43a.pdf','2026-11-28 10:05:00','extrait-naissance-omar.pdf','application/pdf',708);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (44,23,19,'JUSTIFICATIF','4da04d52d885236622a855418a921c41.pdf','2026-10-10 11:11:00','facture-cardiologue.pdf','application/pdf',699);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (45,23,19,'JUSTIFICATIF','ca568fdfefc532a32689387567e92ccc.pdf','2026-10-10 11:11:00','trace-ecg.pdf','application/pdf',675);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (46,23,20,'JUSTIFICATIF','46b51306c69675c2a09c6795f8ab1a0e.pdf','2026-11-29 19:02:00','resultats-analyses.pdf','application/pdf',704);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (47,23,20,'JUSTIFICATIF','d4b325c35fb61a9f8c6009657fd0ee9a.pdf','2026-11-29 19:02:00','facture-analyses.pdf','application/pdf',696);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (48,26,21,'JUSTIFICATIF','39d792fdd270994818347c8238465402.pdf','2026-11-04 07:58:00','bulletin-sortie.pdf','application/pdf',704);
INSERT INTO `document_cnam` (`id_document`, `id_beneficiaire`, `id_demande`, `type_document`, `fichier`, `date_ajout`, `nom_original`, `mime`, `taille`) VALUES (49,26,21,'JUSTIFICATIF','28c4cbacca6ba5d2a380a9f8dcea7424.pdf','2026-11-04 07:58:00','facture-hopital.pdf','application/pdf',699);
/*!40000 ALTER TABLE `document_cnam` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `google_identities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `google_identities` (
  `google_sub` varchar(255) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  `id_citoyen` int NOT NULL,
  `date_liaison` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`google_sub`),
  UNIQUE KEY `id_citoyen` (`id_citoyen`),
  CONSTRAINT `google_identity_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `google_identities` WRITE;
/*!40000 ALTER TABLE `google_identities` DISABLE KEYS */;
/*!40000 ALTER TABLE `google_identities` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `horaire`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `horaire` (
  `id_horaire` int NOT NULL AUTO_INCREMENT,
  `id_ligne` int NOT NULL,
  `sens` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Aller',
  `heure_depart` time NOT NULL,
  `heure_arrivee` time NOT NULL,
  `jours` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tous les jours',
  PRIMARY KEY (`id_horaire`),
  KEY `id_ligne` (`id_ligne`),
  CONSTRAINT `horaire_ibfk_1` FOREIGN KEY (`id_ligne`) REFERENCES `ligne_transport` (`id_ligne`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `horaire` WRITE;
/*!40000 ALTER TABLE `horaire` DISABLE KEYS */;
INSERT INTO `horaire` (`id_horaire`, `id_ligne`, `sens`, `heure_depart`, `heure_arrivee`, `jours`) VALUES (1,1,'Aller','06:00:00','06:25:00','Tous les jours');
INSERT INTO `horaire` (`id_horaire`, `id_ligne`, `sens`, `heure_depart`, `heure_arrivee`, `jours`) VALUES (2,1,'Aller','08:00:00','08:25:00','Lundi - Vendredi');
INSERT INTO `horaire` (`id_horaire`, `id_ligne`, `sens`, `heure_depart`, `heure_arrivee`, `jours`) VALUES (3,1,'Retour','17:30:00','17:55:00','Lundi - Vendredi');
INSERT INTO `horaire` (`id_horaire`, `id_ligne`, `sens`, `heure_depart`, `heure_arrivee`, `jours`) VALUES (4,1,'Retour','21:00:00','21:25:00','Tous les jours');
INSERT INTO `horaire` (`id_horaire`, `id_ligne`, `sens`, `heure_depart`, `heure_arrivee`, `jours`) VALUES (5,2,'Aller','07:00:00','09:30:00','Tous les jours');
INSERT INTO `horaire` (`id_horaire`, `id_ligne`, `sens`, `heure_depart`, `heure_arrivee`, `jours`) VALUES (6,2,'Aller','10:00:00','12:30:00','Week-end');
INSERT INTO `horaire` (`id_horaire`, `id_ligne`, `sens`, `heure_depart`, `heure_arrivee`, `jours`) VALUES (7,2,'Retour','16:00:00','18:30:00','Tous les jours');
/*!40000 ALTER TABLE `horaire` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `impot`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `impot` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_propriete` int NOT NULL,
  `annee` int NOT NULL,
  `montant` int NOT NULL,
  `penalite` int NOT NULL DEFAULT '0',
  `date_limite` date NOT NULL,
  `statut` enum('non_paye','en_attente','paye') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'non_paye',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_propriete` (`id_propriete`),
  CONSTRAINT `impot_ibfk_1` FOREIGN KEY (`id_propriete`) REFERENCES `propriete` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `impot` WRITE;
/*!40000 ALTER TABLE `impot` DISABLE KEYS */;
INSERT INTO `impot` (`id`, `id_propriete`, `annee`, `montant`, `date_limite`, `statut`, `created_at`) VALUES (1,1,2026,120,'2026-12-31','non_paye','2026-11-22 17:52:49');
INSERT INTO `impot` (`id`, `id_propriete`, `annee`, `montant`, `date_limite`, `statut`, `created_at`) VALUES (2,2,2026,90,'2026-12-31','en_attente','2026-11-22 17:52:49');
INSERT INTO `impot` (`id`, `id_propriete`, `annee`, `montant`, `date_limite`, `statut`, `created_at`) VALUES (3,1,2025,100,'2025-12-31','paye','2026-11-22 17:52:49');
/*!40000 ALTER TABLE `impot` ENABLE KEYS */;
UNLOCK TABLES;
CREATE TABLE IF NOT EXISTS `paiement_postal` (
    `id_paiement` INT NOT NULL AUTO_INCREMENT,
    `id_impot` INT NOT NULL,
    `id_bureau` INT NOT NULL,
    `id_citoyen` INT NOT NULL,
    `reference` VARCHAR(32) NOT NULL,
    `montant_millimes` BIGINT NOT NULL,
    `statut` VARCHAR(20) NOT NULL DEFAULT 'en_attente',
    `reference_recu` VARCHAR(64) NULL DEFAULT NULL,
    `date_paiement` DATETIME NULL DEFAULT NULL,
    `id_admin` INT NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id_paiement`),
    UNIQUE KEY `uq_paiement_postal_impot` (`id_impot`),
    UNIQUE KEY `uq_paiement_postal_reference` (`reference`),
    UNIQUE KEY `uq_paiement_postal_recu` (`reference_recu`),
    KEY `idx_paiement_postal_bureau` (`id_bureau`),
    KEY `idx_paiement_postal_citoyen` (`id_citoyen`),
    KEY `idx_paiement_postal_admin` (`id_admin`),
    CONSTRAINT `fk_paiement_postal_impot` FOREIGN KEY (`id_impot`) REFERENCES `impot` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_paiement_postal_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_postal` (`id_bureau`) ON DELETE RESTRICT,
    CONSTRAINT `fk_paiement_postal_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE RESTRICT,
    CONSTRAINT `fk_paiement_postal_admin` FOREIGN KEY (`id_admin`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ligne_transport`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ligne_transport` (
  `id_ligne` int NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `tarif` decimal(5,2) NOT NULL DEFAULT '0.00',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_ligne`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `ligne_transport` WRITE;
/*!40000 ALTER TABLE `ligne_transport` DISABLE KEYS */;
INSERT INTO `ligne_transport` (`id_ligne`, `numero`, `nom`, `tarif`, `actif`) VALUES (1,'T1','Tunis - Ariana',0.80,1);
INSERT INTO `ligne_transport` (`id_ligne`, `numero`, `nom`, `tarif`, `actif`) VALUES (2,'T2','Tunis - Sousse',12.00,1);
/*!40000 ALTER TABLE `ligne_transport` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `municipalite_demande`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipalite_demande` (
  `id_demande` int NOT NULL AUTO_INCREMENT,
  `id_service` int NOT NULL,
  `id_citoyen` int NOT NULL,
  `date_depot` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `statut` enum('en_attente','en_cours','approuvee','document_pret','rejetee','annulee') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `nom_concerne` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telephone_contact` varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_acte` date DEFAULT NULL,
  `lieu_acte` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `precision_demande` json DEFAULT NULL,
  `gouvernorat` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `delegation` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_souhaitee` datetime DEFAULT NULL,
  `statut_rdv` enum('en_attente','confirme','refuse','annule') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_propriete` int DEFAULT NULL,
  PRIMARY KEY (`id_demande`),
  KEY `fk_municipalite_demande_service` (`id_service`),
  KEY `idx_municipalite_demande_citoyen` (`id_citoyen`,`date_depot`),
  KEY `idx_municipalite_demande_statut` (`statut`),
  KEY `idx_municipalite_demande_propriete` (`id_propriete`),
  CONSTRAINT `fk_municipalite_demande_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE CASCADE,
  CONSTRAINT `fk_municipalite_demande_service` FOREIGN KEY (`id_service`) REFERENCES `municipalite_service` (`id_service`),
  CONSTRAINT `fk_municipalite_demande_propriete` FOREIGN KEY (`id_propriete`) REFERENCES `propriete` (`id`) ON DELETE CASCADE
)ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `municipalite_demande` WRITE;
/*!40000 ALTER TABLE `municipalite_demande` DISABLE KEYS */;
/*!40000 ALTER TABLE `municipalite_demande` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `municipalite_document`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipalite_document` (
  `id_document` int NOT NULL AUTO_INCREMENT,
  `id_demande` int NOT NULL,
  `type_document` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `nom_original` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chemin_stockage` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taille_octets` int unsigned DEFAULT NULL,
  `statut` enum('en_attente_demande','en_preparation','pret_a_retirer','delivre','rejete') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente_demande',
  `date_depot` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_document`),
  UNIQUE KEY `uq_municipalite_document_demande` (`id_demande`),
  KEY `idx_municipalite_document_demande` (`id_demande`,`statut`),
  CONSTRAINT `fk_municipalite_document_demande` FOREIGN KEY (`id_demande`) REFERENCES `municipalite_demande` (`id_demande`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

ALTER TABLE `document_cnam`
  ADD CONSTRAINT `fk_document_cnam_municipalite`
  FOREIGN KEY (`id_document_municipal`) REFERENCES `municipalite_document` (`id_document`)
  ON DELETE SET NULL ON UPDATE CASCADE;

LOCK TABLES `municipalite_document` WRITE;
/*!40000 ALTER TABLE `municipalite_document` DISABLE KEYS */;
/*!40000 ALTER TABLE `municipalite_document` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `municipalite_notification`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipalite_notification` (
  `id_notification` int NOT NULL AUTO_INCREMENT,
  `id_citoyen` int NOT NULL,
  `id_demande` int DEFAULT NULL,
  `titre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT '0',
  `cree_le` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notification`),
  KEY `fk_municipalite_notification_demande` (`id_demande`),
  KEY `idx_municipalite_notification_citoyen` (`id_citoyen`,`lu`,`cree_le`),
  CONSTRAINT `fk_municipalite_notification_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE CASCADE,
  CONSTRAINT `fk_municipalite_notification_demande` FOREIGN KEY (`id_demande`) REFERENCES `municipalite_demande` (`id_demande`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `municipalite_notification` WRITE;
/*!40000 ALTER TABLE `municipalite_notification` DISABLE KEYS */;
/*!40000 ALTER TABLE `municipalite_notification` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `municipalite_paiement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipalite_paiement` (
  `id_paiement` int NOT NULL AUTO_INCREMENT,
  `id_demande` int NOT NULL,
  `montant` decimal(10,3) NOT NULL,
  `devise` char(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TND',
  `statut` enum('en_attente','payee','annulee') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `mode_paiement` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'demo',
  `reference` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cree_le` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `paye_le` datetime DEFAULT NULL,
  PRIMARY KEY (`id_paiement`),
  UNIQUE KEY `id_demande` (`id_demande`),
  UNIQUE KEY `reference` (`reference`),
  CONSTRAINT `fk_municipalite_paiement_demande` FOREIGN KEY (`id_demande`) REFERENCES `municipalite_demande` (`id_demande`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `municipalite_paiement` WRITE;
/*!40000 ALTER TABLE `municipalite_paiement` DISABLE KEYS */;
/*!40000 ALTER TABLE `municipalite_paiement` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `municipalite_rendez_vous`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipalite_rendez_vous` (
  `id_rendez_vous` int NOT NULL AUTO_INCREMENT,
  `id_demande` int NOT NULL,
  `gouvernorat` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `delegation` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_rendez_vous` datetime NOT NULL,
  `statut` enum('en_attente','confirme','refuse','annule') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en_attente',
  `cree_le` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_rendez_vous`),
  UNIQUE KEY `id_demande` (`id_demande`),
  KEY `idx_municipalite_rdv_date` (`date_rendez_vous`,`statut`),
  KEY `idx_municipalite_rdv_localite` (`gouvernorat`,`delegation`),
  CONSTRAINT `fk_municipalite_rdv_demande` FOREIGN KEY (`id_demande`) REFERENCES `municipalite_demande` (`id_demande`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `municipalite_rendez_vous` WRITE;
/*!40000 ALTER TABLE `municipalite_rendez_vous` DISABLE KEYS */;
/*!40000 ALTER TABLE `municipalite_rendez_vous` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `municipalite_service`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `municipalite_service` (
  `id_service` int NOT NULL AUTO_INCREMENT,
  `libelle` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_formulaire` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `pieces_requises` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `frais` decimal(10,3) NOT NULL DEFAULT '0.000',
  `mode_traitement` enum('formulaire','rendez_vous') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'formulaire',
  `actif` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_service`),
  UNIQUE KEY `libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `municipalite_service` WRITE;
/*!40000 ALTER TABLE `municipalite_service` DISABLE KEYS */;
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (1,'Extrait de naissance','naissance','Demande de délivrance d’un extrait de naissance.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',0.500,'formulaire',1);
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (2,'Copie d’acte de naissance','naissance','Demande d’une copie d’acte de naissance.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',2.000,'formulaire',1);
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (3,'Extrait d’acte de mariage','mariage','Demande d’un extrait d’acte de mariage.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',1.000,'formulaire',1);
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (4,'Copie d’acte de mariage','mariage','Demande d’une copie d’acte de mariage.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',2.000,'formulaire',1);
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (5,'Acte de mariage','mariage','Demande d’un acte de mariage.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',10.000,'formulaire',1);
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (6,'Extrait de décès','deces','Demande de délivrance d’un extrait de décès.','Pièce d’identité nationale (à confirmer auprès de la municipalité)',0.500,'formulaire',1);
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (7,'Légalisation de signature','general','Rendez-vous pour légaliser une signature en présence du demandeur.','Pièce d’identité nationale ; document à signer',0.500,'rendez_vous',1);
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (8,'Copie conforme de documents','general','Rendez-vous pour faire certifier conforme une copie et présenter l’original.','Pièce d’identité nationale ; original et copie',0.300,'rendez_vous',1);
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (9,'Définition de signature','general','Rendez-vous municipal pour la définition de signature.','Pièce d’identité nationale ; pièces demandées par la commune',0.500,'rendez_vous',1);
INSERT INTO `municipalite_service` (`id_service`, `libelle`, `type_formulaire`, `description`, `pieces_requises`, `frais`, `mode_traitement`, `actif`) VALUES (10,'Autorisation d’occupation du domaine public','general','Demande d’autorisation municipale.','Pièce d’identité nationale ; plan de situation ; description de l’activité',15.000,'formulaire',1);
/*!40000 ALTER TABLE `municipalite_service` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `propriete`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `propriete` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_citoyen` int NOT NULL,
  `type` enum('maison','appartement','terrain','voiture','local_commercial') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `adresse` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `valeur` int NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_citoyen` (`id_citoyen`),
  CONSTRAINT `propriete_ibfk_1` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `propriete` WRITE;
/*!40000 ALTER TABLE `propriete` DISABLE KEYS */;
INSERT INTO `propriete` (`id`, `id_citoyen`, `type`, `reference`, `adresse`, `valeur`, `created_at`) VALUES (1,2,'maison','DEMO-MAISON-001','Tunis - adresse de demonstration',120000,'2026-11-22 17:52:49');
INSERT INTO `propriete` (`id`, `id_citoyen`, `type`, `reference`, `adresse`, `valeur`, `created_at`) VALUES (2,2,'voiture','DEMO-VOITURE-001','Tunis - adresse de demonstration',35000,'2026-11-22 17:52:49');
/*!40000 ALTER TABLE `propriete` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `service_municipal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_municipal` (
  `id_service` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `delai_traitement` int DEFAULT NULL,
  PRIMARY KEY (`id_service`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `service_municipal` WRITE;
/*!40000 ALTER TABLE `service_municipal` DISABLE KEYS */;
INSERT INTO `service_municipal` (`id_service`, `nom`, `description`, `delai_traitement`) VALUES (1,'Acte de naissance','Exemple de service municipal.',2);
INSERT INTO `service_municipal` (`id_service`, `nom`, `description`, `delai_traitement`) VALUES (2,'Legalisation de signature','Exemple de service municipal.',1);
INSERT INTO `service_municipal` (`id_service`, `nom`, `description`, `delai_traitement`) VALUES (3,'Certificat de residence','Exemple de service municipal.',3);
/*!40000 ALTER TABLE `service_municipal` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `station`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `station` (
  `id_station` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `adresse` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ordre` int NOT NULL DEFAULT '1',
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  `id_ligne` int NOT NULL,
  PRIMARY KEY (`id_station`),
  KEY `id_ligne` (`id_ligne`),
  CONSTRAINT `station_ibfk_1` FOREIGN KEY (`id_ligne`) REFERENCES `ligne_transport` (`id_ligne`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `station` WRITE;
/*!40000 ALTER TABLE `station` DISABLE KEYS */;
INSERT INTO `station` (`id_station`, `nom`, `adresse`, `ordre`, `latitude`, `longitude`, `id_ligne`) VALUES (1,'Tunis Centre','Tunis',1,36.806400,10.181400,1);
INSERT INTO `station` (`id_station`, `nom`, `adresse`, `ordre`, `latitude`, `longitude`, `id_ligne`) VALUES (2,'Ariana Centre','Ariana',2,36.862500,10.195600,1);
INSERT INTO `station` (`id_station`, `nom`, `adresse`, `ordre`, `latitude`, `longitude`, `id_ligne`) VALUES (3,'Sousse Centre','Sousse',2,35.825000,10.640000,2);
/*!40000 ALTER TABLE `station` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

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


SET FOREIGN_KEY_CHECKS=1;

-- Relations municipales. À importer après le schéma Municipalité, CNAM et Finances.
-- Cette migration conserve les données existantes.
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

INSERT IGNORE INTO municipalite_relation_cnam (id_demande_municipale,id_document_municipal,id_document_cnam)
SELECT m.id_demande,m.id_document,dc.id_document
FROM document_cnam dc
JOIN municipalite_document m ON m.id_document=dc.id_document_municipal
JOIN municipalite_demande d ON d.id_demande=m.id_demande
JOIN beneficiaire b ON b.id_beneficiaire=dc.id_beneficiaire
JOIN assure_social a ON a.id_assure=b.id_assure AND a.id_citoyen=d.id_citoyen;

INSERT IGNORE INTO municipalite_relation_finances (id_demande_municipale,id_propriete)
SELECT d.id_demande,p.id FROM municipalite_demande d
JOIN propriete p ON p.id=d.id_propriete AND p.id_citoyen=d.id_citoyen;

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
