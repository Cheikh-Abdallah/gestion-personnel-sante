<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\AffectationController;
use App\Controllers\DashboardController;
use App\Controllers\PresenceController;
use App\Controllers\CongeController;
use App\Controllers\PlanningController;
use App\Controllers\GardeController;
use App\Controllers\RapportController;
use App\Controllers\UtilisateurController;
use App\Controllers\ParametreController;
use App\Controllers\ImportController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\GuestMiddleware;
use App\Core\Router;

/** @var Router $router */

// ===== Routes publiques =====
$router->get('/login',  [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
$router->post('/login', [AuthController::class, 'login'],     [GuestMiddleware::class, CsrfMiddleware::class]);
$router->post('/logout',[AuthController::class, 'logout'],    [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/logout', [AuthController::class, 'logout'],    [AuthMiddleware::class]);

// ===== Tableau de bord =====
$router->get('/dashboard', [DashboardController::class, 'index'], [AuthMiddleware::class]);

// ===== Affectations =====
$router->get('/affectations', [AffectationController::class, 'index'], [AuthMiddleware::class]);
$router->get('/affectations/create', [AffectationController::class, 'create'], [AuthMiddleware::class]);
$router->post('/affectations', [AffectationController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/affectations/{id}/cancel', [AffectationController::class, 'cancel'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ===== Présences =====
$router->get('/presences', [PresenceController::class, 'index'], [AuthMiddleware::class]);
$router->get('/presences/create', [PresenceController::class, 'create'], [AuthMiddleware::class]);
$router->post('/presences', [PresenceController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/presences/{id}/edit', [PresenceController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/presences/{id}', [PresenceController::class, 'update'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ===== Congés =====
$router->get('/conges', [CongeController::class, 'index'], [AuthMiddleware::class]);
$router->get('/conges/create', [CongeController::class, 'create'], [AuthMiddleware::class]);
$router->post('/conges', [CongeController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/conges/{id}/approve', [CongeController::class, 'approve'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/conges/{id}/reject', [CongeController::class, 'reject'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/conges/{id}/cancel', [CongeController::class, 'cancel'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/conges/{id}/justificatif', [CongeController::class, 'downloadAttachment'], [AuthMiddleware::class]);
$router->get('/conges/soldes', [CongeController::class, 'balances'], [AuthMiddleware::class]);
$router->post('/conges/soldes', [CongeController::class, 'saveBalance'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ===== Plannings =====
$router->get('/plannings', [PlanningController::class, 'index'], [AuthMiddleware::class]);
$router->get('/plannings/create', [PlanningController::class, 'create'], [AuthMiddleware::class]);
$router->post('/plannings', [PlanningController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/plannings/{id}/edit', [PlanningController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/plannings/{id}', [PlanningController::class, 'update'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/plannings/{id}/delete', [PlanningController::class, 'delete'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ===== Gardes =====
$router->get('/gardes', [GardeController::class, 'index'], [AuthMiddleware::class]);
$router->get('/gardes/create', [GardeController::class, 'create'], [AuthMiddleware::class]);
$router->post('/gardes', [GardeController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/gardes/{id}/edit', [GardeController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/gardes/{id}', [GardeController::class, 'update'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/gardes/{id}/status', [GardeController::class, 'updateStatus'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ===== Rapports =====
$router->get('/rapports', [RapportController::class, 'index'], [AuthMiddleware::class]);
$router->get('/rapports/export', [RapportController::class, 'exportCsv'], [AuthMiddleware::class]);

// ===== Utilisateurs =====
$router->get('/utilisateurs', [UtilisateurController::class, 'index'], [AuthMiddleware::class]);
$router->get('/utilisateurs/create', [UtilisateurController::class, 'create'], [AuthMiddleware::class]);
$router->post('/utilisateurs', [UtilisateurController::class, 'store'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/utilisateurs/{id}/edit', [UtilisateurController::class, 'edit'], [AuthMiddleware::class]);
$router->post('/utilisateurs/{id}', [UtilisateurController::class, 'update'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ===== Paramètres =====
$router->get('/parametres', [ParametreController::class, 'index'], [AuthMiddleware::class]);
$router->post('/parametres', [ParametreController::class, 'saveGeneral'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/parametres/jours-feries/create', [ParametreController::class, 'createHoliday'], [AuthMiddleware::class]);
$router->post('/parametres/jours-feries', [ParametreController::class, 'storeHoliday'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/parametres/jours-feries/{id}/edit', [ParametreController::class, 'editHoliday'], [AuthMiddleware::class]);
$router->post('/parametres/jours-feries/{id}', [ParametreController::class, 'updateHoliday'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/parametres/jours-feries/{id}/delete', [ParametreController::class, 'deleteHoliday'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ===== Import Excel =====
$router->get('/imports', [ImportController::class, 'index'], [AuthMiddleware::class]);
$router->get('/imports/{module}', [ImportController::class, 'showModule'], [AuthMiddleware::class]);
$router->get('/imports/{module}/modele', [ImportController::class, 'downloadTemplate'], [AuthMiddleware::class]);
$router->post('/imports/{module}/preview', [ImportController::class, 'preview'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/imports/{module}/commit', [ImportController::class, 'commit'], [AuthMiddleware::class, CsrfMiddleware::class]);

// ===== Redirection racine =====
$router->get('/', function () {
    if (\App\Core\Auth::check()) {
        \App\Core\Response::redirect('/dashboard');
    }
    \App\Core\Response::redirect('/login');
});

use App\Controllers\ServiceController;

// ===== Services =====
$router->get('/services',              [ServiceController::class, 'index'],    [AuthMiddleware::class]);
$router->get('/services/create',       [ServiceController::class, 'create'],   [AuthMiddleware::class]);
$router->post('/services',             [ServiceController::class, 'store'],    [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/services/{id}',         [ServiceController::class, 'show'],     [AuthMiddleware::class]);
$router->get('/services/{id}/edit',    [ServiceController::class, 'edit'],     [AuthMiddleware::class]);
$router->post('/services/{id}',        [ServiceController::class, 'update'],   [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/services/{id}/archive',    [ServiceController::class, 'archive'],    [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/services/{id}/reactivate', [ServiceController::class, 'reactivate'], [AuthMiddleware::class, CsrfMiddleware::class]);


use App\Controllers\FonctionController;

// ===== Fonctions & Catégories =====
$router->get('/fonctions',                [FonctionController::class, 'index'],              [AuthMiddleware::class]);

// Catégories
$router->get('/fonctions/categories/create',      [FonctionController::class, 'createCategorie'], [AuthMiddleware::class]);
$router->post('/fonctions/categories',            [FonctionController::class, 'storeCategorie'],  [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/fonctions/categories/{id}/edit',   [FonctionController::class, 'editCategorie'],   [AuthMiddleware::class]);
$router->post('/fonctions/categories/{id}',       [FonctionController::class, 'updateCategorie'], [AuthMiddleware::class, CsrfMiddleware::class]);

// Fonctions
$router->get('/fonctions/fonctions/create',       [FonctionController::class, 'createFonction'],  [AuthMiddleware::class]);
$router->post('/fonctions/fonctions',             [FonctionController::class, 'storeFonction'],   [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/fonctions/fonctions/{id}/edit',    [FonctionController::class, 'editFonction'],    [AuthMiddleware::class]);
$router->post('/fonctions/fonctions/{id}',        [FonctionController::class, 'updateFonction'],  [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/fonctions/fonctions/{id}/archive',    [FonctionController::class, 'archiveFonction'],    [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/fonctions/fonctions/{id}/reactivate', [FonctionController::class, 'reactivateFonction'], [AuthMiddleware::class, CsrfMiddleware::class]);


use App\Controllers\AgentController;

// ===== Agents =====
$router->get('/agents',                  [AgentController::class, 'index'],      [AuthMiddleware::class]);
$router->get('/agents/create',           [AgentController::class, 'create'],     [AuthMiddleware::class]);
$router->post('/agents',                 [AgentController::class, 'store'],      [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/agents/{id}',             [AgentController::class, 'show'],       [AuthMiddleware::class]);
$router->get('/agents/{id}/edit',        [AgentController::class, 'edit'],       [AuthMiddleware::class]);
$router->post('/agents/{id}',            [AgentController::class, 'update'],     [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/agents/{id}/archive',    [AgentController::class, 'archive'],    [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/agents/{id}/reactivate', [AgentController::class, 'reactivate'], [AuthMiddleware::class, CsrfMiddleware::class]);


// Agents — documents & exports
$router->post('/agents/{id}/documents',              [AgentController::class, 'uploadDocument'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->post('/agents/{id}/documents/{docId}/delete',[AgentController::class, 'deleteDocument'], [AuthMiddleware::class, CsrfMiddleware::class]);
$router->get('/agents/{id}/export/pdf',              [AgentController::class, 'exportPdf'],      [AuthMiddleware::class]);
$router->get('/agents/export/excel',                 [AgentController::class, 'exportExcel'],    [AuthMiddleware::class]);