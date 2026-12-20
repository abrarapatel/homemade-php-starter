<?php
// app/Core/Database.php

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $connection = null;

    /**
     * Get the shared PDO connection instance.
     */
    public static function getInstance(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $config = require __DIR__ . '/../config/database.php';

        if (empty($config['dbname'])) {
            throw new RuntimeException('Database name (DB_NAME) is not configured.');
        }

        $host = $config['host'] ?? 'localhost';
        $port = $config['port'] ?? '3306';
        $charset = $config['charset'] ?? 'utf8mb4';

        try {
            $dsn = "mysql:host={$host};port={$port};dbname={$config['dbname']};charset={$charset}";
            self::$connection = new PDO($dsn, $config['username'] ?? 'root', $config['password'] ?? '', [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('Database Connection Error: ' . $e->getMessage());
            throw new RuntimeException('Database connection failed.', 0, $e);
        }

        return self::$connection;
    }

    /**
     * Override or reset the shared PDO connection (useful for testing).
     */
    public static function setInstance(?PDO $connection): void
    {
        self::$connection = $connection;
    }
}
