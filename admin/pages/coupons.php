<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['_csrf'] ?? null)) {
    Coupon::save([
        'code' => trim((string) $_POST['code']),
        'type' => $_POST['type'] === 'fixed' ? 'fixed' : 'percent',
        'value' => (float) $_POST['value'],
        'min_order' => (float) ($_POST['min_order'] ?? 0),
        'usage_limit' => $_POST['usage_limit'] !== '' ? (int) $_POST['usage_limit'] : null,
        'status' => isset($_POST['status']) ? 1 : 0,
    ], !empty($_POST['id']) ? (int) $_POST['id'] : null);
    flash('success', 'Coupon saved.');
    header('Location: index.php?page=coupons');
    exit;
}
if (isset($_GET['delete'])) {
    Database::delete('coupons', 'id = ?', [(int) $_GET['delete']]);
    flash('success', 'Coupon deleted.');
    header('Location: index.php?page=coupons');
    exit;
}
$coupons = Coupon::all();
?>
<div class="panel">
  <h3 style="margin-bottom:12px">Add coupon</h3>
  <form method="post" class="form-grid two">
    <?= csrf_field() ?>
    <label>Code<input name="code" required placeholder="WELCOME10"></label>
    <label>Type
      <select name="type"><option value="percent">Percent</option><option value="fixed">Fixed</option></select>
    </label>
    <label>Value<input type="number" step="0.01" name="value" required></label>
    <label>Min order<input type="number" step="0.01" name="min_order" value="0"></label>
    <label>Usage limit<input type="number" name="usage_limit" placeholder="Unlimited"></label>
    <label class="check"><input type="checkbox" name="status" checked> Active</label>
    <div><button class="btn" type="submit">Save</button></div>
  </form>
</div>
<div class="panel">
  <table>
    <thead><tr><th>Code</th><th>Type</th><th>Value</th><th>Used</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($coupons as $c): ?>
        <tr>
          <td><?= e($c['code']) ?></td>
          <td><?= e($c['type']) ?></td>
          <td><?= e($c['value']) ?></td>
          <td><?= (int) $c['used_count'] ?><?= $c['usage_limit'] !== null ? ' / ' . (int) $c['usage_limit'] : '' ?></td>
          <td><?= (int) $c['status'] ? 'Active' : 'Off' ?></td>
          <td><a class="btn btn-sm btn-danger" href="index.php?page=coupons&delete=<?= (int) $c['id'] ?>">Del</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
