<?php
/**
 * Vercel Serverless Entry Point - Yunda Fashion POS & Inventory System
 */

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Layani file gambar statis di /public/uploads/ dari bundle serverless Vercel
if (str_starts_with($requestPath, '/public/uploads/')) {
    $uploadsRoot = realpath(dirname(__DIR__) . '/public/uploads');
    $relativePath = substr($requestPath, strlen('/public/uploads/'));
    $relativePath = ltrim(rawurldecode($relativePath), '/\\');
    $candidate = $uploadsRoot ? realpath($uploadsRoot . DIRECTORY_SEPARATOR . $relativePath) : false;

    $mimeMap = [
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png'  => 'image/png',
        'webp' => 'image/webp',
    ];

    if ($uploadsRoot && $candidate && str_starts_with($candidate, $uploadsRoot . DIRECTORY_SEPARATOR) && is_file($candidate)) {
        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        if (isset($mimeMap[$ext])) {
            header('Content-Type: ' . $mimeMap[$ext]);
            header('Content-Length: ' . filesize($candidate));
            header('Cache-Control: public, max-age=86400, s-maxage=86400');
            readfile($candidate);
            exit;
        }
    }

    http_response_code(404);
    exit;
}

$router = require_once dirname(__DIR__) . '/app/bootstrap.php';
$router->dispatch();
