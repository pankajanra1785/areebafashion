<?php
if (isset($_GET['delete'])) {
    Banner::delete((int) $_GET['delete']);
    flash('success', 'Banner deleted.');
    header('Location: index.php?page=banners');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['_csrf'] ?? null)) {
    $data = [
        'title' => trim((string) $_POST['title']),
        'subtitle' => trim((string) $_POST['subtitle']),
        'button_text' => trim((string) $_POST['button_text']),
        'button_link' => trim((string) $_POST['button_link']),
        'sort_order' => (int) $_POST['sort_order'],
        'status' => isset($_POST['status']) ? 1 : 0,
    ];
    if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $name = 'b_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['image']['tmp_name'], UPLOAD_PATH . '/products/' . $name)) {
                $data['image'] = 'products/' . $name;
            }
        }
    }
    Banner::save($data, !empty($_POST['id']) ? (int) $_POST['id'] : null);
    flash('success', 'Banner saved.');
    header('Location: index.php?page=banners');
    exit;
}
$banners = Banner::all();
?>
<div class="panel">
  <h3 style="margin-bottom:12px">Add hero banner</h3>
  <form method="post" enctype="multipart/form-data" class="form-grid two">
    <?= csrf_field() ?>
    <label>Title<input name="title" required></label>
    <label>Subtitle<input name="subtitle"></label>
    <label>Button text<input name="button_text" value="Shop Collection"></label>
    <label>Button link<input name="button_link" value="shop"></label>
    <label>Sort<input type="number" name="sort_order" value="0"></label>
    <label>Image<input type="file" name="image" accept="image/*"></label>
    <label class="check"><input type="checkbox" name="status" checked> Active</label>
    <div><button class="btn" type="submit">Save</button></div>
  </form>
</div>
<div class="panel">
  <table>
    <thead><tr><th>Title</th><th>Link</th><th>Order</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($banners as $b): ?>
        <tr>
          <td><?= e($b['title']) ?></td>
          <td><?= e($b['button_link']) ?></td>
          <td><?= (int) $b['sort_order'] ?></td>
          <td><?= (int) $b['status'] ? 'On' : 'Off' ?></td>
          <td><a class="btn btn-sm btn-danger" href="index.php?page=banners&delete=<?= (int) $b['id'] ?>">Del</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
