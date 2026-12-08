<?php
/**
 * Collapse similar categories + assign each product to exactly one related category.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_installed()) {
    fwrite(STDERR, "Not installed\n");
    exit(1);
}

/** Canonical categories to keep (slug => display name) */
$keep = [
    'women-kurtis' => 'Women Kurtis',
    'jackets-and-coats' => 'Jackets And Coats',
    'women-sweatshirts-hoodies' => 'Women Sweatshirts & Hoodies',
    'women-trousers-pants' => 'Trousers & Pants',
    'women-dresses' => 'Women Dresses',
    'tops-and-bottom-sets' => 'Tops And Bottom Sets',
    'men-polo-t-shirts' => 'Men Polo T-Shirts',
    'kids-girls-co-ord-sets' => 'Kids – Girls Co-Ord Sets',
];

/** Old slug → canonical slug */
$mergeMap = [
    'dresses' => 'women-dresses',
    'trousers' => 'women-trousers-pants',
    'trousers-pants' => 'women-trousers-pants',
    'uncategorized' => 'women-trousers-pants',
];

function infer_category_slug(string $name): string
{
    $n = mb_strtolower($name);

    if (preg_match('/\b(girl|girls|kid|kids|children)\b/u', $n)) {
        return 'kids-girls-co-ord-sets';
    }
    if (preg_match('/\b(men|mens|man)\b|\bpolo\b/u', $n)) {
        return 'men-polo-t-shirts';
    }
    if (preg_match('/kurti|kurta|anarkali|tunic/u', $n)) {
        return 'women-kurtis';
    }
    // Jackets before hoodie (cropped hooded jacket)
    if (preg_match('/jacket|coat|biker|puffer|zip-up hoodie jacket|hooded zip/u', $n)) {
        return 'jackets-and-coats';
    }
    if (preg_match('/sweatshirt|hoodie/u', $n)) {
        return 'women-sweatshirts-hoodies';
    }
    if (preg_match('/night suit|loungewear|co-?ord|peplum|top\s*&\s*pajama|top \+ pajama/u', $n)) {
        return 'tops-and-bottom-sets';
    }
    if (preg_match('/\bdress\b/u', $n)) {
        return 'women-dresses';
    }
    if (preg_match('/trouser|pant|palazzo|lounge pants/u', $n)) {
        return 'women-trousers-pants';
    }

    return 'women-trousers-pants';
}

echo "=== Category cleanup ===\n";

// Ensure canonical categories exist / rename
$slugToId = [];
foreach ($keep as $slug => $name) {
    $row = Category::findBySlug($slug);
    if (!$row) {
        // try find inactive / any
        $row = Database::fetch(
            'SELECT * FROM `' . Database::table('categories') . '` WHERE slug = ?',
            [$slug]
        );
    }
    if ($row) {
        Category::save([
            'name' => $name,
            'slug' => $slug,
            'status' => 1,
        ], (int) $row['id']);
        $slugToId[$slug] = (int) $row['id'];
        echo "Keep/rename: $name ($slug)\n";
    } else {
        $id = Category::save([
            'name' => $name,
            'slug' => $slug,
            'status' => 1,
            'sort_order' => count($slugToId),
        ]);
        $slugToId[$slug] = $id;
        echo "Created: $name ($slug)\n";
    }
}

// Move products from merge sources into targets first
foreach ($mergeMap as $fromSlug => $toSlug) {
    $from = Database::fetch(
        'SELECT * FROM `' . Database::table('categories') . '` WHERE slug = ?',
        [$fromSlug]
    );
    if (!$from || !isset($slugToId[$toSlug])) {
        continue;
    }
    $toId = $slugToId[$toSlug];
    Database::query(
        'UPDATE `' . Database::table('products') . '` SET category_id = ? WHERE category_id = ?',
        [$toId, (int) $from['id']]
    );
    echo "Merged products: $fromSlug → $toSlug\n";
}

// Re-assign every product to one inferred related category
$products = Database::fetchAll('SELECT id, name, category_id FROM `' . Database::table('products') . '`');
$moved = 0;
foreach ($products as $p) {
    $targetSlug = infer_category_slug((string) $p['name']);
    if (!isset($slugToId[$targetSlug])) {
        $targetSlug = 'women-trousers-pants';
    }
    $targetId = $slugToId[$targetSlug];
    if ((int) $p['category_id'] !== $targetId) {
        Database::update('products', ['category_id' => $targetId], 'id = :wid', ['wid' => (int) $p['id']]);
        $moved++;
        echo "  → {$p['name']}  =>  $targetSlug\n";
    }
}
echo "Reassigned: $moved products\n";

// Delete non-canonical categories
$all = Database::fetchAll('SELECT * FROM `' . Database::table('categories') . '`');
$deleted = 0;
foreach ($all as $cat) {
    $slug = (string) $cat['slug'];
    if (isset($keep[$slug])) {
        continue;
    }
    // Safety: move any leftover products
    $fallback = $slugToId['women-trousers-pants'];
    Database::query(
        'UPDATE `' . Database::table('products') . '` SET category_id = ? WHERE category_id = ?',
        [$fallback, (int) $cat['id']]
    );
    Category::delete((int) $cat['id']);
    $deleted++;
    echo "Deleted category: {$cat['name']} ($slug)\n";
}
echo "Deleted: $deleted categories\n";

// Sort order
$order = array_keys($keep);
foreach ($order as $i => $slug) {
    if (isset($slugToId[$slug])) {
        Category::save(['sort_order' => $i], $slugToId[$slug]);
    }
}

// Refresh cover images
$n = Category::refreshCoverImages();
echo "Cover images refreshed: $n\n\n";

echo "=== Final counts ===\n";
foreach (Category::all() as $c) {
    echo sprintf("%-32s %3d\n", $c['name'], Category::productCount((int) $c['id']));
}
$total = Database::fetch('SELECT COUNT(*) AS c FROM `' . Database::table('products') . '`');
echo 'Total products: ' . ($total['c'] ?? 0) . "\n";
