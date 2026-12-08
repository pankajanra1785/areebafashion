<?php
$sizes = sort_clothing_sizes(array_filter(array_map('trim', explode(',', (string) ($product['sizes'] ?? '')))));
$colors = array_filter(array_map('trim', explode(',', (string) ($product['colors'] ?? ''))));
$gallery = $gallery ?? Product::galleryPaths($product);
$main = upload_url($gallery[0] ?? '');
$off = Product::discountPercent($product);
$freeOver = (float) setting('free_shipping_over', 5000);
$price = (float) $product['price'];
$compare = (float) ($product['compare_price'] ?? 0);
$pay = Cart::prepaidPriceFor($price);
$stock = (int) $product['stock'];
$lowStock = $stock > 0 && $stock <= 8;
$inStock = $stock > 0;
$shipLeft = max(0, $freeOver - $price);
$viewers = 12 + ((int) $product['id'] % 17);
$soldWeek = 20 + ((int) $product['id'] % 40);
$saveVsMrp = $compare > $price ? $compare - $price : 0;
$totalSaveOnline = $pay['save'] + $saveVsMrp;
?>
<nav class="container pdp-crumb" aria-label="Breadcrumb">
  <a href="<?= e(base_url()) ?>">Home</a>
  <span>/</span>
  <?php if (!empty($product['category_slug'])): ?>
    <a href="<?= e(base_url('shop/' . $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a>
    <span>/</span>
  <?php endif; ?>
  <span><?= e(mb_strimwidth($product['name'], 0, 42, '…')) ?></span>
</nav>

