<?php

/** Nouvelle montrée au citoyen dans la bulle Aslema. Le texte existe en français et en arabe. */
class ChatbotNotification {
    private ?int $idNotification;
    private ?int $idCitoyen;
    private ?string $cle;
    private ?string $module;
    private ?string $titreFr;
    private ?string $titreAr;
    private ?string $texteFr;
    private ?string $texteAr;
    private ?string $page;

    public function __construct(?int $idNotification, ?int $idCitoyen, ?string $cle, ?string $module, ?string $titreFr, ?string $titreAr, ?string $texteFr, ?string $texteAr, ?string $page = null) {
        $this->idNotification = $idNotification;
        $this->idCitoyen = $idCitoyen;
        $this->cle = $cle;
        $this->module = $module;
        $this->titreFr = $titreFr;
        $this->titreAr = $titreAr;
        $this->texteFr = $texteFr;
        $this->texteAr = $texteAr;
        $this->page = $page;
    }

    public function getIdNotification(): ?int { return $this->idNotification; }
    public function setIdNotification(?int $idNotification): void { $this->idNotification = $idNotification; }

    public function getIdCitoyen(): ?int { return $this->idCitoyen; }
    public function setIdCitoyen(?int $idCitoyen): void { $this->idCitoyen = $idCitoyen; }

    public function getCle(): ?string { return $this->cle; }
    public function setCle(?string $cle): void { $this->cle = $cle; }

    public function getModule(): ?string { return $this->module; }
    public function setModule(?string $module): void { $this->module = $module; }

    public function getTitreFr(): ?string { return $this->titreFr; }
    public function setTitreFr(?string $titreFr): void { $this->titreFr = $titreFr; }

    public function getTitreAr(): ?string { return $this->titreAr; }
    public function setTitreAr(?string $titreAr): void { $this->titreAr = $titreAr; }

    public function getTexteFr(): ?string { return $this->texteFr; }
    public function setTexteFr(?string $texteFr): void { $this->texteFr = $texteFr; }

    public function getTexteAr(): ?string { return $this->texteAr; }
    public function setTexteAr(?string $texteAr): void { $this->texteAr = $texteAr; }

    public function getPage(): ?string { return $this->page; }
    public function setPage(?string $page): void { $this->page = $page; }
}
