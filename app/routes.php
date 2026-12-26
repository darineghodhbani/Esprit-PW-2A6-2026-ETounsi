<?php

require_once __DIR__ . '/Controllers/ProprieteController.php';
require_once __DIR__ . '/Controllers/ImpotController.php';

require_once __DIR__ . '/Controllers/BureauPostalController.php';
require_once __DIR__ . '/Controllers/ColisController.php';

$routes = [
    'signup'  => ['CitoyenController', 'signup'],
    'login'   => ['CitoyenController', 'login'],
    'logout'  => ['CitoyenController', 'logout'],
    'profile' => ['CitoyenController', 'profile'],

    'home'      => ['HomeController', 'index'],
    'dashboard' => ['DashboardController', 'index'],
    'admin-poste' => ['DashboardController', 'poste'],
    'admin-cnam'  => ['DashboardController', 'cnam'],

    'administrations' => ['PagesController', 'administrations'],
    'module'          => ['PagesController', 'module'],
    'lang'            => ['PagesController', 'switchLang'],
    'aide'            => ['PagesController', 'aide'],
    'projet'          => ['PagesController', 'projet'],
    'confidentialite' => ['PagesController', 'confidentialite'],

    'declarer-propriete'     => ['ProprieteController', 'declarer'],
    'modifier-propriete'     => ['ProprieteController', 'modifier'],
    'supprimer-propriete'    => ['ProprieteController', 'supprimer'],
    'payer-impot'            => ['ImpotController', 'payer'],
    'mes-recus'              => ['ImpotController', 'recus'],
    'recu-impot'             => ['ImpotController', 'recu'],
    'admin-proprietes'       => ['ProprieteController', 'listBack'],
    'admin-impots'           => ['ImpotController', 'listBack'],
    'admin-impot-add'        => ['ImpotController', 'addBack'],
    'admin-impot-update'     => ['ImpotController', 'updateBack'],
    'admin-impot-delete'     => ['ImpotController', 'deleteBack'],
    'admin-impots-generer'   => ['ImpotController', 'genererBack'],
];


$routes['bureaux-poste'] = ['BureauPostalController', 'listFront', ['GET']];
$routes['suivi-colis'] = ['ColisController', 'suivi', ['GET']];
$routes['declarer-envoi'] = ['ColisController', 'declarer', ['GET', 'POST']];
$routes['mes-colis'] = ['ColisController', 'mesColis', ['GET', 'POST']];
$routes['modifier-colis'] = ['ColisController', 'modifierFront', ['GET', 'POST']];
$routes['supprimer-colis'] = ['ColisController', 'supprimerFront', ['GET', 'POST']];
$routes['recu-colis'] = ['ColisController', 'recu', ['GET'], ['citoyen','admin']];
$routes['historique-colis'] = ['ColisController', 'historique', ['GET'], ['citoyen','admin']];
$routes['mes-paiements-postaux'] = ['PaiementPostalController', 'mesPaiements', ['GET'], ['citoyen']];
$routes['admin-paiements-postaux'] = ['PaiementPostalController', 'listBack', ['GET', 'POST'], 'admin'];

