<?php
$id = isset($_GET['id']) ? (int) $_GET['id'] : null;
$product = $id ? Product::find($id) : null;
$categories = Category::all(false);
$existingImages = $id ? Product::images($id) : [];
$existingVariants = $id ? Product::variants($id) : [];

// Ensure short_description can hold HTML
try {
    Database::pdo()->exec('ALTER TABLE `' . Database::table('products') . '` MODIFY `short_description` TEXT');
} catch (Throwable $e) {
    // already migrated
}

if (isset($_GET['delete_image']) && $id) {
    Database::delete('product_images', 'id = ? AND product_id = ?', [(int) $_GET['delete_image'], $id]);
    flash('success', 'Image removed.');
    header('Location: index.php?page=product-edit&id=' . $id);
    exit;
}

function sanitize_html(string $html): string
{
    $allowed = '<p><br><strong><b><em><i><u><ul><ol><li><a><h2><h3><h4><span><blockquote>';
    $html = strip_tags($html, $allowed);
    // strip event handlers
    $html = preg_replace('/\son\w+\s*=\s*("|\').*?\1/i', '', $html) ?? $html;
    $html = preg_replace('/javascript\s*:/i', '', $html) ?? $html;
    return trim($html);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['_csrf'] ?? null)) {
    $data = [
        'category_id' => (int) ($_POST['category_id'] ?: 0) ?: null,
        'name' => trim((string) $_POST['name']),
        'slug' => slugify(trim((string) ($_POST['slug'] ?: $_POST['name']))),
        'sku' => trim((string) $_POST['sku']),
        'short_description' => sanitize_html((string) ($_POST['short_description'] ?? '')),
        'description' => sanitize_html((string) ($_POST['description'] ?? '')),
        'price' => (float) $_POST['price'],
        'compare_price' => $_POST['compare_price'] !== '' ? (float) $_POST['compare_price'] : null,
        'cost_price' => $_POST['cost_price'] !== '' ? (float) $_POST['cost_price'] : null,
        'stock' => (int) $_POST['stock'],
        'weight' => $_POST['weight'] !== '' ? (float) $_POST['weight'] : null,
        'sizes' => trim((string) $_POST['sizes']),
        'colors' => trim((string) $_POST['colors']),
        'brand' => trim((string) $_POST['brand']),
        'gtin' => trim((string) $_POST['gtin']),
        'mpn' => trim((string) $_POST['mpn']),
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'is_sale' => isset($_POST['is_sale']) ? 1 : 0,
        'meta_title' => trim((string) $_POST['meta_title']),
        'meta_description' => trim((string) $_POST['meta_description']),
        'status' => isset($_POST['status']) ? 1 : 0,
    ];

    $newId = Product::save($data, $id);

    $paths = [];
    foreach ($existingImages as $img) {
        $paths[] = $img['path'];
    }
    if (!empty($_FILES['gallery']['name'][0])) {
        foreach ($_FILES['gallery']['name'] as $i => $name) {
            if ($_FILES['gallery']['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                continue;
            }
            $fname = 'p_' . time() . '_' . $i . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (move_uploaded_file($_FILES['gallery']['tmp_name'][$i], UPLOAD_PATH . '/products/' . $fname)) {
                $paths[] = 'products/' . $fname;
            }
        }
    }
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $fname = 'p_' . time() . '_main.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . '/products/' . $fname)) {
                array_unshift($paths, 'products/' . $fname);
            }
        }
    }
    $featured = $_POST['featured_image'] ?? ($paths[0] ?? null);
    if ($paths) {
        Product::saveImages($newId, array_values(array_unique($paths)), $featured);
    }

    $variants = [];
    $vSizes = $_POST['v_size'] ?? [];
    $vColors = $_POST['v_color'] ?? [];
    $vSkus = $_POST['v_sku'] ?? [];
    $vPrices = $_POST['v_price'] ?? [];
    $vStocks = $_POST['v_stock'] ?? [];
    foreach ($vSizes as $i => $size) {
        $variants[] = [
            'size' => $size,
            'color' => $vColors[$i] ?? '',
            'sku' => $vSkus[$i] ?? '',
            'price' => $vPrices[$i] ?? '',
            'stock' => $vStocks[$i] ?? 0,
        ];
    }
    if (!$variants && ($data['sizes'] || $data['colors'])) {
        $sz = array_filter(array_map('trim', explode(',', $data['sizes'])));
        $cl = array_filter(array_map('trim', explode(',', $data['colors']))) ?: ['Default'];
        foreach ($sz as $s) {
            foreach ($cl as $c) {
                $variants[] = [
                    'size' => $s,
                    'color' => $c,
                    'sku' => $data['sku'] . '-' . strtoupper(substr($s, 0, 2)),
                    'price' => $data['price'],
                    'stock' => max(1, (int) floor($data['stock'] / max(1, count($sz)))),
                ];
            }
        }
    }
    Product::saveVariants($newId, $variants);

    flash('success', 'Product saved.');
    header('Location: index.php?page=product-edit&id=' . $newId);
    exit;
}

