<?php
if (!function_exists('render_product_card')) {
    function render_product_card(array $p): void
    {
        $img = upload_url((string) ($p['image'] ?? ''));
        $off = Product::discountPercent($p);
        ?>
        <article class="product-card">
          <div class="thumb">
            <a href="<?= e(base_url('product/' . $p['slug'])) ?>">
              <?php if ($off): ?><span class="sale-badge">Sale</span><span class="off-badge"><?= $off ?>% OFF</span><?php endif; ?>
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
}

$sizes = ['S', 'M', 'L', 'XL', 'XXL'];
$priceCaps = [499, 999, 1499, 1999];
$groupKey = $group_key ?? null;
$groupCats = $group_categories ?? [];
$filterCats = $groupCats ?: $categories;
$pageHeading = $category['name'] ?? ($nav_group ?? (!empty($_GET['sale']) ? 'Sale' : 'Shop All'));
$pageLead = match (true) {
    !empty($category['description']) => (string) $category['description'],
    $groupKey === 'men' => 'Polos and essentials — sharp fits for every day.',
    $groupKey === 'women' => 'Kurtis, sets, jackets & more — curated for her.',
    $groupKey === 'kids' => 'Playful co-ords made for little style icons.',
    !empty($_GET['sale']) => 'Limited-time picks at special prices.',
    default => 'Explore the full Areeba Fashion collection.',
};

$queryBase = array_filter([
    'group' => $groupKey ?: null,
    'sale' => !empty($_GET['sale']) ? '1' : null,
    'size' => $_GET['size'] ?? null,
    'max_price' => $_GET['max_price'] ?? null,
    'sort' => ($_GET['sort'] ?? 'newest') !== 'newest' ? ($_GET['sort'] ?? null) : null,
], static fn($v) => $v !== null && $v !== '');

$clearUrl = base_url(
    $category
        ? 'shop/' . $category['slug']
        : ('shop' . ($groupKey ? '?group=' . urlencode($groupKey) : (!empty($_GET['sale']) ? '?sale=1' : '')))
);

$filterQuery = static function (array $extra) use ($queryBase, $category): string {
    $q = array_merge($queryBase, $extra);
    foreach ($q as $k => $v) {
        if ($v === null || $v === '' || $v === false) {
            unset($q[$k]);
        }
    }
    if ($category) {
        unset($q['group']);
        $path = 'shop/' . $category['slug'];
        return base_url($path . ($q ? '?' . http_build_query($q) : ''));
    }
    return base_url('shop' . ($q ? '?' . http_build_query($q) : ''));
};

$heroClass = match ($groupKey) {
    'men' => 'shop-hero--men',
    'women' => 'shop-hero--women',
    'kids' => 'shop-hero--kids',
    default => !empty($_GET['sale']) ? 'shop-hero--sale' : 'shop-hero--all',
};
?>

<section class="shop-hero <?= e($heroClass) ?>">
  <div class="container">
    <nav class="shop-breadcrumb" aria-label="Breadcrumb">
      <a href="<?= e(base_url()) ?>">Home</a>
      <span aria-hidden="true">/</span>
      <a href="<?= e(base_url('shop')) ?>">Shop</a>
      <?php if ($groupKey || $category): ?>
        <span aria-hidden="true">/</span>
        <span><?= e($pageHeading) ?></span>
      <?php endif; ?>
    </nav>
    <div class="shop-hero-row">
      <div>
        <p class="shop-eyebrow"><?= $groupKey ? strtoupper($groupKey) . ' EDIT' : (!empty($_GET['sale']) ? 'OFFERS' : 'COLLECTION') ?></p>
        <h1 class="shop-title"><?= e($pageHeading) ?></h1>
        <p class="shop-lead"><?= e($pageLead) ?></p>
      </div>
      <div class="shop-hero-stat" aria-hidden="true">
        <strong><?= (int) ($total_count ?? count($products)) ?></strong>
        <span>styles</span>
      </div>
    </div>
  </div>
</section>

<div class="container shop-page">
  <div class="shop-group-tabs" role="tablist" aria-label="Shop by group">
    <a class="shop-tab <?= !$groupKey && empty($category) && empty($_GET['sale']) ? 'on' : '' ?>" href="<?= e(base_url('shop')) ?>">All</a>
    <a class="shop-tab <?= $groupKey === 'men' ? 'on' : '' ?>" href="<?= e(base_url('shop?group=men')) ?>">Men's</a>
    <a class="shop-tab <?= $groupKey === 'women' ? 'on' : '' ?>" href="<?= e(base_url('shop?group=women')) ?>">Women</a>
    <a class="shop-tab <?= $groupKey === 'kids' ? 'on' : '' ?>" href="<?= e(base_url('shop?group=kids')) ?>">Kids</a>
    <a class="shop-tab <?= !empty($_GET['sale']) && !$groupKey && empty($category) ? 'on' : '' ?>" href="<?= e(base_url('shop?sale=1')) ?>">Sale</a>
  </div>

  <?php if ($filterCats): ?>
  <div class="shop-subcats" aria-label="Categories">
    <?php if ($groupKey): ?>
      <a class="subcat <?= empty($category) ? 'on' : '' ?>" href="<?= e(base_url('shop?group=' . urlencode($groupKey))) ?>">All <?= e($nav_group ?? '') ?></a>
    <?php endif; ?>
    <?php foreach ($filterCats as $c): ?>
      <a class="subcat <?= (($category['id'] ?? null) == $c['id']) ? 'on' : '' ?>" href="<?= e(base_url('shop/' . $c['slug'])) ?>">
        <?= e($c['name']) ?>
        <em><?= Category::productCount((int) $c['id']) ?></em>
      </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="shop-toolbar sticky-toolbar">
    <div class="shop-toolbar-left">
      <button type="button" class="btn btn-ghost btn-sm shop-filter-btn" data-open-filters>
        Filters
        <?php if (!empty($active_filters)): ?><span class="filter-count"><?= count($active_filters) ?></span><?php endif; ?>
      </button>
      <span class="shop-count"><?= count($products) ?> of <?= (int) ($total_count ?? count($products)) ?> shown</span>
    </div>
    <?php
      $sortAction = $category
        ? base_url('shop/' . $category['slug'])
        : base_url('shop');
    ?>
    <form method="get" class="shop-sort-form" action="<?= e($sortAction) ?>">
      <?php if ($groupKey && !$category): ?><input type="hidden" name="group" value="<?= e($groupKey) ?>"><?php endif; ?>
      <?php if (!empty($_GET['sale'])): ?><input type="hidden" name="sale" value="1"><?php endif; ?>
      <?php if (!empty($_GET['size'])): ?><input type="hidden" name="size" value="<?= e((string) $_GET['size']) ?>"><?php endif; ?>
      <?php if (!empty($_GET['max_price'])): ?><input type="hidden" name="max_price" value="<?= e((string) $_GET['max_price']) ?>"><?php endif; ?>
      <label class="shop-sort-label">
        <span>Sort</span>
        <select name="sort" onchange="this.form.submit()">
          <option value="newest" <?= ($sort ?? '') === 'newest' ? 'selected' : '' ?>>Newest</option>
          <option value="price_asc" <?= ($sort ?? '') === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_desc" <?= ($sort ?? '') === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
        </select>
      </label>
    </form>
  </div>

  <?php if (!empty($active_filters)): ?>
  <div class="active-filters">
    <?php foreach ($active_filters as $af): ?>
      <?php
        $without = $queryBase;
        unset($without[$af['key']]);
        $href = $category
          ? base_url('shop/' . $category['slug'] . ($without ? '?' . http_build_query($without) : ''))
          : base_url('shop' . ($without ? '?' . http_build_query($without) : ''));
      ?>
      <a class="active-chip" href="<?= e($href) ?>"><?= e($af['label']) ?> <span aria-hidden="true">×</span></a>
    <?php endforeach; ?>
    <a class="clear-filters" href="<?= e($clearUrl) ?>">Clear all</a>
  </div>
  <?php endif; ?>

  <div class="shop-layout">
    <aside class="filters shop-filters-desktop" aria-label="Filters">
      <div class="filters-head">
        <h2>Filters</h2>
        <?php if (!empty($active_filters)): ?>
          <a href="<?= e($clearUrl) ?>">Reset</a>
        <?php endif; ?>
      </div>

      <div class="filter-block">
        <h4>Size</h4>
        <div class="chip-row">
          <?php foreach ($sizes as $s): ?>
            <a class="chip <?= ($_GET['size'] ?? '') === $s ? 'on' : '' ?>" href="<?= e($filterQuery(['size' => ($_GET['size'] ?? '') === $s ? null : $s])) ?>"><?= $s ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="filter-block">
        <h4>Max price</h4>
        <div class="chip-row">
          <?php foreach ($priceCaps as $mp): ?>
            <a class="chip <?= (int) ($_GET['max_price'] ?? 0) === $mp ? 'on' : '' ?>" href="<?= e($filterQuery(['max_price' => (int) ($_GET['max_price'] ?? 0) === $mp ? null : $mp])) ?>">≤ <?= money($mp) ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if (!$groupKey && empty($category)): ?>
      <div class="filter-block">
        <h4>Browse</h4>
        <div class="chip-row">
          <?php foreach ($categories as $c): ?>
            <a class="chip" href="<?= e(base_url('shop/' . $c['slug'])) ?>"><?= e($c['name']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </aside>

    <div class="shop-results">
      <?php if (empty($products)): ?>
        <div class="empty shop-empty">
          <h3>No styles found</h3>
          <p>Try clearing filters or browse the full collection.</p>
          <a class="btn" href="<?= e($clearUrl) ?>">Clear filters</a>
        </div>
      <?php else: ?>
        <div class="product-grid shop-grid stagger">
          <?php foreach ($products as $p) {
              render_product_card($p);
          } ?>
        </div>
        <?php if (($pager['pages'] ?? 1) > 1): ?>
          <div class="pager">
            <?php for ($i = 1; $i <= $pager['pages']; $i++): ?>
              <?php if ($i === $pager['page']): ?>
                <span class="current"><?= $i ?></span>
              <?php else: ?>
                <a href="<?= e($filterQuery(['page' => $i, 'sort' => $sort ?? 'newest'])) ?>"><?= $i ?></a>
              <?php endif; ?>
            <?php endfor; ?>
          </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="filter-sheet" id="filterSheet" aria-hidden="true">
  <div class="filter-sheet-backdrop" data-close-filters></div>
  <div class="filter-sheet-panel" role="dialog" aria-modal="true" aria-labelledby="filterSheetTitle">
    <div class="filter-sheet-top">
      <h2 id="filterSheetTitle">Filters</h2>
      <button type="button" class="icon-btn" data-close-filters aria-label="Close filters">✕</button>
    </div>
    <div class="filter-sheet-body">
      <div class="filter-block">
        <h4>Size</h4>
        <div class="chip-row">
          <?php foreach ($sizes as $s): ?>
            <a class="chip <?= ($_GET['size'] ?? '') === $s ? 'on' : '' ?>" href="<?= e($filterQuery(['size' => ($_GET['size'] ?? '') === $s ? null : $s])) ?>"><?= $s ?></a>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="filter-block">
        <h4>Max price</h4>
        <div class="chip-row">
          <?php foreach ($priceCaps as $mp): ?>
            <a class="chip <?= (int) ($_GET['max_price'] ?? 0) === $mp ? 'on' : '' ?>" href="<?= e($filterQuery(['max_price' => (int) ($_GET['max_price'] ?? 0) === $mp ? null : $mp])) ?>">≤ <?= money($mp) ?></a>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="filter-sheet-foot">
      <a class="btn btn-ghost" href="<?= e($clearUrl) ?>">Reset</a>
      <button type="button" class="btn" data-close-filters>Show results</button>
    </div>
  </div>
</div>
