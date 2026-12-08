<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_installed()) {
    header('Location: ../install/');
    exit;
}

ensure_user_roles_schema();

$page = $_GET['page'] ?? 'dashboard';
$public = ['login'];

if (!in_array($page, $public, true)) {
    if (!is_admin()) {
        header('Location: login.php');
        exit;
    }
    if (!admin_can_access($page)) {
        flash('error', 'Aapke role ke liye yeh page allowed nahi hai.');
        header('Location: index.php?page=dashboard');
        exit;
    }
}

$adminPages = [
    'dashboard' => 'Dashboard',
    'products' => 'Products',
    'product-edit' => 'Edit Product',
    'categories' => 'Categories',
    'orders' => 'Orders',
    'order-view' => 'Order',
    'customers' => 'Customers',
    'coupons' => 'Coupons',
    'banners' => 'Banners',
    'pages' => 'Pages',
    'settings' => 'Settings',
    'marketing' => 'SEO & Ads',
    'reports' => 'Reports',
    'team' => 'Team & Roles',
];

$file = __DIR__ . '/pages/' . $page . '.php';
if (!file_exists($file)) {
    $page = 'dashboard';
    $file = __DIR__ . '/pages/dashboard.php';
}

ob_start();
require $file;
$content = ob_get_clean();

if ($page === 'login') {
    echo $content;
    exit;
}

$title = $adminPages[$page] ?? 'Admin';
require __DIR__ . '/layout.php';
