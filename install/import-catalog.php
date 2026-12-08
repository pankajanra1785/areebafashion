<?php
declare(strict_types=1);

/**
 * Repair / re-import full catalog (MariaDB safe).
 * Recreates catalog tables from schema if missing, then imports catalog-data.sql.
 *
 * https://yourdomain.com/install/import-catalog.php?key=AUTH_KEY
 * DELETE this file after success.
 */
session_start();
$root = dirname(__DIR__);
require $root . '/install/catalog_import.php';

$configFile = $root . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('config/config.php missing');
}
$CONFIG = require $configFile;
$key = (string) ($_GET['key'] ?? '');
$auth = (string) ($CONFIG['security']['auth_key'] ?? '');
if ($auth === '' || !hash_equals($auth, $key)) {
    http_response_code(403);
    exit('Forbidden');
}

header('Content-Type: text/plain; charset=utf-8');
echo "Areeba full catalog repair...\n";

try {
    $prefix = (string) ($CONFIG['db']['prefix'] ?? 'af_');
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $CONFIG['db']['host'],
        $CONFIG['db']['port'] ?? '3306',
        $CONFIG['db']['name']
    );
    $pdo = new PDO($dsn, $CONFIG['db']['user'], $CONFIG['db']['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    // Ensure tables exist (schema uses CREATE IF NOT EXISTS)
    $schema = file_get_contents($root . '/database/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('schema.sql missing');
    }
    $schema = str_replace('{{PREFIX}}', $prefix, $schema);
    areeba_sql_exec_batch($pdo, $schema);
    echo "Schema OK\n";

    $stats = areeba_import_full_catalog($pdo, $root, $prefix);
    echo "Categories: {$stats['categories']}\n";
    echo "Products: {$stats['products']} (with image: {$stats['with_image']})\n";
    if ($stats['products'] < 1 || $stats['with_image'] < 1) {
        http_response_code(500);
        echo "FAILED: catalog empty or images missing in SQL.\n";
        exit;
    }
    echo "SUCCESS\n";
    echo "Delete install/import-catalog.php now.\n";
    echo "Test: /product/women-maroon-star-print-night-suit-set\n";
} catch (Throwable $e) {
    http_response_code(500);
    echo 'FAILED: ' . $e->getMessage() . "\n";
}
