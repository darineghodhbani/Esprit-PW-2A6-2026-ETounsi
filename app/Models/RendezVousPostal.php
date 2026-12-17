<?php

class RendezVousPostal {
    private ?int $id;
    private int $idBureau;
    private int $idCitoyen;
    private string $reference;
    private string $dateRdv;
    private string $heure;
    private string $statut;

    public function __construct(?int $id, int $idBureau, int $idCitoyen, string $reference,
                                string $dateRdv, string $heure, string $statut) {
        $this->id = $id;
        $this->idBureau = $idBureau;
        $this->idCitoyen = $idCitoyen;
        $this->reference = $reference;
        $this->dateRdv = $dateRdv;
        $this->heure = $heure;
        $this->statut = $statut;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function setId(?int $id): void {
        $this->id = $id;
    }

    public function getIdBureau(): int {
        return $this->idBureau;
    }

    public function setIdBureau(int $idBureau): void {
        $this->idBureau = $idBureau;
    }

    public function getIdCitoyen(): int {
        return $this->idCitoyen;
    }

    public function setIdCitoyen(int $idCitoyen): void {
        $this->idCitoyen = $idCitoyen;
    }

    public function getReference(): string {
        return $this->reference;
    }

    public function setReference(string $reference): void {
        $this->reference = $reference;
    }

    public function getDateRdv(): string {
        return $this->dateRdv;
    }

    public function setDateRdv(string $dateRdv): void {
        $this->dateRdv = $dateRdv;
    }

    public function getHeure(): string {
        return $this->heure;
    }

    public function setHeure(string $heure): void {
        $this->heure = $heure;
    }

    public function getStatut(): string {
        return $this->statut;
    }

    public function setStatut(string $statut): void {
        $this->statut = $statut;
    }
}
