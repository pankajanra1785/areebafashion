<?php
if (isset($_GET['delete'])) {
    Category::delete((int) $_GET['delete']);
    flash('success', 'Category deleted.');
    header('Location: index.php?page=categories');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['_csrf'] ?? null)) {
    $id = !empty($_POST['id']) ? (int) $_POST['id'] : null;
    $name = trim((string) $_POST['name']);
    $data = [
        'name' => $name,
        'slug' => slugify(trim((string) ($_POST['slug'] ?: $name))),
        'description' => trim((string) $_POST['description']),
        'sort_order' => (int) $_POST['sort_order'],
        'status' => isset($_POST['status']) ? 1 : 0,
        'meta_title' => trim((string) ($_POST['meta_title'] ?? '')),
        'meta_description' => trim((string) ($_POST['meta_description'] ?? '')),
    ];

    // Remove custom cover → storefront falls back to best product photo
    if ($id && !empty($_POST['remove_image'])) {
        $existing = Category::find($id);
        $old = (string) ($existing['image'] ?? '');
        if ($old !== '' && str_starts_with($old, 'categories/') && is_file(UPLOAD_PATH . '/' . $old)) {
            @unlink(UPLOAD_PATH . '/' . $old);
        }
        $data['image'] = '';
    }

    // Upload new category cover (homepage category cards)
    if (!empty($_FILES['image']['name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo((string) $_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            @mkdir(UPLOAD_PATH . '/categories', 0755, true);
            $fname = 'cat-' . ($id ?: 'new') . '-' . time() . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            $rel = 'categories/' . $fname;
            if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . '/' . $rel)) {
                if ($id) {
                    $existing = Category::find($id);
                    $old = (string) ($existing['image'] ?? '');
                    if ($old !== '' && str_starts_with($old, 'categories/') && $old !== $rel && is_file(UPLOAD_PATH . '/' . $old)) {
                        @unlink(UPLOAD_PATH . '/' . $old);
                    }
                }
                $data['image'] = $rel;
            }
        } else {
            flash('error', 'Image must be JPG, PNG, WEBP or GIF.');
            header('Location: index.php?page=categories' . ($id ? '&edit=' . $id : ''));
            exit;
        }
    }

    $savedId = Category::save($data, $id);
    flash('success', $id ? 'Category updated.' : 'Category created.');
    header('Location: index.php?page=categories&edit=' . (int) $savedId);
    exit;
}

$edit = isset($_GET['edit']) ? Category::find((int) $_GET['edit']) : null;
$cats = Category::all(false);
$q = trim((string) ($_GET['q'] ?? ''));
$statusFilter = (string) ($_GET['status'] ?? 'all');

$counts = [];
$activeCount = 0;
$hiddenCount = 0;
$totalProducts = 0;
foreach ($cats as $c) {
    $pc = Category::productCount((int) $c['id']);
    $counts[(int) $c['id']] = $pc;
    $totalProducts += $pc;
    if ((int) $c['status'] === 1) {
        $activeCount++;
    } else {
        $hiddenCount++;
    }
}

$filtered = array_values(array_filter($cats, static function (array $c) use ($q, $statusFilter): bool {
    if ($statusFilter === 'active' && (int) $c['status'] !== 1) {
        return false;
    }
    if ($statusFilter === 'hidden' && (int) $c['status'] === 1) {
        return false;
    }
    if ($q !== '') {
        $hay = strtolower(($c['name'] ?? '') . ' ' . ($c['slug'] ?? ''));
        if (!str_contains($hay, strtolower($q))) {
            return false;
        }
    }
    return true;
}));

$isEdit = !empty($edit);
$formTitle = $isEdit ? 'Edit category' : 'Add category';
$formSub = $isEdit
    ? 'Update image, name, SEO and visibility for this collection.'
    : 'Create a new collection for the storefront menu and shop filters.';

$editImage = '';
$editImageCustom = false;
if ($isEdit) {
    $editImageCustom = trim((string) ($edit['image'] ?? '')) !== '';
    $editImage = trim((string) ($edit['image'] ?? ''));
    if ($editImage === '') {
        $editImage = (string) (Category::bestProductImage((int) $edit['id']) ?? '');
    }
}

