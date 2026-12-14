<?php

class Station {
    // Zone acceptée pour une station : la Tunisie (latitude et longitude en degrés).
    public const ZONE = ['latitude' => [30, 38], 'longitude' => [7, 12]];

    private ?int $idStation;
    private ?string $nom;
    private ?string $adresse;
    private ?int $ordre;
    private ?int $idLigne;
    private ?float $latitude;
    private ?float $longitude;

    public function __construct(?int $idStation, ?string $nom, ?string $adresse, ?int $ordre, ?int $idLigne, ?float $latitude = null, ?float $longitude = null) {
        $this->idStation = $idStation;
        $this->nom = $nom;
        $this->adresse = $adresse;
        $this->ordre = $ordre;
        $this->idLigne = $idLigne;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getIdStation(): ?int {
        return $this->idStation;
    }

    public function setIdStation(?int $idStation): void {
        $this->idStation = $idStation;
    }

    public function getNom(): ?string {
        return $this->nom;
    }

    public function setNom(?string $nom): void {
        $this->nom = $nom;
    }

    public function getAdresse(): ?string {
        return $this->adresse;
    }

    public function setAdresse(?string $adresse): void {
        $this->adresse = $adresse;
    }

    public function getOrdre(): ?int {
        return $this->ordre;
    }

    public function setOrdre(?int $ordre): void {
        $this->ordre = $ordre;
    }

    public function getIdLigne(): ?int {
        return $this->idLigne;
    }

    public function setIdLigne(?int $idLigne): void {
        $this->idLigne = $idLigne;
    }

    public function getLatitude(): ?float {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): void {
        $this->latitude = $latitude;
    }

    public function getLongitude(): ?float {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): void {
        $this->longitude = $longitude;
    }
}
