<?php
/**
 * Import all products + images from https://areebafashion.com via WooCommerce Store API.
 * Deletes local demo products/categories (catalog only) and replaces with live data.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_installed()) {
    fwrite(STDERR, "Not installed\n");
    exit(1);
}

@set_time_limit(0);
@ini_set('memory_limit', '512M');

const LIVE_BASE = 'https://areebafashion.com';
const API_PRODUCTS = LIVE_BASE . '/wp-json/wc/store/v1/products';
const API_CATEGORIES = LIVE_BASE . '/wp-json/wc/store/v1/products/categories';

$uploadDir = UPLOAD_PATH . '/products';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

function http_get(string $url, int $timeout = 60): string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_USERAGENT => 'AreebaLocalImport/1.0',
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false || $code >= 400) {
        throw new RuntimeException("GET failed ($code): $url — $err");
    }
    return $body;
}

function http_download(string $url, string $dest): bool
{
    $ch = curl_init($url);
    $fp = fopen($dest, 'wb');
    if (!$fp) {
        return false;
    }
    curl_setopt_array($ch, [
        CURLOPT_FILE => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 120,
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_USERAGENT => 'AreebaLocalImport/1.0',
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $ok = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    fclose($fp);
    if (!$ok || $code >= 400 || !is_file($dest) || filesize($dest) < 100) {
        @unlink($dest);
        return false;
    }
    return true;
}

function decode_text(string $html): string
{
    $text = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
}

function strip_to_text(string $html, int $max = 500): string
{
    $text = decode_text(strip_tags($html));
    if (mb_strlen($text) > $max) {
        $text = mb_substr($text, 0, $max - 1) . '…';
    }
    return $text;
}

function money_from_wc(array $prices, string $key): ?float
{
    if (!isset($prices[$key]) || $prices[$key] === '' || $prices[$key] === null) {
        return null;
    }
    $minor = (int) ($prices['currency_minor_unit'] ?? 2);
    return ((float) $prices[$key]) / (10 ** $minor);
}

function unique_slug(string $base, array &$used): string
{
    $slug = slugify($base);
    if ($slug === '') {
        $slug = 'product-' . substr(md5($base), 0, 8);
    }
    $candidate = $slug;
    $i = 2;
    while (isset($used[$candidate])) {
        $candidate = $slug . '-' . $i;
        $i++;
    }
    $used[$candidate] = true;
    return $candidate;
}

function pick_primary_category(array $cats): ?array
{
    if (!$cats) {
        return null;
    }
    // Prefer specific shop categories over Uncategorized / mega-nav parents
    $skip = ['uncategorized', 'trousers-pants'];
    foreach ($cats as $c) {
        $slug = $c['slug'] ?? '';
        if (!in_array($slug, $skip, true)) {
            return $c;
        }
    }
    return $cats[0];
}

echo "=== Areeba live catalog import ===\n";

// 1) Fetch categories
echo "Fetching categories...\n";
$rawCats = json_decode(http_get(API_CATEGORIES . '?per_page=100'), true);
if (!is_array($rawCats)) {
    throw new RuntimeException('Invalid categories JSON');
}
echo '  ' . count($rawCats) . " categories\n";

// 2) Fetch all products (paginated)
echo "Fetching products...\n";
$allProducts = [];
$page = 1;
$perPage = 50;
do {
    $url = API_PRODUCTS . '?per_page=' . $perPage . '&page=' . $page . '&orderby=date&order=desc';
    $batch = json_decode(http_get($url), true);
    if (!is_array($batch)) {
        throw new RuntimeException("Invalid products JSON page $page");
    }
    $count = count($batch);
    echo "  page $page: $count products\n";
    foreach ($batch as $p) {
        $allProducts[] = $p;
    }
    $page++;
} while ($count === $perPage);
echo '  total: ' . count($allProducts) . "\n";

if (count($allProducts) < 1) {
    throw new RuntimeException('No products fetched');
}

// 3) Clear demo catalog
echo "Clearing demo catalog...\n";
$pdo = Database::pdo();
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
Database::query('DELETE FROM `' . Database::table('product_images') . '`');
Database::query('DELETE FROM `' . Database::table('product_variants') . '`');
Database::query('DELETE FROM `' . Database::table('wishlists') . '`');
Database::query('DELETE FROM `' . Database::table('products') . '`');
Database::query('DELETE FROM `' . Database::table('categories') . '`');
// Reset auto-increment
Database::query('ALTER TABLE `' . Database::table('products') . '` AUTO_INCREMENT = 1');
Database::query('ALTER TABLE `' . Database::table('categories') . '` AUTO_INCREMENT = 1');
Database::query('ALTER TABLE `' . Database::table('product_images') . '` AUTO_INCREMENT = 1');
Database::query('ALTER TABLE `' . Database::table('product_variants') . '` AUTO_INCREMENT = 1');
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

// Remove old demo product image files (keep brand/)
foreach (glob(UPLOAD_PATH . '/products/*') ?: [] as $file) {
    if (is_file($file)) {
        @unlink($file);
    }
}

// 4) Insert categories
echo "Importing categories...\n";
$catMap = []; // live_id => local_id
$catSlugUsed = [];
$sort = 0;
foreach ($rawCats as $c) {
    $name = decode_text($c['name'] ?? 'Category');
    $slug = unique_slug($c['slug'] ?? $name, $catSlugUsed);
    $localId = Database::insert('categories', [
        'parent_id' => null,
        'name' => $name,
        'slug' => $slug,
        'description' => strip_to_text($c['description'] ?? '', 1000) ?: null,
        'image' => null,
        'meta_title' => mb_substr($name . ' | Areeba Fashion', 0, 200),
        'meta_description' => mb_substr(strip_to_text($c['description'] ?? $name, 280), 0, 300),
        'sort_order' => $sort++,
        'status' => 1,
    ]);
    $catMap[(int) $c['id']] = $localId;
    echo "  + $name ($slug)\n";
}

// Ensure fallback category
if (!$catMap) {
    $fallbackId = Database::insert('categories', [
        'name' => 'Shop',
        'slug' => 'shop',
        'sort_order' => 0,
        'status' => 1,
    ]);
} else {
    $fallbackId = (int) reset($catMap);
}

// 5) Import products + images
echo "Importing products + images...\n";
$slugUsed = [];
$imgCache = []; // url => relative path
$ok = 0;
$failImg = 0;

foreach ($allProducts as $idx => $p) {
    $n = $idx + 1;
    $name = decode_text($p['name'] ?? 'Product');
    $slug = unique_slug($p['slug'] ?? $name, $slugUsed);
    $prices = $p['prices'] ?? [];
    $price = money_from_wc($prices, 'price') ?? 0.0;
    $regular = money_from_wc($prices, 'regular_price');
    $sale = money_from_wc($prices, 'sale_price');
    $onSale = !empty($p['on_sale']);
    $compare = null;
    if ($onSale && $regular !== null && $regular > $price) {
        $compare = $regular;
    } elseif ($sale !== null && $regular !== null && $regular > $sale) {
        $price = $sale;
        $compare = $regular;
        $onSale = true;
    }

    $primary = pick_primary_category($p['categories'] ?? []);
    $categoryId = $fallbackId;
    if ($primary && isset($catMap[(int) $primary['id']])) {
        $categoryId = $catMap[(int) $primary['id']];
    }

    // Sizes / colors from attributes
    $sizes = [];
    $colors = [];
    foreach ($p['attributes'] ?? [] as $attr) {
        $aname = strtolower($attr['name'] ?? '');
        $terms = [];
        foreach ($attr['terms'] ?? [] as $t) {
            $terms[] = decode_text($t['name'] ?? ($t['slug'] ?? ''));
        }
        if (str_contains($aname, 'size')) {
            $sizes = array_values(array_filter($terms));
        } elseif (str_contains($aname, 'color') || str_contains($aname, 'colour')) {
            $colors = array_values(array_filter($terms));
        }
    }
    // Fallback sizes from variations
    if (!$sizes && !empty($p['variations'])) {
        foreach ($p['variations'] as $v) {
            foreach ($v['attributes'] ?? [] as $va) {
                if (strtolower($va['name'] ?? '') === 'size' && !empty($va['value'])) {
                    $sizes[] = strtoupper((string) $va['value']);
                }
            }
        }
        $sizes = array_values(array_unique($sizes));
    }

    $stock = 50;
    if (isset($p['add_to_cart']['maximum']) && is_numeric($p['add_to_cart']['maximum'])) {
        $stock = max(0, (int) $p['add_to_cart']['maximum']);
        if ($stock > 500) {
            $stock = 100;
        }
    }
    if (empty($p['is_in_stock'])) {
        $stock = 0;
    }

    $short = strip_to_text($p['short_description'] ?? '', 500);
    $desc = $p['description'] ?? '';
    // Keep HTML description but decode entities in plain bits
    $desc = html_entity_decode($desc, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    $sku = trim((string) ($p['sku'] ?? ''));
    if ($sku === '') {
        $sku = 'AF-' . (int) ($p['id'] ?? $n);
    }

    // Download images
    $localPaths = [];
    $seenSrc = [];
    foreach ($p['images'] ?? [] as $i => $img) {
        $src = $img['src'] ?? '';
        if ($src === '' || isset($seenSrc[$src])) {
            continue;
        }
        $seenSrc[$src] = true;

        if (isset($imgCache[$src])) {
            $localPaths[] = $imgCache[$src];
            continue;
        }

        $ext = strtolower(pathinfo(parse_url($src, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $ext = 'jpg';
        }
        $filename = $slug . '-' . ($i + 1) . '.' . $ext;
        // avoid collisions
        $destRel = 'products/' . $filename;
        $destAbs = UPLOAD_PATH . '/' . $destRel;
        $try = 1;
        while (is_file($destAbs)) {
            $filename = $slug . '-' . ($i + 1) . '-' . $try . '.' . $ext;
            $destRel = 'products/' . $filename;
            $destAbs = UPLOAD_PATH . '/' . $destRel;
            $try++;
        }

        if (http_download($src, $destAbs)) {
            $imgCache[$src] = $destRel;
            $localPaths[] = $destRel;
        } else {
            $failImg++;
            echo "  ! image fail: $src\n";
        }
    }

    $featured = $localPaths[0] ?? null;
    $productId = Database::insert('products', [
        'category_id' => $categoryId,
        'name' => $name,
        'slug' => $slug,
        'sku' => $sku,
        'short_description' => $short !== '' ? $short : null,
        'description' => $desc !== '' ? $desc : null,
        'price' => $price,
        'compare_price' => $compare,
        'cost_price' => null,
        'stock' => $stock,
        'image' => $featured,
        'gallery' => $localPaths ? json_encode($localPaths) : null,
        'sizes' => $sizes ? implode(',', $sizes) : null,
        'colors' => $colors ? implode(',', $colors) : null,
        'weight' => null,
        'brand' => 'Areeba Fashion',
        'is_featured' => $n <= 12 ? 1 : 0,
        'is_sale' => $onSale ? 1 : 0,
        'meta_title' => mb_substr($name . ' | Areeba Fashion', 0, 200),
        'meta_description' => mb_substr($short !== '' ? $short : $name, 0, 300),
        'status' => 1,
    ]);

    if ($localPaths) {
        Product::saveImages($productId, $localPaths, $featured);
    }

    // Variants
    $variants = [];
    if ($sizes) {
        foreach ($sizes as $size) {
            if ($colors) {
                foreach ($colors as $color) {
                    $variants[] = [
                        'size' => $size,
                        'color' => $color,
                        'sku' => $sku . '-' . strtoupper(substr($size, 0, 3)) . '-' . strtoupper(substr($color, 0, 3)),
                        'price' => $price,
                        'stock' => max(5, (int) floor($stock / max(1, count($sizes) * count($colors)))),
                    ];
                }
            } else {
                $variants[] = [
                    'size' => $size,
                    'color' => null,
                    'sku' => $sku . '-' . strtoupper(substr($size, 0, 3)),
                    'price' => $price,
                    'stock' => max(5, (int) floor($stock / max(1, count($sizes)))),
                ];
            }
        }
    } else {
        $variants[] = [
            'size' => 'Free Size',
            'color' => $colors[0] ?? null,
            'sku' => $sku . '-FS',
            'price' => $price,
            'stock' => $stock,
        ];
    }
    Product::saveVariants($productId, $variants);

    $ok++;
    $priceLabel = '₹' . number_format($price, 0);
    if ($compare) {
        $priceLabel .= ' (was ₹' . number_format($compare, 0) . ')';
    }
    echo "  [$n/" . count($allProducts) . "] $name — $priceLabel — " . count($localPaths) . " imgs\n";
}

echo "\n=== Done ===\n";
echo "Products imported: $ok\n";
echo "Unique images cached: " . count($imgCache) . "\n";
echo "Image download failures: $failImg\n";
echo "Categories: " . count($catMap) . "\n";

$row = Database::fetch('SELECT COUNT(*) AS c FROM `' . Database::table('products') . '`');
echo 'DB products: ' . ($row['c'] ?? 0) . "\n";
$row = Database::fetch('SELECT COUNT(*) AS c FROM `' . Database::table('product_images') . '`');
echo 'DB images: ' . ($row['c'] ?? 0) . "\n";
$row = Database::fetch('SELECT MIN(price) AS min_p, MAX(price) AS max_p FROM `' . Database::table('products') . '`');
echo 'Price range: ₹' . ($row['min_p'] ?? 0) . ' – ₹' . ($row['max_p'] ?? 0) . "\n";
