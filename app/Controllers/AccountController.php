<?php
declare(strict_types=1);

class AccountController
{
    public function profile(): void
    {
        $user = current_user();
        if (!$user) {
            redirect('login');
        }
        if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
            Database::update('users', [
                'name' => trim((string) $_POST['name']),
                'phone' => trim((string) ($_POST['phone'] ?? '')),
            ], 'id = :wid', ['wid' => $user['id']]);
            set_setting('user_address_' . $user['id'], json_encode([
                'address' => trim((string) ($_POST['address'] ?? '')),
                'city' => trim((string) ($_POST['city'] ?? '')),
                'state' => trim((string) ($_POST['state'] ?? '')),
                'pincode' => trim((string) ($_POST['pincode'] ?? '')),
            ]));
            flash('success', 'Profile updated.');
            redirect('account');
        }
        $addr = json_decode((string) setting('user_address_' . $user['id'], '{}'), true) ?: [];
        view_theme('account-profile', [
            'title' => 'Edit Profile — ' . setting('store_name'),
            'user' => $user,
            'addr' => $addr,
        ]);
    }

    public function index(): void
    {
        $user = current_user();
        if (!$user) {
            redirect('login');
        }
        $orders = Order::forUser((int) $user['id']);
        foreach ($orders as &$order) {
            $items = Order::items((int) $order['id']);
            $order['item_count'] = array_sum(array_map(static fn($i) => (int) ($i['qty'] ?? 1), $items));
        }
        unset($order);
        $wishlistCount = wishlist_count();
        $addr = json_decode((string) setting('user_address_' . $user['id'], '{}'), true) ?: [];
        view_theme('account', [
            'title' => 'My Account — ' . setting('store_name'),
            'user' => $user,
            'orders' => $orders,
            'wishlist_count' => $wishlistCount,
            'addr' => $addr,
        ]);
    }

    public function login(): void
    {
        if (current_user()) {
            redirect('account');
        }
        if (is_post()) {
            if (!verify_csrf($_POST['_csrf'] ?? null)) {
                flash('error', 'Invalid session.');
                redirect('login');
            }
            $user = User::verify(trim((string) $_POST['email']), (string) $_POST['password']);
            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                flash('success', 'Welcome back!');
                redirect(in_array($user['role'], admin_panel_roles(), true) ? 'admin/' : 'account');
            }
            flash('error', 'Invalid email or password.');
        }
        view_theme('login', ['title' => 'Login — ' . setting('store_name')]);
    }

    public function register(): void
    {
        if (current_user()) {
            redirect('account');
        }
        if (is_post()) {
            if (!verify_csrf($_POST['_csrf'] ?? null)) {
                flash('error', 'Invalid session.');
                redirect('register');
            }
            $name = trim((string) $_POST['name']);
            $email = trim((string) $_POST['email']);
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $password = (string) $_POST['password'];
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                flash('error', 'Please fill all fields (password min 6 chars).');
                redirect('register');
            }
            if (User::findByEmail($email)) {
                flash('error', 'Email already registered.');
                redirect('register');
            }
            $id = User::create([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'password' => $password,
                'role' => 'customer',
            ]);
            $_SESSION['user_id'] = $id;
            flash('success', 'Account created!');
            redirect('account');
        }
        view_theme('register', ['title' => 'Register — ' . setting('store_name')]);
    }

    public function logout(): void
    {
        unset($_SESSION['user_id']);
        redirect('home');
    }

    public function track(): void
    {
        $order = null;
        $items = [];
        $logs = [];
        if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
            $num = trim((string) $_POST['order_number']);
            $email = trim((string) $_POST['email']);
            $found = Order::findByNumber($num);
            if ($found && strcasecmp($found['email'], $email) === 0) {
                $order = $found;
                $items = Order::items((int) $order['id']);
                $logs = Order::logs((int) $order['id']);
            } else {
                flash('error', 'Order not found. Check number and email.');
            }
        }
        view_theme('track-order', [
            'title' => 'Track Order — ' . setting('store_name'),
            'order' => $order,
            'items' => $items,
            'logs' => $logs,
        ]);
    }
}
