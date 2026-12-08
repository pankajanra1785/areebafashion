<?php
declare(strict_types=1);

class CheckoutController
{
    public function buyNow(): void
    {
        if (!is_post() || !verify_csrf($_POST['_csrf'] ?? null)) {
            redirect('shop');
        }
        Cart::clear();
        $id = (int) ($_POST['product_id'] ?? 0);
        $qty = max(1, (int) ($_POST['qty'] ?? 1));
        Cart::add($id, $qty, $_POST['size'] ?? null, $_POST['color'] ?? null);
        $prefer = (string) ($_POST['prefer_payment'] ?? 'razorpay');
        $_SESSION['prefer_payment'] = in_array($prefer, ['razorpay', 'cod'], true) ? $prefer : 'razorpay';
        redirect('checkout');
    }

    public function index(): void
    {
        if (!Cart::items()) {
            flash('error', 'Your bag is empty.');
            redirect('shop');
        }
        $coupon = $_SESSION['coupon'] ?? null;
        $totals = Cart::totals($coupon);
        $totalsOnline = Cart::totals($coupon, 'razorpay');
        $totalsCod = Cart::totals($coupon, 'cod');
        $user = current_user();
        // Prefer showing online pay even when Razorpay keys missing (still works as COD fallback in place())
        $razorpayOn = setting('razorpay_enabled', '0') === '1' && setting('razorpay_key');
        $prefer = $_SESSION['prefer_payment'] ?? 'razorpay';
        if (!$razorpayOn) {
            $prefer = 'cod';
        }
        view_theme('checkout', [
            'title' => 'Checkout — ' . setting('store_name'),
            'items' => Cart::items(),
            'totals' => $totals,
            'totals_online' => $totalsOnline,
            'totals_cod' => $totalsCod,
            'user' => $user,
            'razorpay_key' => setting('razorpay_key'),
            'cod_enabled' => setting('cod_enabled', '1') === '1',
            'razorpay_enabled' => $razorpayOn,
            'prefer_payment' => $prefer,
            'coupon_code' => $coupon,
            'coupon_offers' => Coupon::offersForCart(Cart::subtotal(), $coupon),
        ]);
    }

    public function place(): void
    {
        if (!is_post() || !verify_csrf($_POST['_csrf'] ?? null)) {
            redirect('checkout');
        }
        if (!Cart::items()) {
            redirect('shop');
        }

        $couponCode = $_SESSION['coupon'] ?? null;
        $method = $_POST['payment_method'] ?? 'cod';
        $razorpayOk = setting('razorpay_enabled') === '1' && setting('razorpay_key');
        if ($method === 'razorpay' && !$razorpayOk) {
            $method = 'cod';
        }
        $totals = Cart::totals($couponCode, $method === 'razorpay' ? 'razorpay' : 'cod');

        $user = current_user();
        $email = trim((string) $_POST['email']);
        $this->captureCheckoutAccountIntent($email, $user);

        $orderNumber = Order::generateNumber();
        $orderData = [
            'order_number' => $orderNumber,
            'user_id' => $user['id'] ?? null,
            'email' => $email,
            'phone' => trim((string) $_POST['phone']),
            'billing_name' => trim((string) $_POST['name']),
            'billing_address' => trim((string) $_POST['address']),
            'billing_city' => trim((string) $_POST['city']),
            'billing_state' => trim((string) ($_POST['state'] ?? '')),
            'billing_pincode' => trim((string) $_POST['pincode']),
            'subtotal' => $totals['subtotal'],
            'shipping_amount' => $totals['shipping'],
            'discount_amount' => $totals['discount'],
            'total' => $totals['total'],
            'coupon_code' => $couponCode,
            'payment_method' => $method,
            'payment_status' => 'pending',
            'status' => 'pending',
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];

        // If guest chose create/login with existing account, attach user_id now
        $intent = $_SESSION['checkout_account'] ?? null;
        if (!$user && is_array($intent) && !empty($intent['user_id'])) {
            $orderData['user_id'] = (int) $intent['user_id'];
        }

        $items = [];
        foreach (Cart::items() as $item) {
            $items[] = [
                'product_id' => $item['product_id'],
                'product_name' => $item['name'],
                'sku' => $item['sku'] ?? null,
                'size' => $item['size'] ?? null,
                'color' => $item['color'] ?? null,
                'price' => $item['price'],
                'qty' => $item['qty'],
                'total' => $item['price'] * $item['qty'],
            ];
        }

        $orderId = Order::create($orderData, $items);

        if ($totals['coupon']) {
            Coupon::incrementUse((int) $totals['coupon']['id']);
            Database::insert('coupon_uses', [
                'coupon_id' => $totals['coupon']['id'],
                'order_id' => $orderId,
                'user_id' => $user['id'] ?? null,
            ]);
        }

        if ($method === 'razorpay') {
            $_SESSION['pending_order_id'] = $orderId;
            json_response([
                'ok' => true,
                'razorpay' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'amount' => (int) round($totals['total'] * 100),
                'currency' => config('app.currency', 'INR'),
                'key' => setting('razorpay_key'),
                'name' => setting('store_name', 'Store'),
                'prefill' => [
                    'name' => $orderData['billing_name'],
                    'email' => $orderData['email'],
                    'contact' => $orderData['phone'],
                ],
            ]);
        }

        $this->fulfillCustomerAccountAndNotify($orderId);
        Cart::clear();
        unset($_SESSION['coupon']);
        redirect('order-success/' . $orderNumber);
    }

