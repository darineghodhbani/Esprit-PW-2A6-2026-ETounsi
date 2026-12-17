<?php

class ChatbotMessage {
    private ?int $idMessage;
    private ?int $idConversation;
    private ?string $question;
    private ?string $langue;
    private ?int $idConnaissance;
    private ?float $score;
    private ?string $reponse;
    private ?string $controle;
    private ?int $latenceMs;

    public function __construct(?int $idMessage, ?int $idConversation, ?string $question, ?string $langue, ?int $idConnaissance,
        ?float $score, ?string $reponse, ?string $controle, ?int $latenceMs) {
        $this->idMessage = $idMessage;
        $this->idConversation = $idConversation;
        $this->question = $question;
        $this->langue = $langue;
        $this->idConnaissance = $idConnaissance;
        $this->score = $score;
        $this->reponse = $reponse;
        $this->controle = $controle;
        $this->latenceMs = $latenceMs;
    }

    public function getIdMessage(): ?int { return $this->idMessage; }
    public function setIdMessage(?int $idMessage): void { $this->idMessage = $idMessage; }

    public function getIdConversation(): ?int { return $this->idConversation; }
    public function setIdConversation(?int $idConversation): void { $this->idConversation = $idConversation; }

    public function getQuestion(): ?string { return $this->question; }
    public function setQuestion(?string $question): void { $this->question = $question; }

    public function getLangue(): ?string { return $this->langue; }
    public function setLangue(?string $langue): void { $this->langue = $langue; }

    public function getIdConnaissance(): ?int { return $this->idConnaissance; }
    public function setIdConnaissance(?int $idConnaissance): void { $this->idConnaissance = $idConnaissance; }

    public function getScore(): ?float { return $this->score; }
    public function setScore(?float $score): void { $this->score = $score; }

    public function getReponse(): ?string { return $this->reponse; }
    public function setReponse(?string $reponse): void { $this->reponse = $reponse; }

    public function getControle(): ?string { return $this->controle; }
    public function setControle(?string $controle): void { $this->controle = $controle; }

    public function getLatenceMs(): ?int { return $this->latenceMs; }
    public function setLatenceMs(?int $latenceMs): void { $this->latenceMs = $latenceMs; }
}
