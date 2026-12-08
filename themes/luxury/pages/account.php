<?php
$name = (string) ($user['name'] ?? 'Guest');
$parts = preg_split('/\s+/', trim($name)) ?: [];
$initials = strtoupper(mb_substr($parts[0] ?? 'A', 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
if ($initials === '' || $initials === false) {
    $initials = 'A';
}
$email = (string) ($user['email'] ?? '');
$phone = (string) ($user['phone'] ?? '');
$wishlistCount = (int) ($wishlist_count ?? 0);
$orderCount = count($orders ?? []);
$addrLine = trim(implode(', ', array_filter([
    $addr['address'] ?? '',
    $addr['city'] ?? '',
    $addr['state'] ?? '',
    $addr['pincode'] ?? '',
])));
$addrComplete = $addrLine !== '';
$firstName = $parts[0] ?? $name;
?>
<section class="account-hero">
  <div class="container account-hero-inner reveal">
    <div class="account-avatar" aria-hidden="true"><?= e($initials) ?></div>
    <div class="account-hero-text">
      <p class="account-kicker">My account</p>
      <h1>Welcome back, <?= e($firstName) ?></h1>
      <p class="account-hero-sub"><?= e($email) ?><?= $phone !== '' ? ' · ' . e($phone) : '' ?></p>
    </div>
    <div class="account-hero-actions">
      <a class="btn btn-sm" href="<?= e(base_url('shop')) ?>">Continue shopping</a>
      <a class="btn btn-sm btn-outline account-logout" href="<?= e(base_url('logout')) ?>">Logout</a>
    </div>
  </div>
</section>

<section class="account-page">
  <div class="container account-shell">
    <div class="account-main">
      <div class="account-stats stagger">
        <a class="account-stat" href="#orders">
          <span class="account-stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M4 7h16l-1.2 12H5.2z"/><path d="M8 7V5a4 4 0 018 0v2"/></svg>
          </span>
          <span class="account-stat-body">
            <strong><?= $orderCount ?></strong>
            <span>Orders</span>
          </span>
        </a>
        <a class="account-stat" href="<?= e(base_url('wishlist')) ?>">
          <span class="account-stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M12 20.5S4.5 15.2 3 10.8A4.8 4.8 0 0112 7.2a4.8 4.8 0 019 3.6C19.5 15.2 12 20.5 12 20.5z"/></svg>
          </span>
          <span class="account-stat-body">
            <strong><?= $wishlistCount ?></strong>
            <span>Wishlist</span>
          </span>
        </a>
        <a class="account-stat" href="<?= e(base_url('cart')) ?>">
          <span class="account-stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M6 7h15l-1.5 9h-12z"/><path d="M6 7L5 3H2"/><circle cx="9" cy="20" r="1.2"/><circle cx="17" cy="20" r="1.2"/></svg>
          </span>
          <span class="account-stat-body">
            <strong><?= cart_count() ?></strong>
            <span>Bag</span>
          </span>
        </a>
        <a class="account-stat" href="<?= e(base_url('track-order')) ?>">
          <span class="account-stat-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
          </span>
          <span class="account-stat-body">
            <strong>Track</strong>
            <span>Order status</span>
          </span>
        </a>
      </div>

      <div class="account-panel reveal" id="orders">
        <div class="account-panel-head">
          <div>
            <h2>Recent orders</h2>
            <p>Track deliveries and review past purchases</p>
          </div>
          <a class="account-text-link" href="<?= e(base_url('track-order')) ?>">Track an order</a>
        </div>

        <?php if (empty($orders)): ?>
          <div class="account-empty">
            <div class="account-empty-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24"><path d="M4 7h16l-1.2 12H5.2z"/><path d="M8 7V5a4 4 0 018 0v2"/></svg>
            </div>
            <h3>No orders yet</h3>
            <p>When you place an order, it will show up here with live status.</p>
            <a class="btn" href="<?= e(base_url('shop')) ?>">Start shopping</a>
          </div>
        <?php else: ?>
          <div class="account-orders">
            <?php foreach ($orders as $o): ?>
              <?php
                $status = strtolower((string) ($o['status'] ?? 'pending'));
                $created = !empty($o['created_at']) ? date('d M Y', strtotime((string) $o['created_at'])) : '';
                $itemCount = (int) ($o['item_count'] ?? 0);
              ?>
              <article class="order-card">
                <div class="order-card-top">
                  <div>
                    <div class="order-number"><?= e((string) $o['order_number']) ?></div>
                    <div class="order-meta">
                      <?php if ($created !== ''): ?><span><?= e($created) ?></span><?php endif; ?>
                      <?php if ($itemCount > 0): ?><span><?= $itemCount ?> item<?= $itemCount === 1 ? '' : 's' ?></span><?php endif; ?>
                      <?php if (!empty($o['payment_method'])): ?><span><?= e(strtoupper((string) $o['payment_method'])) ?></span><?php endif; ?>
                    </div>
                  </div>
                  <span class="status-pill <?= e($status) ?>"><?= e($status) ?></span>
                </div>
                <div class="order-card-foot">
                  <div class="order-total">
                    <span>Total</span>
                    <strong><?= money($o['total']) ?></strong>
                  </div>
                  <a class="btn btn-outline btn-sm" href="<?= e(base_url('track-order')) ?>">Track order</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <aside class="account-side">
      <div class="account-side-card reveal">
        <div class="account-side-head">
          <h3>Profile</h3>
          <a href="<?= e(base_url('account-profile')) ?>">Edit</a>
        </div>
        <dl class="account-dl">
          <div>
            <dt>Name</dt>
            <dd><?= e($name) ?></dd>
          </div>
          <div>
            <dt>Email</dt>
            <dd><?= e($email) ?></dd>
          </div>
          <div>
            <dt>Phone</dt>
            <dd><?= $phone !== '' ? e($phone) : 'Not added' ?></dd>
          </div>
        </dl>
        <div class="account-address <?= $addrComplete ? '' : 'is-empty' ?>">
          <div class="account-address-label">Saved address</div>
          <?php if ($addrComplete): ?>
            <p><?= e($addrLine) ?></p>
          <?php else: ?>
            <p>Add an address for faster checkout.</p>
            <a class="btn btn-sm" href="<?= e(base_url('account-profile')) ?>">Add address</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="account-side-card reveal">
        <h3>Quick links</h3>
        <nav class="account-links" aria-label="Account shortcuts">
          <a href="<?= e(base_url('account-profile')) ?>">
            <span>Edit profile</span>
            <span aria-hidden="true">→</span>
          </a>
          <a href="<?= e(base_url('wishlist')) ?>">
            <span>Wishlist</span>
            <span aria-hidden="true">→</span>
          </a>
          <a href="<?= e(base_url('cart')) ?>">
            <span>Shopping bag</span>
            <span aria-hidden="true">→</span>
          </a>
          <a href="<?= e(base_url('page/size-guide')) ?>">
            <span>Size guide</span>
            <span aria-hidden="true">→</span>
          </a>
          <a href="<?= e(base_url('page/contact')) ?>">
            <span>Help & contact</span>
            <span aria-hidden="true">→</span>
          </a>
          <a href="<?= e(base_url('page/returns')) ?>">
            <span>Returns policy</span>
            <span aria-hidden="true">→</span>
          </a>
        </nav>
      </div>
    </aside>
  </div>
</section>
