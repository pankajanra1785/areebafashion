<?php
$storeName = setting('store_name', 'Areeba Fashion');
?>
<section class="util-hero">
  <div class="container util-hero-inner reveal">
    <p class="util-kicker">Order confirmed</p>
    <h1>Thank you!</h1>
    <p class="util-lead">Your order <strong><?= e($order['order_number']) ?></strong> has been placed successfully.</p>
  </div>
</section>

<section class="util-page">
  <div class="container util-narrow">
    <?php if (!empty($account_created)): ?>
      <div class="util-card util-card--accent reveal">
        <h2>Account created — you’re logged in</h2>
        <p>Your account for <strong><?= e($order['email'] ?? '') ?></strong> is ready. Track this order anytime from My Account.</p>
        <?php if (empty($mail_ok)): ?>
          <p class="util-warn">Confirmation email could not be sent just now — your order and account are still confirmed.</p>
        <?php endif; ?>
        <a class="btn btn-outline" href="<?= e(base_url('account')) ?>">Go to My Account</a>
      </div>
    <?php elseif (!empty($user) || current_user()): ?>
      <div class="util-card reveal">
        <p>Order saved to your account. A confirmation was sent to <strong><?= e($order['email'] ?? '') ?></strong>.</p>
        <a class="btn btn-outline" href="<?= e(base_url('account')) ?>">View My Account</a>
      </div>
    <?php elseif (isset($mail_ok) && !$mail_ok): ?>
      <div class="util-card reveal">
        <p class="util-warn">Order confirmed. Confirmation email could not be sent right now — you can still track your order below.</p>
      </div>
    <?php else: ?>
      <div class="util-card reveal">
        <p>A confirmation has been sent to <strong><?= e($order['email'] ?? '') ?></strong>.</p>
      </div>
    <?php endif; ?>

    <div class="util-card reveal">
      <div class="track-meta">
        <div class="track-meta-row">
          <span>Status</span>
          <span class="status-pill <?= e($order['status']) ?>"><?= e($order['status']) ?></span>
        </div>
        <div class="track-meta-row">
          <span>Payment</span>
          <span><?= e(strtoupper((string) $order['payment_method'])) ?> — <?= e($order['payment_status']) ?></span>
        </div>
        <div class="track-meta-row track-meta-row--grand">
          <span>Total</span>
          <strong><?= money($order['total']) ?></strong>
        </div>
      </div>

      <h3 class="util-subhead">Items</h3>
      <?php foreach ($items as $item): ?>
        <div class="track-meta-row">
          <span><?= e($item['product_name']) ?> × <?= (int) $item['qty'] ?></span>
          <span><?= money($item['total']) ?></span>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="util-empty-actions reveal" style="justify-content:center">
      <a class="btn" href="<?= e(base_url('shop')) ?>">Continue shopping</a>
      <a class="btn btn-outline" href="<?= e(base_url('track-order')) ?>">Track order</a>
    </div>
  </div>
</section>
<?= $purchase_event ?? '' ?>
