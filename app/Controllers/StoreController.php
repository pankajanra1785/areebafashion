<?php
declare(strict_types=1);

class StoreController
{
    public function home(): void
    {
        $banners = Banner::active();
        $categories = Category::all();
        $featured = Product::all(['featured' => true], 8);
        $sale = Product::all(['sale' => true], 8);
        $latest = Product::all([], 8);

        // Homepage: show up to 4 category product blocks (keeps page focused)
        $categorySections = [];
        $skipSlugs = ['uncategorized'];
        foreach ($categories as $cat) {
            if (count($categorySections) >= 4) {
                break;
            }
            $slug = strtolower((string) ($cat['slug'] ?? ''));
            if (in_array($slug, $skipSlugs, true)) {
                continue;
            }
            if (Category::productCount((int) $cat['id']) < 1) {
                continue;
            }
            $categorySections[] = [
                'category' => $cat,
                'products' => Product::all(['category_id' => (int) $cat['id']], 8),
            ];
        }

        view_theme('home', [
            'title' => setting('store_name', 'Areeba Fashion') . ' — Premium Fashion',
            'meta_description' => setting('meta_description'),
            'banners' => $banners,
            'categories' => $categories,
            'categorySections' => $categorySections,
            'featured' => $featured,
            'sale' => $sale,
            'latest' => $latest,
        ]);
    }

