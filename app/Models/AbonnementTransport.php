<?php

class AbonnementTransport {
    // Formules proposées : durée en jours et coefficient appliqué au tarif de la ligne.
    public const FORMULES = [
        'Mensuel' => ['jours' => 30, 'coefficient' => 40],
        'Trimestriel' => ['jours' => 90, 'coefficient' => 110],
        'Annuel' => ['jours' => 365, 'coefficient' => 400],
    ];
    public const STATUTS = ['en_attente_paiement', 'paye', 'annule'];

    private ?int $idAbonnement;
    private ?int $idCitoyen;
    private ?int $idLigne;
    private ?int $idBureau;
    private ?string $formule;
    private ?float $montant;
    private ?string $referencePaiement;
    private ?string $statut;
    private ?string $referenceRecu;
    private ?string $dateDemande;
    private ?string $datePaiement;
    private ?string $dateDebut;
    private ?string $dateFin;

    public function __construct(?int $idAbonnement, ?int $idCitoyen, ?int $idLigne, ?int $idBureau, ?string $formule,
                                ?float $montant, ?string $referencePaiement, ?string $statut, ?string $referenceRecu,
                                ?string $dateDemande, ?string $datePaiement, ?string $dateDebut, ?string $dateFin) {
        $this->idAbonnement = $idAbonnement;
        $this->idCitoyen = $idCitoyen;
        $this->idLigne = $idLigne;
        $this->idBureau = $idBureau;
        $this->formule = $formule;
        $this->montant = $montant;
        $this->referencePaiement = $referencePaiement;
        $this->statut = $statut;
        $this->referenceRecu = $referenceRecu;
        $this->dateDemande = $dateDemande;
        $this->datePaiement = $datePaiement;
        $this->dateDebut = $dateDebut;
        $this->dateFin = $dateFin;
    }

    public function getIdAbonnement(): ?int {
        return $this->idAbonnement;
    }

    public function setIdAbonnement(?int $idAbonnement): void {
        $this->idAbonnement = $idAbonnement;
    }

    public function getIdCitoyen(): ?int {
        return $this->idCitoyen;
    }

    public function setIdCitoyen(?int $idCitoyen): void {
        $this->idCitoyen = $idCitoyen;
    }

    public function getIdLigne(): ?int {
        return $this->idLigne;
    }

    public function setIdLigne(?int $idLigne): void {
        $this->idLigne = $idLigne;
    }

    public function getIdBureau(): ?int {
        return $this->idBureau;
    }

    public function setIdBureau(?int $idBureau): void {
        $this->idBureau = $idBureau;
    }

    public function getFormule(): ?string {
        return $this->formule;
    }

    public function setFormule(?string $formule): void {
        $this->formule = $formule;
    }

    public function getMontant(): ?float {
        return $this->montant;
    }

    public function setMontant(?float $montant): void {
        $this->montant = $montant;
    }

    public function getReferencePaiement(): ?string {
        return $this->referencePaiement;
    }

    public function setReferencePaiement(?string $referencePaiement): void {
        $this->referencePaiement = $referencePaiement;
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

    public function getDateDemande(): ?string {
        return $this->dateDemande;
    }

    public function setDateDemande(?string $dateDemande): void {
        $this->dateDemande = $dateDemande;
    }

    public function getDatePaiement(): ?string {
        return $this->datePaiement;
    }

    public function setDatePaiement(?string $datePaiement): void {
        $this->datePaiement = $datePaiement;
    }

    public function getDateDebut(): ?string {
        return $this->dateDebut;
    }

    public function setDateDebut(?string $dateDebut): void {
        $this->dateDebut = $dateDebut;
    }

    public function getDateFin(): ?string {
        return $this->dateFin;
    }

    public function setDateFin(?string $dateFin): void {
        $this->dateFin = $dateFin;
    }
}
