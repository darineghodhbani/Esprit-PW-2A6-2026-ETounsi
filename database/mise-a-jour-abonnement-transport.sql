-- Module Transport : abonnements payés dans un bureau de poste (lien Transport -> Poste).
-- Base déjà installée : dans phpMyAdmin, sélectionner la base du projet (etounsi_validation),
-- puis importer ce fichier une seule fois. Les données existantes ne sont pas modifiées.
--
-- Relations (toutes 1 -> N) :
--   citoyen         (1) -> (N) abonnement_transport : le citoyen qui demande l'abonnement
--   ligne_transport (1) -> (N) abonnement_transport : la ligne couverte par l'abonnement
--   bureau_postal   (1) -> (N) abonnement_transport : le bureau de poste choisi pour payer
-- Choisir un bureau ne valide pas le paiement : seul l'administrateur passe le statut à « paye »
-- après avoir vérifié le reçu.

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
  CONSTRAINT `fk_abonnement_citoyen` FOREIGN KEY (`id_citoyen`) REFERENCES `citoyen` (`id_citoyen`),
  CONSTRAINT `fk_abonnement_ligne` FOREIGN KEY (`id_ligne`) REFERENCES `ligne_transport` (`id_ligne`),
  CONSTRAINT `fk_abonnement_bureau` FOREIGN KEY (`id_bureau`) REFERENCES `bureau_postal` (`id_bureau`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
