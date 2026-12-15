<?php
namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;
    private static string $driver = 'mysql';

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
            $dbUrl = self::env('DATABASE_URL', self::env('POSTGRES_URL', self::env('SUPABASE_DB_URL', self::env('POSTGRES_URL_NON_POOLING'))));

            if ($dbUrl !== '') {
                self::$instance = self::createConnectionFromUrl($dbUrl);
                return self::$instance;
            }

            $host = self::env('DB_HOST', self::$host);
            $port = self::env('DB_PORT', self::$port);
            $dbName = self::env('DB_NAME', self::$dbName);
            $username = self::env('DB_USER', self::$username);
            $password = self::env('DB_PASS', self::$password);
            $sslCa = self::env('DB_SSL_CA');
            $requestedDriver = strtolower(self::env('DB_DRIVER'));

            $hasExplicitHost = self::env('DB_HOST') !== '';
            if ($isVercel && !$hasExplicitHost) {
                self::$instance = self::createSqliteConnection();
                return self::$instance;
            }

            $isPgsql = $requestedDriver === 'pgsql'
                || str_contains($host, 'supabase.')
                || $port === '5432'
                || $port === '6543';

            if ($isPgsql) {
                self::$instance = self::createPgsqlConnection(
                    $host,
                    $port !== '3306' ? $port : '5432',
                    $dbName,
                    $username,
                    $password,
                    self::env('DB_SSLMODE', 'require')
                );
                return self::$instance;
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
                self::$driver = 'mysql';
                self::$instance = new PDO($dsn, $username, $password, $options);
            } catch (PDOException $e) {
                die("Koneksi Basis Data Gagal: " . htmlspecialchars($e->getMessage()));
            }
        }

        return self::$instance;
    }

    public static function isSqlite(): bool
    {
        self::getConnection();
        return self::$driver === 'sqlite';
    }

    public static function isPgsql(): bool
    {
        self::getConnection();
        return self::$driver === 'pgsql';
    }

    private static function createConnectionFromUrl(string $url): PDO
    {
        $parts = parse_url($url);
        if (!$parts || empty($parts['host'])) {
            die("Format URL Database tidak valid.");
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'];
        $dbName = ltrim($parts['path'] ?? '/postgres', '/');
        $username = isset($parts['user']) ? rawurldecode($parts['user']) : '';
        $password = isset($parts['pass']) ? rawurldecode($parts['pass']) : '';
        parse_str($parts['query'] ?? '', $query);

        if (str_starts_with($scheme, 'postgres')) {
            $port = (string)($parts['port'] ?? '5432');
            $sslMode = (string)($query['sslmode'] ?? 'require');
            return self::createPgsqlConnection($host, $port, $dbName, $username, $password, $sslMode);
        }

        $port = (string)($parts['port'] ?? '3306');
        $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=" . self::$charset;
        try {
            self::$driver = 'mysql';
            return new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die("Koneksi Basis Data Gagal: " . htmlspecialchars($e->getMessage()));
        }
    }

    private static function createPgsqlConnection(
        string $host,
        string $port,
        string $dbName,
        string $username,
        string $password,
        string $sslMode = 'require'
    ): PDO {
        $dsn = "pgsql:host={$host};port={$port};dbname={$dbName};sslmode={$sslMode}";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Emulate prepares agar aman untuk Supabase Transaction Pooler (port 6543) & Session Pooler (5432)
            PDO::ATTR_EMULATE_PREPARES   => true,
        ];

        try {
            $pdo = new PDO($dsn, $username, $password, $options);
            $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
            self::$driver = 'pgsql';
            return $pdo;
        } catch (PDOException $e) {
            die("Koneksi Supabase PostgreSQL Gagal: " . htmlspecialchars($e->getMessage()));
        }
    }

    private static function createSqliteConnection(): PDO
    {
        $dbPath = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'yundafashion.sqlite';
        $needsInit = !file_exists($dbPath) || filesize($dbPath) === 0;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO('sqlite:' . $dbPath, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->sqliteCreateFunction('NOW', static fn(): string => date('Y-m-d H:i:s'), 0);
            $pdo->sqliteCreateFunction('CURDATE', static fn(): string => date('Y-m-d'), 0);

            if ($needsInit) {
                $initSqlPath = __DIR__ . '/sqlite_init.sql';
                if (!file_exists($initSqlPath)) {
                    throw new PDOException('File inisialisasi SQLite tidak ditemukan.');
                }
                $pdo->exec((string)file_get_contents($initSqlPath));
            }

            self::$driver = 'sqlite';
            return $pdo;
        } catch (PDOException $e) {
            die("Koneksi Basis Data SQLite Gagal: " . htmlspecialchars($e->getMessage()));
        }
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
