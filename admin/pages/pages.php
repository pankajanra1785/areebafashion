<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['_csrf'] ?? null)) {
    $id = (int) ($_POST['id'] ?? 0);
    Page::save([
        'title' => trim((string) $_POST['title']),
        'slug' => slugify(trim((string) ($_POST['slug'] ?: $_POST['title']))),
        'content' => (string) $_POST['content'],
        'meta_title' => trim((string) $_POST['meta_title']),
        'meta_description' => trim((string) $_POST['meta_description']),
        'status' => isset($_POST['status']) ? 1 : 0,
    ], $id ?: null);
    flash('success', 'Page saved.');
    header('Location: index.php?page=pages');
    exit;
}
$edit = isset($_GET['edit']) ? Database::fetch('SELECT * FROM `' . Database::table('pages') . '` WHERE id = ?', [(int) $_GET['edit']]) : null;
$pages = Page::all();
?>
<div class="panel">
  <h3 style="margin-bottom:12px"><?= $edit ? 'Edit page' : 'Add page' ?></h3>
  <form method="post" class="form-grid">
    <?= csrf_field() ?>
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
    <div class="form-grid two">
      <label>Title<input name="title" required value="<?= e($edit['title'] ?? '') ?>"></label>
      <label>Slug<input name="slug" value="<?= e($edit['slug'] ?? '') ?>"></label>
      <label>Meta title<input name="meta_title" value="<?= e($edit['meta_title'] ?? '') ?>"></label>
      <label>Meta description<input name="meta_description" value="<?= e($edit['meta_description'] ?? '') ?>"></label>
    </div>
    <label>Content (HTML ok)<textarea name="content" rows="8"><?= e($edit['content'] ?? '') ?></textarea></label>
    <label class="check"><input type="checkbox" name="status" <?= !isset($edit) || !empty($edit['status']) ? 'checked' : '' ?>> Active</label>
    <div><button class="btn" type="submit">Save</button></div>
  </form>
</div>
<div class="panel">
  <table>
    <thead><tr><th>Title</th><th>Slug</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($pages as $p): ?>
        <tr>
          <td><?= e($p['title']) ?></td>
          <td><a href="<?= e(base_url('page/' . $p['slug'])) ?>" target="_blank"><?= e($p['slug']) ?></a></td>
          <td><?= (int) $p['status'] ? 'On' : 'Off' ?></td>
          <td><a class="btn btn-sm btn-outline" href="index.php?page=pages&edit=<?= (int) $p['id'] ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
