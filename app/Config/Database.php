<?php
namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    private static string $host = '127.0.0.1';
    private static string $port = '3306';
    private static string $dbName = 'yundafashion';
    private static string $username = 'root';
    private static string $password = '';
    private static string $charset = 'utf8mb4';

    private static function env(string $key, string $default = ''): string
    {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        return ($val !== false && $val !== null && $val !== '') ? (string)$val : $default;
    }

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $isVercel = self::env('VERCEL') !== '';
            $host = self::env('DB_HOST', self::$host);
            $port = self::env('DB_PORT', self::$port);
            $dbName = self::env('DB_NAME', self::$dbName);
            $username = self::env('DB_USER', self::$username);
            $password = self::env('DB_PASS', self::$password);
            $sslCa = self::env('DB_SSL_CA');

            if ($isVercel && self::env('DB_HOST') === '') {
                die("Konfigurasi Database Vercel Belum Diisi: Atur Environment Variables DB_HOST, DB_PORT, DB_NAME, DB_USER, dan DB_PASS pada Project Settings Vercel.");
            }

            $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=" . self::$charset;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            if ($sslCa !== '' && defined('PDO::MYSQL_ATTR_SSL_CA')) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
            }

            try {
                self::$instance = new PDO($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                die("Koneksi Basis Data Gagal: " . htmlspecialchars($e->getMessage()));
            }
        }

        return self::$instance;
    }

    public static function beginTransaction(): bool
    {
        return self::getConnection()->beginTransaction();
    }

    public static function commit(): bool
    {
        return self::getConnection()->commit();
    }

    public static function rollBack(): bool
    {
        return self::getConnection()->rollBack();
    }
}
