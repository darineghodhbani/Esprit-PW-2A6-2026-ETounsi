-- Exemples FICTIFS Poste : cinq colis et un règlement d'impôt en attente.
-- Import facultatif dans phpMyAdmin après installation/migrations du projet commun.
-- Compte attendu : citoyen@etounsi.tn. Aucun compte ni mot de passe n'est créé/modifié.
-- Barème pédagogique. Les étapes de démonstration portent l'instant de l'import.
-- Aucune ancienne donnée n'est remplacée ; réimport possible sans doublons.
USE `etounsi_validation`;
SET NAMES utf8mb4;
START TRANSACTION;
SET @demo_instant = NOW();
SET @demo_citoyen = (SELECT id_citoyen FROM citoyen WHERE email='citoyen@etounsi.tn' AND role='citoyen' AND actif=1 LIMIT 1);
SET @demo_bureau1 = (SELECT MIN(id_bureau) FROM bureau_postal);
SET @demo_bureau2 = COALESCE((SELECT MIN(id_bureau) FROM bureau_postal WHERE id_bureau > @demo_bureau1), @demo_bureau1);
SET @demo_bureau3 = COALESCE((SELECT MIN(id_bureau) FROM bureau_postal WHERE id_bureau > @demo_bureau2), @demo_bureau1);

INSERT INTO colis (id_bureau_depart,id_citoyen,numero_suivi,statut,nom_citoyen,date_declaration,poids_grammes,type_envoi,zone_destination,tarif_millimes,delai_prevu_jours,date_acceptation,date_livraison,created_at)
SELECT @demo_bureau1,@demo_citoyen,'ETCFA8545303TN','En attente','DEMO Poste - colis modifiable',DATE(@demo_instant),500,'standard','locale',5000,5,NULL,NULL,@demo_instant
WHERE @demo_citoyen IS NOT NULL AND @demo_bureau1 IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM colis WHERE numero_suivi='ETCFA8545303TN');
SET @demo_colis = (SELECT id_colis FROM colis WHERE numero_suivi='ETCFA8545303TN' AND id_citoyen=@demo_citoyen AND nom_citoyen='DEMO Poste - colis modifiable' LIMIT 1);

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,NULL,'En attente',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='En attente');

INSERT INTO colis (id_bureau_depart,id_citoyen,numero_suivi,statut,nom_citoyen,date_declaration,poids_grammes,type_envoi,zone_destination,tarif_millimes,delai_prevu_jours,date_acceptation,date_livraison,created_at)
SELECT @demo_bureau2,@demo_citoyen,'ETA11BF8F8BCTN','Accepté','DEMO Poste - colis accepte',DATE(@demo_instant),1001,'standard','nationale',10000,7,@demo_instant,NULL,@demo_instant
WHERE @demo_citoyen IS NOT NULL AND @demo_bureau2 IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM colis WHERE numero_suivi='ETA11BF8F8BCTN');
SET @demo_colis = (SELECT id_colis FROM colis WHERE numero_suivi='ETA11BF8F8BCTN' AND id_citoyen=@demo_citoyen AND nom_citoyen='DEMO Poste - colis accepte' LIMIT 1);

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,NULL,'En attente',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='En attente');

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,'En attente','Accepté',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='Accepté');

INSERT INTO colis (id_bureau_depart,id_citoyen,numero_suivi,statut,nom_citoyen,date_declaration,poids_grammes,type_envoi,zone_destination,tarif_millimes,delai_prevu_jours,date_acceptation,date_livraison,created_at)
SELECT @demo_bureau3,@demo_citoyen,'ETA7D0C02C7FTN','En transit','DEMO Poste - colis en transit',DATE(@demo_instant),1500,'express','nationale',14000,4,@demo_instant,NULL,@demo_instant
WHERE @demo_citoyen IS NOT NULL AND @demo_bureau3 IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM colis WHERE numero_suivi='ETA7D0C02C7FTN');
SET @demo_colis = (SELECT id_colis FROM colis WHERE numero_suivi='ETA7D0C02C7FTN' AND id_citoyen=@demo_citoyen AND nom_citoyen='DEMO Poste - colis en transit' LIMIT 1);

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,NULL,'En attente',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='En attente');

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,'En attente','Accepté',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='Accepté');

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,'Accepté','En transit',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='En transit');

