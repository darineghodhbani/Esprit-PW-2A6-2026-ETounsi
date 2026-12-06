<?php

/** Une ligne du barème CNAM : taux pris en charge, tarif de référence et place par rapport au plafond annuel. */
class CnamBareme {
    private ?int $id;
    private ?string $code;
    private ?string $libelleFr;
    private ?string $libelleAr;
    private ?string $tarifConventionnel;
    private ?string $taux;
    private bool $horsPlafond;
    private ?string $forfaitMax;
    private ?string $majorationPlafond;
    private bool $actif;

    public function __construct(?int $id, ?string $code, ?string $libelleFr, ?string $libelleAr, ?string $tarifConventionnel, ?string $taux,
            bool $horsPlafond = false, ?string $forfaitMax = null, ?string $majorationPlafond = '0.000', bool $actif = true) {
        $this->id = $id;
        $this->code = $code;
        $this->libelleFr = $libelleFr;
        $this->libelleAr = $libelleAr;
        $this->tarifConventionnel = $tarifConventionnel;
        $this->taux = $taux;
        $this->horsPlafond = $horsPlafond;
        $this->forfaitMax = $forfaitMax;
        $this->majorationPlafond = $majorationPlafond;
        $this->actif = $actif;
    }

    public static function depuisLigne(array $l): self {
        return new self((int) $l['id_bareme'], $l['code'], $l['libelle_fr'], $l['libelle_ar'], $l['tarif_conventionnel'], $l['taux'],
            (int) $l['hors_plafond'] === 1, $l['forfait_max'], $l['majoration_plafond'], (int) $l['actif'] === 1);
    }

    public function getId(): ?int { return $this->id; }
    public function setId(?int $id): void { $this->id = $id; }

    public function getCode(): ?string { return $this->code; }
    public function setCode(?string $code): void { $this->code = $code; }

    public function getLibelleFr(): ?string { return $this->libelleFr; }
    public function setLibelleFr(?string $libelleFr): void { $this->libelleFr = $libelleFr; }

    public function getLibelleAr(): ?string { return $this->libelleAr; }
    public function setLibelleAr(?string $libelleAr): void { $this->libelleAr = $libelleAr; }

    public function getTarifConventionnel(): ?string { return $this->tarifConventionnel; }
    public function setTarifConventionnel(?string $tarif): void { $this->tarifConventionnel = $tarif; }

    public function getTaux(): ?string { return $this->taux; }
    public function setTaux(?string $taux): void { $this->taux = $taux; }

    public function isHorsPlafond(): bool { return $this->horsPlafond; }
    public function setHorsPlafond(bool $horsPlafond): void { $this->horsPlafond = $horsPlafond; }

    public function getForfaitMax(): ?string { return $this->forfaitMax; }
    public function setForfaitMax(?string $forfaitMax): void { $this->forfaitMax = $forfaitMax; }

    public function getMajorationPlafond(): ?string { return $this->majorationPlafond; }
    public function setMajorationPlafond(?string $majoration): void { $this->majorationPlafond = $majoration; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): void { $this->actif = $actif; }
}
