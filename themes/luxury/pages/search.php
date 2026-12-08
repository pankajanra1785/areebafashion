<section class="util-hero util-hero--soft">
  <div class="container util-hero-inner reveal">
    <p class="util-kicker">Find your style</p>
    <h1>Search</h1>
    <p class="util-lead">Kurtis, jackets, co-ords, hoodies and more.</p>
  </div>
</section>

<section class="util-page">
  <div class="container">
    <form method="get" action="<?= e(base_url('search')) ?>" class="util-card search-bar-card reveal">
      <label class="field search-field">Search
        <div class="search-row">
          <input name="q" value="<?= e($q ?? '') ?>" placeholder="Search kurtis, jackets, sets…" autofocus autocomplete="off">
          <button class="btn" type="submit">Search</button>
        </div>
      </label>
    </form>

    <?php if (($q ?? '') !== ''): ?>
      <div class="wish-toolbar reveal">
        <p><strong><?= count($products) ?></strong> result<?= count($products) === 1 ? '' : 's' ?> for “<?= e($q) ?>”</p>
        <a href="<?= e(base_url('shop')) ?>">Browse all →</a>
      </div>
      <?php if (empty($products)): ?>
        <div class="util-empty util-empty--compact reveal">
          <h2>No matches</h2>
          <p>Try a different keyword or browse the full shop.</p>
          <a class="btn" href="<?= e(base_url('shop')) ?>">Browse shop</a>
        </div>
      <?php else: ?>
        <div class="product-grid stagger">
          <?php foreach ($products as $p): $off = Product::discountPercent($p); ?>
            <article class="product-card">
              <div class="thumb">
                <a href="<?= e(base_url('product/' . $p['slug'])) ?>">
                  <?php if ($off): ?><span class="off-badge"><?= $off ?>% OFF</span><?php endif; ?>
                  <img src="<?= e(upload_url((string) $p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
                </a>
                <button type="button" class="btn btn-ghost btn-sm quick" data-quick-view="<?= (int) $p['id'] ?>">Quick view</button>
              </div>
              <div class="body">
                <h3><a href="<?= e(base_url('product/' . $p['slug'])) ?>"><?= e($p['name']) ?></a></h3>
                <div class="price">
                  <span class="now"><?= money($p['price']) ?></span>
                  <?php if ($off): ?><span class="was"><?= money($p['compare_price']) ?></span><?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