    public function shop(?string $categorySlug = null): void
    {
        $filters = [];
        $category = null;
        $navGroup = null;
        $groupKey = strtolower(trim((string) ($_GET['group'] ?? '')));
        if (in_array($groupKey, ['men', 'women', 'kids'], true) && !$categorySlug) {
            $ids = Category::idsForGroup($groupKey);
            $filters['category_ids'] = $ids;
            $navGroup = match ($groupKey) {
                'men' => "Men's",
                'women' => 'Women',
                'kids' => 'Kids',
            };
        }
        if ($categorySlug) {
            $category = Category::findBySlug($categorySlug);
            if ($category) {
                $filters['category_id'] = $category['id'];
            }
        }
        if (!empty($_GET['sale'])) {
            $filters['sale'] = true;
        }
        if (!empty($_GET['q'])) {
            $filters['q'] = trim((string) $_GET['q']);
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = ($groupKey || $categorySlug) ? 24 : 12;
        $total = Product::count($filters);
        $pager = paginate($total, $perPage, $page);
        $products = Product::all($filters, $pager['per_page'], $pager['offset']);
        $sort = $_GET['sort'] ?? 'newest';
        if ($sort === 'price_asc') {
            usort($products, fn($a, $b) => $a['price'] <=> $b['price']);
        } elseif ($sort === 'price_desc') {
            usort($products, fn($a, $b) => $b['price'] <=> $a['price']);
        }
        if (!empty($_GET['size'])) {
            $size = (string) $_GET['size'];
            $products = array_values(array_filter($products, fn($p) => str_contains((string) $p['sizes'], $size)));
        }
        if (!empty($_GET['color'])) {
            $color = (string) $_GET['color'];
            $products = array_values(array_filter($products, fn($p) => stripos((string) $p['colors'], $color) !== false));
        }
        if (!empty($_GET['max_price'])) {
            $max = (float) $_GET['max_price'];
            $products = array_values(array_filter($products, fn($p) => (float) $p['price'] <= $max));
        }
        $categories = Category::all();
        $groupCategories = [];
        if ($groupKey && in_array($groupKey, ['men', 'women', 'kids'], true)) {
            $groupCategories = array_values(array_filter(
                $categories,
                static fn(array $c): bool => Category::genderGroup($c) === $groupKey
            ));
        }
        $titleBase = $category['name'] ?? $navGroup ?? 'Shop';
        $activeFilters = [];
        if (!empty($_GET['size'])) {
            $activeFilters[] = ['label' => 'Size ' . $_GET['size'], 'key' => 'size'];
        }
        if (!empty($_GET['max_price'])) {
            $activeFilters[] = ['label' => 'Under ₹' . number_format((float) $_GET['max_price'], 0), 'key' => 'max_price'];
        }
        if (!empty($_GET['sale'])) {
            $activeFilters[] = ['label' => 'On Sale', 'key' => 'sale'];
        }

        view_theme('shop', [
            'title' => $titleBase . ' — ' . setting('store_name'),
            'products' => $products,
            'categories' => $categories,
            'group_categories' => $groupCategories,
            'category' => $category,
            'nav_group' => $navGroup,
            'group_key' => $groupKey ?: null,
            'pager' => $pager,
            'sort' => $sort,
            'total_count' => $total,
            'active_filters' => $activeFilters,
        ]);
    }

    public function product(string $slug): void
    {
        $product = Product::findBySlug($slug);
        if (!$product) {
            http_response_code(404);
            view_theme('404', ['title' => 'Product Not Found']);
            return;
        }
        $related = Product::related((int) $product['category_id'], (int) $product['id']);
        $gallery = Product::galleryPaths($product);
        $variants = Product::variants((int) $product['id']);
        if (!isset($_SESSION['recently_viewed'])) {
            $_SESSION['recently_viewed'] = [];
        }
        $_SESSION['recently_viewed'] = array_values(array_unique(array_merge(
            [(int) $product['id']],
            array_diff($_SESSION['recently_viewed'], [(int) $product['id']])
        )));
        $_SESSION['recently_viewed'] = array_slice($_SESSION['recently_viewed'], 0, 8);
        view_theme('product', [
            'title' => ($product['meta_title'] ?: $product['name']) . ' — ' . setting('store_name'),
            'meta_description' => $product['meta_description'] ?: $product['short_description'],
            'product' => $product,
            'gallery' => $gallery,
            'variants' => $variants,
            'related' => $related,
            'og_image' => upload_url((string) $product['image']),
            'canonical' => base_url('product/' . $product['slug']),
            'schema' => Seo::productSchema($product),
        ]);
    }

    public function quickView(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $product = Product::find($id);
        if (!$product || !(int) $product['status']) {
            echo '<p class="qv-empty">Product not found.</p>';
            return;
        }
        $gallery = Product::galleryPaths($product);
        $img = upload_url($gallery[0] ?? '');
        $off = Product::discountPercent($product);
        $short = trim((string) ($product['short_description'] ?? ''));
        if (mb_strlen($short) > 160) {
            $short = rtrim(mb_substr($short, 0, 157)) . '…';
        }
        ?>
        <div class="qv">
          <div class="qv-media">
            <img src="<?= e($img) ?>" alt="<?= e($product['name']) ?>" width="600" height="800" loading="eager">
          </div>
          <div class="qv-body">
            <h2 class="qv-title"><?= e($product['name']) ?></h2>
            <div class="qv-price price">
              <span class="now"><?= money($product['price']) ?></span>
              <?php if ($off): ?><span class="was"><?= money($product['compare_price']) ?></span><?php endif; ?>
              <?php if ($off): ?><span class="qv-off"><?= $off ?>% OFF</span><?php endif; ?>
            </div>
            <?php if ($short !== ''): ?>
              <p class="qv-desc"><?= e($short) ?></p>
            <?php endif; ?>
            <div class="qv-actions">
              <a class="btn btn-outline btn-block" href="<?= e(base_url('product/' . $product['slug'])) ?>">View details</a>
              <form method="post" action="<?= e(base_url('cart-add')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <input type="hidden" name="qty" value="1">
                <button class="btn btn-block" type="submit">Add to bag</button>
              </form>
            </div>
          </div>
        </div>
        <?php
    }

    public function search(): void
    {
        $q = trim((string) ($_GET['q'] ?? ''));
        $filters = $q !== '' ? ['q' => $q] : [];
        $products = $q !== '' ? Product::all($filters, 24) : [];
        view_theme('search', [
            'title' => 'Search — ' . setting('store_name'),
            'q' => $q,
            'products' => $products,
        ]);
    }

    public function page(string $slug): void
    {
        $page = Page::findBySlug($slug);
        if (!$page) {
            http_response_code(404);
            view_theme('404', ['title' => 'Page Not Found']);
            return;
        }
        $view = match ($slug) {
            'contact' => 'contact',
            'size-guide' => 'size-guide',
            default => 'page',
        };
        view_theme($view, [
            'title' => ($page['meta_title'] ?: $page['title']) . ' — ' . setting('store_name'),
            'meta_description' => $page['meta_description'],
            'page' => $page,
        ]);
    }

    public function contactSend(): void
    {
        if (!is_post() || !verify_csrf($_POST['_csrf'] ?? null)) {
            redirect('page/contact');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $topic = trim((string) ($_POST['topic'] ?? 'Other'));
        $message = trim((string) ($_POST['message'] ?? ''));

        if ($name === '' || !$email || $message === '') {
            flash('error', 'Please fill in your name, email and message.');
            redirect('page/contact');
        }

        try {
            $this->ensureContactMessagesTable();
            Database::insert('contact_messages', [
                'name' => mb_substr($name, 0, 120),
                'email' => (string) $email,
                'phone' => mb_substr($phone, 0, 30),
                'topic' => mb_substr($topic, 0, 80),
                'message' => mb_substr($message, 0, 2000),
                'ip' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            ]);
            flash('success', 'Thanks! Your message has been sent. We’ll get back to you soon.');
        } catch (Throwable $e) {
            flash('error', 'Could not send your message right now. Please try WhatsApp or call us.');
        }
        redirect('page/contact');
    }

    private function ensureContactMessagesTable(): void
    {
        $t = Database::table('contact_messages');
        Database::pdo()->exec(
            "CREATE TABLE IF NOT EXISTS `$t` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(120) NOT NULL,
                `email` VARCHAR(190) NOT NULL,
                `phone` VARCHAR(30) DEFAULT NULL,
                `topic` VARCHAR(80) DEFAULT NULL,
                `message` TEXT NOT NULL,
                `ip` VARCHAR(45) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    public function newsletter(): void
    {
        if (!is_post() || !verify_csrf($_POST['_csrf'] ?? null)) {
            redirect('home');
        }
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        if ($email) {
            try {
                $t = Database::table('newsletter_subscribers');
                $exists = Database::fetch("SELECT id FROM `$t` WHERE email = ?", [$email]);
                if (!$exists) {
                    Database::insert('newsletter_subscribers', ['email' => $email]);
                }
                flash('success', 'Thanks for subscribing!');
            } catch (Throwable $e) {
                flash('error', 'Could not subscribe right now.');
            }
        } else {
            flash('error', 'Please enter a valid email address.');
        }
        $back = trim((string) ($_POST['return_to'] ?? ''));
        if ($back !== '' && str_starts_with($back, base_url())) {
            header('Location: ' . $back);
            exit;
        }
        redirect('home');
    }
}
