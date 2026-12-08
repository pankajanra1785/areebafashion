<?php
function render_product_card(array $p): void
{
    $img = upload_url((string) ($p['image'] ?? ''));
    $off = Product::discountPercent($p);
    ?>
    <article class="product-card">
      <div class="thumb">
        <a href="<?= e(base_url('product/' . $p['slug'])) ?>">
          <?php if (!empty($p['is_sale']) || $off): ?><span class="sale-badge">Sale</span><?php endif; ?>
          <?php if ($off): ?><span class="off-badge"><?= $off ?>% OFF</span><?php endif; ?>
          <img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy" width="400" height="533">
        </a>
        <button type="button" class="btn btn-ghost btn-sm quick" data-quick-view="<?= (int) $p['id'] ?>">Quick view</button>
      </div>
      <div class="body">
        <?php if (!empty($p['category_name'])): ?><div class="cat"><?= e($p['category_name']) ?></div><?php endif; ?>
        <h3><a href="<?= e(base_url('product/' . $p['slug'])) ?>"><?= e($p['name']) ?></a></h3>
        <div class="price">
          <span class="now"><?= money($p['price']) ?></span>
          <?php if ($off): ?><span class="was"><?= money($p['compare_price']) ?></span><?php endif; ?>
        </div>
      </div>
    </article>
    <?php
}
?>

<?php if (!empty($banners)): ?>
<?php
$heroEyebrows = ['New Arrival', 'Bridal Edit', 'Limited Offer', 'Featured'];
?>
<section class="hero" aria-label="Featured collections" data-hero>
  <div class="hero-viewport">
    <?php foreach ($banners as $i => $b): ?>
      <?php
        $heroImg = upload_url((string) $b['image']);
        $heroHref = base_url($b['button_link'] ?: 'shop');
        $heroCta = (string) ($b['button_text'] ?: 'Shop Now');
      ?>
      <article class="hero-slide<?= $i === 0 ? ' is-active' : '' ?>" data-hero-slide<?= $i === 0 ? ' aria-hidden="false"' : ' aria-hidden="true"' ?>>
        <div class="hero-media" aria-hidden="true">
          <img
            class="hero-img"
            src="<?= e($heroImg) ?>"
            alt=""
            width="1400"
            height="933"
            <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
            decoding="async"
          >
        </div>
        <div class="hero-shade" aria-hidden="true"></div>
        <div class="container hero-content">
          <p class="hero-eyebrow"><?= e($heroEyebrows[$i] ?? 'Collection') ?></p>
          <h1 class="hero-title"><?= e($b['title']) ?></h1>
          <?php if (!empty($b['subtitle'])): ?>
            <p class="hero-sub"><?= e($b['subtitle']) ?></p>
          <?php endif; ?>
          <div class="hero-actions">
            <a class="btn hero-btn" href="<?= e($heroHref) ?>"><?= e($heroCta) ?></a>
            <a class="hero-link" href="<?= e(base_url('shop')) ?>">Browse all</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if (count($banners) > 1): ?>
    <button type="button" class="hero-arrow hero-arrow--prev" data-hero-prev aria-label="Previous slide">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7"/></svg>
    </button>
    <button type="button" class="hero-arrow hero-arrow--next" data-hero-next aria-label="Next slide">
      <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7"/></svg>
    </button>
    <div class="hero-dots" role="tablist" aria-label="Hero slides">
      <?php foreach ($banners as $i => $_): ?>
        <button type="button" role="tab" class="<?= $i === 0 ? 'is-active' : '' ?>" data-hero-dot aria-label="Go to slide <?= $i + 1 ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<div class="offer-strip">
  <div class="container">Use code <strong>WELCOME10</strong> for 10% off · Free shipping over ₹5,000</div>
</div>

<div class="ticker" aria-hidden="true">
  <div class="ticker-track">NEW ARRIVALS · MIDNIGHT IVORY EDIT · PREMIUM QUALITY · FREE SHIPPING OVER ₹5,000 · </div>
</div>

