<?php

class PaiementPostal {
    private ?int $id;
    private ?int $idImpot;
    private ?int $idBureau;
    private ?int $idCitoyen;
    private ?string $reference;
    private ?int $montantMillimes;
    private ?string $statut;
    private ?string $referenceRecu;
    private ?string $datePaiement;
    private ?int $idAdmin;
    private ?string $createdAt;

    public function __construct(
        ?int $id, ?int $idImpot, ?int $idBureau, ?int $idCitoyen,
        ?string $reference, ?int $montantMillimes, ?string $statut,
        ?string $referenceRecu, ?string $datePaiement, ?int $idAdmin,
        ?string $createdAt
    ) {
        $this->id = $id;
        $this->idImpot = $idImpot;
        $this->idBureau = $idBureau;
        $this->idCitoyen = $idCitoyen;
        $this->reference = $reference;
        $this->montantMillimes = $montantMillimes;
        $this->statut = $statut;
        $this->referenceRecu = $referenceRecu;
        $this->datePaiement = $datePaiement;
        $this->idAdmin = $idAdmin;
        $this->createdAt = $createdAt;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function setId(?int $id): void {
        $this->id = $id;
    }

    public function getIdImpot(): ?int {
        return $this->idImpot;
    }

    public function setIdImpot(?int $idImpot): void {
        $this->idImpot = $idImpot;
    }

    public function getIdBureau(): ?int {
        return $this->idBureau;
    }

    public function setIdBureau(?int $idBureau): void {
        $this->idBureau = $idBureau;
    }

    public function getIdCitoyen(): ?int {
        return $this->idCitoyen;
    }

    public function setIdCitoyen(?int $idCitoyen): void {
        $this->idCitoyen = $idCitoyen;
    }

    public function getReference(): ?string {
        return $this->reference;
    }

    public function setReference(?string $reference): void {
        $this->reference = $reference;
    }

    public function getMontantMillimes(): ?int {
        return $this->montantMillimes;
    }

    public function setMontantMillimes(?int $montantMillimes): void {
        $this->montantMillimes = $montantMillimes;
    }

    public function getStatut(): ?string {
        return $this->statut;
    }

    public function setStatut(?string $statut): void {
        $this->statut = $statut;
    }

    public function getReferenceRecu(): ?string {
        return $this->referenceRecu;
    }

    public function setReferenceRecu(?string $referenceRecu): void {
        $this->referenceRecu = $referenceRecu;
    }

    public function getDatePaiement(): ?string {
        return $this->datePaiement;
    }

    public function setDatePaiement(?string $datePaiement): void {
        $this->datePaiement = $datePaiement;
    }

    public function getIdAdmin(): ?int {
        return $this->idAdmin;
    }

    public function setIdAdmin(?int $idAdmin): void {
        $this->idAdmin = $idAdmin;
    }

    public function getCreatedAt(): ?string {
        return $this->createdAt;
    }

    public function setCreatedAt(?string $createdAt): void {
        $this->createdAt = $createdAt;
    }
}
