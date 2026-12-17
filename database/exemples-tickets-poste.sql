-- Import facultatif dans la base locale du projet. Aucun ticket actif n’est créé.
-- 52 passages fictifs du compte pédagogique, à des dates distinctes sur les 11 dernières semaines.
SET NAMES utf8mb4;
START TRANSACTION;
SET @citoyen_test = (SELECT id_citoyen FROM citoyen
    WHERE email = 'citoyen@etounsi.tn' AND role = 'citoyen' LIMIT 1);
SET @ariana = (SELECT id_bureau FROM bureau_postal WHERE id_bureau = 2 AND nom = 'Bureau Ariana');
SET @sousse = (SELECT id_bureau FROM bureau_postal WHERE id_bureau = 5 AND nom = 'Bureau Sousse Centre');
SET @sfax = (SELECT id_bureau FROM bureau_postal WHERE id_bureau = 4 AND nom = 'Bureau Sfax Ville');
SET @lundi = DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY);

INSERT INTO ticket_postal (id_bureau, id_citoyen, jour, numero, statut, date_prise, date_appel, date_fin)
SELECT bureau, @citoyen_test, DATE(prise), numero, 'termine', prise,
       TIMESTAMPADD(MINUTE, attente, prise),
       TIMESTAMPADD(MINUTE, attente + service, prise)
FROM (
    SELECT bureau, numero, TIMESTAMP(TIMESTAMPADD(DAY, decalage - 7 * semaine, @lundi), heure) AS prise,
           minutes_attente + decalage AS attente, minutes_service + MOD(decalage, 3) AS service
    FROM (
        SELECT @ariana AS bureau, 1 AS semaine, '09:00:00' AS heure, 12 AS numero, 17 AS minutes_attente, 5 AS minutes_service
        UNION ALL SELECT @ariana, 3, '10:30:00', 24, 9, 4
        UNION ALL SELECT @ariana, 5, '14:00:00', 36, 4, 3
        UNION ALL SELECT @ariana, 7, '15:30:00', 48, 13, 4
        UNION ALL SELECT @sousse, 2, '09:00:00', 12, 10, 4
        UNION ALL SELECT @sousse, 4, '10:30:00', 24, 3, 3
        UNION ALL SELECT @sousse, 6, '14:00:00', 36, 14, 6
        UNION ALL SELECT @sousse, 8, '15:30:00', 48, 8, 4
    ) AS horaires
    CROSS JOIN (SELECT 0 AS decalage UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4) AS jours

    -- Trois jours ouvrés par horaire à Sfax, avant les huit semaines d’Ariana et de Sousse.
    UNION ALL
    SELECT @sfax, numero, TIMESTAMP(TIMESTAMPADD(DAY, -recul, @lundi), heure), minutes_attente, 4
    FROM (
        SELECT 59 AS recul, '09:00:00' AS heure, 12 AS numero, 4 AS minutes_attente
        UNION ALL SELECT 60, '09:00:00', 12, 5
        UNION ALL SELECT 61, '09:00:00', 12, 6
        UNION ALL SELECT 62, '10:30:00', 23, 12
        UNION ALL SELECT 63, '10:30:00', 23, 13
        UNION ALL SELECT 66, '10:30:00', 23, 14
        UNION ALL SELECT 67, '14:00:00', 34, 8
        UNION ALL SELECT 68, '14:00:00', 34, 9
        UNION ALL SELECT 69, '14:00:00', 34, 10
        UNION ALL SELECT 70, '15:30:00', 47, 16
        UNION ALL SELECT 73, '15:30:00', 47, 17
        UNION ALL SELECT 74, '15:30:00', 47, 18
    ) AS passages_sfax
) AS historique
WHERE @citoyen_test IS NOT NULL AND bureau IS NOT NULL
  AND NOT EXISTS (
      SELECT 1 FROM ticket_postal t
      WHERE t.jour = DATE(historique.prise)
        AND (t.id_citoyen = @citoyen_test OR (t.id_bureau = historique.bureau AND t.numero = historique.numero))
  )
ORDER BY prise;
COMMIT;