<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <h2>Shop by <em>Category</em></h2>
      <p>Curated collections for every occasion</p>
    </div>
    <div class="cat-grid stagger">
      <?php foreach ($categories as $c): ?>
        <?php
          $cnt = Category::productCount((int) $c['id']);
          if ($cnt < 1 || strtolower((string) $c['slug']) === 'uncategorized') {
              continue;
          }
          $catImg = (string) ($c['image'] ?? '');
          if ($catImg === '') {
              $catImg = (string) (Category::bestProductImage((int) $c['id']) ?? '');
          }
        ?>
        <a class="cat-card" href="<?= e(base_url('shop/' . $c['slug'])) ?>">
          <?php if ($catImg !== ''): ?>
            <img src="<?= e(upload_url($catImg)) ?>" alt="<?= e($c['name']) ?>" loading="lazy">
          <?php endif; ?>
          <div class="meta">
            <h3><?= e($c['name']) ?></h3>
            <span><?= $cnt ?> Items</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php
$navGroups = Category::navGroups($categories ?? []);
$freeShip = (float) setting('free_shipping_over', 5000);

// Collection card visuals — dedicated face-forward stock per edit
$groupVisuals = [
    'kids' => 'collections/kids.jpg',
    'men' => 'collections/men.jpg',
    'women' => 'collections/women.jpg',
];
foreach ($groupVisuals as $key => $rel) {
    if (!is_file(UPLOAD_PATH . '/' . $rel) || filesize(UPLOAD_PATH . '/' . $rel) < 1000) {
        // Fallback: first product image from that group
        $ids = Category::idsForGroup($key);
        $sample = $ids ? Product::all(['category_ids' => $ids], 1) : [];
        $groupVisuals[$key] = (string) ($sample[0]['image'] ?? 'hero/hero1.jpg');
    }
}
foreach ($navGroups as &$g) {
    $rel = $groupVisuals[$g['key']] ?? 'hero/hero1.jpg';
    $g['visual'] = upload_url($rel);
    $g['count'] = Product::count(['category_ids' => Category::idsForGroup($g['key'])]);
}
unset($g);
?>

<section class="section gender-edit">
  <div class="container">
    <div class="section-head reveal">
      <h2>Shop the <em>Edit</em></h2>
      <p>Men's, Women & Kids — find your wardrobe</p>
    </div>
    <div class="gender-grid stagger">
      <?php foreach ($navGroups as $g): ?>
        <a class="gender-card gender-card--<?= e($g['key']) ?>" href="<?= e(base_url('shop?group=' . $g['key'])) ?>">
          <img src="<?= e($g['visual']) ?>" alt="<?= e($g['label']) ?>" loading="lazy" width="600" height="800">
          <div class="gender-card-shade"></div>
          <div class="gender-card-body">
            <span class="gender-kicker">Collection</span>
            <h3><?= e($g['label']) ?></h3>
            <span class="gender-meta"><?= (int) $g['count'] ?> styles</span>
            <span class="gender-cta">Shop now</span>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if (!empty($latest)): ?>
