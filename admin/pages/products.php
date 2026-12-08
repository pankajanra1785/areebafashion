<?php
if (isset($_GET['delete'])) {
    Product::delete((int) $_GET['delete']);
    flash('success', 'Product deleted.');
    header('Location: index.php?page=products');
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'all'); // all|active|hidden
$stockFilter = (string) ($_GET['stock'] ?? 'all'); // all|low|out|ok

$products = Product::adminAll($q ?: null);

$totalAll = count($products);
$activeCount = 0;
$hiddenCount = 0;
$lowCount = 0;
$outCount = 0;
foreach ($products as $p) {
    if ((int) $p['status'] === 1) {
        $activeCount++;
    } else {
        $hiddenCount++;
    }
    $stock = (int) $p['stock'];
    if ($stock <= 0) {
        $outCount++;
    } elseif ($stock <= 5) {
        $lowCount++;
    }
}

$filtered = array_values(array_filter($products, static function (array $p) use ($statusFilter, $stockFilter): bool {
    $status = (int) $p['status'];
    $stock = (int) $p['stock'];
    if ($statusFilter === 'active' && $status !== 1) {
        return false;
    }
    if ($statusFilter === 'hidden' && $status === 1) {
        return false;
    }
    if ($stockFilter === 'out' && $stock > 0) {
        return false;
    }
    if ($stockFilter === 'low' && ($stock <= 0 || $stock > 5)) {
        return false;
    }
    if ($stockFilter === 'ok' && $stock <= 5) {
        return false;
    }
    return true;
}));

$queryBase = ['page' => 'products'];
if ($q !== '') {
    $queryBase['q'] = $q;
}
?>
<div class="plist">
  <div class="plist-hero">
    <div>
      <p class="plist-eyebrow">Catalog</p>
      <h2 class="plist-title">Products</h2>
      <p class="plist-sub">Manage inventory, pricing, visibility and merchandising.</p>
    </div>
    <div class="plist-hero-actions">
      <a class="btn btn-outline" href="index.php?page=categories">Categories</a>
      <a class="btn" href="index.php?page=product-edit">Add product</a>
    </div>
  </div>

  <div class="plist-kpis">
    <div class="plist-kpi">
      <span class="plist-kpi-label">Total</span>
      <strong><?= $totalAll ?></strong>
    </div>
    <div class="plist-kpi">
      <span class="plist-kpi-label">Active</span>
      <strong><?= $activeCount ?></strong>
    </div>
    <div class="plist-kpi">
      <span class="plist-kpi-label">Hidden</span>
      <strong><?= $hiddenCount ?></strong>
    </div>
    <div class="plist-kpi warn">
      <span class="plist-kpi-label">Low stock</span>
      <strong><?= $lowCount + $outCount ?></strong>
    </div>
  </div>

  <div class="saas-panel plist-panel">
    <form class="plist-toolbar" method="get">
      <input type="hidden" name="page" value="products">
      <div class="plist-search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3-3"/></svg>
        <input name="q" value="<?= e($q) ?>" placeholder="Search by name…">
      </div>
      <select name="status" class="plist-select" onchange="this.form.submit()">
        <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All status</option>
        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
        <option value="hidden" <?= $statusFilter === 'hidden' ? 'selected' : '' ?>>Hidden</option>
      </select>
      <select name="stock" class="plist-select" onchange="this.form.submit()">
        <option value="all" <?= $stockFilter === 'all' ? 'selected' : '' ?>>All stock</option>
        <option value="ok" <?= $stockFilter === 'ok' ? 'selected' : '' ?>>In stock</option>
        <option value="low" <?= $stockFilter === 'low' ? 'selected' : '' ?>>Low (1–5)</option>
        <option value="out" <?= $stockFilter === 'out' ? 'selected' : '' ?>>Out of stock</option>
      </select>
      <button class="btn btn-sm" type="submit">Apply</button>
      <?php if ($q !== '' || $statusFilter !== 'all' || $stockFilter !== 'all'): ?>
        <a class="btn btn-sm btn-outline" href="index.php?page=products">Reset</a>
      <?php endif; ?>
      <div class="plist-count"><?= count($filtered) ?> shown</div>
    </form>

    <?php if (!$filtered): ?>
      <div class="plist-empty">
        <div class="plist-empty-icon" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M4 8l8-4 8 4v9l-8 4-8-4z"/><path d="M12 12v9"/></svg>
        </div>
        <h3><?= $q !== '' || $statusFilter !== 'all' || $stockFilter !== 'all' ? 'No matching products' : 'No products yet' ?></h3>
        <p><?= $q !== '' || $statusFilter !== 'all' || $stockFilter !== 'all' ? 'Try clearing filters or searching a different term.' : 'Add your first product to start selling.' ?></p>
        <a class="btn" href="index.php?page=product-edit">Add product</a>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="saas-table plist-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Category</th>
              <th>Price</th>
              <th>Stock</th>
              <th>Status</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($filtered as $p): ?>
              <?php
                $stock = (int) $p['stock'];
                $isActive = (int) $p['status'] === 1;
                $stockClass = $stock <= 0 ? 'out' : ($stock <= 5 ? 'low' : 'ok');
                $img = (string) ($p['image'] ?? '');
              ?>
              <tr>
                <td>
                  <div class="plist-product">
                    <div class="plist-thumb">
                      <?php if ($img !== ''): ?>
                        <img src="<?= e(upload_url($img)) ?>" alt="">
                      <?php else: ?>
                        <span class="plist-thumb-fallback">No img</span>
                      <?php endif; ?>
                    </div>
                    <div class="plist-product-meta">
                      <a class="plist-name" href="index.php?page=product-edit&id=<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a>
                      <div class="plist-sku">
                        <?php if (!empty($p['sku'])): ?>SKU <?= e($p['sku']) ?><?php else: ?>No SKU<?php endif; ?>
                        <?php if (!empty($p['is_featured'])): ?><span class="plist-flag">Featured</span><?php endif; ?>
                        <?php if (!empty($p['is_sale'])): ?><span class="plist-flag sale">Sale</span><?php endif; ?>
                      </div>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="plist-cat"><?= e($p['category_name'] ?? 'Uncategorized') ?></span>
                </td>
                <td>
                  <div class="plist-price"><?= money($p['price']) ?></div>
                  <?php if (!empty($p['compare_price']) && (float) $p['compare_price'] > (float) $p['price']): ?>
                    <div class="cell-muted"><s><?= money($p['compare_price']) ?></s></div>
                  <?php endif; ?>
                </td>
                <td>
                  <span class="stock-pill <?= e($stockClass) ?>">
                    <?= $stock <= 0 ? 'Out' : $stock . ' left' ?>
                  </span>
                </td>
                <td>
                  <span class="badge <?= $isActive ? 'delivered' : 'cancelled' ?>">
                    <?= $isActive ? 'Active' : 'Hidden' ?>
                  </span>
                </td>
                <td>
                  <div class="plist-actions">
                    <a class="btn btn-sm btn-outline" href="index.php?page=product-edit&id=<?= (int) $p['id'] ?>">Edit</a>
                    <a class="btn btn-sm btn-outline" href="<?= e(base_url('product/' . $p['slug'])) ?>" target="_blank" rel="noopener">View</a>
                    <a class="btn btn-sm btn-danger" href="index.php?page=products&delete=<?= (int) $p['id'] ?>" onclick="return confirm('Delete this product permanently?')">Delete</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