$modulesAdmin = [
    'bureau' => ['BureauPostalController', 'admin-bureaux'],
    'colis' => ['ColisController', 'admin-colis'],
    'utilisateur' => ['CitoyenController', 'admin-utilisateurs'],
];
foreach ($modulesAdmin as $entite => $module) {
    $classe = $module[0];
    $routes[$module[1]] = [$classe, 'listBack', ['GET'], 'admin'];
    $routes['admin-' . $entite . '-add'] = [$classe, 'addBack', ['GET', 'POST'], 'admin'];
    $routes['admin-' . $entite . '-update'] = [$classe, 'updateBack', ['GET', 'POST'], 'admin'];
    $routes['admin-' . $entite . '-delete'] = [$classe, 'deleteBack', ['GET', 'POST'], 'admin'];
    $routes['admin-' . $entite . '-form'] = [$classe, isset($_GET['id']) ? 'updateBack' : 'addBack', ['GET'], 'admin'];
    $routes['admin-' . $entite . '-save'] = [$classe, isset($_POST['id']) && $_POST['id'] !== '' ? 'updateBack' : 'addBack', ['POST'], 'admin'];
}
foreach (['Bureau' => 'BureauPostalController', 'Colis' => 'ColisController', 'User' => 'CitoyenController'] as $entite => $classe) {
    $routes['add' . $entite] = [$classe, 'addBack', ['GET', 'POST'], 'admin'];
    $routes['update' . $entite] = [$classe, 'updateBack', ['GET', 'POST'], 'admin'];
    $routes['delete' . $entite] = [$classe, 'deleteBack', ['GET', 'POST'], 'admin'];
}
$routes['colis-accepter'] = ['ColisController', 'accepter', ['POST'], 'admin'];
foreach (['bureaux' => 'bureaux-poste', 'suivi' => 'suivi-colis', 'suiviColis' => 'suivi-colis',
          'envoi' => 'declarer-envoi', 'declarerEnvoi' => 'declarer-envoi', 'historique' => 'mes-colis',
          'mesColis' => 'mes-colis', 'connexion' => 'login', 'inscription' => 'signup', 'profil' => 'profile',
          'register' => 'signup', 'deconnexion' => 'logout'] as $alias => $cible) $routes[$alias] = $routes[$cible];
$routes['logout'][2] = ['POST'];
$routes['deconnexion'][2] = ['POST'];

require_once __DIR__ . '/Controllers/AuditController.php';
$routes['admin-audit'] = ['AuditController', 'listBack', ['GET'], 'admin'];

require_once __DIR__ . '/Controllers/GoogleController.php';
$routes['google-start'] = ['GoogleController', 'start', ['POST']];
$routes['google-callback'] = ['GoogleController', 'callback', ['GET']];

require_once __DIR__ . '/Controllers/AssureSocialController.php';
require_once __DIR__ . '/Controllers/BeneficiaireController.php';
require_once __DIR__ . '/Controllers/DemandeRemboursementController.php';
require_once __DIR__ . '/Controllers/DocumentCNAMController.php';
$routes['mon-dossier'] = ['AssureSocialController', 'dossier', ['GET', 'POST'], ['citoyen']];
$routes['mes-beneficiaires'] = ['BeneficiaireController', 'liste', ['GET'], ['citoyen']];
$routes['beneficiaire-form'] = ['BeneficiaireController', 'formulaire', ['GET', 'POST'], ['citoyen']];
$routes['beneficiaire-delete'] = ['BeneficiaireController', 'supprimer', ['POST'], ['citoyen']];
$routes['mes-remboursements'] = ['DemandeRemboursementController', 'liste', ['GET'], ['citoyen']];
$routes['remboursement-form'] = ['DemandeRemboursementController', 'formulaire', ['GET', 'POST'], ['citoyen']];
$routes['remboursement-delete'] = ['DemandeRemboursementController', 'supprimer', ['POST'], ['citoyen']];
$routes['document-cnam'] = ['DocumentCNAMController', 'telecharger', ['GET'], ['citoyen', 'admin']];
$routes['admin-assures'] = ['AssureSocialController', 'assures', ['GET'], 'admin'];
$routes['cnam-decision-dossier'] = ['AssureSocialController', 'traiterDecision', ['POST'], 'admin'];
$routes['admin-historique-cnam'] = ['CnamHistoriqueController', 'adminDossier', ['GET'], 'admin'];
// Coffre-fort : tous les documents du citoyen, tous modules confondus.
require_once __DIR__ . '/Controllers/CoffreFortController.php';
$routes['mes-documents'] = ['CoffreFortController', 'index', ['GET'], ['citoyen']];
$routes['admin-beneficiaires'] = ['BeneficiaireController', 'adminListe', ['GET'], 'admin'];
$routes['admin-demandes-cnam'] = ['DemandeRemboursementController', 'adminListe', ['GET'], 'admin'];
$routes['cnam-valider-beneficiaire'] = ['BeneficiaireController', 'traiterValidation', ['POST'], 'admin'];
$routes['cnam-prise-en-charge'] = ['DemandeRemboursementController', 'prendreEnCharge', ['POST'], 'admin'];
$routes['cnam-decision'] = ['DemandeRemboursementController', 'decision', ['POST'], 'admin'];
$routes['cnam-versement'] = ['DemandeRemboursementController', 'versement', ['POST'], 'admin'];
// Lien CNAM -> Poste : barème du calcul automatique et mandats postaux de remboursement.
require_once __DIR__ . '/Controllers/CnamCalculController.php';
require_once __DIR__ . '/Controllers/MandatPostalController.php';
$routes['admin-bareme-cnam'] = ['CnamCalculController', 'adminBareme', ['GET', 'POST'], 'admin'];
$routes['admin-mandats-cnam'] = ['MandatPostalController', 'adminListe', ['GET'], 'admin'];
$routes['mandat-action'] = ['MandatPostalController', 'action', ['POST'], 'admin'];

