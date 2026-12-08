<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('THEME_PATH', ROOT_PATH . '/themes');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');

$configFile = CONFIG_PATH . '/config.php';
$CONFIG = file_exists($configFile) ? require $configFile : require CONFIG_PATH . '/config.sample.php';

date_default_timezone_set($CONFIG['app']['timezone'] ?? 'Asia/Kolkata');

spl_autoload_register(function (string $class): void {
    $paths = [
        APP_PATH . '/Models/' . $class . '.php',
        APP_PATH . '/Controllers/' . $class . '.php',
        APP_PATH . '/Helpers/' . $class . '.php',
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

require_once APP_PATH . '/Helpers/functions.php';

$pdo = null;
if (!empty($CONFIG['installed'])) {
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $CONFIG['db']['host'],
            $CONFIG['db']['port'] ?? '3306',
            $CONFIG['db']['name'],
            $CONFIG['db']['charset'] ?? 'utf8mb4'
        );
        $pdo = new PDO($dsn, $CONFIG['db']['user'], $CONFIG['db']['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        Database::setPdo($pdo, $CONFIG['db']['prefix'] ?? 'af_');
    } catch (PDOException $e) {
        if (!empty($CONFIG['app']['debug'])) {
            die('Database connection failed: ' . htmlspecialchars($e->getMessage()));
        }
        die('Database connection failed. Please check config.');
    }
}

function config(?string $key = null, mixed $default = null): mixed
{
    global $CONFIG;
    if ($key === null) {
        return $CONFIG;
    }
    $parts = explode('.', $key);
    $value = $CONFIG;
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function is_installed(): bool
{
    return !empty(config('installed'));
}
