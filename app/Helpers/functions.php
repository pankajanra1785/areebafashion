<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Public site base URL. Auto-corrects localhost config when opened on a live domain
 * so product images (/uploads/...) don't point to http://localhost/...
 */
function detected_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443')
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if ($host === '') {
        return '';
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    // /index.php, /admin/index.php, /install/index.php → project root path
    $dir = rtrim(dirname($script), '/');
    if (str_ends_with($dir, '/admin') || str_ends_with($dir, '/install') || str_ends_with($dir, '/feeds')) {
        $dir = dirname($dir);
    }
    if ($dir === '/' || $dir === '\\' || $dir === '.') {
        $dir = '';
    }
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

function configured_url_is_local(string $url): bool
{
    $host = strtolower((string) (parse_url($url, PHP_URL_HOST) ?: ''));
    return $host === ''
        || $host === 'localhost'
        || $host === '127.0.0.1'
        || str_ends_with($host, '.local')
        || str_ends_with($host, '.test');
}

function base_url(string $path = ''): string
{
    $url = rtrim((string) config('app.url', ''), '/');
    $reqHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));

    // Live domain pe localhost config reh gaya ho to images toot jaati hain
    if ($reqHost !== '' && ($url === '' || configured_url_is_local($url))) {
        $detected = detected_base_url();
        if ($detected !== '') {
            $url = $detected;
        }
    }

    $path = ltrim($path, '/');
    return $path === '' ? $url : $url . '/' . $path;
}

function asset(string $path): string
{
    return base_url(ltrim($path, '/'));
}

function theme_asset(string $path): string
{
    $theme = config('app.theme', 'luxury');
    return base_url('themes/' . $theme . '/assets/' . ltrim($path, '/'));
}

function redirect(string $url): never
{
    if (!preg_match('#^https?://#i', $url)) {
        $url = base_url($url);
    }
    header('Location: ' . $url);
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $val = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $val;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['_csrf'])
        && hash_equals($_SESSION['_csrf'], $token);
}

function money(float|int|string $amount): string
{
    $symbol = config('app.currency_symbol', '₹');
    return $symbol . number_format((float) $amount, 2);
}

/**
 * Prepare logo for dark headers: remove near-black bg, brighten gold fills.
 */
function prepare_logo_for_dark(string $absolutePath): bool
{
    if (!file_exists($absolutePath) || !function_exists('imagecreatefrompng')) {
        return false;
    }
    $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
    $im = match ($ext) {
        'png' => @imagecreatefrompng($absolutePath),
        'jpg', 'jpeg' => @imagecreatefromjpeg($absolutePath),
        'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($absolutePath) : false,
        default => false,
    };
    if (!$im) {
        return false;
    }
    $w = imagesx($im);
    $h = imagesy($im);
    $dst = imagecreatetruecolor($w, $h);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
    imagefilledrectangle($dst, 0, 0, $w, $h, $transparent);

    for ($y = 0; $y < $h; $y++) {
        for ($x = 0; $x < $w; $x++) {
            $rgba = imagecolorat($im, $x, $y);
            $a = ($rgba >> 24) & 0x7F;
            $r = ($rgba >> 16) & 0xFF;
            $g = ($rgba >> 8) & 0xFF;
            $b = $rgba & 0xFF;
            if ($a >= 120) {
                imagesetpixel($dst, $x, $y, $transparent);
                continue;
            }
            $luma = (0.299 * $r + 0.587 * $g + 0.114 * $b);
            if ($luma < 28 && abs($r - $g) < 18 && abs($g - $b) < 18) {
                imagesetpixel($dst, $x, $y, $transparent);
                continue;
            }
            if ($luma < 55) {
                $r = 120;
                $g = 82;
                $b = 18;
            } elseif ($luma < 90) {
                $r = min(255, (int) ($r * 1.55 + 25));
                $g = min(255, (int) ($g * 1.45 + 18));
                $b = min(255, (int) ($b * 1.15 + 5));
            } elseif ($luma < 140) {
                $r = min(255, (int) ($r * 1.25 + 10));
                $g = min(255, (int) ($g * 1.2 + 8));
                $b = min(255, (int) ($b * 1.05 + 2));
            }
            imagesetpixel($dst, $x, $y, imagecolorallocatealpha($dst, $r, $g, $b, $a));
        }
    }
    $ok = imagepng($dst, $absolutePath);
    imagedestroy($im);
    imagedestroy($dst);
    return (bool) $ok;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item';
}

/** Sort clothing sizes: XS → S → M → L → XL → XXL → 3XL… then numeric, then alpha. */
function sort_clothing_sizes(array $sizes): array
{
    $order = [
        'XXS' => 10,
        'XS' => 20,
        'S' => 30,
        'M' => 40,
        'L' => 50,
        'XL' => 60,
        'XXL' => 70,
        '2XL' => 70,
        'XXXL' => 80,
        '3XL' => 80,
        '4XL' => 90,
        '5XL' => 100,
        'FREE SIZE' => 200,
        'ONESIZE' => 200,
        'ONE SIZE' => 200,
        'FREE' => 200,
    ];
    $sizes = array_values(array_filter(array_map(static fn($s) => trim((string) $s), $sizes), static fn($s) => $s !== ''));
    usort($sizes, static function (string $a, string $b) use ($order): int {
        $ka = strtoupper($a);
        $kb = strtoupper($b);
        $ra = $order[$ka] ?? null;
        $rb = $order[$kb] ?? null;
        if ($ra !== null && $rb !== null && $ra !== $rb) {
            return $ra <=> $rb;
        }
        if ($ra !== null && $rb === null) {
            return -1;
        }
        if ($ra === null && $rb !== null) {
            return 1;
        }
        if (is_numeric($a) && is_numeric($b)) {
            return ((float) $a) <=> ((float) $b);
        }
        return strnatcasecmp($a, $b);
    });
    return $sizes;
}

