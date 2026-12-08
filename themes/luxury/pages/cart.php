<?php
$freeOver = (float) setting('free_shipping_over', 5000);
$shipProgress = $freeOver > 0 ? min(100, ($totals['subtotal'] / $freeOver) * 100) : 100;
$shipLeft = max(0, $freeOver - $totals['subtotal']);
$upsells = Product::all(['sale' => true], 4);
$online = $totals_online ?? $totals;
$cod = $totals_cod ?? $totals;
$saveOnline = max(0, (float) $cod['total'] - (float) $online['total']);
?>
<div class="container" style="padding-bottom:48px">
  <h1 class="page-title">Your Bag</h1>
  <div class="checkout-steps">
    <span class="on">1. Bag</span>
    <span>2. Details</span>
    <span>3. Pay</span>
  </div>

  <?php if (empty($items)): ?>
    <div class="empty">
      <p>Your bag is empty</p>
      <a class="btn" style="margin-top:16px" href="<?= e(base_url('shop')) ?>">Start Shopping</a>
    </div>
  <?php else: ?>
    <div class="ship-meter card-panel">
      <?php if ($shipLeft > 0): ?>
        <p>Add <strong><?= money($shipLeft) ?></strong> more for <strong>FREE shipping</strong></p>
      <?php else: ?>
        <p><strong>You’ve unlocked FREE shipping</strong></p>
      <?php endif; ?>
      <div class="bar"><div class="fill" style="width:<?= (float) $shipProgress ?>%"></div></div>
    </div>

    <div class="checkout-layout">
      <div>
        <form method="post" action="<?= e(base_url('cart-update')) ?>" class="card-panel">
          <?= csrf_field() ?>
          <?php foreach ($items as $key => $item): ?>
            <div class="cart-line">
              <div class="img"><img src="<?= e(upload_url((string) $item['image'])) ?>" alt=""></div>
              <div>
                <strong><?= e($item['name']) ?></strong>
                <div style="font-size:.85rem;color:var(--muted);margin:4px 0"><?= e(trim(($item['size'] ?? '') . ' ' . ($item['color'] ?? ''))) ?></div>
                <div><?= money($item['price']) ?></div>
                <input type="number" name="qty[<?= e($key) ?>]" value="<?= (int) $item['qty'] ?>" min="1" style="width:70px;margin-top:8px;padding:8px;border:1px solid var(--border);border-radius:8px">
                <a href="<?= e(base_url('cart-remove?key=' . urlencode($key))) ?>" style="display:block;font-size:.8rem;color:var(--danger);margin-top:6px">Remove</a>
              </div>
              <div><strong><?= money($item['price'] * $item['qty']) ?></strong></div>
            </div>
          <?php endforeach; ?>
          <button class="btn btn-outline btn-sm" type="submit" style="margin-top:8px">Update quantities</button>
        </form>
      </div>

      <div class="cart-sidebar">
        <?php
          $return_to = 'cart';
          require THEME_PATH . '/luxury/partials/coupons.php';
        ?>

        <div class="card-panel">
          <div class="totals-row"><span>Subtotal</span><span><?= money($totals['subtotal']) ?></span></div>
          <div class="totals-row"><span>Discount</span><span>− <?= money($totals['discount']) ?></span></div>
          <div class="totals-row"><span>Shipping</span><span><?= $totals['shipping'] <= 0 ? 'FREE' : money($totals['shipping']) ?></span></div>
          <div class="pay-mini-compare">
            <div class="pay-mini on">
              <span>Pay Online</span>
              <strong><?= money($online['total']) ?></strong>
              <?php if ($saveOnline > 0): ?><em>Save <?= money($saveOnline) ?></em><?php endif; ?>
            </div>
            <div class="pay-mini">
              <span>COD</span>
              <strong><?= money($cod['total']) ?></strong>
              <?php if ($saveOnline > 0): ?><em class="loss">+<?= money($saveOnline) ?> more</em><?php endif; ?>
            </div>
          </div>
          <?php if ($saveOnline > 0): ?>
            <p class="cart-save-hint">Pay online &amp; save <strong><?= money($saveOnline) ?></strong> vs COD</p>
          <?php endif; ?>
          <div class="totals-row grand"><span>Bag total</span><span><?= money($totals['total']) ?></span></div>
          <a class="btn btn-block glow-btn" style="margin-top:16px" href="<?= e(base_url('checkout')) ?>">Checkout · Best deals online</a>
        </div>
      </div>
    </div>

    <?php if ($upsells): ?>
      <div style="margin-top:36px">
        <h2 style="margin-bottom:16px;font-size:1.5rem">Complete the look</h2>
        <div class="product-grid">
          <?php foreach ($upsells as $p): ?>
            <article class="product-card">
              <a class="thumb" href="<?= e(base_url('product/' . $p['slug'])) ?>"><img src="<?= e(upload_url((string) $p['image'])) ?>" alt="" loading="lazy"></a>
              <div class="body">
                <h3><a href="<?= e(base_url('product/' . $p['slug'])) ?>"><?= e($p['name']) ?></a></h3>
                <div class="price"><span class="now"><?= money($p['price']) ?></span></div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
