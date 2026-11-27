<?php
declare(strict_types=1);

// ============================================
// GESTION RH SANTE — Front Controller
// ============================================

use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;

// ----- Autoload Composer -----
$vendorAutoload = dirname(__DIR__) . '/vendor/autoload.php';
if (!is_file($vendorAutoload)) {
    http_response_code(500);
    die('Erreur : exécutez "composer install" avant de démarrer l\'application.');
}
require $vendorAutoload;

// ----- Chargement du .env -----
if (is_file(dirname(__DIR__) . '/.env')) {
    Dotenv\Dotenv::createImmutable(dirname(__DIR__))->safeLoad();
}

// ----- Configuration globale -----
$config = require dirname(__DIR__) . '/config/app.php';

date_default_timezone_set($config['timezone']);
setlocale(LC_TIME, 'fr_FR.UTF-8', 'fr_FR', 'fr');
mb_internal_encoding('UTF-8');

// ----- Gestion des erreurs -----
ini_set('display_errors', $config['debug'] ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/storage/logs/php-error.log');
error_reporting(E_ALL);

if ($config['debug']) {
    ini_set('display_errors', '1');
}

// ----- En-têtes de sécurité HTTP -----
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header("Content-Security-Policy: default-src 'self'; "
    . "img-src 'self' data: https:; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; "
    . "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net; "
    . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
    . "connect-src 'self'");

// ----- Démarrage de session -----
Session::start($config['session']);

// ----- Dispatch -----
try {
    \App\Models\Affectation::activateDue();

    $router = new Router();
    require dirname(__DIR__) . '/routes/web.php';

    $request = new Request();
    $router->dispatch($request);
} catch (\Throwable $e) {
    if ($config['debug']) {
        http_response_code(500);
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        error_log((string) $e);
        Response::abort(500, 'Une erreur interne est survenue.');
    }
}