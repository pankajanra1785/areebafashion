<?php
/**
 * Available coupons + apply UI (cart / checkout)
 * Expects: $coupon_offers, $coupon_code, $return_to ('cart'|'checkout')
 */
$couponOffers = $coupon_offers ?? [];
$couponCode = $coupon_code ?? ($_SESSION['coupon'] ?? null);
$returnTo = $return_to ?? 'cart';
?>
<div class="coupon-box">
  <div class="coupon-box-head">
    <h3>Coupons &amp; offers</h3>
    <?php if ($couponCode): ?>
      <a class="coupon-remove" href="<?= e(base_url('cart-remove-coupon?return=' . urlencode($returnTo))) ?>">Remove <?= e($couponCode) ?></a>
    <?php endif; ?>
  </div>

  <form method="post" action="<?= e(base_url('cart-apply-coupon')) ?>" class="coupon-manual">
    <?= csrf_field() ?>
    <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
    <input type="text" name="coupon_code" value="<?= e((string) $couponCode) ?>" placeholder="Enter coupon code" autocomplete="off" aria-label="Coupon code">
    <button class="btn btn-outline btn-sm" type="submit">Apply</button>
  </form>

  <?php if ($couponOffers): ?>
    <div class="coupon-list" role="list">
      <?php foreach ($couponOffers as $offer): ?>
        <?php
          $c = $offer['coupon'];
          $isOn = !empty($offer['applied']);
          $ok = !empty($offer['eligible']);
        ?>
        <div class="coupon-card <?= $isOn ? 'is-applied' : '' ?> <?= !$ok ? 'is-locked' : '' ?>" role="listitem">
          <div class="coupon-card-main">
            <span class="coupon-code"><?= e($offer['code']) ?></span>
            <strong class="coupon-label"><?= e($offer['label']) ?></strong>
            <span class="coupon-meta">
              <?php if ($ok): ?>
                Save <?= money($offer['save']) ?> on this bag
              <?php else: ?>
                <?= e((string) $offer['reason']) ?>
              <?php endif; ?>
            </span>
          </div>
          <div class="coupon-card-action">
            <?php if ($isOn): ?>
              <span class="coupon-status">Applied</span>
            <?php elseif ($ok): ?>
              <form method="post" action="<?= e(base_url('cart-apply-coupon')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                <input type="hidden" name="coupon_code" value="<?= e($offer['code']) ?>">
                <button class="btn btn-sm" type="submit">Apply</button>
              </form>
            <?php else: ?>
              <span class="coupon-status locked">Locked</span>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="coupon-empty">No public coupons right now — enter a code if you have one.</p>
  <?php endif; ?>
</div>