$p = $product ?: [
    'name' => '', 'slug' => '', 'sku' => '', 'category_id' => '', 'short_description' => '',
    'description' => '', 'price' => '', 'compare_price' => '', 'cost_price' => '', 'stock' => 0,
    'weight' => '', 'sizes' => 'S,M,L,XL', 'colors' => '', 'brand' => 'Areeba Fashion',
    'gtin' => '', 'mpn' => '', 'is_featured' => 0, 'is_sale' => 0,
    'meta_title' => '', 'meta_description' => '', 'status' => 1, 'image' => '',
];
?>

<div class="pe-page">
  <div class="pe-header">
    <div>
      <p class="pe-eyebrow"><?= $id ? 'Edit product' : 'Add product' ?></p>
      <h2 class="pe-title"><?= e($p['name'] ?: 'Untitled product') ?></h2>
    </div>
    <div class="pe-actions">
      <?php if ($id && !empty($p['slug'])): ?>
        <a class="btn btn-outline btn-sm" href="<?= e(base_url('product/' . $p['slug'])) ?>" target="_blank">View on store</a>
      <?php endif; ?>
      <a class="btn btn-outline btn-sm" href="index.php?page=products">Back</a>
      <button class="btn" type="submit" form="productForm">Save product</button>
    </div>
  </div>

  <form method="post" enctype="multipart/form-data" id="productForm" class="pe-layout">
    <?= csrf_field() ?>

    <div class="pe-main">
      <div class="pe-card">
        <div class="pe-card-head">
          <h3>Product details</h3>
          <p>Title, category and descriptions</p>
        </div>
        <div class="pe-card-body form-grid">
          <label>Title
            <input name="name" id="productTitle" required value="<?= e($p['name']) ?>" placeholder="e.g. Women Purple Printed Kurti">
          </label>
          <div class="form-grid two">
            <label>URL slug
              <input name="slug" value="<?= e($p['slug']) ?>" placeholder="auto-from-title">
            </label>
            <label>Brand
              <input name="brand" value="<?= e($p['brand'] ?? '') ?>">
            </label>
          </div>
          <label>Category
            <select name="category_id">
              <option value="">Select category</option>
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= ((int) ($p['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>

          <div class="editor-block">
            <div class="editor-label">Short description</div>
            <textarea name="short_description" id="shortDesc" rows="4"><?= e($p['short_description'] ?? '') ?></textarea>
          </div>

          <div class="editor-block">
            <div class="editor-label">Full description</div>
            <textarea name="description" id="fullDesc" rows="12"><?= e($p['description'] ?? '') ?></textarea>
          </div>
        </div>
      </div>

      <div class="pe-card">
        <div class="pe-card-head">
          <h3>Media</h3>
          <p>Main image and gallery</p>
        </div>
        <div class="pe-card-body">
          <div class="media-upload">
            <div>
              <label>Main image
                <input type="file" name="image" accept="image/*">
              </label>
              <?php if (!empty($p['image'])): ?>
                <div class="media-current">
                  <img src="<?= e(upload_url($p['image'])) ?>" alt="">
                  <span>Current main image</span>
                </div>
              <?php endif; ?>
            </div>
            <div>
              <label>Add to gallery
                <input type="file" name="gallery[]" accept="image/*" multiple>
              </label>
              <p class="hint">Select multiple images at once</p>
            </div>
          </div>
          <?php if ($existingImages): ?>
            <div class="gallery-grid">
              <?php foreach ($existingImages as $img): ?>
                <div class="g <?= ($p['image'] ?? '') === $img['path'] ? 'featured' : '' ?>">
                  <img src="<?= e(upload_url($img['path'])) ?>" alt="">
                  <div class="acts">
                    <label class="feat">
                      <input type="radio" name="featured_image" value="<?= e($img['path']) ?>" <?= ($p['image'] ?? '') === $img['path'] ? 'checked' : '' ?>>
                      Main
                    </label>
                    <a class="del" href="index.php?page=product-edit&id=<?= (int) $id ?>&delete_image=<?= (int) $img['id'] ?>" title="Delete">×</a>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="pe-card">
        <div class="pe-card-head">
          <h3>Pricing</h3>
        </div>
        <div class="pe-card-body form-grid two">
          <label>Price (₹)<input type="number" step="0.01" name="price" required value="<?= e((string) $p['price']) ?>"></label>
          <label>Compare-at price<input type="number" step="0.01" name="compare_price" value="<?= e((string) ($p['compare_price'] ?? '')) ?>"></label>
          <label>Cost per item<input type="number" step="0.01" name="cost_price" value="<?= e((string) ($p['cost_price'] ?? '')) ?>"></label>
          <label class="check pe-check"><input type="checkbox" name="is_sale" <?= !empty($p['is_sale']) ? 'checked' : '' ?>> Mark as on sale</label>
        </div>
      </div>

      <div class="pe-card">
        <div class="pe-card-head">
          <h3>Inventory & variants</h3>
          <p>SKU, stock, size/color matrix</p>
        </div>
        <div class="pe-card-body">
          <div class="form-grid two">
            <label>SKU<input name="sku" value="<?= e($p['sku']) ?>"></label>
            <label>Stock quantity<input type="number" name="stock" value="<?= (int) $p['stock'] ?>"></label>
            <label>Size options<input name="sizes" value="<?= e($p['sizes'] ?? '') ?>" placeholder="S,M,L,XL"></label>
            <label>Color options<input name="colors" value="<?= e($p['colors'] ?? '') ?>" placeholder="Black,Navy"></label>
            <label>Weight (kg)<input type="number" step="0.01" name="weight" value="<?= e((string) ($p['weight'] ?? '')) ?>"></label>
          </div>
          <div class="variant-table-wrap">
            <table class="variant-table">
              <thead><tr><th>Size</th><th>Color</th><th>SKU</th><th>Price</th><th>Stock</th></tr></thead>
              <tbody id="variantBody">
                <?php if ($existingVariants): foreach ($existingVariants as $v): ?>
                  <tr>
                    <td><input name="v_size[]" value="<?= e($v['size']) ?>"></td>
                    <td><input name="v_color[]" value="<?= e($v['color']) ?>"></td>
                    <td><input name="v_sku[]" value="<?= e($v['sku']) ?>"></td>
                    <td><input name="v_price[]" value="<?= e((string) $v['price']) ?>"></td>
                    <td><input name="v_stock[]" value="<?= (int) $v['stock'] ?>"></td>
                  </tr>
                <?php endforeach; else: ?>
                  <tr class="empty-row"><td colspan="5">No variants yet — set sizes/colors and save to generate, or add a row.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
            <button type="button" class="btn btn-outline btn-sm" onclick="addVariantRow()">+ Add variant row</button>
          </div>
        </div>
      </div>

      <div class="pe-card">
        <div class="pe-card-head">
          <h3>Search engine listing</h3>
        </div>
        <div class="pe-card-body form-grid">
          <label>Meta title<input name="meta_title" id="metaTitle" value="<?= e($p['meta_title'] ?? '') ?>" maxlength="70"></label>
          <label>Meta description<textarea name="meta_description" id="metaDesc" rows="3" maxlength="160"><?= e($p['meta_description'] ?? '') ?></textarea></label>
          <div class="seo-preview">
            <div class="t" id="seoT"><?= e($p['meta_title'] ?: $p['name'] ?: 'Product title') ?></div>
            <div class="u"><?= e(base_url('product/' . ($p['slug'] ?: 'product-slug'))) ?></div>
            <div class="d" id="seoD"><?= e($p['meta_description'] ?: 'Meta description preview…') ?></div>
          </div>
        </div>
      </div>

      <div class="pe-card">
        <div class="pe-card-head">
          <h3>Google Merchant</h3>
        </div>
        <div class="pe-card-body form-grid two">
          <label>GTIN / barcode<input name="gtin" value="<?= e($p['gtin'] ?? '') ?>"></label>
          <label>MPN<input name="mpn" value="<?= e($p['mpn'] ?? '') ?>"></label>
        </div>
      </div>
    </div>

    <aside class="pe-side">
      <div class="pe-card sticky-side">
        <div class="pe-card-head"><h3>Status</h3></div>
        <div class="pe-card-body">
          <label class="check pe-check"><input type="checkbox" name="status" <?= !empty($p['status']) ? 'checked' : '' ?>> Active (published)</label>
          <label class="check pe-check"><input type="checkbox" name="is_featured" <?= !empty($p['is_featured']) ? 'checked' : '' ?>> Featured on homepage</label>
          <button class="btn btn-block" type="submit" style="margin-top:14px">Save product</button>
        </div>
      </div>
      <?php if (!empty($p['image'])): ?>
        <div class="pe-card">
          <div class="pe-card-head"><h3>Preview</h3></div>
          <div class="pe-card-body">
            <img src="<?= e(upload_url($p['image'])) ?>" alt="" class="side-preview">
          </div>
        </div>
      <?php endif; ?>
    </aside>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/tinymce@7.6.0/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(function () {
  const common = {
    license_key: 'gpl',
    menubar: false,
    branding: false,
    promotion: false,
    skin: 'oxide',
    content_css: 'default',
    content_style: 'body{font-family:system-ui,-apple-system,sans-serif;font-size:14px;line-height:1.55;color:#222} p{margin:0 0 .75em}',
    convert_urls: false,
  };

  tinymce.init({
    ...common,
    selector: '#shortDesc',
    height: 160,
    plugins: 'lists link',
    toolbar: 'bold italic underline | bullist numlist | link | removeformat',
  });

  tinymce.init({
    ...common,
    selector: '#fullDesc',
    height: 360,
    plugins: 'lists link table code autoresize',
    toolbar: 'blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link table | removeformat | code',
    block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4',
  });

  document.getElementById('productForm')?.addEventListener('submit', () => {
    tinymce.triggerSave();
  });

  document.getElementById('productTitle')?.addEventListener('input', (e) => {
    const t = document.querySelector('.pe-title');
    if (t) t.textContent = e.target.value.trim() || 'Untitled product';
  });

  window.addVariantRow = function () {
    const tr = document.createElement('tr');
    tr.innerHTML = '<td><input name="v_size[]"></td><td><input name="v_color[]"></td><td><input name="v_sku[]"></td><td><input name="v_price[]"></td><td><input name="v_stock[]" value="0"></td>';
    const body = document.getElementById('variantBody');
    body.querySelector('.empty-row')?.remove();
    body.appendChild(tr);
  };

  const mt = document.getElementById('metaTitle');
  const md = document.getElementById('metaDesc');
  mt?.addEventListener('input', () => { document.getElementById('seoT').textContent = mt.value || 'Product title'; });
  md?.addEventListener('input', () => { document.getElementById('seoD').textContent = md.value || 'Meta description preview…'; });
})();
</script>
