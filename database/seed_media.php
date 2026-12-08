<?php
/**
 * One-time media + catalog refresh (keeps admin user)
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_installed()) {
    fwrite(STDERR, "Not installed\n");
    exit(1);
}

$pdo = Database::pdo();
$p = Database::prefix();

// Theme defaults
$settings = [
    'theme_primary' => '#C4A574',
    'theme_bg' => '#F7F3EB',
    'theme_dark' => '#121212',
    'sale_ends_at' => date('Y-m-d H:i:s', strtotime('+10 days')),
    'announcement' => 'Midnight Ivory Edit · Free Shipping over ₹5,000 · Up to 40% Off',
];
foreach ($settings as $k => $v) {
    set_setting($k, $v);
}

// Category images
$catImages = [
    'women-kurtis' => 'categories/cat-kurti.jpg',
    'jackets-and-coats' => 'categories/cat-jacket.jpg',
    'sweatshirts-hoodies' => 'categories/cat-hoodie.jpg',
    'trousers-pants' => 'categories/cat-pants.jpg',
    'women-dresses' => 'categories/cat-dress.jpg',
    'tops-and-bottom-sets' => 'categories/cat-set.jpg',
    'men-polo-tshirts' => 'categories/cat-polo.jpg',
    'kids' => 'categories/cat-kids.jpg',
];
foreach ($catImages as $slug => $img) {
    Database::query("UPDATE `" . Database::table('categories') . "` SET image = ? WHERE slug = ?", [$img, $slug]);
}

// Product image map by sku prefix / slug keywords
$map = [
    'AF-KUR-001' => ['products/kurti1.jpg', 'products/kurti3.jpg', 'products/fashion1.jpg'],
    'AF-KUR-002' => ['products/kurti3.jpg', 'products/kurti1.jpg', 'products/kurti2.jpg'],
    'AF-KUR-003' => ['products/kurti2.jpg', 'products/fashion3.jpg', 'products/kurti1.jpg'],
    'AF-KUR-004' => ['products/dress1.jpg', 'products/kurti3.jpg', 'products/fashion1.jpg'],
    'AF-JKT-001' => ['products/jacket1.jpg', 'products/jacket2.jpg', 'products/jacket3.jpg'],
    'AF-JKT-002' => ['products/jacket2.jpg', 'products/jacket4.jpg', 'products/jacket1.jpg'],
    'AF-JKT-003' => ['products/jacket3.jpg', 'products/jacket1.jpg', 'products/fashion2.jpg'],
    'AF-HOD-001' => ['products/hoodie1.jpg', 'products/hoodie2.jpg', 'products/fashion1.jpg'],
    'AF-HOD-002' => ['products/hoodie2.jpg', 'products/hoodie1.jpg', 'products/set1.jpg'],
    'AF-HOD-003' => ['products/hoodie1.jpg', 'products/jacket2.jpg', 'products/hoodie2.jpg'],
    'AF-TR-001' => ['products/pants1.jpg', 'products/pants2.jpg', 'products/fashion3.jpg'],
    'AF-TR-002' => ['products/pants2.jpg', 'products/pants1.jpg', 'products/set2.jpg'],
    'AF-DRS-001' => ['products/dress1.jpg', 'products/dress2.jpg', 'products/fashion2.jpg'],
    'AF-SET-001' => ['products/set1.jpg', 'products/set2.jpg', 'products/fashion1.jpg'],
    'AF-SET-002' => ['products/set2.jpg', 'products/set1.jpg', 'products/dress2.jpg'],
    'AF-SET-003' => ['products/fashion2.jpg', 'products/set1.jpg', 'products/dress1.jpg'],
    'AF-POL-001' => ['products/polo1.jpg', 'products/polo2.jpg', 'products/fashion3.jpg'],
    'AF-POL-002' => ['products/polo2.jpg', 'products/polo1.jpg', 'products/jacket2.jpg'],
    'AF-POL-003' => ['products/polo1.jpg', 'products/fashion1.jpg', 'products/polo2.jpg'],
];

$products = Database::fetchAll('SELECT id, sku, sizes, colors, price FROM `' . Database::table('products') . '`');
foreach ($products as $prod) {
    $gallery = $map[$prod['sku']] ?? ['products/fashion1.jpg', 'products/fashion2.jpg', 'products/fashion3.jpg'];
    Product::saveImages((int) $prod['id'], $gallery, $gallery[0]);

    // Variants from sizes x colors
    $sizes = array_filter(array_map('trim', explode(',', (string) $prod['sizes'])));
    $colors = array_filter(array_map('trim', explode(',', (string) $prod['colors'])));
    if (!$sizes) {
        $sizes = ['M'];
    }
    if (!$colors) {
        $colors = ['Default'];
    }
    $variants = [];
    foreach ($sizes as $size) {
        foreach ($colors as $color) {
            $variants[] = [
                'size' => $size,
                'color' => $color,
                'sku' => $prod['sku'] . '-' . strtoupper(substr($size, 0, 2)) . '-' . strtoupper(substr($color, 0, 3)),
                'price' => $prod['price'],
                'stock' => 12,
            ];
        }
    }
    Product::saveVariants((int) $prod['id'], $variants);
}

// Banners with hero images
Database::query('DELETE FROM `' . Database::table('banners') . '`');
$banners = [
    ['Elegance in Every Thread', 'Premium kurtas, sarees & western wear for the modern Indian woman.', 'Shop Collection', 'shop', 'themes/luxury/assets/img/hero/hero1.jpg', 1],
    ['Timeless Bridal Couture', 'Exquisite pieces crafted for your special day.', 'Explore Edit', 'shop', 'themes/luxury/assets/img/hero/hero2.jpg', 2],
    ['Up to 40% Off', 'Limited-time offers. Free shipping over ₹5,000.', 'Shop Sale', 'shop?sale=1', 'themes/luxury/assets/img/hero/hero3.jpg', 3],
];
// Copy hero images into uploads for consistent upload_url
@mkdir(UPLOAD_PATH . '/hero', 0755, true);
foreach (['hero1.jpg', 'hero2.jpg', 'hero3.jpg'] as $h) {
    $src = THEME_PATH . '/luxury/assets/img/hero/' . $h;
    $dst = UPLOAD_PATH . '/hero/' . $h;
    if (file_exists($src)) {
        copy($src, $dst);
    }
}
$banners[0][4] = 'hero/hero1.jpg';
$banners[1][4] = 'hero/hero2.jpg';
$banners[2][4] = 'hero/hero3.jpg';
foreach ($banners as $b) {
    Database::insert('banners', [
        'title' => $b[0],
        'subtitle' => $b[1],
        'button_text' => $b[2],
        'button_link' => $b[3],
        'image' => $b[4],
        'sort_order' => $b[5],
        'status' => 1,
    ]);
}

echo "Media seed complete. Products: " . count($products) . "\n";
