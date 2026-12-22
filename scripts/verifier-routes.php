<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$racine = dirname(__DIR__);
require_once $racine . '/config.php';
require_once $racine . '/app/poste.php';
require_once $racine . '/app/security.php';
require_once $racine . '/app/i18n.php';
require_once $racine . '/app/Controllers/Controller.php';
require_once $racine . '/app/Controllers/CitoyenController.php';
require_once $racine . '/app/Controllers/HomeController.php';
require_once $racine . '/app/Controllers/PagesController.php';
require_once $racine . '/app/Controllers/DashboardController.php';
require $racine . '/app/routes.php';
$erreurs = 0;
foreach ($routes as $page => $route) {
    [$classe, $methode] = $route;
    if (!class_exists($classe) || !method_exists($classe, $methode)
        || !(new ReflectionMethod($classe, $methode))->isPublic()) {
        echo "Route invalide : $page → $classe::$methode\n";
        $erreurs++;
    }
}
echo count($routes) . " routes vérifiées, $erreurs erreur(s).\n";
exit($erreurs ? 1 : 0);
