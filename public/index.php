<?php

require_once __DIR__ . '/../vendor/autoload.php';

// =============================================
// CHARGEMENT DU SERVICE DE TRADUCTION
// =============================================
require_once __DIR__ . '/../src/Services/TranslationService.php';

// Définition de la fonction globale __t()
if (!function_exists('__t')) {
    function __t(string $key, array $params = []): string {
        return \App\Services\TranslationService::getInstance()->t($key, $params);
    }
}

use App\Core\Router;

session_start();

$router = new Router();

// =============================================
// ROUTES PUBLIQUES
// =============================================
$router->add('GET', '/login', ['AuthController', 'formulaire']);
$router->add('POST', '/login', ['AuthController', 'login']);
$router->add('GET', '/logout', ['AuthController', 'logout']); 
$router->add('POST', '/logout', ['AuthController', 'logout']);
$router->add('GET', '/me', ['AuthController', 'me']);

// =============================================
// ROUTES PROTÉGÉES (AUTH)
// =============================================

// Dashboard
$router->add('GET', '/dashboard', ['DashboardController', 'index'], 'auth');

// =============================================
// GESTION DES UTILISATEURS
// =============================================
// Vues
$router->add('GET', '/utilisateurs', ['UtilisateurController', 'index'], 'auth');
$router->add('GET', '/utilisateurs/creer', ['UtilisateurController', 'create'], 'auth');
$router->add('GET', '/utilisateurs/{id}/modifier', ['UtilisateurController', 'edit'], 'auth');
// API
$router->add('GET', '/api/utilisateurs', ['UtilisateurController', 'listJson'], 'auth');
$router->add('POST', '/api/utilisateurs', ['UtilisateurController', 'store'], 'auth');
$router->add('PUT', '/api/utilisateurs/{id}', ['UtilisateurController', 'update'], 'auth');
$router->add('DELETE', '/api/utilisateurs/{id}', ['UtilisateurController', 'delete'], 'auth');

// =============================================
// GESTION DES GROUPES
// =============================================
// Vues
$router->add('GET', '/groupes', ['GroupeController', 'index'], 'auth');
$router->add('GET', '/groupes/creer', ['GroupeController', 'create'], 'auth');
$router->add('GET', '/groupes/{id}/modifier', ['GroupeController', 'edit'], 'auth');
// API
$router->add('GET', '/api/groupes', ['GroupeController', 'listJson'], 'auth');
$router->add('POST', '/api/groupes', ['GroupeController', 'store'], 'auth');
$router->add('PUT', '/api/groupes/{id}', ['GroupeController', 'update'], 'auth');
$router->add('DELETE', '/api/groupes/{id}', ['GroupeController', 'delete'], 'auth');

// =============================================
// API : Calcul des rétributions (existant)
// =============================================
$router->add('GET', '/api/groupes/{id}/calculer-retributions', ['RetributionController', 'calculer'], 'auth');


// Gestion des membres (adhésions)
$router->add('GET', '/groupes/{id}/membres', ['AdhesionController', 'index'], 'auth');
$router->add('GET', '/groupes/{id}/membres/ajouter', ['AdhesionController', 'create'], 'auth');
$router->add('GET', '/groupes/{id}/membres/{adhesionId}/modifier', ['AdhesionController', 'edit'], 'auth');

// API Adhésions
$router->add('GET', '/api/groupes/{id}/membres', ['AdhesionController', 'listJson'], 'auth');
$router->add('GET', '/api/groupes/{id}/utilisateurs-disponibles', ['AdhesionController', 'getAvailableUsers'], 'auth');
$router->add('POST', '/api/groupes/{id}/membres', ['AdhesionController', 'store'], 'auth');
$router->add('PUT', '/api/adhesions/{id}', ['AdhesionController', 'update'], 'auth');
$router->add('DELETE', '/api/adhesions/{id}', ['AdhesionController', 'delete'], 'auth');
$router->add('GET', '/membres', ['AdhesionController', 'selection'], 'auth');

// Gestion des cotisations
$router->add('GET', '/groupes/{id}/cotisations', ['CotisationController', 'index'], 'auth');
$router->add('GET', '/groupes/{id}/cotisations/ajouter', ['CotisationController', 'create'], 'auth');
$router->add('GET', '/groupes/{id}/cotisations/{cotisationId}/modifier', ['CotisationController', 'edit'], 'auth');
$router->add('GET', '/groupes/{id}/cotisations/suivi', ['CotisationController', 'suivi'], 'auth');

