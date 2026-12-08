<?php
declare(strict_types=1);

/**
 * WordPress-style installer for Areeba Ecommerce Platform
 */
session_start();
$root = dirname(__DIR__);
$configFile = $root . '/config/config.php';
$lockFile = $root . '/install/installed.lock';

if (file_exists($lockFile) || (file_exists($configFile) && ($c = require $configFile) && !empty($c['installed']))) {
    header('Location: ../');
    exit;
}

$step = (int) ($_GET['step'] ?? 1);
$errors = [];
$ok = [];

function install_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // SCRIPT is /areeba/install/index.php → parent /areeba
    $base = dirname($_SERVER['SCRIPT_NAME'] ?? '');
    $base = preg_replace('#/install$#', '', $base) ?: '';
    return ($https ? 'https' : 'http') . '://' . $host . $base;
}

function install_is_local(): bool
{
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    return $host === 'localhost'
        || str_starts_with($host, 'localhost:')
        || str_starts_with($host, '127.0.0.1')
        || str_ends_with($host, '.local')
        || str_ends_with($host, '.test');
}

/** Default DB form values: MAMP locally, shared hosting on domain. */
function install_db_defaults(): array
{
    if (install_is_local()) {
        return [
            'host' => '127.0.0.1',
            'port' => '8889',
            'name' => 'areeba',
            'user' => 'root',
            'pass' => 'root',
            'hint' => 'MAMP local: host 127.0.0.1, port 8889, user root, password root',
        ];
    }
    return [
        'host' => 'localhost',
        'port' => '3306',
        'name' => '',
        'user' => '',
        'pass' => '',
        'hint' => 'Live hosting: cPanel → MySQL me jo Host / Database / Username dikhe woh yahan daalo. Port usually 3306. Pehle database cPanel se bana lo (installer often CREATE DB nahi kar sakta).',
    ];
}

function install_pdo(string $host, string $port, string $user, string $pass, ?string $dbname = null): PDO
{
    $host = trim($host);
    $port = trim($port);
    $parts = ['charset=utf8mb4'];
    // Prefer socket-style localhost without forcing a wrong TCP port
    if ($host === 'localhost' || $host === '127.0.0.1') {
        $parts[] = 'host=' . $host;
        if ($port !== '' && !in_array($port, ['3306', '0'], true)) {
            $parts[] = 'port=' . $port;
        } elseif ($port === '3306') {
            $parts[] = 'port=3306';
        }
    } else {
        $parts[] = 'host=' . $host;
        if ($port !== '') {
            $parts[] = 'port=' . $port;
        }
    }
    if ($dbname) {
        $parts[] = 'dbname=' . $dbname;
    }
    return new PDO('mysql:' . implode(';', $parts), $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 8,
    ]);
}

function install_db_help(Throwable $e): string
{
    $msg = $e->getMessage();
    $extra = '';
    if (str_contains($msg, '2002') || stripos($msg, 'Connection refused') !== false || stripos($msg, 'timed out') !== false) {
        $extra = ' → Host/Port galat hai. Domain pe MAMP wala 127.0.0.1:8889 mat use karo. cPanel MySQL host usually localhost aur port 3306 hota hai. Hosting panel se exact “MySQL Host” copy karo.';
    } elseif (str_contains($msg, '1045') || stripos($msg, 'Access denied') !== false) {
        $extra = ' → Username/password galat hai. cPanel MySQL user credentials check karo.';
    } elseif (str_contains($msg, '1049') || stripos($msg, 'Unknown database') !== false) {
        $extra = ' → Database exist nahi karti. Pehle cPanel me database banao, phir yahan wahi name daalo.';
    } elseif (str_contains($msg, '1044') || stripos($msg, 'Access denied for user') !== false) {
        $extra = ' → Is user ko database pe permission do (cPanel → Add User To Database → ALL PRIVILEGES).';
    }
    return 'Database error: ' . $msg . $extra;
}

