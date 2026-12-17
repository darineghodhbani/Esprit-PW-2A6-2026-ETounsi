<?php

/** Question qu'un citoyen a demandé de transmettre à un agent. */
class ChatbotTicket {
    private ?int $idTicket;
    private ?int $idMessage;
    private ?int $idCitoyen;
    private ?string $module;
    private ?string $question;
    private ?string $statut;
    private ?string $reponse;

    public function __construct(?int $idTicket, ?int $idMessage, ?int $idCitoyen, ?string $module, ?string $question, ?string $statut = 'ouvert', ?string $reponse = null) {
        $this->idTicket = $idTicket;
        $this->idMessage = $idMessage;
        $this->idCitoyen = $idCitoyen;
        $this->module = $module;
        $this->question = $question;
        $this->statut = $statut;
        $this->reponse = $reponse;
    }

    public function getIdTicket(): ?int { return $this->idTicket; }
    public function setIdTicket(?int $idTicket): void { $this->idTicket = $idTicket; }

    public function getIdMessage(): ?int { return $this->idMessage; }
    public function setIdMessage(?int $idMessage): void { $this->idMessage = $idMessage; }

    public function getIdCitoyen(): ?int { return $this->idCitoyen; }
    public function setIdCitoyen(?int $idCitoyen): void { $this->idCitoyen = $idCitoyen; }

    public function getModule(): ?string { return $this->module; }
    public function setModule(?string $module): void { $this->module = $module; }

    public function getQuestion(): ?string { return $this->question; }
    public function setQuestion(?string $question): void { $this->question = $question; }

    public function getStatut(): ?string { return $this->statut; }
    public function setStatut(?string $statut): void { $this->statut = $statut; }

    public function getReponse(): ?string { return $this->reponse; }
    public function setReponse(?string $reponse): void { $this->reponse = $reponse; }
}