// Module Transport (Ranim Aissa) : lignes, stations et horaires.
require_once __DIR__ . '/Controllers/LigneTransportController.php';
require_once __DIR__ . '/Controllers/StationController.php';
require_once __DIR__ . '/Controllers/HoraireController.php';
$routes['lignes-transport'] = ['LigneTransportController', 'listFront', ['GET']];
$routes['stations-transport'] = ['StationController', 'listFront', ['GET']];
$routes['carte-transport'] = ['StationController', 'carteFront', ['GET'], 'public'];
foreach (['ligne' => ['LigneTransportController', 'admin-lignes'],
          'station' => ['StationController', 'admin-stations'],
          'horaire' => ['HoraireController', 'admin-horaires']] as $entite => $module) {
    $routes[$module[1]] = [$module[0], 'listBack', ['GET'], 'admin'];
    $routes['admin-' . $entite . '-add'] = [$module[0], 'addBack', ['GET', 'POST'], 'admin'];
    $routes['admin-' . $entite . '-update'] = [$module[0], 'updateBack', ['GET', 'POST'], 'admin'];
    $routes['admin-' . $entite . '-delete'] = [$module[0], 'deleteBack', ['POST'], 'admin'];
}
// Abonnements Transport payés dans un bureau de poste (lien Transport -> Poste).
require_once __DIR__ . '/Controllers/AbonnementTransportController.php';
$routes['abonnements-transport'] = ['AbonnementTransportController', 'mesAbonnements', ['GET'], ['citoyen']];
$routes['abonnement-transport-nouveau'] = ['AbonnementTransportController', 'nouveau', ['GET', 'POST'], ['citoyen']];
$routes['abonnement-transport'] = ['AbonnementTransportController', 'detail', ['GET'], ['citoyen']];
$routes['abonnement-transport-annuler'] = ['AbonnementTransportController', 'annuler', ['POST'], ['citoyen']];
$routes['admin-abonnements'] = ['AbonnementTransportController', 'listBack', ['GET'], 'admin'];
$routes['admin-abonnement-paiement'] = ['AbonnementTransportController', 'paiementBack', ['GET', 'POST'], 'admin'];
$routes['admin-abonnement-annuler'] = ['AbonnementTransportController', 'annulerBack', ['POST'], 'admin'];
$routes['admin-abonnement-delete'] = ['AbonnementTransportController', 'deleteBack', ['POST'], 'admin'];
// Position des bureaux de poste sur la carte du Transport (la table bureau_postal du module Poste est seulement lue).
require_once __DIR__ . '/Controllers/PositionBureauController.php';
$routes['admin-bureaux-carte'] = ['PositionBureauController', 'listBack', ['GET'], 'admin'];
$routes['admin-bureau-position'] = ['PositionBureauController', 'positionBack', ['GET', 'POST'], 'admin'];
$routes['admin-bureau-position-delete'] = ['PositionBureauController', 'deleteBack', ['POST'], 'admin'];