INSERT INTO colis (id_bureau_depart,id_citoyen,numero_suivi,statut,nom_citoyen,date_declaration,poids_grammes,type_envoi,zone_destination,tarif_millimes,delai_prevu_jours,date_acceptation,date_livraison,created_at)
SELECT @demo_bureau1,@demo_citoyen,'ET994667E924TN','Livré','DEMO Poste - colis livre',DATE(@demo_instant),2000,'express','locale',11000,2,@demo_instant,@demo_instant,@demo_instant
WHERE @demo_citoyen IS NOT NULL AND @demo_bureau1 IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM colis WHERE numero_suivi='ET994667E924TN');
SET @demo_colis = (SELECT id_colis FROM colis WHERE numero_suivi='ET994667E924TN' AND id_citoyen=@demo_citoyen AND nom_citoyen='DEMO Poste - colis livre' LIMIT 1);

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,NULL,'En attente',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='En attente');

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,'En attente','Accepté',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='Accepté');

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,'Accepté','En transit',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='En transit');

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,'En transit','Livré',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='Livré');

INSERT INTO colis (id_bureau_depart,id_citoyen,numero_suivi,statut,nom_citoyen,date_declaration,poids_grammes,type_envoi,zone_destination,tarif_millimes,delai_prevu_jours,date_acceptation,date_livraison,created_at)
SELECT @demo_bureau2,@demo_citoyen,'ET02D9F3249DTN','Annulé','DEMO Poste - colis annule',DATE(@demo_instant),750,'standard','locale',5000,5,NULL,NULL,@demo_instant
WHERE @demo_citoyen IS NOT NULL AND @demo_bureau2 IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM colis WHERE numero_suivi='ET02D9F3249DTN');
SET @demo_colis = (SELECT id_colis FROM colis WHERE numero_suivi='ET02D9F3249DTN' AND id_citoyen=@demo_citoyen AND nom_citoyen='DEMO Poste - colis annule' LIMIT 1);

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,NULL,'En attente',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='En attente');

INSERT INTO historique_colis (id_colis,ancien_statut,nouveau_statut,id_auteur,nom_auteur,created_at)
SELECT @demo_colis,'En attente','Annulé',NULL,'DEMO - scénario fictif',@demo_instant
WHERE @demo_colis IS NOT NULL AND NOT EXISTS (SELECT 1 FROM historique_colis WHERE id_colis=@demo_colis AND nouveau_statut='Annulé');

-- Support fictif pour illustrer uniquement le règlement à la Poste.
INSERT INTO propriete (id_citoyen,type,reference,adresse,valeur)
SELECT @demo_citoyen,'maison','DEMO-POSTE-FINANCES-20261204','DEMONSTRATION - adresse fictive',100000
WHERE @demo_citoyen IS NOT NULL AND NOT EXISTS (SELECT 1 FROM propriete WHERE id_citoyen=@demo_citoyen AND reference='DEMO-POSTE-FINANCES-20261204');
SET @demo_propriete = (SELECT MIN(id) FROM propriete WHERE id_citoyen=@demo_citoyen AND reference='DEMO-POSTE-FINANCES-20261204');
INSERT INTO impot (id_propriete,annee,montant,date_limite,statut)
SELECT @demo_propriete,2026,100,'2026-12-31','non_paye'
WHERE @demo_propriete IS NOT NULL AND NOT EXISTS (SELECT 1 FROM impot WHERE id_propriete=@demo_propriete AND annee=2026);
SET @demo_impot = (SELECT MIN(id) FROM impot WHERE id_propriete=@demo_propriete AND annee=2026);
INSERT INTO paiement_postal (id_impot,id_bureau,id_citoyen,reference,montant_millimes,statut)
SELECT i.id,@demo_bureau1,@demo_citoyen,'PP-2026-DB8C47018D51C8C6',100000,'en_attente' FROM impot i
WHERE i.id=@demo_impot AND i.montant=100 AND i.statut IN ('non_paye','en_attente') AND @demo_bureau1 IS NOT NULL
AND NOT EXISTS (SELECT 1 FROM paiement_postal WHERE id_impot=i.id OR reference='PP-2026-DB8C47018D51C8C6');
UPDATE impot SET statut='en_attente' WHERE id=@demo_impot AND statut='non_paye'
AND EXISTS (SELECT 1 FROM paiement_postal WHERE id_impot=@demo_impot AND id_citoyen=@demo_citoyen AND reference='PP-2026-DB8C47018D51C8C6' AND statut='en_attente');
COMMIT;
SELECT CASE WHEN @demo_citoyen IS NULL THEN 'Compte citoyen@etounsi.tn absent ou inactif : aucun exemple créé.'
WHEN @demo_bureau1 IS NULL THEN 'Aucun bureau disponible : les exemples de colis/paiement sont ignorés.'
ELSE 'Exemples Poste disponibles dans Mes colis et Paiements à la Poste.' END AS resultat;
