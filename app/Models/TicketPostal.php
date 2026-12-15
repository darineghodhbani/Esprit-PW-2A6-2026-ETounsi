<?php

class TicketPostal {
    private int $idBureau;
    private int $idCitoyen;
    private int $numero;
    private string $datePrise;

    public function __construct(int $idBureau, int $idCitoyen, int $numero, string $datePrise) {
        $this->idBureau = $idBureau;
        $this->idCitoyen = $idCitoyen;
        $this->numero = $numero;
        $this->datePrise = $datePrise;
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

    public function getNumero(): int {
        return $this->numero;
    }

    public function setNumero(int $numero): void {
        $this->numero = $numero;
    }

    public function getDatePrise(): string {
        return $this->datePrise;
    }

    public function setDatePrise(string $datePrise): void {
        $this->datePrise = $datePrise;
    }
}