<div class="container pdp">
  <div class="pdp-gallery">
    <div class="pdp-main" id="pdpMainWrap">
      <?php if ($off): ?>
        <span class="pdp-badge pdp-badge-sale pulse-soft"><?= $off ?>% OFF</span>
      <?php endif; ?>
      <?php if ($pay['save'] > 0): ?>
        <span class="pdp-badge pdp-badge-prepaid float-badge">Pay online · Save <?= money($pay['save']) ?></span>
      <?php endif; ?>
      <img id="pdpMainImg" src="<?= e($main) ?>" alt="<?= e($product['name']) ?>" width="800" height="1066">
      <div class="pdp-zoom-hint" aria-hidden="true">Tap to zoom</div>
    </div>
    <?php if (count($gallery) > 1): ?>
      <div class="pdp-thumbs" role="listbox" aria-label="Product images">
        <?php foreach ($gallery as $i => $g): ?>
          <button type="button" data-gallery-thumb data-src="<?= e(upload_url($g)) ?>" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Image <?= $i + 1 ?>">
            <img src="<?= e(upload_url($g)) ?>" alt="" loading="lazy">
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="pdp-info">
    <?php if (!empty($product['category_name'])): ?>
      <div class="eyebrow"><a href="<?= e(base_url('shop/' . $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a></div>
    <?php endif; ?>
    <h1><?= e($product['name']) ?></h1>

    <div class="pdp-social-proof">
      <span class="live-dot" aria-hidden="true"></span>
      <strong><?= $viewers ?></strong> people viewing · <strong><?= $soldWeek ?>+</strong> bought this week
    </div>

    <div class="pdp-price-block">
      <div class="pdp-price-row">
        <span class="pdp-price-now" id="pdpPriceDisplay"><?= money($pay['prepaid']) ?></span>
        <?php if ($compare > $price): ?>
          <span class="pdp-price-was"><?= money($compare) ?></span>
        <?php elseif ($pay['save'] > 0): ?>
          <span class="pdp-price-was"><?= money($price) ?></span>
        <?php endif; ?>
        <?php if ($off || $pay['save'] > 0): ?>
          <span class="pdp-save-pill shimmer">Save <?= money($totalSaveOnline > 0 ? $totalSaveOnline : $pay['save']) ?></span>
        <?php endif; ?>
      </div>
      <p class="pdp-price-note">
        Online price shown · COD <?= money($pay['cod_total']) ?>
        <?php if ($pay['cod_fee'] > 0): ?>(incl. <?= money($pay['cod_fee']) ?> fee)<?php endif; ?>
      </p>
    </div>

    <div class="pdp-pay-compare" role="group" aria-label="Payment options">
      <button type="button" class="pay-card on" data-pay-mode="online" id="payModeOnline">
        <span class="pay-card-top">
          <span class="pay-card-title">Pay Online</span>
          <span class="pay-card-tag pulse-soft">Best deal</span>
        </span>
        <span class="pay-card-price"><?= money($pay['prepaid']) ?></span>
        <span class="pay-card-sub">UPI · Cards · NetBanking · Wallets</span>
        <?php if ($pay['save'] > 0): ?>
          <span class="pay-card-save">You save <?= money($pay['save']) ?> vs list price</span>
        <?php endif; ?>
      </button>
      <button type="button" class="pay-card" data-pay-mode="cod" id="payModeCod">
        <span class="pay-card-top">
          <span class="pay-card-title">Cash on Delivery</span>
        </span>
        <span class="pay-card-price"><?= money($pay['cod_total']) ?></span>
        <span class="pay-card-sub">Pay when delivered</span>
        <?php if ($pay['cod_fee'] > 0): ?>
          <span class="pay-card-warn">+<?= money($pay['cod_fee']) ?> COD handling fee</span>
        <?php endif; ?>
      </button>
    </div>

    <?php if ($product['short_description']): ?>
      <div class="desc product-html pdp-short"><?= $product['short_description'] ?></div>
    <?php endif; ?>

    <?php if ($inStock): ?>
      <div class="pdp-urgency <?= $lowStock ? 'is-low' : '' ?>">
        <?php if ($lowStock): ?>
          <strong>Only <?= $stock ?> left</strong> — order soon
        <?php else: ?>
          <strong>In stock</strong> · ships within 24–48 hrs
        <?php endif; ?>
        <div class="urgency-bar"><span style="width:<?= $lowStock ? max(12, min(85, (int) (100 - $stock * 8))) : 28 ?>%"></span></div>
      </div>
    <?php endif; ?>

    <div class="pdp-ship-meter">
      <?php if ($shipLeft <= 0): ?>
        <strong>Free shipping</strong> unlocked on this order
      <?php else: ?>
        Add <?= money($shipLeft) ?> more for <strong>FREE shipping</strong>
      <?php endif; ?>
      <div class="ship-bar"><span style="width:<?= min(100, (int) (($price / max(1, $freeOver)) * 100)) ?>%"></span></div>
    </div>

    <form method="post" action="<?= e(base_url('cart-add')) ?>" class="pdp-form" id="pdpForm">
      <?= csrf_field() ?>
      <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
      <input type="hidden" name="redirect" value="cart">
      <input type="hidden" name="prefer_payment" id="preferPayment" value="razorpay">

      <?php if ($sizes): ?>
        <div class="pdp-field">
          <div class="pdp-field-head">
            <strong>Select size</strong>
            <a href="#" data-size-guide>Size guide</a>
          </div>
          <div class="size-picks">
            <?php foreach ($sizes as $i => $s): ?>
              <label><input type="radio" name="size" value="<?= e($s) ?>" <?= $i === 0 ? 'checked' : '' ?> required><span><?= e($s) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($colors): ?>
        <div class="pdp-field">
          <div class="pdp-field-head"><strong>Color</strong></div>
          <div class="color-picks">
            <?php foreach ($colors as $i => $c): ?>
              <label><input type="radio" name="color" value="<?= e($c) ?>" <?= $i === 0 ? 'checked' : '' ?>><span><?= e($c) ?></span></label>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <div class="pdp-field pdp-qty-row">
        <strong>Qty</strong>
        <div data-qty class="qty-stepper">
          <button type="button" data-minus aria-label="Decrease">−</button>
          <input type="number" name="qty" value="1" min="1" max="<?= max(1, $stock) ?>" inputmode="numeric">
          <button type="button" data-plus aria-label="Increase">+</button>
        </div>
      </div>

      <?php if ($inStock): ?>
        <div class="pdp-cta-stack">
          <button class="btn btn-block pdp-btn-buy glow-btn" type="submit" formaction="<?= e(base_url('buy-now')) ?>" id="pdpBuyNow">
            <span class="btn-main-text">Buy Now · Pay Online</span>
            <span class="btn-sub-text">Get it for <?= money($pay['prepaid']) ?> · Save <?= money($pay['save']) ?></span>
          </button>
          <button class="btn btn-outline btn-block pdp-btn-bag" type="submit">Add to Bag</button>
          <a class="pdp-wish" href="<?= e(base_url('wishlist-toggle?id=' . $product['id'])) ?>">♡ Save to Wishlist</a>
        </div>
      <?php else: ?>
        <button class="btn btn-block" type="button" disabled>Out of Stock</button>
      <?php endif; ?>
    </form>

    <div class="pdp-trust">
      <div class="pdp-trust-item"><span>🔒</span> Secure checkout</div>
      <div class="pdp-trust-item"><span>↺</span> Easy returns</div>
      <div class="pdp-trust-item"><span>⚡</span> Fast dispatch</div>
      <div class="pdp-trust-item"><span>₹</span> Prepaid = cheaper</div>
    </div>

    <div class="pdp-pay-logos" aria-label="Accepted payments">
      <img src="<?= e(theme_asset('img/payments/upi.svg')) ?>" alt="UPI" width="56" height="26" loading="lazy">
      <img src="<?= e(theme_asset('img/payments/visa.svg')) ?>" alt="Visa" width="56" height="26" loading="lazy">
      <img src="<?= e(theme_asset('img/payments/mastercard.svg')) ?>" alt="Mastercard" width="56" height="26" loading="lazy">
      <img src="<?= e(theme_asset('img/payments/rupay.svg')) ?>" alt="RuPay" width="56" height="26" loading="lazy">
      <img src="<?= e(theme_asset('img/payments/razorpay.svg')) ?>" alt="Razorpay" width="72" height="26" loading="lazy">
    </div>

    <?php if ($product['description']): ?>
      <details class="pdp-accordion" open>
        <summary>Product details</summary>
        <div class="product-html pdp-specs"><?= $product['description'] ?></div>
      </details>
    <?php endif; ?>
    <details class="pdp-accordion">
      <summary>Shipping &amp; returns</summary>
      <p>Dispatched in 24–48 hours. Free shipping over <?= money($freeOver) ?>. Easy returns within the return window as per our policy.</p>
    </details>
    <details class="pdp-accordion">
      <summary>Why pay online?</summary>
      <ul>
        <li><strong><?= (int) $pay['percent'] ?>% prepaid discount</strong> — locked only on online payment</li>
        <li>Skip the <strong><?= money($pay['cod_fee']) ?> COD fee</strong></li>
        <li>Faster confirmation &amp; priority packing</li>
      </ul>
    </details>
  </div>
