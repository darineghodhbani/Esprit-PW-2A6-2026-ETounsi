<?php

class ChatbotFeedback {
    private ?int $idMessage;
    private ?bool $utile;

    public function __construct(?int $idMessage, ?bool $utile) {
        $this->idMessage = $idMessage;
        $this->utile = $utile;
    }

    public function getIdMessage(): ?int { return $this->idMessage; }
    public function setIdMessage(?int $idMessage): void { $this->idMessage = $idMessage; }

    public function getUtile(): ?bool { return $this->utile; }
    public function setUtile(?bool $utile): void { $this->utile = $utile; }
}
