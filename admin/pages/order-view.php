<?php
$id = (int) ($_GET['id'] ?? 0);
$order = Order::find($id);
if (!$order) {
    echo '<p>Order not found.</p>';
    return;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['_csrf'] ?? null)) {
    $status = (string) $_POST['status'];
    $tracking = trim((string) ($_POST['tracking_number'] ?? ''));
    $note = trim((string) ($_POST['note'] ?? ''));
    $data = ['status' => $status];
    if ($tracking !== '') {
        $data['tracking_number'] = $tracking;
    }
    if (in_array($status, ['paid', 'packed', 'shipped', 'delivered'], true) && $order['payment_method'] !== 'cod') {
        $data['payment_status'] = 'paid';
    }
    if ($status === 'paid' && $order['payment_method'] === 'cod') {
        // keep payment pending until delivered optionally
    }
    if ($status === 'delivered' && $order['payment_method'] === 'cod') {
        $data['payment_status'] = 'paid';
    }
    Database::update('orders', $data, 'id = :wid', ['wid' => $id]);
    Order::updateStatus($id, $status, $note ?: 'Status updated', current_user()['id'] ?? null);
    flash('success', 'Order updated.');
    header('Location: index.php?page=order-view&id=' . $id);
    exit;
}
$items = Order::items($id);
$logs = Order::logs($id);
?>
<div class="panel">
  <div class="toolbar">
    <div>
      <h3><?= e($order['order_number']) ?></h3>
      <span class="badge <?= e($order['status']) ?>"><?= e($order['status']) ?></span>
    </div>
    <a class="btn btn-outline btn-sm" href="index.php?page=orders">Back</a>
  </div>
  <div class="form-grid two">
    <div>
      <h4>Customer</h4>
      <p><?= e($order['billing_name']) ?><br><?= e($order['email']) ?><br><?= e($order['phone']) ?></p>
      <p style="margin-top:10px"><?= nl2br(e($order['billing_address'])) ?><br><?= e($order['billing_city']) ?> <?= e($order['billing_state']) ?> — <?= e($order['billing_pincode']) ?></p>
    </div>
    <div>
      <h4>Payment</h4>
      <p><?= e(strtoupper($order['payment_method'])) ?> — <?= e($order['payment_status']) ?></p>
      <?php if ($order['payment_id']): ?><p>Txn: <?= e($order['payment_id']) ?></p><?php endif; ?>
      <p style="margin-top:10px">Subtotal <?= money($order['subtotal']) ?><br>
      Shipping <?= money($order['shipping_amount']) ?><br>
      Discount <?= money($order['discount_amount']) ?><br>
      <strong>Total <?= money($order['total']) ?></strong></p>
    </div>
  </div>
</div>

<div class="panel">
  <h4 style="margin-bottom:10px">Items</h4>
  <table>
    <thead><tr><th>Product</th><th>Variant</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
    <tbody>
      <?php foreach ($items as $it): ?>
        <tr>
          <td><?= e($it['product_name']) ?></td>
          <td><?= e(trim(($it['size'] ?? '') . ' ' . ($it['color'] ?? ''))) ?></td>
          <td><?= (int) $it['qty'] ?></td>
          <td><?= money($it['price']) ?></td>
          <td><?= money($it['total']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="panel">
  <h4 style="margin-bottom:10px">Update status</h4>
  <form method="post" class="form-grid two">
    <?= csrf_field() ?>
    <label>Status
      <select name="status">
        <?php foreach (['pending','paid','packed','shipped','delivered','cancelled','returned'] as $s): ?>
          <option value="<?= $s ?>" <?= $order['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Tracking number<input name="tracking_number" value="<?= e($order['tracking_number'] ?? '') ?>"></label>
    <label>Note<input name="note" placeholder="Optional note"></label>
    <div style="align-self:end"><button class="btn" type="submit">Save</button></div>
  </form>
</div>

<div class="panel">
  <h4 style="margin-bottom:10px">Timeline</h4>
  <?php foreach ($logs as $log): ?>
    <div style="padding:8px 0;border-bottom:1px solid var(--border);font-size:.9rem">
      <strong><?= e($log['status']) ?></strong> — <?= e($log['note'] ?? '') ?>
      <div style="color:var(--muted)"><?= e($log['created_at']) ?></div>
    </div>
  <?php endforeach; ?>
</div>
