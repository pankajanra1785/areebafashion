<?php
$count = is_array($products ?? null) ? count($products) : 0;
?>
<section class="util-hero util-hero--soft">
  <div class="container util-hero-inner reveal">
    <p class="util-kicker">Saved for later</p>
    <h1>Wishlist</h1>
    <p class="util-lead">
      <?= $count > 0
          ? ($count . ' item' . ($count === 1 ? '' : 's') . ' waiting for you.')
          : 'Save favourites here and add them to your bag anytime.' ?>
    </p>
  </div>
</section>

<section class="util-page">
  <div class="container">
    <?php if ($count === 0): ?>
      <div class="util-empty reveal">
        <div class="util-empty-icon" aria-hidden="true">♡</div>
        <h2>No saved items yet</h2>
        <p>Browse the collection and tap the heart to save pieces you love.</p>
        <div class="util-empty-actions">
          <a class="btn" href="<?= e(base_url('shop')) ?>">Browse shop</a>
          <a class="btn btn-outline" href="<?= e(base_url('shop?sale=1')) ?>">View sale</a>
        </div>
      </div>
    <?php else: ?>
      <div class="wish-toolbar reveal">
        <p><strong><?= $count ?></strong> saved <?= $count === 1 ? 'item' : 'items' ?></p>
        <a href="<?= e(base_url('shop')) ?>">Continue shopping →</a>
      </div>
      <div class="product-grid stagger">
        <?php foreach ($products as $p):
          $off = Product::discountPercent($p);
          $pay = Cart::prepaidPriceFor((float) $p['price']);
        ?>
          <article class="product-card wish-card">
            <div class="thumb">
              <a href="<?= e(base_url('product/' . $p['slug'])) ?>">
                <?php if ($off): ?><span class="off-badge"><?= $off ?>% OFF</span><?php endif; ?>
                <img src="<?= e(upload_url((string) $p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
              </a>
              <a class="wish-remove" href="<?= e(base_url('wishlist-toggle?id=' . $p['id'])) ?>" title="Remove from wishlist" aria-label="Remove <?= e($p['name']) ?>">✕</a>
            </div>
            <div class="body">
              <h3><a href="<?= e(base_url('product/' . $p['slug'])) ?>"><?= e($p['name']) ?></a></h3>
              <div class="price">
                <span class="now"><?= money($pay['prepaid']) ?></span>
                <?php if ($off): ?><span class="was"><?= money($p['compare_price']) ?></span><?php endif; ?>
              </div>
              <form method="post" action="<?= e(base_url('cart-add')) ?>" class="wish-actions">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                <button class="btn btn-sm btn-block" type="submit">Add to bag</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