// Module Municipalité : démarches citoyennes, suivi, paiement et habilitations métiers.
require_once __DIR__ . '/Controllers/MunicipaliteModuleController.php';
require_once __DIR__ . '/Controllers/PaiementMunicipalFinancesController.php';
$routes['municipalite-services'] = ['MunicipaliteModuleController', 'services', ['GET'], ['citoyen','admin']];
$routes['municipalite-rendez-vous'] = ['MunicipaliteModuleController', 'rendezVous', ['GET'], ['citoyen','admin']];
$routes['municipalite-documents'] = ['MunicipaliteModuleController', 'documents', ['GET'], ['citoyen','admin']];
$routes['municipalite-demande'] = ['MunicipaliteModuleController', 'nouveau', ['GET'], ['citoyen','admin']];
$routes['municipalite-enregistrer'] = ['MunicipaliteModuleController', 'enregistrer', ['POST'], ['citoyen','admin']];
$routes['municipalite-suivi'] = ['MunicipaliteModuleController', 'suivi', ['GET'], ['citoyen','admin']];
$routes['municipalite-recu-pdf'] = ['MunicipaliteModuleController', 'recuPdf', ['GET'], ['citoyen','admin']];
$routes['municipalite-konnect-webhook'] = ['MunicipaliteModuleController', 'webhookKonnect', ['GET'], 'public'];
$routes['municipalite-recu'] = ['MunicipaliteModuleController', 'recu', ['GET'], ['citoyen','admin']];
$routes['municipalite-payer'] = ['MunicipaliteModuleController', 'payer', ['POST'], ['citoyen','admin']];
$routes['municipalite-paiement-demo'] = ['MunicipaliteModuleController', 'payerDemo', ['POST'], ['citoyen','admin']];
$routes['municipalite-paiement-retour'] = ['MunicipaliteModuleController', 'retourPaiement', ['GET'], ['citoyen','admin']];
$routes['admin-services-municipaux'] = ['MunicipaliteModuleController', 'servicesAdmin', ['GET'], 'admin'];
$routes['admin-services'] = ['MunicipaliteModuleController', 'servicesAdmin', ['GET'], 'admin'];
$routes['admin-municipalite-service-save'] = ['MunicipaliteModuleController', 'enregistrerServiceAdmin', ['POST'], 'admin'];
$routes['admin-municipalite-service-gerer'] = ['MunicipaliteModuleController', 'gererServiceAdmin', ['POST'], 'admin'];
$routes['admin-municipalite-statistiques'] = ['MunicipaliteModuleController', 'statistiquesAdmin', ['GET'], 'admin'];
$routes['admin-demandes-municipales'] = ['MunicipaliteModuleController', 'demandesAdmin', ['GET'], 'admin'];
$routes['admin-municipalite-relations-cnam'] = ['MunicipaliteModuleController', 'relationsCNAMAdmin', ['GET'], 'admin'];
$routes['admin-municipalite-relations-finances'] = ['MunicipaliteModuleController', 'relationsFinancesAdmin', ['GET'], 'admin'];
$routes['admin-paiements-municipalite'] = ['PaiementMunicipalFinancesController', 'adminListe', ['GET','POST'], 'admin'];
$routes['admin-demande-municipale-statut'] = ['MunicipaliteModuleController', 'statutAdmin', ['POST'], 'admin'];
// Accès des agents municipaux : page conservée dans son propre contrôleur (utilisée par « Questions Aslema »).
require_once __DIR__ . '/Controllers/MunicipaliteAgentsController.php';
$routes['admin-municipalite-agents'] = ['MunicipaliteAgentsController', 'agentsMunicipalite', ['GET'], 'admin'];

