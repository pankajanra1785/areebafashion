<?php
declare(strict_types=1);

class Product
{
    public static function all(array $filters = [], int $limit = 24, int $offset = 0): array
    {
        $t = Database::table('products');
        $c = Database::table('categories');
        $where = ['p.status = 1'];
        $params = [];

        if (!empty($filters['category_id'])) {
            $where[] = 'p.category_id = :cid';
            $params['cid'] = $filters['category_id'];
        }
        if (!empty($filters['category_ids']) && is_array($filters['category_ids'])) {
            $ids = array_values(array_filter(array_map('intval', $filters['category_ids'])));
            if ($ids) {
                $where[] = 'p.category_id IN (' . implode(',', $ids) . ')';
            } else {
                $where[] = '1 = 0';
            }
        }
        if (!empty($filters['featured'])) {
            $where[] = 'p.is_featured = 1';
        }
        if (!empty($filters['sale'])) {
            $where[] = 'p.is_sale = 1';
        }
        if (!empty($filters['q'])) {
            $where[] = '(p.name LIKE :q OR p.short_description LIKE :q2)';
            $params['q'] = '%' . $filters['q'] . '%';
            $params['q2'] = '%' . $filters['q'] . '%';
        }

        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM `$t` p
                LEFT JOIN `$c` c ON c.id = p.category_id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY p.id DESC LIMIT $limit OFFSET $offset";
        return Database::fetchAll($sql, $params);
    }

    public static function count(array $filters = []): int
    {
        $t = Database::table('products');
        $where = ['status = 1'];
        $params = [];
        if (!empty($filters['category_id'])) {
            $where[] = 'category_id = :cid';
            $params['cid'] = $filters['category_id'];
        }
        if (!empty($filters['category_ids']) && is_array($filters['category_ids'])) {
            $ids = array_values(array_filter(array_map('intval', $filters['category_ids'])));
            if ($ids) {
                $where[] = 'category_id IN (' . implode(',', $ids) . ')';
            } else {
                $where[] = '1 = 0';
            }
        }
        if (!empty($filters['q'])) {
            $where[] = '(name LIKE :q OR short_description LIKE :q2)';
            $params['q'] = '%' . $filters['q'] . '%';
            $params['q2'] = '%' . $filters['q'] . '%';
        }
        $row = Database::fetch('SELECT COUNT(*) AS c FROM `' . $t . '` WHERE ' . implode(' AND ', $where), $params);
        return (int) ($row['c'] ?? 0);
    }

    public static function find(int $id): ?array
    {
        $t = Database::table('products');
        return Database::fetch("SELECT * FROM `$t` WHERE id = ?", [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        $t = Database::table('products');
        $c = Database::table('categories');
        return Database::fetch(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM `$t` p LEFT JOIN `$c` c ON c.id = p.category_id
             WHERE p.slug = ? AND p.status = 1",
            [$slug]
        );
    }

    public static function related(int $categoryId, int $excludeId, int $limit = 4): array
    {
        $t = Database::table('products');
        return Database::fetchAll(
            "SELECT * FROM `$t` WHERE category_id = ? AND id != ? AND status = 1 ORDER BY id DESC LIMIT $limit",
            [$categoryId, $excludeId]
        );
    }

    public static function adminAll(?string $q = null): array
    {
        $t = Database::table('products');
        $c = Database::table('categories');
        if ($q) {
            return Database::fetchAll(
                "SELECT p.*, c.name AS category_name FROM `$t` p
                 LEFT JOIN `$c` c ON c.id = p.category_id
                 WHERE p.name LIKE ? ORDER BY p.id DESC",
                ['%' . $q . '%']
            );
        }
        return Database::fetchAll(
            "SELECT p.*, c.name AS category_name FROM `$t` p
             LEFT JOIN `$c` c ON c.id = p.category_id ORDER BY p.id DESC"
        );
    }

    public static function save(array $data, ?int $id = null): int
    {
        if ($id) {
            Database::update('products', $data, 'id = :wid', ['wid' => $id]);
            return $id;
        }
        return Database::insert('products', $data);
    }

    public static function delete(int $id): void
    {
        Database::delete('products', 'id = ?', [$id]);
        Database::delete('product_images', 'product_id = ?', [$id]);
        Database::delete('product_variants', 'product_id = ?', [$id]);
    }

    public static function forMerchantFeed(): array
    {
        $t = Database::table('products');
        $c = Database::table('categories');
        return Database::fetchAll(
            "SELECT p.*, c.name AS category_name FROM `$t` p
             LEFT JOIN `$c` c ON c.id = p.category_id WHERE p.status = 1"
        );
    }

    public static function images(int $productId): array
    {
        $t = Database::table('product_images');
        return Database::fetchAll(
            "SELECT * FROM `$t` WHERE product_id = ? ORDER BY sort_order ASC, id ASC",
            [$productId]
        );
    }

    public static function galleryPaths(array $product): array
    {
        $paths = [];
        if (!empty($product['image'])) {
            $paths[] = $product['image'];
        }
        foreach (self::images((int) $product['id']) as $img) {
            if (!in_array($img['path'], $paths, true)) {
                $paths[] = $img['path'];
            }
        }
        return $paths ?: [''];
    }

    public static function variants(int $productId): array
    {
        $t = Database::table('product_variants');
        return Database::fetchAll("SELECT * FROM `$t` WHERE product_id = ? ORDER BY id ASC", [$productId]);
    }

    public static function saveImages(int $productId, array $paths, ?string $featured = null): void
    {
        Database::delete('product_images', 'product_id = ?', [$productId]);
        foreach (array_values($paths) as $i => $path) {
            if ($path === '') {
                continue;
            }
            Database::insert('product_images', [
                'product_id' => $productId,
                'path' => $path,
                'sort_order' => $i,
            ]);
        }
        if ($featured) {
            Database::update('products', ['image' => $featured], 'id = :wid', ['wid' => $productId]);
        } elseif ($paths) {
            Database::update('products', ['image' => $paths[0]], 'id = :wid', ['wid' => $productId]);
        }
    }

    public static function saveVariants(int $productId, array $variants): void
    {
        Database::delete('product_variants', 'product_id = ?', [$productId]);
        foreach ($variants as $v) {
            if (empty($v['size']) && empty($v['color'])) {
                continue;
            }
            Database::insert('product_variants', [
                'product_id' => $productId,
                'sku' => $v['sku'] ?? null,
                'size' => $v['size'] ?? null,
                'color' => $v['color'] ?? null,
                'price' => isset($v['price']) && $v['price'] !== '' ? (float) $v['price'] : null,
                'stock' => (int) ($v['stock'] ?? 0),
            ]);
        }
    }

    public static function discountPercent(array $product): int
    {
        $price = (float) $product['price'];
        $compare = (float) ($product['compare_price'] ?? 0);
        if ($compare <= $price || $price <= 0) {
            return 0;
        }
        return (int) round((($compare - $price) / $compare) * 100);
    }
}
