<?php
declare(strict_types=1);

/** Requêtes de suivi municipal et événements métier. */
final class MetiersMunicipalite
{
    public static function historique(PDO $db, int $demande, ?int $acteur, string $action, ?string $avant, string $apres): void
    {
        $db->prepare('INSERT INTO municipalite_historique
            (id_demande,id_acteur,action,ancien_statut,nouveau_statut) VALUES (?,?,?,?,?)')
            ->execute([$demande, $acteur, $action, $avant, $apres]);
    }

    public static function statistiques(PDO $db): array
    {
        $statuts = $db->query('SELECT statut, COUNT(*) AS total FROM municipalite_demande GROUP BY statut')->fetchAll();
        $paiements = $db->query('SELECT statut, COUNT(*) AS total, COALESCE(SUM(montant),0) AS montant
            FROM municipalite_paiement GROUP BY statut')->fetchAll();
        $services = $db->query('SELECT s.libelle, COUNT(d.id_demande) AS total
            FROM municipalite_service s LEFT JOIN municipalite_demande d ON d.id_service=s.id_service
            GROUP BY s.id_service,s.libelle ORDER BY total DESC,s.libelle')->fetchAll();
        $rdv = (int) $db->query('SELECT COUNT(*) FROM municipalite_rendez_vous
            WHERE statut="confirme" AND date_rendez_vous >= NOW()
            AND date_rendez_vous < DATE_ADD(NOW(), INTERVAL 7 DAY)')->fetchColumn();
        return compact('statuts', 'paiements', 'services', 'rdv');
    }

    public static function rechercher(PDO $db, array $filtres): array
    {
        $sql = 'SELECT d.*,s.libelle,c.nom AS citoyen_nom,c.prenom,c.email,p.statut AS paiement_statut
            FROM municipalite_demande d JOIN municipalite_service s ON s.id_service=d.id_service
            JOIN citoyen c ON c.id_citoyen=d.id_citoyen
            LEFT JOIN municipalite_paiement p ON p.id_demande=d.id_demande WHERE 1=1';
        $params = [];
        if ($filtres['q'] !== '') {
            $sql .= ' AND (CAST(d.id_demande AS CHAR) LIKE ? OR s.libelle LIKE ? OR c.nom LIKE ? OR c.prenom LIKE ?)';
            $motif = '%' . $filtres['q'] . '%';
            array_push($params, $motif, $motif, $motif, $motif);
        }
        if ($filtres['statut'] !== '') {
            $sql .= ' AND d.statut=?';
            $params[] = $filtres['statut'];
        }
        if ($filtres['du'] !== '') {
            $sql .= ' AND d.date_depot >= ?';
            $params[] = $filtres['du'] . ' 00:00:00';
        }
        if ($filtres['au'] !== '') {
            $sql .= ' AND d.date_depot < DATE_ADD(?, INTERVAL 1 DAY)';
            $params[] = $filtres['au'];
        }
        $query = $db->prepare($sql . ' ORDER BY d.date_depot DESC,d.id_demande DESC LIMIT 500');
        $query->execute($params);
        return $query->fetchAll();
    }

    public static function listeHistorique(PDO $db): array
    {
        return $db->query('SELECT h.*,c.nom,c.prenom FROM municipalite_historique h
            LEFT JOIN citoyen c ON c.id_citoyen=h.id_acteur ORDER BY h.cree_le DESC,h.id_historique DESC LIMIT 200')->fetchAll();
    }

    /** Crée au plus un rappel par rendez-vous confirmé dans les prochaines 24 heures. */
    public static function envoyerRappels(PDO $db, ?int $citoyen = null): int
    {
        $sql = 'SELECT r.id_rendez_vous,r.id_demande,r.date_rendez_vous,d.id_citoyen
            FROM municipalite_rendez_vous r JOIN municipalite_demande d ON d.id_demande=r.id_demande
            LEFT JOIN municipalite_rappel n ON n.id_rendez_vous=r.id_rendez_vous
            WHERE n.id_rendez_vous IS NULL AND r.statut="confirme"
            AND r.date_rendez_vous > NOW() AND r.date_rendez_vous <= DATE_ADD(NOW(), INTERVAL 24 HOUR)
            AND d.statut <> "annulee"';
        $params = [];
        if ($citoyen !== null) {
            $sql .= ' AND d.id_citoyen=?';
            $params[] = $citoyen;
        }
        $query = $db->prepare($sql);
        $query->execute($params);
        $count = 0;
        foreach ($query->fetchAll() as $rdv) {
            $db->beginTransaction();
            try {
                $db->prepare('INSERT INTO municipalite_rappel (id_rendez_vous) VALUES (?)')
                    ->execute([$rdv['id_rendez_vous']]);
                $date = (new DateTimeImmutable($rdv['date_rendez_vous']))->format('d/m/Y à H:i');
                $db->prepare('INSERT INTO municipalite_notification (id_citoyen,id_demande,titre,message) VALUES (?,?,?,?)')
                    ->execute([$rdv['id_citoyen'], $rdv['id_demande'], 'Rappel de rendez-vous', 'Votre rendez-vous est prévu le ' . $date . '.']);
                $db->commit();
                $count++;
            } catch (PDOException $e) {
                if ($db->inTransaction()) $db->rollBack();
                if ($e->getCode() !== '23000') throw $e;
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }
        }
        return $count;
    }
}
