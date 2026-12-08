<?php
$steps = ['pending', 'paid', 'packed', 'shipped', 'delivered'];
$labels = [
    'pending' => 'Order placed',
    'paid' => 'Payment confirmed',
    'packed' => 'Packed',
    'shipped' => 'Shipped',
    'delivered' => 'Delivered',
    'cancelled' => 'Cancelled',
    'returned' => 'Returned',
];
$statusIndex = $order ? array_search($order['status'], $steps, true) : false;
if ($statusIndex === false && $order) {
    $statusIndex = -1;
}
$wa = (string) setting('whatsapp', '');
$waDigits = preg_replace('/\D+/', '', $wa) ?: '';
$postedOrder = (string) ($_POST['order_number'] ?? '');
$postedEmail = (string) ($_POST['email'] ?? '');
?>
<section class="util-hero">
  <div class="container util-hero-inner reveal">
    <p class="util-kicker">Order status</p>
    <h1>Track Order</h1>
    <p class="util-lead">Enter your order number and checkout email to see live delivery updates.</p>
  </div>
</section>

<section class="util-page">
  <div class="container util-narrow">
    <form method="post" class="util-card form-grid reveal">
      <?= csrf_field() ?>
      <div class="util-card-head">
        <h2>Find your order</h2>
        <p>Order number is on your confirmation SMS / email.</p>
      </div>
      <label class="field">Order number
        <input name="order_number" required placeholder="AFxxxxxx" value="<?= e($postedOrder) ?>" autocomplete="off">
      </label>
      <label class="field">Email used at checkout
        <input type="email" name="email" required value="<?= e($postedEmail) ?>" autocomplete="email">
      </label>
      <button class="btn btn-block" type="submit">Track order</button>
    </form>

    <?php if ($order): ?>
      <div class="util-card track-result reveal">
        <div class="track-result-top">
          <div>
            <p class="track-label">Order</p>
            <strong class="track-number"><?= e($order['order_number']) ?></strong>
          </div>
          <span class="status-pill <?= e($order['status']) ?>"><?= e($labels[$order['status']] ?? $order['status']) ?></span>
        </div>

        <div class="track-meta">
          <div class="track-meta-row">
            <span>Total paid</span>
            <strong><?= money($order['total']) ?></strong>
          </div>
          <?php if (!empty($order['tracking_number'])): ?>
            <div class="track-meta-row">
              <span>Courier tracking</span>
              <span class="track-copy-wrap">
                <strong><?= e($order['tracking_number']) ?></strong>
                <button type="button" class="btn btn-outline btn-sm" data-copy="<?= e($order['tracking_number']) ?>">Copy</button>
              </span>
            </div>
          <?php endif; ?>
        </div>

        <?php if (!in_array($order['status'], ['cancelled', 'returned'], true)): ?>
          <div class="timeline">
            <?php foreach ($steps as $i => $st): ?>
              <?php
                $cls = '';
                if ($statusIndex !== false && $statusIndex >= 0) {
                    if ($i < $statusIndex) {
                        $cls = 'done';
                    } elseif ($i === $statusIndex) {
                        $cls = 'done active';
                    }
                }
              ?>
              <div class="timeline-step <?= $cls ?>">
                <h5><?= e($labels[$st]) ?></h5>
                <p><?= $cls !== '' ? 'Completed' : 'Upcoming' ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if (!empty($logs)): ?>
          <div class="track-logs">
            <h3>Updates</h3>
            <?php foreach (array_reverse($logs) as $log): ?>
              <div class="track-log">
                <strong><?= e($labels[$log['status']] ?? $log['status']) ?></strong>
                <?php if (!empty($log['note'])): ?>
                  <span>— <?= e($log['note']) ?></span>
                <?php endif; ?>
                <div class="track-log-time"><?= e($log['created_at']) ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($waDigits !== ''): ?>
          <a class="btn btn-bronze btn-block" style="margin-top:18px" target="_blank" rel="noopener"
             href="https://wa.me/<?= e($waDigits) ?>?text=<?= e(urlencode('Hi, I need help with order ' . $order['order_number'])) ?>">
            Help on WhatsApp
          </a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <div class="util-help-row reveal">
      <a href="<?= e(base_url('page/contact')) ?>">Need help? Contact us</a>
      <a href="<?= e(base_url('account')) ?>">My Account</a>
    </div>
  </div>
</section>