$dbDefaults = install_db_defaults();
$postedHost = trim((string) ($_POST['db_host'] ?? $dbDefaults['host']));
$postedPort = trim((string) ($_POST['db_port'] ?? $dbDefaults['port']));
$postedName = trim((string) ($_POST['db_name'] ?? $dbDefaults['name']));
$postedUser = trim((string) ($_POST['db_user'] ?? $dbDefaults['user']));
$postedPass = (string) ($_POST['db_pass'] ?? $dbDefaults['pass']);
$postedPrefix = (string) ($_POST['db_prefix'] ?? 'af_');


function req_check(): array
{
    $checks = [];
    $checks['php'] = ['label' => 'PHP 8.0+', 'ok' => version_compare(PHP_VERSION, '8.0.0', '>='), 'info' => PHP_VERSION];
    $checks['pdo'] = ['label' => 'PDO MySQL', 'ok' => extension_loaded('pdo_mysql'), 'info' => extension_loaded('pdo_mysql') ? 'Loaded' : 'Missing'];
    $checks['mb'] = ['label' => 'mbstring', 'ok' => extension_loaded('mbstring'), 'info' => extension_loaded('mbstring') ? 'Loaded' : 'Missing'];
    $checks['json'] = ['label' => 'JSON', 'ok' => extension_loaded('json'), 'info' => 'OK'];
    $writable = [
        dirname(__DIR__) . '/config',
        dirname(__DIR__) . '/uploads',
        dirname(__DIR__) . '/uploads/products',
        dirname(__DIR__) . '/install',
    ];
    foreach ($writable as $i => $path) {
        if (!is_dir($path)) {
            @mkdir($path, 0755, true);
        }
        $checks['w' . $i] = [
            'label' => 'Writable: ' . basename($path),
            'ok' => is_writable($path),
            'info' => is_writable($path) ? 'Yes' : 'No',
        ];
    }
    return $checks;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 2) {
        $host = trim($_POST['db_host'] ?? 'localhost');
        $port = trim($_POST['db_port'] ?? '3306');
        $name = trim($_POST['db_name'] ?? '');
        $user = trim($_POST['db_user'] ?? '');
        $pass = (string) ($_POST['db_pass'] ?? '');
        $prefix = preg_replace('/[^a-z0-9_]/i', '', $_POST['db_prefix'] ?? 'af_') ?: 'af_';
        if (!str_ends_with($prefix, '_')) {
            $prefix .= '_';
        }
        if ($name === '' || $user === '') {
            $errors[] = 'Database name aur username required hain.';
            $step = 2;
        } else {
            try {
                // 1) Server connect
                try {
                    $pdo = install_pdo($host, $port, $user, $pass);
                } catch (Throwable $e) {
                    // Retry common live hosting host alias
                    if ($host === '127.0.0.1') {
                        $pdo = install_pdo('localhost', $port === '8889' ? '3306' : $port, $user, $pass);
                        $host = 'localhost';
                        if ($port === '8889') {
                            $port = '3306';
                        }
                    } else {
                        throw $e;
                    }
                }

                // 2) Create DB if allowed, otherwise use existing DB from cPanel
                try {
                    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $pdo->exec("USE `$name`");
                } catch (Throwable $e) {
                    $pdo = install_pdo($host, $port, $user, $pass, $name);
                }

                $schema = file_get_contents($root . '/database/schema.sql');
                $schema = str_replace('{{PREFIX}}', $prefix, $schema);
                $pdo->exec($schema);
                $_SESSION['install'] = compact('host', 'port', 'name', 'user', 'pass', 'prefix');
                header('Location: ?step=3');
                exit;
            } catch (Throwable $e) {
                $errors[] = install_db_help($e);
                $step = 2;
            }
        }
    }

    if ($step === 3) {
        $inst = $_SESSION['install'] ?? null;
        if (!$inst) {
            header('Location: ?step=2');
            exit;
        }
        $store = trim($_POST['store_name'] ?? 'Areeba Fashion');
        $url = rtrim(trim($_POST['site_url'] ?? install_base_url()), '/');
        $adminName = trim($_POST['admin_name'] ?? 'Admin');
        $adminEmail = trim($_POST['admin_email'] ?? '');
        $adminPass = (string) ($_POST['admin_pass'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $currency = trim($_POST['currency'] ?? 'INR');
        $symbol = trim($_POST['currency_symbol'] ?? '₹');

        if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 6) {
            $errors[] = 'Valid admin email and password (min 6) required.';
            $step = 3;
        } else {
            try {
                $pdo = install_pdo(
                    (string) $inst['host'],
                    (string) ($inst['port'] ?? '3306'),
                    (string) $inst['user'],
                    (string) $inst['pass'],
                    (string) $inst['name']
                );
                $prefix = $inst['prefix'];
                $hash = password_hash($adminPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO `{$prefix}users` (name, email, phone, password, role, status) VALUES (?,?,?,?, 'admin', 1)");
                $stmt->execute([$adminName, $adminEmail, $phone, $hash]);

                // Full catalog with product images (not tiny demo seeds)
                require_once $root . '/install/catalog_import.php';
                $catalogFile = $root . '/database/catalog-data.sql';
                if (is_file($catalogFile)) {
                    $stats = areeba_import_full_catalog($pdo, $root, $prefix);
                    if (($stats['products'] ?? 0) < 1) {
                        throw new RuntimeException('Catalog import failed — products empty.');
                    }
                } else {
                    // Fallback demo seeds only if catalog missing
                    $seeds = file_get_contents($root . '/database/seeds.sql');
                    $seeds = str_replace('{{PREFIX}}', $prefix, $seeds);
                    $seeds = str_replace('{{STORE_NAME}}', $pdo->quote($store), $seeds);
                    $pdo->exec($seeds);
                }

                $settings = [
                    'store_name' => $store,
                    'store_phone' => $phone,
                    'store_email' => $adminEmail,
                    'store_address' => 'i-6 Ground floor Abul Fazal enclave part -1 near thokar no -4 Jamia nagar New Delhi -110025',
                    'currency' => $currency,
                    'currency_symbol' => $symbol,
                    'free_shipping_over' => '5000',
                    'shipping_flat' => '99',
                    'cod_enabled' => '1',
                    'razorpay_enabled' => '0',
                    'razorpay_key' => '',
                    'razorpay_secret' => '',
                    'meta_pixel_id' => '',
                    'meta_capi_token' => '',
                    'ga4_id' => '',
                    'gtm_id' => '',
                    'google_ads_id' => '',
                    'google_ads_label' => '',
                    'meta_description' => 'Discover premium kurtas, sarees, lehengas & western wear. Free shipping over ₹5,000.',
                    'theme_primary' => '#C1A04B',
                    'theme_bg' => '#FDFBF4',
                    'theme_dark' => '#1a1a1a',
                    'whatsapp' => $phone,
                    'announcement' => 'Free Shipping on Orders Over ₹5,000 · Premium Quality Guaranteed · Easy Returns',
                ];
                $ins = $pdo->prepare("INSERT INTO `{$prefix}settings` (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
                foreach ($settings as $k => $v) {
                    $ins->execute([$k, $v]);
                }

                $authKey = bin2hex(random_bytes(32));
                $configPhp = "<?php\nreturn " . var_export([
                    'installed' => true,
                    'db' => [
                        'host' => $inst['host'],
                        'port' => $inst['port'] ?? '3306',
                        'name' => $inst['name'],
                        'user' => $inst['user'],
                        'pass' => $inst['pass'],
                        'charset' => 'utf8mb4',
                        'prefix' => $prefix,
                    ],
                    'app' => [
                        'url' => $url,
                        'name' => $store,
                        'timezone' => 'Asia/Kolkata',
                        'currency' => $currency,
                        'currency_symbol' => $symbol,
                        'theme' => 'luxury',
                        'debug' => false,
                    ],
                    'security' => [
                        'auth_key' => $authKey,
                    ],
                ], true) . ";\n";

                if (file_put_contents($configFile, $configPhp) === false) {
                    throw new RuntimeException('Could not write config/config.php — check permissions.');
                }
                file_put_contents($lockFile, date('c'));
                unset($_SESSION['install']);
                header('Location: ?step=4');
                exit;
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
                $step = 3;
            }
        }
    }
}

$checks = req_check();
$allOk = !in_array(false, array_column($checks, 'ok'), true);
$baseUrl = install_base_url();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install — Ecommerce Platform</title>
<style>
:root { --gold:#C1A04B; --cream:#FDFBF4; --dark:#1a1a1a; }
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Georgia,'Times New Roman',serif;background:linear-gradient(160deg,#1a1a1a 0%,#2c2416 50%,#1a1a1a 100%);min-height:100vh;color:var(--dark);padding:24px}
.wrap{max-width:640px;margin:40px auto;background:var(--cream);border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.4)}
.head{background:var(--dark);color:#fff;padding:28px 32px;text-align:center}
.head h1{font-size:1.5rem;letter-spacing:.08em}
.head p{color:var(--gold);margin-top:6px;font-size:.9rem}
.steps{display:flex;background:#eee;font-family:system-ui,sans-serif;font-size:.75rem;text-transform:uppercase;letter-spacing:.06em}
.steps span{flex:1;text-align:center;padding:12px 4px;color:#888}
.steps span.on{background:var(--gold);color:#000;font-weight:700}
.body{padding:32px;font-family:system-ui,-apple-system,sans-serif}
h2{font-family:Georgia,serif;margin-bottom:16px;font-size:1.35rem}
label{display:block;font-size:.8rem;font-weight:600;margin:14px 0 6px;text-transform:uppercase;letter-spacing:.04em}
input{width:100%;padding:12px 14px;border:1px solid #ddd;border-radius:8px;font-size:1rem;background:#fff}
input:focus{outline:2px solid var(--gold);border-color:var(--gold)}
.row{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.btn{display:inline-block;margin-top:24px;background:var(--gold);color:#000;border:none;padding:14px 28px;font-weight:700;font-size:.9rem;letter-spacing:.06em;text-transform:uppercase;border-radius:8px;cursor:pointer;text-decoration:none}
.btn:hover{filter:brightness(1.05)}
.btn:disabled{opacity:.5;cursor:not-allowed}
.err{background:#fee;color:#900;padding:12px;border-radius:8px;margin-bottom:16px;font-size:.9rem}
.check{list-style:none;margin:12px 0}
.check li{padding:10px 12px;border-bottom:1px solid #eee;display:flex;justify-content:space-between;font-size:.9rem}
.ok{color:#0a7;font-weight:700}.bad{color:#c00;font-weight:700}
.success{text-align:center;padding:20px 0}
.success h2{color:#0a7}
.hint{font-size:.8rem;color:#666;margin-top:4px}
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <h1>AREEBA PLATFORM</h1>
    <p>5-minute ecommerce installer</p>
  </div>
  <div class="steps">
    <span class="<?= $step >= 1 ? 'on' : '' ?>">1. Requirements</span>
    <span class="<?= $step >= 2 ? 'on' : '' ?>">2. Database</span>
    <span class="<?= $step >= 3 ? 'on' : '' ?>">3. Store</span>
    <span class="<?= $step >= 4 ? 'on' : '' ?>">4. Done</span>
  </div>
  <div class="body">
    <?php foreach ($errors as $err): ?>
      <div class="err"><?= htmlspecialchars($err) ?></div>
    <?php endforeach; ?>

    <?php if ($step === 1): ?>
      <h2>Server requirements</h2>
      <ul class="check">
        <?php foreach ($checks as $c): ?>
          <li>
            <span><?= htmlspecialchars($c['label']) ?></span>
            <span class="<?= $c['ok'] ? 'ok' : 'bad' ?>"><?= $c['ok'] ? 'OK' : 'FAIL' ?> — <?= htmlspecialchars($c['info']) ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($allOk): ?>
        <a class="btn" href="?step=2">Continue</a>
      <?php else: ?>
        <button class="btn" disabled>Fix issues to continue</button>
      <?php endif; ?>

    <?php elseif ($step === 2): ?>
      <h2>Database connection</h2>
      <p class="hint"><?= htmlspecialchars($dbDefaults['hint']) ?></p>
      <?php if (!install_is_local()): ?>
        <div class="err" style="background:#fff8e6;color:#7a5b00;border-color:#f0d78c">
          Domain pe <strong>127.0.0.1</strong> aur port <strong>8889</strong> mat daalo (ye MAMP local ke liye hai).
          cPanel → MySQL Databases se Host (usually <strong>localhost</strong>), DB name, username, password copy karke yahan paste karo. Port: <strong>3306</strong>.
        </div>
      <?php endif; ?>
      <form method="post" action="?step=2">
        <div class="row">
          <div>
            <label>Database host</label>
            <input name="db_host" value="<?= htmlspecialchars($postedHost) ?>" required placeholder="localhost">
          </div>
          <div>
            <label>Port</label>
            <input name="db_port" value="<?= htmlspecialchars($postedPort) ?>" required placeholder="3306">
          </div>
        </div>
        <label>Database name</label>
        <input name="db_name" value="<?= htmlspecialchars($postedName) ?>" required placeholder="cpanel_dbname">
        <div class="row">
          <div>
            <label>Username</label>
            <input name="db_user" value="<?= htmlspecialchars($postedUser) ?>" required placeholder="cpanel_dbuser">
          </div>
          <div>
            <label>Password</label>
            <input name="db_pass" type="password" value="<?= htmlspecialchars($postedPass) ?>" placeholder="DB password">
          </div>
        </div>
        <label>Table prefix</label>
        <input name="db_prefix" value="<?= htmlspecialchars($postedPrefix) ?>">
        <button class="btn" type="submit">Create tables</button>
      </form>

    <?php elseif ($step === 3): ?>
      <h2>Store & admin account</h2>
      <form method="post" action="?step=3">
        <label>Store name</label>
        <input name="store_name" value="Areeba Fashion" required>
        <label>Site URL</label>
        <input name="site_url" value="<?= htmlspecialchars($baseUrl) ?>" required>
        <label>Phone / WhatsApp</label>
        <input name="phone" value="+91 7210566451">
        <div class="row">
          <div>
            <label>Currency</label>
            <input name="currency" value="INR">
          </div>
          <div>
            <label>Symbol</label>
            <input name="currency_symbol" value="₹">
          </div>
        </div>
        <label>Admin name</label>
        <input name="admin_name" value="Admin" required>
        <label>Admin email</label>
        <input name="admin_email" type="email" required placeholder="admin@example.com">
        <label>Admin password</label>
        <input name="admin_pass" type="password" required minlength="6">
        <button class="btn" type="submit">Install</button>
      </form>

    <?php else: ?>
      <div class="success">
        <h2>Installation complete</h2>
        <p style="margin:16px 0;font-family:system-ui">Your store is ready. For security, delete or protect the <code>install</code> folder on live servers.</p>
        <a class="btn" href="<?= htmlspecialchars($baseUrl) ?>">View store</a>
        <a class="btn" href="<?= htmlspecialchars($baseUrl) ?>/admin/" style="background:var(--dark);color:#fff;margin-left:8px">Admin login</a>
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
