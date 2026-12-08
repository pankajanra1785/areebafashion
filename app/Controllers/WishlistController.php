<?php
declare(strict_types=1);

class WishlistController
{
    public function index(): void
    {
        $products = [];
        $user = current_user();
        if ($user) {
            $t = Database::table('wishlists');
            $p = Database::table('products');
            $products = Database::fetchAll(
                "SELECT p.* FROM `$t` w JOIN `$p` p ON p.id = w.product_id WHERE w.user_id = ? AND p.status = 1",
                [$user['id']]
            );
        } else {
            $ids = $_SESSION['wishlist'] ?? [];
            foreach ($ids as $id) {
                $prod = Product::find((int) $id);
                if ($prod && (int) $prod['status']) {
                    $products[] = $prod;
                }
            }
        }
        view_theme('wishlist', [
            'title' => 'Wishlist — ' . setting('store_name'),
            'products' => $products,
        ]);
    }

    public function toggle(): void
    {
        $id = (int) ($_GET['id'] ?? $_POST['product_id'] ?? 0);
        if (!$id) {
            redirect('wishlist');
        }
        $user = current_user();
        if ($user) {
            $t = Database::table('wishlists');
            $exists = Database::fetch("SELECT id FROM `$t` WHERE user_id = ? AND product_id = ?", [$user['id'], $id]);
            if ($exists) {
                Database::delete('wishlists', 'id = ?', [$exists['id']]);
                flash('success', 'Removed from wishlist.');
            } else {
                Database::insert('wishlists', ['user_id' => $user['id'], 'product_id' => $id]);
                flash('success', 'Added to wishlist.');
            }
        } else {
            $list = $_SESSION['wishlist'] ?? [];
            if (in_array($id, $list, true)) {
                $list = array_values(array_diff($list, [$id]));
                flash('success', 'Removed from wishlist.');
            } else {
                $list[] = $id;
                flash('success', 'Added to wishlist.');
            }
            $_SESSION['wishlist'] = $list;
        }
        $back = $_SERVER['HTTP_REFERER'] ?? base_url('wishlist');
        header('Location: ' . $back);
        exit;
    }
}