// API Cotisations
$router->add('GET', '/api/groupes/{id}/cotisations', ['CotisationController', 'listJson'], 'auth');
$router->add('GET', '/api/groupes/{id}/cotisations/cycles', ['CotisationController', 'getCycles'], 'auth');
$router->add('POST', '/api/groupes/{id}/cotisations', ['CotisationController', 'store'], 'auth');
$router->add('PUT', '/api/cotisations/{id}', ['CotisationController', 'update'], 'auth');
$router->add('DELETE', '/api/cotisations/{id}', ['CotisationController', 'delete'], 'auth');

// =============================================
// GESTION DES RÉTRIBUTIONS
// =============================================
$router->add('GET', '/groupes/{id}/retributions', ['RetributionController', 'index'], 'auth');
$router->add('GET', '/api/groupes/{id}/retributions', ['RetributionController', 'listJson'], 'auth');
$router->add('GET', '/api/groupes/{id}/calculer-retributions', ['RetributionController', 'calculer'], 'auth');
$router->add('POST', '/api/retributions/{id}/payer', ['RetributionController', 'payer'], 'auth');
$router->add('DELETE', '/api/retributions/{id}', ['RetributionController', 'delete'], 'auth');



// =============================================
// EXPORTS
// =============================================
// PDF
$router->add('GET', '/api/export/pdf/membre/{id}', ['ExportController', 'exportMembreReleve'], 'auth');
$router->add('GET', '/api/export/pdf/cotisations/{groupeId}', ['ExportController', 'exportCotisationsPdf'], 'auth');
$router->add('GET', '/api/export/pdf/retributions/{groupeId}', ['ExportController', 'exportRetributionsPdf'], 'auth');
$router->add('GET', '/api/export/pdf/dettes/{groupeId}', ['ExportController', 'exportDettesPdf'], 'auth');


// Excel
$router->add('GET', '/api/export/excel/membres/{groupeId}', ['ExportController', 'exportMembresExcel'], 'auth');
$router->add('GET', '/api/export/excel/cotisations/{groupeId}', ['ExportController', 'exportCotisationsExcel'], 'auth');
$router->add('GET', '/api/export/excel/retributions/{groupeId}', ['ExportController', 'exportRetributionsExcel'], 'auth');
$router->add('GET', '/api/export/excel/caisse/{groupeId}', ['ExportController', 'exportCaisseExcel'], 'auth');



// =============================================
// GESTION DES NOTIFICATIONS
// =============================================
$router->add('GET', '/notifications', ['NotificationController', 'index'], 'auth');
$router->add('GET', '/api/notifications', ['NotificationController', 'listJson'], 'auth');
$router->add('GET', '/api/notifications/latest', ['NotificationController', 'latestJson'], 'auth');
$router->add('GET', '/api/notifications/count', ['NotificationController', 'countJson'], 'auth');
$router->add('POST', '/api/notifications/{id}/read', ['NotificationController', 'markAsRead'], 'auth');
$router->add('POST', '/api/notifications/read-all', ['NotificationController', 'markAllAsRead'], 'auth');


// =============================================
// ESPACE MEMBRE
// =============================================
$router->add('GET', '/mon-releve', ['MembreController', 'releve'], 'auth');


// =============================================
// MULTILINGUE
// =============================================
$router->add('GET', '/api/lang/switch/{lang}', ['LangController', 'switch'], 'auth');


// =============================================
// GESTION DES ORGANISATIONS
// =============================================
$router->add('GET', '/organisations', ['OrganisationController', 'index'], 'auth');
$router->add('GET', '/organisations/creer', ['OrganisationController', 'create'], 'auth');
$router->add('GET', '/organisations/{id}/modifier', ['OrganisationController', 'edit'], 'auth');
$router->add('POST', '/api/organisations', ['OrganisationController', 'store'], 'auth');
$router->add('PUT', '/api/organisations/{id}', ['OrganisationController', 'update'], 'auth');
$router->add('DELETE', '/api/organisations/{id}', ['OrganisationController', 'delete'], 'auth');

// REDIRECTION RACINE
// =============================================
$requestUri = $_SERVER['REQUEST_URI'];
if ($requestUri === '/' || $requestUri === '/index.php') {
    header('Location: ' . (isset($_SESSION['user_id']) ? '/dashboard' : '/login'));
    exit;
}

// =============================================
// EXÉCUTION
// =============================================
if (isset($_GET['url'])) {
    $requestUri = '/' . $_GET['url'];
}

$router->dispatch($requestUri, $_SERVER['REQUEST_METHOD']);

