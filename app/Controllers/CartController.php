<?php
declare(strict_types=1);

class CartController
{
    public function index(): void
    {
        $coupon = $_SESSION['coupon'] ?? null;
        $totals = Cart::totals($coupon);
        $totalsOnline = Cart::totals($coupon, 'razorpay');
        $totalsCod = Cart::totals($coupon, 'cod');
        view_theme('cart', [
            'title' => 'Cart — ' . setting('store_name'),
            'items' => Cart::items(),
            'totals' => $totals,
            'totals_online' => $totalsOnline,
            'totals_cod' => $totalsCod,
            'coupon_code' => $coupon,
            'coupon_offers' => Coupon::offersForCart(Cart::subtotal(), $coupon),
        ]);
    }

    public function add(): void
    {
        if (!is_post() || !verify_csrf($_POST['_csrf'] ?? null)) {
            redirect('cart');
        }
        $id = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        $size = $_POST['size'] ?? null;
        $color = $_POST['color'] ?? null;
        Cart::add($id, $qty, $size ?: null, $color ?: null);
        flash('success', 'Added to bag.');
        if (!empty($_POST['ajax'])) {
            json_response(['ok' => true, 'count' => cart_count()]);
        }
        $redirect = $_POST['redirect'] ?? 'cart';
        redirect($redirect);
    }

    public function update(): void
    {
        if (!is_post() || !verify_csrf($_POST['_csrf'] ?? null)) {
            redirect('cart');
        }
        foreach (($_POST['qty'] ?? []) as $key => $qty) {
            Cart::update((string) $key, (int) $qty);
        }
        if (array_key_exists('coupon_code', $_POST)) {
            $this->applyCouponCode((string) $_POST['coupon_code']);
        }
        redirect('cart');
    }

    public function applyCoupon(): void
    {
        if (!is_post() || !verify_csrf($_POST['_csrf'] ?? null)) {
            redirect('cart');
        }
        $this->applyCouponCode((string) ($_POST['coupon_code'] ?? ''));
        $back = (string) ($_POST['return_to'] ?? 'cart');
        if (!in_array($back, ['cart', 'checkout'], true)) {
            $back = 'cart';
        }
        redirect($back);
    }

    public function removeCoupon(): void
    {
        unset($_SESSION['coupon']);
        flash('success', 'Coupon removed.');
        $back = (string) ($_GET['return'] ?? 'cart');
        if (!in_array($back, ['cart', 'checkout'], true)) {
            $back = 'cart';
        }
        redirect($back);
    }

    private function applyCouponCode(string $raw): void
    {
        $code = strtoupper(trim($raw));
        if ($code === '') {
            unset($_SESSION['coupon']);
            flash('success', 'Coupon cleared.');
            return;
        }
        $sub = Cart::subtotal();
        $coupon = Coupon::findByCode($code);
        if (!$coupon || !(int) $coupon['status']) {
            unset($_SESSION['coupon']);
            flash('error', 'This coupon is not valid.');
            return;
        }
        if ($coupon['starts_at'] && strtotime((string) $coupon['starts_at']) > time()) {
            unset($_SESSION['coupon']);
            flash('error', 'This coupon is not active yet.');
            return;
        }
        if ($coupon['expires_at'] && strtotime((string) $coupon['expires_at']) < time()) {
            unset($_SESSION['coupon']);
            flash('error', 'This coupon has expired.');
            return;
        }
        if ($coupon['usage_limit'] !== null && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            unset($_SESSION['coupon']);
            flash('error', 'This coupon has reached its usage limit.');
            return;
        }
        $min = (float) $coupon['min_order'];
        if ($sub < $min) {
            unset($_SESSION['coupon']);
            flash('error', 'Add ' . money($min - $sub) . ' more to use ' . $code . ' (min ' . money($min) . ').');
            return;
        }
        $_SESSION['coupon'] = $code;
        $save = Coupon::discountAmount($coupon, $sub);
        flash('success', $code . ' applied — you save ' . money($save) . '.');
    }

    public function remove(): void
    {
        $key = (string) ($_GET['key'] ?? '');
        if ($key !== '') {
            Cart::remove($key);
        }
        redirect('cart');
    }
}
