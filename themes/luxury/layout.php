<?php
$storeName = setting('store_name', config('app.name', 'Areeba Fashion'));
$parts = preg_split('/\s+/', $storeName, 2);
$logoMain = $parts[0] ?? 'AREEBA';
$logoSub = $parts[1] ?? 'FASHION';
$primary = setting('theme_primary', '#D4AF37');
$bg = setting('theme_bg', '#FAF7F0');
$dark = setting('theme_dark', '#000000');
$headerBg = setting('theme_header', '#FFFFFF');
$storeLogo = setting('store_logo', 'brand/logo.png');
$logoUrl = $storeLogo ? upload_url($storeLogo) . '?v=' . (string) (@filemtime(UPLOAD_PATH . '/' . ltrim($storeLogo, '/')) ?: time()) : '';
$announcement = setting('announcement', 'Free Shipping on Orders Over ₹5,000');
$saleEnds = setting('sale_ends_at', date('Y-m-d H:i:s', strtotime('+7 days')));
$cats = Category::all();
$navGroups = Category::navGroups($cats);
$pageTitle = $title ?? $storeName;
$metaDesc = $meta_description ?? setting('meta_description');
$canonical = $canonical ?? null;
$ogImage = $og_image ?? ($logoUrl ?: null);
$routeNow = trim((string) ($_GET['route'] ?? 'home'), '/');
$firstSeg = explode('/', $routeNow)[0] ?: 'home';
$miniCart = Cart::items();
$miniTotals = Cart::totals($_SESSION['coupon'] ?? null);
$freeOver = (float) setting('free_shipping_over', 5000);
$shipProgress = $freeOver > 0 ? min(100, ($miniTotals['subtotal'] / $freeOver) * 100) : 100;
$shipLeft = max(0, $freeOver - $miniTotals['subtotal']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?= Seo::metaTags([
    'title' => $pageTitle,
    'description' => $metaDesc,
    'url' => $canonical ?? base_url($routeNow === 'home' ? '' : $routeNow),
    'image' => $ogImage,
    'type' => isset($product) ? 'product' : 'website',
]) ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;0,700;1,500&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(theme_asset('css/style.css')) ?>?v=26">
<style>
:root{
  --champagne:<?= e($primary) ?>;
  --gold:<?= e($primary) ?>;
  --gold-hi:#F5D76E;
  --gold-lo:#8B6914;
  --ivory:<?= e($bg) ?>;
  --cream:<?= e($bg) ?>;
  --ink:<?= e($dark) ?>;
  --dark:<?= e($dark) ?>;
  --header-bg:<?= e($headerBg) ?>;
}
</style>
<script>window.BASE_URL=<?= json_encode(base_url()) ?>;</script>
<?= Seo::trackingHead() ?>
<?= $schema ?? '' ?>
</head>
<body class="page-<?= e($firstSeg === '' ? 'home' : preg_replace('/[^a-z0-9\-]+/i', '-', $firstSeg)) ?>">
<?= Seo::trackingBody() ?>

<?php
$topTicker = [];
foreach ($navGroups as $g) {
    $topTicker[] = [
        'text' => 'Shop ' . $g['label'] . ' collection',
        'href' => base_url('shop?group=' . $g['key']),
    ];
}
$topTicker[] = [
    'text' => 'Up to 40% off — shop sale styles',
    'href' => base_url('shop?sale=1'),
];
if ($freeOver > 0) {
    $topTicker[] = [
        'text' => 'Free shipping on orders over ' . money($freeOver),
        'href' => base_url('shop'),
    ];
}
$topTicker[] = [
    'text' => 'Track your order anytime',
    'href' => base_url('track-order'),
];
$topTicker[] = [
    'text' => 'Need help? Chat on WhatsApp / Contact us',
    'href' => base_url('page/contact'),
];
?>
<div class="top-utility" role="region" aria-label="Offers">
  <div class="container top-utility-inner">
    <div class="top-ticker" data-top-ticker aria-live="polite">
      <?php foreach ($topTicker as $i => $item): ?>
        <a
          class="top-ticker-item<?= $i === 0 ? ' is-active' : '' ?>"
          href="<?= e($item['href']) ?>"
          <?= $i === 0 ? '' : ' aria-hidden="true" tabindex="-1"' ?>
        ><?= e($item['text']) ?></a>
      <?php endforeach; ?>
    </div>
    <div class="top-aside">
      <?php if ($saleEnds): ?>
        <div class="top-countdown" id="saleCountdown" data-ends="<?= e($saleEnds) ?>" aria-label="Offer ends in">
          <span class="top-countdown-label">Ends</span>
          <b data-cd="d">0</b>d
          <b data-cd="h">00</b>:<b data-cd="m">00</b>:<b data-cd="s">00</b>
        </div>
      <?php endif; ?>
      <a class="top-link" href="<?= e(base_url('shop?sale=1')) ?>">Shop sale</a>
      <a class="top-link top-link--muted" href="<?= e(base_url('track-order')) ?>">Track order</a>
    </div>
  </div>
</div>

<header class="site-header site-header--brand">
  <div class="container header-inner">
    <button class="icon-btn menu-toggle" id="menuToggle" aria-label="Open menu">
      <svg class="svg-icon" viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
    </button>

    <a class="brand-logo" href="<?= e(base_url()) ?>" aria-label="<?= e($storeName) ?>">
      <?php if ($logoUrl): ?>
        <img src="<?= e($logoUrl) ?>" alt="<?= e($storeName) ?>" class="brand-logo-img">
      <?php else: ?>
        <span class="logo-text"><?= e(strtoupper($logoMain)) ?> <span><?= e(strtoupper($logoSub)) ?></span></span>
      <?php endif; ?>
    </a>

    <nav class="desktop-nav" aria-label="Main">
      <a href="<?= e(base_url()) ?>" class="nav-link<?= ($firstSeg === 'home' || $firstSeg === '') ? ' is-active' : '' ?>">Home</a>
      <?php foreach ($navGroups as $group): ?>
        <div class="mega-wrap">
          <a class="nav-link nav-link--has-mega<?= (!empty($_GET['group']) && $_GET['group'] === $group['key']) ? ' is-active' : '' ?>" href="<?= e(base_url('shop?group=' . $group['key'])) ?>">
            <?= e($group['label']) ?>
            <svg class="nav-chevron" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
          </a>
          <div class="mega mega--panel" role="menu">
            <div class="mega-head">
              <span>Shop <?= e($group['label']) ?></span>
              <a href="<?= e(base_url('shop?group=' . $group['key'])) ?>">View all</a>
            </div>
            <div class="mega-grid">
              <?php foreach ($group['items'] as $c): ?>
                <a class="mega-item" href="<?= e(base_url('shop/' . $c['slug'])) ?>" role="menuitem">
                  <span class="mega-item-title"><?= e($c['name']) ?></span>
                  <span class="mega-item-go" aria-hidden="true">→</span>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      <a class="nav-link" href="<?= e(base_url('shop?sale=1')) ?>">Offers</a>
      <a class="nav-link" href="<?= e(base_url('page/contact')) ?>">Contact</a>
    </nav>

    <div class="header-actions">
      <button class="icon-btn" data-open-search type="button" aria-label="Search">
        <svg class="svg-icon" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3-3"/></svg>
      </button>
      <a class="icon-btn<?= in_array($firstSeg, ['account', 'login', 'register'], true) ? ' is-active' : '' ?>" href="<?= e(base_url(current_user() ? 'account' : 'login')) ?>" aria-label="<?= current_user() ? 'My Account' : 'Sign in' ?>" title="<?= current_user() ? 'My Account' : 'Sign in' ?>">
        <svg class="svg-icon" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 19.5c1.8-3.2 4.2-4.5 7-4.5s5.2 1.3 7 4.5"/></svg>
      </a>
      <a class="icon-btn" href="<?= e(base_url('wishlist')) ?>" aria-label="Wishlist">
        <svg class="svg-icon" viewBox="0 0 24 24"><path d="M12 21s-7-4.5-9.5-9A5 5 0 0112 6a5 5 0 019.5 6C19 16.5 12 21 12 21z"/></svg>
        <?php if (wishlist_count() > 0): ?><span class="badge"><?= wishlist_count() ?></span><?php endif; ?>
      </a>
      <button class="icon-btn" data-open-cart type="button" aria-label="Cart">
        <svg class="svg-icon" viewBox="0 0 24 24"><path d="M6 7h15l-1.5 9h-12z"/><path d="M6 7L5 3H2"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/></svg>
        <?php if (cart_count() > 0): ?><span class="badge"><?= cart_count() ?></span><?php endif; ?>
      </button>
    </div>
  </div>
  <div class="header-gold-line" aria-hidden="true"></div>
</header>

<div class="drawer-backdrop" id="drawerBackdrop"></div>
<aside class="drawer" id="drawer">
  <div class="drawer-brand">
    <?php if ($logoUrl): ?>
      <img src="<?= e($logoUrl) ?>" alt="<?= e($storeName) ?>" class="drawer-logo">
    <?php else: ?>
      <h3><?= e($storeName) ?></h3>
    <?php endif; ?>
    <button class="icon-btn" id="drawerClose" aria-label="Close">✕</button>
  </div>
  <a href="<?= e(base_url()) ?>">Home</a>
  <?php foreach ($navGroups as $i => $group): ?>
    <details class="drawer-group"<?= $i === 0 ? ' open' : '' ?>>
      <summary><?= e($group['label']) ?></summary>
      <div class="drawer-group-links">
        <a href="<?= e(base_url('shop?group=' . $group['key'])) ?>">All <?= e($group['label']) ?></a>
        <?php foreach ($group['items'] as $c): ?>
          <a href="<?= e(base_url('shop/' . $c['slug'])) ?>"><?= e($c['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </details>
  <?php endforeach; ?>
  <a href="<?= e(base_url('shop?sale=1')) ?>">Sale & Offers</a>
  <a href="<?= e(base_url('track-order')) ?>">Track Order</a>
  <a href="<?= e(base_url('account')) ?>">My Account</a>
  <a href="<?= e(base_url('page/contact')) ?>">Contact</a>
</aside>

<div class="search-overlay" id="searchOverlay">
  <button class="icon-btn" id="searchClose" style="margin-left:auto;color:#fff" aria-label="Close">✕</button>
  <form method="get" action="<?= e(base_url('search')) ?>">
    <input id="searchInput" name="q" placeholder="Search kurtis, jackets, sets…" autocomplete="off">
    <button class="btn" type="submit">Search</button>
  </form>
</div>

<div class="overlay-backdrop" id="cartBackdrop"></div>
<aside class="cart-drawer" id="cartDrawer">
  <div class="cart-drawer-head">
    <h3>Your Bag (<?= cart_count() ?>)</h3>
    <button class="icon-btn" id="cartClose" type="button">✕</button>
  </div>
  <div class="cart-drawer-body">
    <div class="ship-meter">
      <?php if ($shipLeft > 0): ?>
        <p>Add <strong><?= money($shipLeft) ?></strong> more for <strong>FREE shipping</strong></p>
      <?php else: ?>
        <p><strong>You’ve unlocked FREE shipping</strong></p>
      <?php endif; ?>
      <div class="bar"><div class="fill" style="width:<?= (float) $shipProgress ?>%"></div></div>
    </div>
    <?php if (!$miniCart): ?>
      <div class="empty">Your bag is empty</div>
    <?php else: ?>
      <?php foreach ($miniCart as $item): ?>
        <div class="mini-line">
          <div class="thumb"><img src="<?= e(upload_url((string) $item['image'])) ?>" alt=""></div>
          <div>
            <strong style="font-size:.9rem"><?= e($item['name']) ?></strong>
            <div style="font-size:.8rem;color:var(--muted)">Qty <?= (int) $item['qty'] ?></div>
            <div><?= money($item['price'] * $item['qty']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <div class="cart-drawer-foot">
    <div class="totals-row grand"><span>Total</span><span><?= money($miniTotals['total']) ?></span></div>
    <a class="btn btn-block" style="margin-top:12px" href="<?= e(base_url('cart')) ?>">View Bag</a>
    <a class="btn btn-dark btn-block" style="margin-top:8px" href="<?= e(base_url('checkout')) ?>">Checkout</a>
  </div>
</aside>

<main>
  <?php if ($msg = flash('success')): ?><div class="container"><div class="flash flash-success"><?= e($msg) ?></div></div><?php endif; ?>
  <?php if ($msg = flash('error')): ?><div class="container"><div class="flash flash-error"><?= e($msg) ?></div></div><?php endif; ?>
  <?= $content ?>
</main>

<footer class="footer">
  <div class="footer-newsletter">
    <div class="container footer-newsletter-inner">
      <div>
        <h3>Stay in the loop</h3>
        <p>New drops, exclusive offers & style tips — straight to your inbox.</p>
      </div>
      <form class="footer-newsletter-form" method="post" action="<?= e(base_url('newsletter')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= e(base_url($routeNow === 'home' ? '' : $routeNow)) ?>">
        <input type="email" name="email" required placeholder="Enter your email" autocomplete="email">
        <button class="btn" type="submit">Subscribe</button>
      </form>
    </div>
  </div>

  <div class="container footer-main">
    <div class="footer-brand-col">
      <?php if ($logoUrl): ?>
        <a href="<?= e(base_url()) ?>" class="footer-logo-link" aria-label="<?= e($storeName) ?>">
          <span class="footer-logo-plate">
            <img src="<?= e($logoUrl) ?>" alt="<?= e($storeName) ?>" class="footer-logo">
          </span>
        </a>
      <?php else: ?>
        <div class="footer-brand"><?= e(strtoupper($logoMain)) ?> <span><?= e(strtoupper($logoSub)) ?></span></div>
      <?php endif; ?>
      <p class="footer-tagline"><?= e(setting('meta_description', 'Premium ethnic & contemporary fashion — delivered across India.')) ?></p>
      <ul class="footer-contact-list">
        <?php if ($phone = setting('store_phone')): ?>
          <li>
            <a href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 4h3l1.5 4-2 1.5a12 12 0 006 6L16.5 14l4 1.5v3A2 2 0 0118.5 20 14.5 14.5 0 014 5.5 2 2 0 016.5 4z"/></svg>
              <?= e($phone) ?>
            </a>
          </li>
        <?php endif; ?>
        <?php if ($email = setting('store_email')): ?>
          <li>
            <a href="mailto:<?= e($email) ?>">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16v12H4z"/><path d="M4 7l8 6 8-6"/></svg>
              <?= e($email) ?>
            </a>
          </li>
        <?php endif; ?>
        <?php if ($addr = setting('store_address')): ?>
          <li>
            <span>
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-5.2 7-11a7 7 0 10-14 0c0 5.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
              <?= e($addr) ?>
            </span>
          </li>
        <?php endif; ?>
      </ul>
      <?php if ($wa = setting('whatsapp')): ?>
        <a class="footer-wa" href="https://wa.me/<?= e(preg_replace('/\D+/', '', $wa)) ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a9 9 0 00-7.8 13.5L3 21l4.7-1.2A9 9 0 1012 3zm0 2a7 7 0 110 14 7 7 0 01-3.5-.9l-.3-.2-2.8.7.7-2.7-.2-.3A7 7 0 0112 5zm-2.4 3.2c-.2 0-.5.1-.7.4-.2.3-.9 1-.9 2.3s.9 2.6 1 2.8c.1.2 1.8 2.9 4.5 3.9 2.2.8 2.7.7 3.2.6.5-.1 1.6-.7 1.8-1.3.2-.6.2-1.2.1-1.3-.1-.1-.4-.2-.8-.4s-1.6-.8-1.8-.9-.4-.1-.6.1-.7.9-.8 1-.3.2-.6.1a5.8 5.8 0 01-2.8-2.4c-.2-.4 0-.5.1-.7l.4-.5c.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5s-.6-1.6-.9-2.1c-.2-.5-.5-.4-.7-.4z"/></svg>
          Chat on WhatsApp
        </a>
      <?php endif; ?>
    </div>

    <div>
      <h4>Shop</h4>
      <a href="<?= e(base_url('shop')) ?>">All Products</a>
      <?php foreach ($navGroups as $group): ?>
        <a href="<?= e(base_url('shop?group=' . $group['key'])) ?>"><?= e($group['label']) ?></a>
      <?php endforeach; ?>
      <a href="<?= e(base_url('shop?sale=1')) ?>">Sale &amp; Offers</a>
      <a href="<?= e(base_url('page/size-guide')) ?>">Size Guide</a>
    </div>

    <div>
      <h4>Help</h4>
      <a href="<?= e(base_url('track-order')) ?>">Track Order</a>
      <a href="<?= e(base_url('page/faq')) ?>">FAQs</a>
      <a href="<?= e(base_url('page/shipping-policy')) ?>">Shipping Policy</a>
      <a href="<?= e(base_url('page/returns')) ?>">Returns &amp; Exchanges</a>
      <a href="<?= e(base_url('page/refund-policy')) ?>">Refund Policy</a>
      <a href="<?= e(base_url('page/cancellation')) ?>">Cancellation Policy</a>
      <a href="<?= e(base_url('page/payment')) ?>">Payment Methods</a>
    </div>

    <div>
      <h4>Company</h4>
      <a href="<?= e(base_url('page/about')) ?>">About Us</a>
      <a href="<?= e(base_url('page/contact')) ?>">Contact Us</a>
      <a href="<?= e(base_url('page/privacy')) ?>">Privacy Policy</a>
      <a href="<?= e(base_url('page/terms')) ?>">Terms &amp; Conditions</a>
      <a href="<?= e(base_url('account')) ?>">My Account</a>
      <a href="<?= e(base_url('wishlist')) ?>">Wishlist</a>
      <a href="<?= e(base_url('cart')) ?>">Shopping Bag</a>
    </div>
  </div>

  <div class="container footer-trust">
    <div class="footer-trust-item">
      <strong>Secure Payments</strong>
      <span>Encrypted checkout</span>
    </div>
    <div class="footer-trust-item">
      <strong>Easy Returns</strong>
      <span>7-day hassle-free policy</span>
    </div>
    <div class="footer-trust-item">
      <strong>Pan-India Delivery</strong>
      <span>Tracked shipping</span>
    </div>
    <div class="footer-trust-item">
      <strong>Support</strong>
      <span>WhatsApp &amp; phone help</span>
    </div>
  </div>

  <div class="container footer-payments">
    <span class="footer-payments-label">We accept</span>
    <div class="pay-icons" aria-label="Accepted payment methods">
      <img class="pay-icon" src="<?= e(theme_asset('img/payments/upi.svg')) ?>?v=2" alt="UPI" title="UPI" width="72" height="32" loading="lazy">
      <img class="pay-icon" src="<?= e(theme_asset('img/payments/visa.svg')) ?>?v=2" alt="Visa" title="Visa" width="72" height="32" loading="lazy">
      <img class="pay-icon" src="<?= e(theme_asset('img/payments/mastercard.svg')) ?>?v=2" alt="Mastercard" title="Mastercard" width="72" height="32" loading="lazy">
      <img class="pay-icon" src="<?= e(theme_asset('img/payments/rupay.svg')) ?>?v=2" alt="RuPay" title="RuPay" width="72" height="32" loading="lazy">
      <img class="pay-icon" src="<?= e(theme_asset('img/payments/netbanking.svg')) ?>?v=2" alt="Net Banking" title="Net Banking" width="88" height="32" loading="lazy">
      <img class="pay-icon" src="<?= e(theme_asset('img/payments/cod.svg')) ?>?v=2" alt="Cash on Delivery" title="Cash on Delivery" width="72" height="32" loading="eager">
      <img class="pay-icon" src="<?= e(theme_asset('img/payments/razorpay.svg')) ?>?v=2" alt="Razorpay" title="Razorpay" width="88" height="32" loading="lazy">
    </div>
    <a class="footer-payments-link" href="<?= e(base_url('page/payment')) ?>">Learn more →</a>
  </div>

  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> <?= e($storeName) ?>. All Rights Reserved.</span>
    <div class="footer-bottom-links">
      <a href="<?= e(base_url('page/privacy')) ?>">Privacy</a>
      <a href="<?= e(base_url('page/terms')) ?>">Terms</a>
      <a href="<?= e(base_url('page/shipping-policy')) ?>">Shipping</a>
      <a href="<?= e(base_url('page/returns')) ?>">Returns</a>
    </div>
  </div>
</footer>

<?php
$bnHome = $firstSeg === 'home' || $firstSeg === '';
$bnShop = in_array($firstSeg, ['shop', 'product', 'search'], true);
$bnCart = $firstSeg === 'cart' || $firstSeg === 'checkout';
$bnWish = $firstSeg === 'wishlist';
$bnAccount = in_array($firstSeg, ['account', 'login', 'register'], true);
$bnCartCount = cart_count();
$bnWishCount = wishlist_count();
?>
<nav class="bottom-nav" aria-label="App navigation">
  <div class="bottom-nav-bar">
    <a href="<?= e(base_url()) ?>" class="bn-item<?= $bnHome ? ' active' : '' ?>">
      <span class="bn-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M4 10.5 12 4l8 6.5V20a1 1 0 0 1-1 1h-5v-6H10v6H5a1 1 0 0 1-1-1v-9.5z"/></svg>
      </span>
      <span class="bn-label">Home</span>
    </a>
    <a href="<?= e(base_url('shop')) ?>" class="bn-item<?= $bnShop ? ' active' : '' ?>">
      <span class="bn-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M4 8h16l-1.2 11.2A2 2 0 0 1 16.81 21H7.19a2 2 0 0 1-1.99-1.8L4 8z"/><path d="M8 8a4 4 0 0 1 8 0"/></svg>
      </span>
      <span class="bn-label">Categories</span>
    </a>
    <button type="button" class="bn-item bn-cart<?= $bnCart ? ' active' : '' ?>" data-open-cart aria-label="Cart<?= $bnCartCount ? ', ' . $bnCartCount . ' items' : '' ?>">
      <span class="bn-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M7 7h14l-1.4 9.2a2 2 0 0 1-2 1.8H9.2a2 2 0 0 1-2-1.7L6.2 4H3"/><circle cx="10" cy="20" r="1.2"/><circle cx="17" cy="20" r="1.2"/></svg>
        <?php if ($bnCartCount > 0): ?><span class="bn-badge"><?= $bnCartCount > 99 ? '99+' : $bnCartCount ?></span><?php endif; ?>
      </span>
      <span class="bn-label">Cart</span>
    </button>
    <a href="<?= e(base_url('wishlist')) ?>" class="bn-item<?= $bnWish ? ' active' : '' ?>">
      <span class="bn-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M12 20.5S4.5 15.2 3 10.8A4.8 4.8 0 0 1 12 7.2a4.8 4.8 0 0 1 9 3.6C19.5 15.2 12 20.5 12 20.5z"/></svg>
        <?php if ($bnWishCount > 0): ?><span class="bn-badge bn-badge--soft"><?= $bnWishCount > 99 ? '99+' : $bnWishCount ?></span><?php endif; ?>
      </span>
      <span class="bn-label">Wishlist</span>
    </a>
    <a href="<?= e(base_url('account')) ?>" class="bn-item<?= $bnAccount ? ' active' : '' ?>">
      <span class="bn-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 19.5c1.6-3.5 12.4-3.5 14 0"/></svg>
      </span>
      <span class="bn-label">Account</span>
    </a>
  </div>
</nav>

<div class="modal-backdrop" id="quickViewModal" role="dialog" aria-modal="true" aria-label="Quick view">
  <div class="modal qv-modal">
    <button type="button" id="quickViewClose" class="qv-close" aria-label="Close">✕</button>
    <div id="quickViewBody"></div>
  </div>
</div>
<div class="modal-backdrop" id="sizeGuideModal">
  <div class="modal sg-modal">
    <button id="sizeGuideClose" class="icon-btn sg-modal-close" aria-label="Close">✕</button>
    <p class="sg-kicker" style="margin-bottom:8px">Fit guide</p>
    <h3 class="sg-modal-title">Size Guide</h3>
    <p class="sg-modal-sub">Body measurements in inches</p>
    <div class="sg-table-wrap">
      <table class="sg-table">
        <thead>
          <tr>
            <th scope="col">Size</th>
            <th scope="col">Bust</th>
            <th scope="col">Waist</th>
            <th scope="col">Hip</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ([['XS',32,24,34],['S',34,26,36],['M',36,28,38],['L',38,30,40],['XL',40,32,42],['XXL',42,34,44]] as $r): ?>
            <tr>
              <th scope="row"><?= $r[0] ?></th>
              <td><?= $r[1] ?></td>
              <td><?= $r[2] ?></td>
              <td><?= $r[3] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <a class="sg-shop-link" href="<?= e(base_url('page/size-guide')) ?>" style="display:inline-block;margin-top:14px">Full size guide →</a>
  </div>
</div>
<div class="toast" id="toast"></div>

<script src="<?= e(theme_asset('js/app.js')) ?>?v=11"></script>
<?= $extra_js ?? '' ?>
</body>
</html>
