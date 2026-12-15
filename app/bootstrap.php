<?php
/**
 * Bootstrap Application Yunda Fashion POS & Inventory System
 */

date_default_timezone_set('Asia/Jakarta');
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    $isVercel = ($_ENV['VERCEL'] ?? $_SERVER['VERCEL'] ?? getenv('VERCEL')) !== false
        && ($_ENV['VERCEL'] ?? $_SERVER['VERCEL'] ?? getenv('VERCEL')) !== '';

    if ($isVercel) {
        require_once __DIR__ . '/Core/CookieSessionHandler.php';
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $secret = (string)($_ENV['SESSION_SECRET'] ?? $_SERVER['SESSION_SECRET'] ?? getenv('SESSION_SECRET') ?: '');
        if ($secret === '') {
            $secret = (string)($_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '')
                . '|' . (string)($_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: '')
                . '|' . (string)($_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: '')
                . '|yf_vercel_sess_v1';
        }
        ob_start();
        $handler = new \App\Core\CookieSessionHandler($secret, $isHttps);
        session_set_save_handler($handler, true);
        register_shutdown_function(function () {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            while (ob_get_level() > 0) {
                ob_end_flush();
            }
        });
    }

    session_start();
}

// Autoloader untuk namespace App\
spl_autoload_register(function ($class) {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// Instance Router
$router = new \App\Core\Router();

// Muat Rute
require_once __DIR__ . '/routes.php';

return $router;
