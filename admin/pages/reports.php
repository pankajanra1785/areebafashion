<?php
$t = Database::table('orders');
$byDay = Database::fetchAll(
    "SELECT DATE(created_at) AS d, COUNT(*) AS orders, COALESCE(SUM(total),0) AS sales
     FROM `$t` WHERE status NOT IN ('cancelled') AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
     GROUP BY DATE(created_at) ORDER BY d DESC"
);
$oi = Database::table('order_items');
$top = Database::fetchAll(
    "SELECT product_name, SUM(qty) AS sold, SUM(total) AS revenue
     FROM `$oi` GROUP BY product_name ORDER BY sold DESC LIMIT 15"
);
?>
<div class="panel">
  <h3 style="margin-bottom:12px">Sales last 30 days</h3>
  <table>
    <thead><tr><th>Date</th><th>Orders</th><th>Sales</th></tr></thead>
    <tbody>
      <?php foreach ($byDay as $r): ?>
        <tr><td><?= e($r['d']) ?></td><td><?= (int) $r['orders'] ?></td><td><?= money($r['sales']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$byDay): ?><tr><td colspan="3">No data yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<div class="panel">
  <h3 style="margin-bottom:12px">Top products</h3>
  <table>
    <thead><tr><th>Product</th><th>Sold</th><th>Revenue</th></tr></thead>
    <tbody>
      <?php foreach ($top as $r): ?>
        <tr><td><?= e($r['product_name']) ?></td><td><?= (int) $r['sold'] ?></td><td><?= money($r['revenue']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$top): ?><tr><td colspan="3">No sales yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