function setting(string $key, mixed $default = null): mixed
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        if (is_installed()) {
            try {
                $rows = Database::fetchAll('SELECT `key`, `value` FROM `' . Database::table('settings') . '`');
                foreach ($rows as $row) {
                    $cache[$row['key']] = $row['value'];
                }
            } catch (Throwable $e) {
                $cache = [];
            }
        }
    }
    return $cache[$key] ?? $default;
}

function set_setting(string $key, mixed $value): void
{
    $t = Database::table('settings');
    $exists = Database::fetch("SELECT id FROM `$t` WHERE `key` = ?", [$key]);
    if ($exists) {
        Database::update('settings', ['value' => (string) $value], '`key` = :wkey', ['wkey' => $key]);
    } else {
        Database::insert('settings', ['key' => $key, 'value' => (string) $value]);
    }
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = false;
    if ($user === false) {
        $t = Database::table('users');
        $user = Database::fetch("SELECT * FROM `$t` WHERE id = ? AND status = 1", [$_SESSION['user_id']]);
    }
    return $user;
}

/** Roles that can open the admin panel. */
function admin_panel_roles(): array
{
    return ['admin', 'shop_manager', 'staff'];
}

/**
 * Role labels + what each role can access in admin.
 * shop_manager / staff: day-to-day shop only (no settings, marketing keys, or team).
 */
function admin_role_definitions(): array
{
    $shopPages = [
        'dashboard', 'products', 'product-edit', 'categories',
        'orders', 'order-view', 'customers', 'coupons',
        'banners', 'pages', 'reports',
    ];

    return [
        'admin' => [
            'label' => 'Admin',
            'description' => 'Full access — settings, payments, team & shop',
            'pages' => ['*'],
        ],
        'shop_manager' => [
            'label' => 'Shop Manager',
            'description' => 'Products, orders, customers, coupons — no settings or team',
            'pages' => $shopPages,
        ],
        'staff' => [
            'label' => 'Staff',
            'description' => 'Same shop access as Shop Manager',
            'pages' => $shopPages,
        ],
    ];
}

function admin_role_label(string $role): string
{
    $defs = admin_role_definitions();
    return $defs[$role]['label'] ?? ucfirst(str_replace('_', ' ', $role));
}

function is_admin(): bool
{
    $user = current_user();
    return $user && in_array($user['role'], admin_panel_roles(), true);
}

function is_super_admin(): bool
{
    $user = current_user();
    return $user && ($user['role'] ?? '') === 'admin';
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('error', 'Please login as admin.');
        redirect('admin/login.php');
    }
}

function require_super_admin(): void
{
    if (!is_super_admin()) {
        flash('error', 'Only Admin can access this.');
        redirect('admin/index.php');
    }
}

function admin_can_access(string $page): bool
{
    $user = current_user();
    if (!$user || !in_array($user['role'], admin_panel_roles(), true)) {
        return false;
    }
    $defs = admin_role_definitions();
    $pages = $defs[$user['role']]['pages'] ?? [];
    if (in_array('*', $pages, true)) {
        return true;
    }
    return in_array($page, $pages, true);
}

/** Ensure users.role accepts shop_manager (run once safely). */
function ensure_user_roles_schema(): void
{
    static $done = false;
    if ($done || !is_installed()) {
        return;
    }
    $done = true;
    try {
        $t = Database::table('users');
        Database::pdo()->exec(
            "ALTER TABLE `$t` MODIFY `role` VARCHAR(32) NOT NULL DEFAULT 'customer'"
        );
    } catch (Throwable $e) {
        // ignore if already migrated / no permission
    }
}

function cart_count(): int
{
    $cart = $_SESSION['cart'] ?? [];
    $count = 0;
    foreach ($cart as $item) {
        $count += (int) ($item['qty'] ?? 0);
    }
    return $count;
}

function wishlist_count(): int
{
    if (empty($_SESSION['user_id'])) {
        return count($_SESSION['wishlist'] ?? []);
    }
    try {
        $t = Database::table('wishlists');
        $row = Database::fetch("SELECT COUNT(*) AS c FROM `$t` WHERE user_id = ?", [$_SESSION['user_id']]);
        return (int) ($row['c'] ?? 0);
    } catch (Throwable $e) {
        return 0;
    }
}

function upload_url(string $path): string
{
    if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path ?: theme_asset('img/placeholder.svg');
    }
    // Strip accidental absolute filesystem / leading "uploads/"
    $path = ltrim(str_replace('\\', '/', $path), '/');
    if (str_starts_with($path, 'uploads/')) {
        $path = substr($path, strlen('uploads/'));
    }
    return base_url('uploads/' . $path);
}

function request_method(): string
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
}

function is_post(): bool
{
    return request_method() === 'POST';
}

function input(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $_GET[$key] ?? $default;
}

function json_response(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function view_theme(string $view, array $data = []): void
{
    $theme = config('app.theme', 'luxury');
    extract($data, EXTR_SKIP);
    $pageFile = THEME_PATH . '/' . $theme . '/pages/' . $view . '.php';
    $layout = THEME_PATH . '/' . $theme . '/layout.php';
    if (!file_exists($pageFile)) {
        http_response_code(404);
        echo 'Page not found';
        return;
    }
    ob_start();
    require $pageFile;
    $content = ob_get_clean();
    require $layout;
}

function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    return [
        'total' => $total,
        'per_page' => $perPage,
        'page' => $page,
        'pages' => $pages,
        'offset' => ($page - 1) * $perPage,
    ];
}