/** Admin-safe upload src (relative so it always loads from /admin). */
$catImgSrc = static function (string $rel): string {
    $rel = ltrim($rel, '/');
    if ($rel === '') {
        return '';
    }
    $abs = UPLOAD_PATH . '/' . $rel;
    $ver = is_file($abs) ? (string) filemtime($abs) : (string) time();
    return '../uploads/' . $rel . '?v=' . $ver;
};
?>
<div class="clist">
  <div class="plist-hero">
    <div>
      <p class="plist-eyebrow">Catalog</p>
      <h2 class="plist-title">Categories</h2>
      <p class="plist-sub">Har category ke saath applied cover image dikhegi — list me thumbnail + Edit pe badi preview.</p>
    </div>
    <div class="plist-hero-actions">
      <a class="btn btn-outline" href="index.php?page=products">Products</a>
      <a class="btn" href="index.php?page=categories#category-form"><?= $isEdit ? 'New category' : 'Add category' ?></a>
    </div>
  </div>

  <div class="plist-kpis">
    <div class="plist-kpi">
      <span class="plist-kpi-label">Categories</span>
      <strong><?= count($cats) ?></strong>
    </div>
    <div class="plist-kpi">
      <span class="plist-kpi-label">Active</span>
      <strong><?= $activeCount ?></strong>
    </div>
    <div class="plist-kpi">
      <span class="plist-kpi-label">Hidden</span>
      <strong><?= $hiddenCount ?></strong>
    </div>
    <div class="plist-kpi">
      <span class="plist-kpi-label">Products mapped</span>
      <strong><?= $totalProducts ?></strong>
    </div>
  </div>

  <div class="clist-layout">
    <section class="saas-panel clist-form-panel" id="category-form">
      <div class="saas-panel-head">
        <div>
          <h3><?= e($formTitle) ?></h3>
          <p><?= e($formSub) ?></p>
        </div>
        <?php if ($isEdit): ?>
          <a class="btn btn-sm btn-outline" href="index.php?page=categories">Cancel</a>
        <?php endif; ?>
      </div>

      <?php if ($isEdit): ?>
        <div class="clist-editing">
          <span class="badge delivered">Editing</span>
          <strong><?= e($edit['name']) ?></strong>
          <span class="cell-muted">/<?= e($edit['slug']) ?></span>
        </div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" class="clist-form">
        <?= csrf_field() ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>

        <div class="pe-card" style="box-shadow:none;border:0;background:transparent">
          <div class="clist-cover">
            <div class="clist-cover-preview">
              <?php if ($editImage !== ''): ?>
                <img src="<?= e($catImgSrc($editImage)) ?>" alt="Applied cover" id="catCoverPreview" width="160" height="200" loading="eager">
              <?php else: ?>
                <div class="clist-cover-empty" id="catCoverEmpty"><?= $isEdit ? 'No image applied' : 'Upload after save' ?></div>
                <img src="" alt="" id="catCoverPreview" hidden width="160" height="200">
              <?php endif; ?>
            </div>
            <div class="clist-cover-fields">
              <div class="clist-cover-meta">
                <strong>Applied image</strong>
                <?php if ($isEdit && $editImageCustom): ?>
                  <span class="badge delivered">Custom upload</span>
                <?php elseif ($isEdit && $editImage !== ''): ?>
                  <span class="badge pending">Auto from product</span>
                <?php else: ?>
                  <span class="badge">Not set</span>
                <?php endif; ?>
              </div>
              <?php if ($editImage !== ''): ?>
                <p class="clist-cover-file" title="<?= e($editImage) ?>"><?= e($editImage) ?></p>
                <a class="btn btn-sm btn-outline" href="<?= e($catImgSrc($editImage)) ?>" target="_blank" rel="noopener">Open full image</a>
              <?php else: ?>
                <p class="hint" style="margin:0">Homepage category card ke liye yahan image upload karo. List me bhi applied cover dikhegi.</p>
              <?php endif; ?>
              <label class="field">Upload / replace image
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" id="catCoverInput">
                <span class="hint">JPG/PNG/WEBP · portrait ~600×800 best</span>
              </label>
              <?php if ($isEdit && $editImageCustom): ?>
                <label class="pe-check check">
                  <input type="checkbox" name="remove_image" value="1">
                  Remove custom image (auto product photo use hogi)
                </label>
              <?php endif; ?>
            </div>
          </div>

          <div class="form-grid two">
            <label class="field">Name
              <input name="name" required value="<?= e($edit['name'] ?? '') ?>" placeholder="e.g. Women Kurtis" id="catName">
            </label>
            <label class="field">Slug
              <input name="slug" value="<?= e($edit['slug'] ?? '') ?>" placeholder="auto-from-name" id="catSlug">
              <span class="hint">Used in URLs like /shop/women-kurtis</span>
            </label>
            <label class="field">Sort order
              <input type="number" name="sort_order" value="<?= (int) ($edit['sort_order'] ?? 0) ?>" min="0">
            </label>
            <label class="field">Description
              <input name="description" value="<?= e($edit['description'] ?? '') ?>" placeholder="Short collection blurb">
            </label>
          </div>
        </div>

        <div class="clist-seo">
          <h4>SEO</h4>
          <div class="form-grid">
            <label class="field">Meta title
              <input name="meta_title" value="<?= e($edit['meta_title'] ?? '') ?>" placeholder="Optional — defaults to name">
            </label>
            <label class="field">Meta description
              <textarea name="meta_description" rows="3" placeholder="Optional search snippet"><?= e($edit['meta_description'] ?? '') ?></textarea>
            </label>
          </div>
        </div>

        <div class="clist-form-foot">
          <label class="pe-check check">
            <input type="checkbox" name="status" <?= !isset($edit) || !empty($edit['status']) ? 'checked' : '' ?>>
            Active on storefront
          </label>
          <div class="clist-form-actions">
            <?php if ($isEdit): ?>
              <a class="btn btn-outline" href="index.php?page=categories">Discard</a>
            <?php endif; ?>
            <button class="btn" type="submit"><?= $isEdit ? 'Save changes' : 'Create category' ?></button>
          </div>
        </div>
      </form>
    </section>

    <section class="saas-panel plist-panel">
      <form class="plist-toolbar" method="get">
        <input type="hidden" name="page" value="categories">
        <?php if ($isEdit): ?><input type="hidden" name="edit" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
        <div class="plist-search">
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3-3"/></svg>
          <input name="q" value="<?= e($q) ?>" placeholder="Search categories…">
        </div>
        <select name="status" class="plist-select" onchange="this.form.submit()">
          <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All status</option>
          <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="hidden" <?= $statusFilter === 'hidden' ? 'selected' : '' ?>>Hidden</option>
        </select>
        <button class="btn btn-sm" type="submit">Apply</button>
        <div class="plist-count"><?= count($filtered) ?> shown</div>
      </form>

      <?php if (!$filtered): ?>
        <div class="plist-empty">
          <h3>No categories found</h3>
          <p>Try another search or create a new category.</p>
        </div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="saas-table">
            <thead>
              <tr>
                <th>Image</th>
                <th>Category</th>
                <th>Products</th>
                <th>Sort</th>
                <th>Status</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($filtered as $c): ?>
                <?php
                  $cid = (int) $c['id'];
                  $isActive = (int) $c['status'] === 1;
                  $pc = $counts[$cid] ?? 0;
                  $isCurrent = $isEdit && (int) $edit['id'] === $cid;
                  $customImg = trim((string) ($c['image'] ?? ''));
                  $thumb = $customImg;
                  if ($thumb === '') {
                      $thumb = (string) (Category::bestProductImage($cid) ?? '');
                  }
                  $thumbOk = $thumb !== '' && is_file(UPLOAD_PATH . '/' . ltrim($thumb, '/'));
                ?>
                <tr class="<?= $isCurrent ? 'clist-row-active' : '' ?>">
                  <td class="clist-thumb-cell">
                    <?php if ($thumbOk): ?>
                      <a class="clist-thumb-link" href="index.php?page=categories&edit=<?= $cid ?>#category-form" title="<?= e($thumb) ?>">
                        <img class="clist-thumb" src="<?= e($catImgSrc($thumb)) ?>" alt="<?= e($c['name']) ?>" width="56" height="72" loading="lazy">
                      </a>
                    <?php else: ?>
                      <span class="clist-thumb clist-thumb-empty" title="No image">—</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="clist-name-cell">
                      <a class="plist-name" href="index.php?page=categories&edit=<?= $cid ?>#category-form"><?= e($c['name']) ?></a>
                      <div class="cell-muted">/<?= e($c['slug']) ?></div>
                      <?php if ($customImg !== ''): ?>
                        <div class="clist-img-tag">Custom · <?= e(basename($customImg)) ?></div>
                      <?php elseif ($thumbOk): ?>
                        <div class="clist-img-tag auto">Auto · <?= e(basename($thumb)) ?></div>
                      <?php else: ?>
                        <div class="clist-img-tag missing">No image</div>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <a class="clist-count-link" href="index.php?page=products&q=<?= e(urlencode((string) $c['name'])) ?>"><?= $pc ?></a>
                  </td>
                  <td class="cell-muted"><?= (int) $c['sort_order'] ?></td>
                  <td>
                    <span class="badge <?= $isActive ? 'delivered' : 'cancelled' ?>">
                      <?= $isActive ? 'Active' : 'Hidden' ?>
                    </span>
                  </td>
                  <td>
                    <div class="plist-actions">
                      <a class="btn btn-sm btn-outline" href="index.php?page=categories&edit=<?= $cid ?>#category-form">Edit</a>
                      <a class="btn btn-sm btn-outline" href="<?= e(base_url('shop/' . $c['slug'])) ?>" target="_blank" rel="noopener">View</a>
                      <a class="btn btn-sm btn-danger" href="index.php?page=categories&delete=<?= $cid ?>" onclick="return confirm('Delete this category?')">Delete</a>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>
<script>
(() => {
  const name = document.getElementById('catName');
  const slug = document.getElementById('catSlug');
  if (name && slug) {
    let touched = slug.value.trim() !== '';
    slug.addEventListener('input', () => { touched = true; });
    name.addEventListener('input', () => {
      if (touched) return;
      slug.value = name.value.toLowerCase().trim()
        .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    });
  }
  const input = document.getElementById('catCoverInput');
  const preview = document.getElementById('catCoverPreview');
  const empty = document.getElementById('catCoverEmpty');
  if (input && preview) {
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file) return;
      const url = URL.createObjectURL(file);
      preview.src = url;
      preview.hidden = false;
      if (empty) empty.hidden = true;
    });
  }
})();
</script>