// Assistant Aslema : questions, réponses et avis. « aslema-contexte » est réservé à n8n (jeton signé).
require_once __DIR__ . '/Controllers/ChatbotController.php';
$routes['aslema-question'] = ['ChatbotController', 'question', ['POST'], 'public'];
$routes['aslema-reponse'] = ['ChatbotController', 'reponse', ['POST'], 'public'];
$routes['aslema-avis'] = ['ChatbotController', 'avis', ['POST'], 'public'];
$routes['aslema-contexte'] = ['ChatbotController', 'contexte', ['GET'], 'public'];
// Transfert à un agent et nouvelles du citoyen : réservés au citoyen connecté, vérifié dans le contrôleur.
$routes['aslema-agent'] = ['ChatbotController', 'agent', ['POST'], 'public'];
$routes['aslema-nouveautes'] = ['ChatbotController', 'nouveautes', ['POST'], 'public'];
$routes['aslema-lues'] = ['ChatbotController', 'lues', ['POST'], 'public'];
// Conversation des dernières 24 heures du citoyen connecté (vide pour un visiteur).
$routes['aslema-historique'] = ['ChatbotController', 'historique', ['POST'], 'public'];
require_once __DIR__ . '/Controllers/AslemaQualiteController.php';
$routes['admin-aslema'] = ['AslemaQualiteController', 'index', ['GET'], 'admin'];
$routes['admin-aslema-agents'] = ['AslemaQualiteController', 'agents', ['GET'], ['agent', 'admin']];
$routes['admin-aslema-repondre'] = ['AslemaQualiteController', 'repondre', ['POST'], ['agent', 'admin']];
$routes['admin-aslema-rapport'] = ['AslemaQualiteController', 'rapport', ['GET'], 'admin'];

// Services au guichet et documents du citoyen.
require_once __DIR__ . '/Controllers/TicketPostalController.php';
require_once __DIR__ . '/Controllers/RendezVousPostalController.php';
require_once __DIR__ . '/Controllers/PortefeuillePostalController.php';
$routes['file-poste'] = ['TicketPostalController', 'citoyen', ['GET', 'POST'], ['citoyen']];
$routes['file-poste-etat'] = ['TicketPostalController', 'etat', ['GET'], ['citoyen']];
$routes['admin-file-poste'] = ['TicketPostalController', 'admin', ['GET', 'POST'], 'admin'];
$routes['rendez-vous-poste'] = ['RendezVousPostalController', 'citoyen', ['GET', 'POST'], ['citoyen']];
$routes['admin-rendez-vous-poste'] = ['RendezVousPostalController', 'admin', ['GET', 'POST'], 'admin'];
$routes['portefeuille-poste'] = ['PortefeuillePostalController', 'citoyen', ['GET'], ['citoyen']];

// Politique globale : chaque route doit déclarer qui peut l'utiliser.
$routesPubliques = [
    'signup', 'inscription', 'register', 'login', 'connexion',
    'google-start', 'google-callback',
    'home', 'administrations', 'module', 'lang', 'aide', 'projet', 'confidentialite',
    'bureaux-poste', 'bureaux', 'suivi-colis', 'suivi', 'suiviColis',
    'lignes-transport', 'stations-transport',
];
$routesAuthentifiees = [
    'profile', 'profil', 'logout', 'deconnexion',
    'declarer-propriete', 'modifier-propriete', 'supprimer-propriete', 'payer-impot', 'mes-recus', 'recu-impot',
    'declarer-envoi', 'declarerEnvoi', 'envoi', 'mes-colis', 'mesColis', 'historique',
    'modifier-colis', 'supprimer-colis',
];

foreach ($routes as $nomRoute => &$route) {
    if (isset($route[3])) {
        continue;
    }

    if (in_array($nomRoute, $routesPubliques, true)) {
        $route[3] = 'public';
    } elseif (in_array($nomRoute, $routesAuthentifiees, true)) {
        // Ces fonctions exigeaient déjà une session dans leurs contrôleurs.
        $route[3] = 'authenticated';
    } elseif ($nomRoute === 'dashboard' || str_starts_with($nomRoute, 'admin-')) {
        $route[3] = 'admin';
    } else {
        throw new LogicException('Politique d’accès manquante pour la route : ' . $nomRoute);
    }
}
unset($route);