    public function razorpayVerify(): void
    {
        if (!is_post()) {
            redirect('checkout');
        }
        $orderId = (int) ($_POST['order_id'] ?? $_SESSION['pending_order_id'] ?? 0);
        $paymentId = (string) ($_POST['razorpay_payment_id'] ?? '');
        $order = Order::find($orderId);
        if (!$order) {
            flash('error', 'Order not found.');
            redirect('checkout');
        }

        // Signature verification when secret is set
        $secret = setting('razorpay_secret');
        $orderIdRz = (string) ($_POST['razorpay_order_id'] ?? '');
        $signature = (string) ($_POST['razorpay_signature'] ?? '');
        $valid = true;
        if ($secret && $orderIdRz && $signature) {
            $expected = hash_hmac('sha256', $orderIdRz . '|' . $paymentId, $secret);
            $valid = hash_equals($expected, $signature);
        }

        if ($valid && $paymentId) {
            Database::update('orders', [
                'payment_status' => 'paid',
                'payment_id' => $paymentId,
                'status' => 'paid',
            ], 'id = :wid', ['wid' => $orderId]);
            Database::insert('payments', [
                'order_id' => $orderId,
                'method' => 'razorpay',
                'transaction_id' => $paymentId,
                'amount' => $order['total'],
                'status' => 'paid',
                'raw_response' => json_encode($_POST),
            ]);
            Order::updateStatus($orderId, 'paid', 'Razorpay payment received');
            $this->fulfillCustomerAccountAndNotify($orderId);
            Cart::clear();
            unset($_SESSION['coupon'], $_SESSION['pending_order_id']);
            redirect('order-success/' . $order['order_number']);
        }

        flash('error', 'Payment verification failed.');
        redirect('checkout');
    }

    public function success(string $orderNumber): void
    {
        $order = Order::findByNumber($orderNumber);
        if (!$order) {
            redirect('home');
        }
        $items = Order::items((int) $order['id']);
        $accountCreated = !empty($_SESSION['checkout_account_created']);
        $mailOk = array_key_exists('checkout_mail_ok', $_SESSION)
            ? (bool) $_SESSION['checkout_mail_ok']
            : true;
        unset($_SESSION['checkout_account_created'], $_SESSION['checkout_mail_ok']);

        view_theme('order-success', [
            'title' => 'Order Confirmed — ' . setting('store_name'),
            'order' => $order,
            'items' => $items,
            'account_created' => $accountCreated,
            'mail_ok' => $mailOk,
            'user' => current_user(),
            'purchase_event' => Seo::trackEvent('Purchase', [
                'value' => (float) $order['total'],
                'currency' => config('app.currency', 'INR'),
                'content_ids' => array_column($items, 'product_id'),
            ]),
        ]);
    }

