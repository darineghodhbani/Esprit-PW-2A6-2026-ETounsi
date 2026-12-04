<?php

class Colis {
    private ?int $id;
    private ?int $idBureau;
    private ?int $idCitoyen;
    private ?string $numeroSuivi;
    private ?string $statut;
    private ?string $nomCitoyen;
    private ?string $dateDeclaration;
    private ?int $poidsGrammes;
    private ?string $typeEnvoi;
    private ?string $zoneDestination;
    private ?int $tarifMillimes;
    private ?int $delaiPrevuJours;
    private ?string $dateAcceptation;
    private ?string $dateLivraison;

    public function __construct(
        ?int $id, ?int $idBureau, ?int $idCitoyen, ?string $numeroSuivi,
        ?string $statut, ?string $nomCitoyen, ?string $dateDeclaration,
        ?int $poidsGrammes = null, ?string $typeEnvoi = null, ?string $zoneDestination = null,
        ?int $tarifMillimes = null, ?int $delaiPrevuJours = null,
        ?string $dateAcceptation = null, ?string $dateLivraison = null
    ) {
        $this->id = $id;
        $this->idBureau = $idBureau;
        $this->idCitoyen = $idCitoyen;
        $this->numeroSuivi = $numeroSuivi;
        $this->statut = $statut;
        $this->nomCitoyen = $nomCitoyen;
        $this->dateDeclaration = $dateDeclaration;
        $this->poidsGrammes = $poidsGrammes;
        $this->typeEnvoi = $typeEnvoi;
        $this->zoneDestination = $zoneDestination;
        $this->tarifMillimes = $tarifMillimes;
        $this->delaiPrevuJours = $delaiPrevuJours;
        $this->dateAcceptation = $dateAcceptation;
        $this->dateLivraison = $dateLivraison;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function setId(?int $id): void {
        $this->id = $id;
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

    public function getNumeroSuivi(): ?string {
        return $this->numeroSuivi;
    }

    public function setNumeroSuivi(?string $numeroSuivi): void {
        $this->numeroSuivi = $numeroSuivi;
    }

    public function getStatut(): ?string {
        return $this->statut;
    }

    public function setStatut(?string $statut): void {
        $this->statut = $statut;
    }

    public function getNomCitoyen(): ?string {
        return $this->nomCitoyen;
    }

    public function setNomCitoyen(?string $nomCitoyen): void {
        $this->nomCitoyen = $nomCitoyen;
    }

    public function getDateDeclaration(): ?string {
        return $this->dateDeclaration;
    }

    public function setDateDeclaration(?string $dateDeclaration): void {
        $this->dateDeclaration = $dateDeclaration;
    }

    public function getPoidsGrammes(): ?int {
        return $this->poidsGrammes;
    }

    public function setPoidsGrammes(?int $poidsGrammes): void {
        $this->poidsGrammes = $poidsGrammes;
    }

    public function getTypeEnvoi(): ?string {
        return $this->typeEnvoi;
    }

    public function setTypeEnvoi(?string $typeEnvoi): void {
        $this->typeEnvoi = $typeEnvoi;
    }

    public function getZoneDestination(): ?string {
        return $this->zoneDestination;
    }

    public function setZoneDestination(?string $zoneDestination): void {
        $this->zoneDestination = $zoneDestination;
    }

    public function getTarifMillimes(): ?int {
        return $this->tarifMillimes;
    }

    public function setTarifMillimes(?int $tarifMillimes): void {
        $this->tarifMillimes = $tarifMillimes;
    }

    public function getDelaiPrevuJours(): ?int {
        return $this->delaiPrevuJours;
    }

    public function setDelaiPrevuJours(?int $delaiPrevuJours): void {
        $this->delaiPrevuJours = $delaiPrevuJours;
    }

    public function getDateAcceptation(): ?string {
        return $this->dateAcceptation;
    }

    public function setDateAcceptation(?string $dateAcceptation): void {
        $this->dateAcceptation = $dateAcceptation;
    }

    public function getDateLivraison(): ?string {
        return $this->dateLivraison;
    }

    public function setDateLivraison(?string $dateLivraison): void {
        $this->dateLivraison = $dateLivraison;
    }
}
