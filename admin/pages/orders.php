<?php
$status = $_GET['status'] ?? '';
$orders = Order::all($status ?: null);
?>
<div class="toolbar">
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    <a class="btn btn-sm <?= $status === '' ? '' : 'btn-outline' ?>" href="index.php?page=orders">All</a>
    <?php foreach (['pending','paid','packed','shipped','delivered','cancelled','returned'] as $s): ?>
      <a class="btn btn-sm <?= $status === $s ? '' : 'btn-outline' ?>" href="index.php?page=orders&status=<?= $s ?>"><?= ucfirst($s) ?></a>
    <?php endforeach; ?>
  </div>
</div>
<div class="panel">
  <table>
    <thead><tr><th>Order</th><th>Customer</th><th>Payment</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
    <tbody>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td><a href="index.php?page=order-view&id=<?= (int) $o['id'] ?>"><?= e($o['order_number']) ?></a></td>
          <td><?= e($o['billing_name']) ?><br><small><?= e($o['email']) ?></small></td>
          <td><?= e($o['payment_method']) ?> / <?= e($o['payment_status']) ?></td>
          <td><?= money($o['total']) ?></td>
          <td><span class="badge <?= e($o['status']) ?>"><?= e($o['status']) ?></span></td>
          <td><?= e($o['created_at']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$orders): ?><tr><td colspan="6">No orders.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