    /**
     * Guest opted in to create account (or login with existing email + password).
     * Stores intent in session for COD + Razorpay verify paths.
     */
    private function captureCheckoutAccountIntent(string $email, ?array $user): void
    {
        unset($_SESSION['checkout_account']);

        if ($user) {
            return;
        }

        $wantAccount = !empty($_POST['create_account']);
        if (!$wantAccount) {
            return;
        }

        $password = (string) ($_POST['account_password'] ?? '');
        $confirm = (string) ($_POST['account_password_confirm'] ?? '');

        if (strlen($password) < 6) {
            flash('error', 'Password must be at least 6 characters to create an account.');
            redirect('checkout');
        }
        if ($password !== $confirm) {
            flash('error', 'Passwords do not match.');
            redirect('checkout');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Enter a valid email to create an account.');
            redirect('checkout');
        }

        $existing = User::findByEmail($email);
        if ($existing) {
            if (!(int) ($existing['status'] ?? 0) || !password_verify($password, (string) $existing['password'])) {
                flash('error', 'This email already has an account. Enter the correct password, or uncheck “create an account”.');
                redirect('checkout');
            }
            $_SESSION['checkout_account'] = [
                'mode' => 'login',
                'user_id' => (int) $existing['id'],
            ];
            return;
        }

        $_SESSION['checkout_account'] = [
            'mode' => 'create',
            'password' => $password,
            'name' => trim((string) ($_POST['name'] ?? '')),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'email' => $email,
        ];
    }

    /**
     * Create / link customer account when guest opted in; always send order email.
     * Soft-fails on mail errors so checkout still succeeds.
     */
    private function fulfillCustomerAccountAndNotify(int $orderId): void
    {
        if (!empty($_SESSION['order_notified_' . $orderId])) {
            return;
        }

        $order = Order::find($orderId);
        if (!$order) {
            return;
        }

        $email = trim((string) ($order['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $intent = $_SESSION['checkout_account'] ?? null;
        unset($_SESSION['checkout_account']);

        $accountCreated = false;
        $plainPassword = null;
        $userId = (int) ($order['user_id'] ?? 0);
        $autoLogin = false;

        if ($userId <= 0 && is_array($intent)) {
            if (($intent['mode'] ?? '') === 'login' && !empty($intent['user_id'])) {
                $userId = (int) $intent['user_id'];
                $autoLogin = true;
            } elseif (($intent['mode'] ?? '') === 'create' && !empty($intent['password'])) {
                $existing = User::findByEmail($email);
                if ($existing) {
                    $userId = (int) $existing['id'];
                    $autoLogin = true;
                } else {
                    $plainPassword = (string) $intent['password'];
                    $userId = User::create([
                        'name' => trim((string) ($intent['name'] ?? $order['billing_name'] ?? '')) ?: 'Customer',
                        'email' => $email,
                        'phone' => trim((string) ($intent['phone'] ?? $order['phone'] ?? '')),
                        'password' => $plainPassword,
                        'role' => 'customer',
                        'status' => 1,
                    ]);
                    $accountCreated = true;
                    $autoLogin = true;
                }
            }
            if ($userId > 0) {
                Database::update('orders', ['user_id' => $userId], 'id = :wid', ['wid' => $orderId]);
                $order = Order::find($orderId) ?: $order;
                $order['user_id'] = $userId;
            }
        } elseif ($userId > 0 && is_array($intent) && ($intent['mode'] ?? '') === 'login') {
            $autoLogin = true;
        }

        if ($autoLogin && !current_user() && $userId > 0) {
            $_SESSION['user_id'] = $userId;
        }

        $items = Order::items($orderId);
        $storeName = (string) setting('store_name', 'Areeba Fashion');
        $mailOk = true;

        $orderHtml = Mailer::render('order_confirmation', [
            'order' => $order,
            'items' => $items,
            'storeName' => $storeName,
            'trackUrl' => base_url('track-order'),
            'shopUrl' => base_url('shop'),
        ]);
        if ($orderHtml === '' || !Mailer::send($email, 'Order ' . ($order['order_number'] ?? '') . ' confirmed — ' . $storeName, $orderHtml)) {
            $mailOk = false;
            error_log('Checkout: order confirmation email failed for order #' . $orderId);
        }

        // Welcome mail only when we created the account (password reminder)
        if ($accountCreated && $plainPassword !== null) {
            $user = User::find($userId) ?: [
                'name' => $order['billing_name'] ?? 'Customer',
                'email' => $email,
            ];
            $welcomeHtml = Mailer::render('account_welcome', [
                'user' => $user,
                'password' => $plainPassword,
                'loginUrl' => base_url('login'),
                'storeName' => $storeName,
            ]);
            if ($welcomeHtml === '' || !Mailer::send($email, 'Your ' . $storeName . ' account is ready', $welcomeHtml)) {
                $mailOk = false;
                error_log('Checkout: welcome email failed for order #' . $orderId);
            }
        }

        $_SESSION['checkout_account_created'] = $accountCreated;
        $_SESSION['checkout_mail_ok'] = $mailOk;
        $_SESSION['order_notified_' . $orderId] = 1;
    }
}