<section class="section" style="background:var(--ivory-2)">
  <div class="container">
    <div class="section-head reveal">
      <h2>New <em>Arrivals</em></h2>
      <p>Fresh drops just landed</p>
      <a class="section-link" href="<?= e(base_url('shop')) ?>">View all</a>
    </div>
    <div class="product-grid stagger">
      <?php foreach ($latest as $p) { render_product_card($p); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="promo-split reveal">
  <div class="promo-split-media">
    <img src="<?= e(upload_url('hero/hero4.png')) ?>" alt="Sale edit" loading="lazy">
  </div>
  <div class="promo-split-copy">
    <p class="promo-kicker">Limited time</p>
    <h2>Up to 40% off selected styles</h2>
    <p>Refresh your wardrobe with season’s best pieces — curated for everyday elegance.</p>
    <div class="promo-actions">
      <a class="btn" href="<?= e(base_url('shop?sale=1')) ?>">Shop Sale</a>
      <a class="promo-link" href="<?= e(base_url('shop')) ?>">Explore all</a>
    </div>
  </div>
</section>

<?php
$categorySections = $categorySections ?? [];
foreach ($categorySections as $i => $section):
    $cat = $section['category'];
    $products = $section['products'] ?? [];
    if (!$products) {
        continue;
    }
    $altBg = $i % 2 === 0;
    $count = Category::productCount((int) $cat['id']);
?>
<section class="section category-products"<?= $altBg ? ' style="background:var(--ivory-2)"' : '' ?>>
  <div class="container">
    <div class="section-head reveal">
      <h2><?= e($cat['name']) ?></h2>
      <p><?= $count ?> style<?= $count === 1 ? '' : 's' ?> in this collection</p>
      <a class="section-link" href="<?= e(base_url('shop/' . $cat['slug'])) ?>">View All</a>
    </div>
    <div class="product-grid stagger">
      <?php foreach ($products as $p) { render_product_card($p); } ?>
    </div>
  </div>
</section>
<?php endforeach; ?>

<?php if (!empty($featured)): ?>
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <h2>Editor’s <em>Picks</em></h2>
      <p>Handpicked favourites from the collection</p>
    </div>
    <div class="product-grid stagger">
      <?php foreach (array_slice($featured, 0, 4) as $p) { render_product_card($p); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (!empty($sale)): ?>
<section class="section sale-section" style="background:var(--ivory-2)">
  <div class="container">
    <div class="section-head reveal">
      <h2>On <em>Sale</em></h2>
      <p>Limited time — don’t miss these</p>
      <a class="section-link" href="<?= e(base_url('shop?sale=1')) ?>">Shop Sale</a>
    </div>
    <div class="product-grid stagger">
      <?php foreach ($sale as $p) { render_product_card($p); } ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section why-section">
  <div class="container">
    <div class="section-head reveal">
      <h2>Why <em>Areeba</em></h2>
      <p>Shopping made effortless</p>
    </div>
    <div class="why-grid stagger">
      <article class="why-card">
        <div class="why-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M4 12h16"/><path d="M12 4v16"/><circle cx="12" cy="12" r="9"/></svg>
        </div>
        <h3>Premium Quality</h3>
        <p>Thoughtfully crafted fabrics and finishes for lasting wear.</p>
      </article>
      <article class="why-card">
        <div class="why-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M3 7h13l5 5v7H3z"/><path d="M16 7v5h5"/></svg>
        </div>
        <h3><?= $freeShip > 0 ? 'Free Shipping' : 'Fast Delivery' ?></h3>
        <p><?= $freeShip > 0 ? 'Free delivery on orders over ' . money($freeShip) . '.' : 'Tracked shipping across India.' ?></p>
      </article>
      <article class="why-card">
        <div class="why-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M4 8h16v11H4z"/><path d="M8 8V6a4 4 0 018 0v2"/></svg>
        </div>
        <h3>Easy Returns</h3>
        <p>7-day hassle-free returns & exchanges on eligible styles.</p>
      </article>
      <article class="why-card">
        <div class="why-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="12" rx="2"/><path d="M4 10h16"/></svg>
        </div>
        <h3>Secure Payments</h3>
        <p>UPI, cards, COD and encrypted checkout you can trust.</p>
      </article>
    </div>
  </div>
</section>

<section class="brand-moment">
  <div class="brand-moment-bg" aria-hidden="true">
    <img src="<?= e(upload_url('hero/hero5.png')) ?>" alt="" loading="lazy">
  </div>
  <div class="container brand-moment-inner reveal">
    <p class="promo-kicker">Our story</p>
    <h2>Tradition meets trend</h2>
    <p>Born from Indian craftsmanship and contemporary design. Every piece is made for confident everyday luxury.</p>
    <a class="btn" href="<?= e(base_url('page/about')) ?>">About Areeba</a>
  </div>
</section>

<section class="newsletter newsletter--home">
  <div class="container">
    <div class="newsletter-panel reveal">
      <p class="newsletter-kicker">Areeba circle</p>
      <h2>Join the Family</h2>
      <p>Exclusive offers, early access to drops &amp; style notes — straight to your inbox.</p>
      <form method="post" action="<?= e(base_url('newsletter')) ?>" class="newsletter-form">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= e(base_url()) ?>">
        <input type="email" name="email" required placeholder="Enter your email" autocomplete="email" aria-label="Email address">
        <button class="btn" type="submit">Subscribe</button>
      </form>
      <span class="newsletter-note">No spam · Unsubscribe anytime</span>
    </div>
  </div>
</section>
