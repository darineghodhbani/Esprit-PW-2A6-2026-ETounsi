<?php

class PositionBureau {
    private ?int $idBureau;
    private ?float $latitude;
    private ?float $longitude;

    public function __construct(?int $idBureau, ?float $latitude, ?float $longitude) {
        $this->idBureau = $idBureau;
        $this->latitude = $latitude;
        $this->longitude = $longitude;
    }

    public function getIdBureau(): ?int {
        return $this->idBureau;
    }

    public function setIdBureau(?int $idBureau): void {
        $this->idBureau = $idBureau;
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
