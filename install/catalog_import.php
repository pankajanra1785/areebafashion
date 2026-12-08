<?php
declare(strict_types=1);

/**
 * Shared catalog import helpers for installer + repair script.
 */

function areeba_sql_exec_batch(PDO $pdo, string $sql): void
{
    $sql = str_replace(
        ['utf8mb4_0900_ai_ci', 'utf8mb4_0900_as_ci', 'utf8mb4_0900_as_cs', 'utf8mb4_0900_bin'],
        ['utf8mb4_unicode_ci', 'utf8mb4_unicode_ci', 'utf8mb4_bin', 'utf8mb4_bin'],
        $sql
    );
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

    $buffer = '';
    foreach (preg_split("/\n/", $sql) ?: [] as $line) {
        $trim = trim($line);
        if ($trim === '' || str_starts_with($trim, '--') || str_starts_with($trim, '/*') || str_starts_with($trim, '*/')) {
            continue;
        }
        if (preg_match('/^(LOCK TABLES|UNLOCK TABLES|CREATE DATABASE|USE\s)/i', $trim)) {
            continue;
        }
        $buffer .= $line . "\n";
        if (!str_ends_with(rtrim($line), ';')) {
            continue;
        }
        $stmt = trim($buffer);
        $buffer = '';
        if ($stmt === '' || $stmt === ';') {
            continue;
        }
        $pdo->exec($stmt);
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
}

/**
 * Import full product catalog (with images paths) into an installed schema.
 * @return array{products:int, with_image:int, categories:int}
 */
function areeba_import_full_catalog(PDO $pdo, string $root, string $prefix = 'af_'): array
{
    $catalog = $root . '/database/catalog-data.sql';
    if (!is_file($catalog)) {
        throw new RuntimeException('database/catalog-data.sql missing');
    }
    $sql = file_get_contents($catalog);
    if ($sql === false) {
        throw new RuntimeException('Cannot read catalog-data.sql');
    }
    $sql = str_replace('{{PREFIX}}', $prefix, $sql);

    // Clear demo / old catalog rows then insert full catalog
    $tables = [
        $prefix . 'product_images',
        $prefix . 'product_variants',
        $prefix . 'products',
        $prefix . 'categories',
        $prefix . 'banners',
        $prefix . 'pages',
    ];
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach ($tables as $t) {
        try {
            $pdo->exec("DELETE FROM `$t`");
        } catch (Throwable $e) {
            // table may not exist yet
        }
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    areeba_sql_exec_batch($pdo, $sql);

    $products = (int) $pdo->query("SELECT COUNT(*) FROM `{$prefix}products`")->fetchColumn();
    $withImage = (int) $pdo->query("SELECT COUNT(*) FROM `{$prefix}products` WHERE image IS NOT NULL AND image <> ''")->fetchColumn();
    $categories = (int) $pdo->query("SELECT COUNT(*) FROM `{$prefix}categories`")->fetchColumn();

    return [
        'products' => $products,
        'with_image' => $withImage,
        'categories' => $categories,
    ];
}
