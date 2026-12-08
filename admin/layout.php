<?php
$user = current_user();
$nav = [
    'dashboard' => ['label' => 'Dashboard', 'icon' => 'dash'],
    'products' => ['label' => 'Products', 'icon' => 'box'],
    'categories' => ['label' => 'Categories', 'icon' => 'grid'],
    'orders' => ['label' => 'Orders', 'icon' => 'bag'],
    'customers' => ['label' => 'Customers', 'icon' => 'users'],
    'coupons' => ['label' => 'Coupons', 'icon' => 'tag'],
    'banners' => ['label' => 'Banners', 'icon' => 'image'],
    'pages' => ['label' => 'Pages', 'icon' => 'file'],
    'marketing' => ['label' => 'SEO & Ads', 'icon' => 'mega'],
    'reports' => ['label' => 'Reports', 'icon' => 'chart'],
    'team' => ['label' => 'Team & Roles', 'icon' => 'shield'],
    'settings' => ['label' => 'Settings', 'icon' => 'gear'],
];
$nav = array_filter($nav, static fn($item, $key) => admin_can_access($key), ARRAY_FILTER_USE_BOTH);
$current = $_GET['page'] ?? 'dashboard';
$storeName = setting('store_name', 'Areeba Fashion');

$icons = [
    'dash' => '<path d="M4 4h7v7H4zM13 4h7v4h-7zM13 10h7v10h-7zM4 13h7v7H4z"/>',
    'box' => '<path d="M4 8l8-4 8 4v9l-8 4-8-4z"/><path d="M12 12v9M4 8l8 4 8-4"/>',
    'grid' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>',
    'bag' => '<path d="M6 8h12l-1 11H7z"/><path d="M9 8V6a3 3 0 016 0v2"/>',
    'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 19c1.2-3 10.8-3 12 0"/><circle cx="17" cy="9" r="2.2"/><path d="M15.5 19c.5-1.6 2.8-2.4 4.5-2"/>',
    'tag' => '<path d="M3 12l9-9h6v6l-9 9z"/><circle cx="15.5" cy="5.5" r="1"/>',
    'image' => '<rect x="4" y="5" width="16" height="14" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="M4 16l5-4 4 3 3-2 4 3"/>',
    'file' => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/>',
    'mega' => '<path d="M4 10v4l12 3V7z"/><path d="M16 9.5A4.5 4.5 0 0120 14"/><path d="M16 14.5A4.5 4.5 0 0020 10"/>',
    'chart' => '<path d="M4 19V5M4 19h16"/><path d="M8 16V10M12 16V7M16 16v-5"/>',
    'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8.5-8 10-4.5-1.5-8-5-8-10V6z"/><path d="M9 12l2 2 4-4"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 3v2M12 19v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M3 12h2M19 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Admin') ?> — <?= e($storeName) ?> Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/admin.css?v=7">
</head>
<body class="admin-app">
<aside class="sidebar">
  <div class="brand">
    <span class="brand-mark">A</span>
    <div>
      <strong>Areeba</strong>
      <small>Commerce OS</small>
    </div>
  </div>
  <nav class="side-nav">
    <p class="nav-label">Menu</p>
    <?php foreach ($nav as $key => $item): ?>
      <a class="nav-link <?= $current === $key || ($current === 'product-edit' && $key === 'products') || ($current === 'order-view' && $key === 'orders') ? 'active' : '' ?>" href="index.php?page=<?= e($key) ?>">
        <svg class="nav-ico" viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$item['icon']] ?? '' ?></svg>
        <span><?= e($item['label']) ?></span>
      </a>
    <?php endforeach; ?>
  </nav>
  <div class="side-foot">
    <a class="side-foot-link" href="<?= e(base_url()) ?>" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M10 5H5v14h14v-5"/></svg>
      View storefront
    </a>
    <a class="side-foot-link danger" href="<?= e(base_url('logout')) ?>">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 5H5v14h5M14 8l4 4-4 4M9 12h9"/></svg>
      Logout
    </a>
  </div>
</aside>

<div class="main">
  <header class="topbar">
    <div class="topbar-left">
      <div class="topbar-crumb">Admin / <strong><?= e($title ?? 'Dashboard') ?></strong></div>
      <h1 class="topbar-title"><?= e($title ?? 'Admin') ?></h1>
    </div>
    <div class="topbar-right">
      <a class="topbar-chip" href="<?= e(base_url()) ?>" target="_blank" rel="noopener">Live store</a>
      <div class="user-chip">
        <span class="user-avatar"><?= e(strtoupper(substr((string) ($user['name'] ?? 'A'), 0, 1))) ?></span>
        <div class="user-meta">
          <strong><?= e($user['name'] ?? 'Admin') ?></strong>
          <small><?= e(admin_role_label((string) ($user['role'] ?? 'admin'))) ?></small>
        </div>
      </div>
    </div>
  </header>
  <div class="content">
    <?php if ($msg = flash('success')): ?><div class="alert success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($msg = flash('error')): ?><div class="alert error"><?= e($msg) ?></div><?php endif; ?>
    <?= $content ?>
  </div>
</div>
</body>
</html>
