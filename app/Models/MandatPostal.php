<?php

/** Mandat émis par la CNAM et payé par La Poste au guichet du bureau choisi par l'assuré. */
class MandatPostal {
    public const STATUTS = ['EMIS', 'DISPONIBLE', 'PAYE', 'EXPIRE'];

    private ?int $id;
    private ?string $numero;
    private ?int $idDemande;
    private ?int $idCitoyen;
    private ?int $idBureau;
    private ?string $montant;
    private ?string $statut;
    private ?string $dateEmission;
    private ?string $dateDisponible;
    private ?string $dateLimite;
    private ?string $datePaiement;
    private ?int $idAgentEmission;
    private ?int $idAgentPaiement;

    public function __construct(?int $id, ?string $numero, ?int $idDemande, ?int $idCitoyen, ?int $idBureau, ?string $montant, ?string $statut = 'EMIS',
            ?string $dateEmission = null, ?string $dateDisponible = null, ?string $dateLimite = null, ?string $datePaiement = null,
            ?int $idAgentEmission = null, ?int $idAgentPaiement = null) {
        $this->id = $id;
        $this->numero = $numero;
        $this->idDemande = $idDemande;
        $this->idCitoyen = $idCitoyen;
        $this->idBureau = $idBureau;
        $this->montant = $montant;
        $this->statut = $statut;
        $this->dateEmission = $dateEmission;
        $this->dateDisponible = $dateDisponible;
        $this->dateLimite = $dateLimite;
        $this->datePaiement = $datePaiement;
        $this->idAgentEmission = $idAgentEmission;
        $this->idAgentPaiement = $idAgentPaiement;
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getNumero(): ?string { return $this->numero; }
    public function setNumero(?string $numero): void { $this->numero = $numero; }

    public function getIdDemande(): ?int { return $this->idDemande; }
    public function setIdDemande(?int $idDemande): void { $this->idDemande = $idDemande; }

    public function getIdCitoyen(): ?int { return $this->idCitoyen; }
    public function setIdCitoyen(?int $idCitoyen): void { $this->idCitoyen = $idCitoyen; }

    public function getIdBureau(): ?int { return $this->idBureau; }
    public function setIdBureau(?int $idBureau): void { $this->idBureau = $idBureau; }

    public function getMontant(): ?string { return $this->montant; }
    public function setMontant(?string $montant): void { $this->montant = $montant; }

    public function getStatut(): ?string { return $this->statut; }
    public function setStatut(?string $statut): void { $this->statut = $statut; }

    public function getDateEmission(): ?string { return $this->dateEmission; }
    public function setDateEmission(?string $date): void { $this->dateEmission = $date; }

    public function getDateDisponible(): ?string { return $this->dateDisponible; }
    public function setDateDisponible(?string $date): void { $this->dateDisponible = $date; }

    public function getDateLimite(): ?string { return $this->dateLimite; }
    public function setDateLimite(?string $date): void { $this->dateLimite = $date; }

    public function getDatePaiement(): ?string { return $this->datePaiement; }
    public function setDatePaiement(?string $date): void { $this->datePaiement = $date; }

    public function getIdAgentEmission(): ?int { return $this->idAgentEmission; }
    public function setIdAgentEmission(?int $id): void { $this->idAgentEmission = $id; }

    public function getIdAgentPaiement(): ?int { return $this->idAgentPaiement; }
    public function setIdAgentPaiement(?int $id): void { $this->idAgentPaiement = $id; }
}
