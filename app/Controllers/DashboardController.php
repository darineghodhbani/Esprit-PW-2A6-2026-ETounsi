<?php

require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/ColisController.php';
require_once __DIR__ . '/DemandeRemboursementController.php';

class DashboardController extends Controller {

    public function index(): void {
        CitoyenController::requireAdmin();

        $this->renderBack('dashboard', [
            'title'       => 'Tableau de bord — E-Tounsi',
            'currentPage' => 'dashboard',
        ]);
    }

    // L’activité Poste a quitté le tableau de bord : elle vit avec les autres pages Poste.
    public function poste(): void {
        CitoyenController::requireAdmin();

        $this->renderBack('poste/activite', [
            'title'       => 'Activité Poste — E-Tounsi',
            'currentPage' => 'admin-poste',
            'poste' => (new ColisController())->statistiques(),
        ]);
    }

    // Suivi CNAM : l’espace de l’agent (l’administrateur) pour le module CNAM.
    public function cnam(): void {
        CitoyenController::requireAdmin();

        $this->renderBack('cnam/suivi', [
            'title'       => 'Suivi CNAM — E-Tounsi',
            'currentPage' => 'admin-cnam',
            'cnam' => (new DemandeRemboursementController())->statistiques(),
        ]);
    }
}
