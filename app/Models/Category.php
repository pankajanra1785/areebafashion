<?php
declare(strict_types=1);

class Category
{
    public static function all(bool $activeOnly = true): array
    {
        $t = Database::table('categories');
        $sql = "SELECT * FROM `$t`";
        if ($activeOnly) {
            $sql .= ' WHERE status = 1';
        }
        $sql .= ' ORDER BY sort_order ASC, name ASC';
        return Database::fetchAll($sql);
    }

    public static function find(int $id): ?array
    {
        $t = Database::table('categories');
        return Database::fetch("SELECT * FROM `$t` WHERE id = ?", [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        $t = Database::table('categories');
        return Database::fetch("SELECT * FROM `$t` WHERE slug = ? AND status = 1", [$slug]);
    }

    public static function save(array $data, ?int $id = null): int
    {
        if ($id) {
            Database::update('categories', $data, 'id = :wid', ['wid' => $id]);
            return $id;
        }
        return Database::insert('categories', $data);
    }

    public static function delete(int $id): void
    {
        Database::delete('categories', 'id = ?', [$id]);
    }

    public static function productCount(int $id): int
    {
        $t = Database::table('products');
        $row = Database::fetch("SELECT COUNT(*) AS c FROM `$t` WHERE category_id = ? AND status = 1", [$id]);
        return (int) ($row['c'] ?? 0);
    }

    /**
     * Pick the strongest product photo for a category card (portrait, quality, gallery depth).
     */
    public static function bestProductImage(int $categoryId, int $scan = 24): ?string
    {
        $products = Product::all(['category_id' => $categoryId], $scan);
        $bestPath = null;
        $bestScore = -1.0;

        foreach ($products as $p) {
            foreach (Product::galleryPaths($p) as $path) {
                if ($path === '') {
                    continue;
                }
                $abs = UPLOAD_PATH . '/' . ltrim($path, '/');
                if (!is_file($abs)) {
                    continue;
                }
                $size = (int) filesize($abs);
                if ($size < 15_000) {
                    continue;
                }
                $info = @getimagesize($abs);
                if (!$info || empty($info[0]) || empty($info[1])) {
                    continue;
                }
                $w = (int) $info[0];
                $h = (int) $info[1];
                $ratio = $h > 0 ? ($w / $h) : 1.0;
                // Prefer ~3:4 portrait (0.75) used by category cards
                $ratioScore = max(0, 1 - abs($ratio - 0.75) * 2.2);

                $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
                $fmtBonus = match ($ext) {
                    'webp', 'jpg', 'jpeg' => 1.0,
                    'png' => 0.55,
                    default => 0.4,
                };

                // Prefer solid product shots (~80KB–2MB); penalize tiny or huge dumps
                $mb = $size / 1_000_000;
                $sizeScore = ($mb >= 0.08 && $mb <= 2.2) ? 1.0 : (($mb < 0.08) ? 0.3 : 0.5);

                $score = ($ratioScore * 55)
                    + ($sizeScore * 20)
                    + ($fmtBonus * 12)
                    + (min(10, count(Product::galleryPaths($p))) * 1.5)
                    + (!empty($p['is_featured']) ? 6 : 0)
                    + (!empty($p['is_sale']) ? 2 : 0)
                    + min(8, $mb * 3);

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestPath = $path;
                }
            }
        }

        return $bestPath;
    }

    /** Persist best product photo onto each category.image */
    public static function refreshCoverImages(): int
    {
        $updated = 0;
        foreach (self::all(false) as $cat) {
            $path = self::bestProductImage((int) $cat['id']);
            if (!$path) {
                continue;
            }
            self::save(['image' => $path], (int) $cat['id']);
            $updated++;
        }
        return $updated;
    }

    /** Map a flat category into Men / Women / Kids for storefront nav. */
    public static function genderGroup(array $category): ?string
    {
        $hay = strtolower(trim(($category['name'] ?? '') . ' ' . ($category['slug'] ?? '')));
        if ($hay === '' || str_contains($hay, 'uncategor')) {
            return null;
        }
        if (preg_match('/\b(kids?|girls?|boys?|children)\b/u', $hay)) {
            return 'kids';
        }
        if (preg_match('/\b(men|mens|man)\b|\bpolo\b/u', $hay)) {
            return 'men';
        }
        if (preg_match('/\bwomen\b|\bwomens\b|\bladies\b|\bkurti|\bdress|\btop|\bset\b|jacket|coat|hoodie|sweatshirt|trouser|pant|palazzo/u', $hay)) {
            return 'women';
        }
        return 'women';
    }

    /**
     * @return array<int, array{key:string,label:string,items:array}>
     */
    public static function navGroups(?array $categories = null): array
    {
        $categories ??= self::all();
        $groups = [
            'men' => ['key' => 'men', 'label' => "Men's", 'items' => []],
            'women' => ['key' => 'women', 'label' => 'Women', 'items' => []],
            'kids' => ['key' => 'kids', 'label' => 'Kids', 'items' => []],
        ];
        foreach ($categories as $c) {
            $g = self::genderGroup($c);
            if ($g && isset($groups[$g])) {
                $groups[$g]['items'][] = $c;
            }
        }
        return array_values(array_filter($groups, static fn(array $g): bool => $g['items'] !== []));
    }

    public static function idsForGroup(string $group): array
    {
        $ids = [];
        foreach (self::all() as $c) {
            if (self::genderGroup($c) === $group) {
                $ids[] = (int) $c['id'];
            }
        }
        return $ids;
    }
}
