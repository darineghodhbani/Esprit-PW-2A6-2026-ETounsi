<?php

class HistoriqueColis {
    private ?int $id;
    private ?int $idColis;
    private ?string $ancienStatut;
    private ?string $nouveauStatut;
    private ?int $idAuteur;
    private ?string $nomAuteur;
    private ?string $dateEvenement;

    public function __construct(
        ?int $id, ?int $idColis, ?string $ancienStatut, ?string $nouveauStatut,
        ?int $idAuteur, ?string $nomAuteur, ?string $dateEvenement = null
    ) {
        $this->id = $id;
        $this->idColis = $idColis;
        $this->ancienStatut = $ancienStatut;
        $this->nouveauStatut = $nouveauStatut;
        $this->idAuteur = $idAuteur;
        $this->nomAuteur = $nomAuteur;
        $this->dateEvenement = $dateEvenement;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function setId(?int $id): void {
        $this->id = $id;
    }

    public function getIdColis(): ?int {
        return $this->idColis;
    }

    public function setIdColis(?int $idColis): void {
        $this->idColis = $idColis;
    }

    public function getAncienStatut(): ?string {
        return $this->ancienStatut;
    }

    public function setAncienStatut(?string $ancienStatut): void {
        $this->ancienStatut = $ancienStatut;
    }

    public function getNouveauStatut(): ?string {
        return $this->nouveauStatut;
    }

    public function setNouveauStatut(?string $nouveauStatut): void {
        $this->nouveauStatut = $nouveauStatut;
    }

    public function getIdAuteur(): ?int {
        return $this->idAuteur;
    }

    public function setIdAuteur(?int $idAuteur): void {
        $this->idAuteur = $idAuteur;
    }

    public function getNomAuteur(): ?string {
        return $this->nomAuteur;
    }

    public function setNomAuteur(?string $nomAuteur): void {
        $this->nomAuteur = $nomAuteur;
    }

    public function getDateEvenement(): ?string {
        return $this->dateEvenement;
    }

    public function setDateEvenement(?string $dateEvenement): void {
        $this->dateEvenement = $dateEvenement;
    }
}
