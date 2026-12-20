<?php
// app/tools/setup-db.php

require_once dirname(__DIR__, 2) . '/app/Core/Env.php';
require_once dirname(__DIR__, 2) . '/app/Core/Database.php';

use App\Core\Database;
use App\Core\Env;

Env::loadOnce(dirname(__DIR__, 2) . '/.env');

$schemaPath = dirname(__DIR__, 2) . '/database/schema.sql';
$sql = file_get_contents($schemaPath);

if ($sql === false) {
    fwrite(STDERR, "Failed to read schema file: {$schemaPath}\n");
    exit(1);
}

try {
    $pdo = Database::getInstance();
    $pdo->exec($sql);
    echo "Database schema applied successfully.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "Database setup failed: " . $e->getMessage() . "\n");
    exit(1);
}
