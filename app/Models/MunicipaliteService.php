<?php

/** Données métier d'un service municipal ; les requêtes SQL restent dans le contrôleur, comme le reste du portail. */
final class MunicipaliteService
{
    /** Modifie la publication ou supprime un service sans demande associée. */
    public static function gerer(PDO $db, int $id, string $action): string
    {
        if ($id < 1 || !in_array($action, ['activer', 'archiver', 'supprimer'], true)) {
            return 'invalide';
        }
        $db->beginTransaction();
        try {
            $query = $db->prepare('SELECT id_service FROM municipalite_service WHERE id_service=? FOR UPDATE');
            $query->execute([$id]);
            if (!$query->fetchColumn()) {
                $db->rollBack();
                return 'introuvable';
            }
            if ($action === 'supprimer') {
                $query = $db->prepare('SELECT COUNT(*) FROM municipalite_demande WHERE id_service=?');
                $query->execute([$id]);
                if ((int) $query->fetchColumn() > 0) {
                    $db->rollBack();
                    return 'utilise';
                }
                $db->prepare('DELETE FROM municipalite_service WHERE id_service=?')->execute([$id]);
            } else {
                $db->prepare('UPDATE municipalite_service SET actif=? WHERE id_service=?')
                    ->execute([$action === 'activer' ? 1 : 0, $id]);
            }
            $db->commit();
            return 'ok';
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    public function __construct(
        private int $id,
        private string $libelle,
        private string $typeFormulaire,
        private string $description,
        private string $pieces,
        private float $frais,
        private string $mode,
    ) {
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id_service'],
            (string) $row['libelle'],
            (string) $row['type_formulaire'],
            (string) $row['description'],
            (string) $row['pieces_requises'],
            (float) $row['frais'],
            (string) $row['mode_traitement'],
        );
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getLibelle(): string
    {
        return $this->libelle;
    }

    public function getTypeFormulaire(): string
    {
        return $this->typeFormulaire;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getPieces(): string
    {
        return $this->pieces;
    }

    public function getFrais(): float
    {
        return $this->frais;
    }

    public function getMode(): string
    {
        return $this->mode;
    }
}
