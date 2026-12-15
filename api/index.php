<?php
/**
 * Vercel Serverless Entry Point - Yunda Fashion POS & Inventory System
 */

$router = require_once dirname(__DIR__) . '/app/bootstrap.php';
$router->dispatch();