</div>

<?php if ($inStock): ?>
<div class="pdp-mobile-bar" id="pdpMobileBar" hidden>
  <div class="pdp-mobile-bar-price">
    <strong id="pdpMobilePrice"><?= money($pay['prepaid']) ?></strong>
    <span>Online deal</span>
  </div>
  <button type="submit" form="pdpForm" formaction="<?= e(base_url('buy-now')) ?>" class="btn glow-btn pdp-mobile-buy">Buy Now</button>
</div>
<?php endif; ?>

<?php if (!empty($related)): ?>
<section class="section pdp-related">
  <div class="container">
    <div class="section-head reveal"><h2>You may also <em>like</em></h2></div>
    <div class="product-grid stagger">
      <?php foreach ($related as $rp):
        $roff = Product::discountPercent($rp);
        $rpay = Cart::prepaidPriceFor((float) $rp['price']);
      ?>
        <article class="product-card">
          <div class="thumb">
            <a href="<?= e(base_url('product/' . $rp['slug'])) ?>">
              <?php if ($roff): ?><span class="off-badge"><?= $roff ?>% OFF</span><?php endif; ?>
              <img src="<?= e(upload_url((string) ($rp['image'] ?? ''))) ?>" alt="<?= e($rp['name']) ?>" loading="lazy">
            </a>
          </div>
          <div class="body">
            <h3><a href="<?= e(base_url('product/' . $rp['slug'])) ?>"><?= e($rp['name']) ?></a></h3>
            <div class="price">
              <span class="now"><?= money($rpay['prepaid']) ?></span>
              <?php if ($roff): ?><span class="was"><?= money($rp['compare_price']) ?></span><?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<script>
window.PDP_PAY = {
  online: <?= json_encode($pay['prepaid']) ?>,
  onlineLabel: <?= json_encode(money($pay['prepaid'])) ?>,
  onlineSave: <?= json_encode(money($pay['save'])) ?>,
  cod: <?= json_encode($pay['cod_total']) ?>,
  codLabel: <?= json_encode(money($pay['cod_total'])) ?>,
  list: <?= json_encode($price) ?>,
  listLabel: <?= json_encode(money($price)) ?>
};
</script>

<?= Seo::trackEvent('ViewContent', ['content_ids' => [(int) $product['id']], 'content_type' => 'product', 'value' => (float) $product['price'], 'currency' => config('app.currency', 'INR')]) ?>
