<?php
$stats = Order::stats();
$tProducts = Database::table('products');
$tUsers = Database::table('users');
$tOrders = Database::table('orders');

$low = Database::fetchAll("SELECT id, name, stock FROM `$tProducts` WHERE stock <= 5 AND status = 1 ORDER BY stock ASC LIMIT 8");
$recent = array_slice(Order::all(), 0, 8);

$productCount = (int) (Database::fetch("SELECT COUNT(*) AS c FROM `$tProducts` WHERE status = 1")['c'] ?? 0);
$customerCount = (int) (Database::fetch("SELECT COUNT(*) AS c FROM `$tUsers` WHERE role = 'customer'")['c'] ?? 0);

$statusRows = Database::fetchAll(
    "SELECT status, COUNT(*) AS c FROM `$tOrders` GROUP BY status ORDER BY c DESC"
);
$statusMap = [];
foreach ($statusRows as $row) {
    $statusMap[(string) $row['status']] = (int) $row['c'];
}

$daySales = Database::fetchAll(
    "SELECT DATE(created_at) AS d, COALESCE(SUM(total),0) AS s, COUNT(*) AS c
     FROM `$tOrders`
     WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
       AND status NOT IN ('cancelled')
     GROUP BY DATE(created_at)
     ORDER BY d ASC"
);
$byDate = [];
foreach ($daySales as $row) {
    $byDate[(string) $row['d']] = [
        'sales' => (float) $row['s'],
        'orders' => (int) $row['c'],
    ];
}
$chart = [];
$maxSales = 1.0;
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-{$i} days"));
    $sales = (float) ($byDate[$day]['sales'] ?? 0);
    $orders = (int) ($byDate[$day]['orders'] ?? 0);
    $chart[] = [
        'label' => date('D', strtotime($day)),
        'date' => date('d M', strtotime($day)),
        'sales' => $sales,
        'orders' => $orders,
    ];
    $maxSales = max($maxSales, $sales);
}

$avgOrder = $stats['week_orders'] > 0 ? ($stats['week_sales'] / $stats['week_orders']) : 0;
$userName = current_user()['name'] ?? 'there';
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
?>
<div class="dash">
  <div class="dash-welcome">
    <div>
      <p class="dash-eyebrow"><?= e($greeting) ?></p>
      <h2 class="dash-hello"><?= e($userName) ?>, here’s your store pulse</h2>
      <p class="dash-sub">Live overview of sales, orders, inventory and customers.</p>
    </div>
    <div class="dash-welcome-actions">
      <a class="btn" href="index.php?page=product-edit">Add product</a>
      <a class="btn btn-outline" href="index.php?page=orders">Manage orders</a>
    </div>
  </div>

  <div class="kpi-grid">
    <article class="kpi-card">
      <div class="kpi-top">
        <span class="kpi-icon sales" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M4 19V5M4 19h16"/><path d="M8 15l3-4 3 2 4-6"/></svg>
        </span>
        <span class="kpi-hint">Today</span>
      </div>
      <div class="kpi-value"><?= money($stats['today_sales']) ?></div>
      <div class="kpi-label">Revenue</div>
      <div class="kpi-foot"><?= (int) $stats['today_orders'] ?> orders today</div>
    </article>

    <article class="kpi-card">
      <div class="kpi-top">
        <span class="kpi-icon orders" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M6 8h12l-1 11H7z"/><path d="M9 8V6a3 3 0 016 0v2"/></svg>
        </span>
        <span class="kpi-hint">7 days</span>
      </div>
      <div class="kpi-value"><?= money($stats['week_sales']) ?></div>
      <div class="kpi-label">Weekly sales</div>
      <div class="kpi-foot"><?= (int) $stats['week_orders'] ?> orders · AOV <?= money($avgOrder) ?></div>
    </article>

    <article class="kpi-card">
      <div class="kpi-top">
        <span class="kpi-icon pending" aria-hidden="true">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
        </span>
        <span class="kpi-hint urgent"><?= (int) $stats['pending'] > 0 ? 'Needs action' : 'Clear' ?></span>
      </div>
      <div class="kpi-value"><?= (int) $stats['pending'] ?></div>
      <div class="kpi-label">Pending orders</div>
      <div class="kpi-foot"><a href="index.php?page=orders">Review queue →</a></div>
    </article>

    <article class="kpi-card">
      <div class="kpi-top">
        <span class="kpi-icon catalog" aria-hidden="true">
          <svg viewBox="0 0 24 24"><path d="M4 8l8-4 8 4v9l-8 4-8-4z"/><path d="M12 12v9"/></svg>
        </span>
        <span class="kpi-hint">Catalog</span>
      </div>
      <div class="kpi-value"><?= $productCount ?></div>
      <div class="kpi-label">Active products</div>
      <div class="kpi-foot"><?= $customerCount ?> customers</div>
    </article>
  </div>

  <div class="dash-layout">
    <div class="dash-col">
      <section class="saas-panel">
        <div class="saas-panel-head">
          <div>
            <h3>Sales trend</h3>
            <p>Last 7 days revenue</p>
          </div>
          <a class="btn btn-sm btn-outline" href="index.php?page=reports">Full reports</a>
        </div>
        <div class="chart-bars" role="img" aria-label="7 day sales chart">
          <?php foreach ($chart as $bar): ?>
            <?php $h = max(6, (int) round(($bar['sales'] / $maxSales) * 100)); ?>
            <div class="chart-col" title="<?= e($bar['date'] . ': ' . money($bar['sales'])) ?>">
              <div class="chart-val"><?php
                if ($bar['sales'] <= 0) {
                    echo '—';
                } elseif ($bar['sales'] >= 1000) {
                    echo e(rtrim(rtrim(number_format($bar['sales'] / 1000, 1), '0'), '.') . 'k');
                } else {
                    echo e((string) (int) $bar['sales']);
                }
              ?></div>
              <div class="chart-bar-wrap"><div class="chart-bar" style="height:<?= $h ?>%"></div></div>
              <div class="chart-label"><?= e($bar['label']) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="saas-panel">
        <div class="saas-panel-head">
          <div>
            <h3>Recent orders</h3>
            <p>Latest storefront activity</p>
          </div>
          <a class="btn btn-sm" href="index.php?page=orders">View all</a>
        </div>
        <div class="table-wrap">
          <table class="saas-table">
            <thead>
              <tr>
                <th>Order</th>
                <th>Customer</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recent as $o): ?>
                <tr>
                  <td>
                    <a class="table-link" href="index.php?page=order-view&id=<?= (int) $o['id'] ?>"><?= e($o['order_number']) ?></a>
                  </td>
                  <td>
                    <div class="cell-primary"><?= e($o['billing_name']) ?></div>
                    <div class="cell-muted"><?= e($o['email'] ?? '') ?></div>
                  </td>
                  <td><strong><?= money($o['total']) ?></strong></td>
                  <td><span class="badge <?= e($o['status']) ?>"><?= e($o['status']) ?></span></td>
                  <td class="cell-muted"><?= e(date('d M, H:i', strtotime((string) $o['created_at']))) ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$recent): ?>
                <tr><td colspan="5" class="empty-row">No orders yet — your next sale will appear here.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <aside class="dash-side">
      <section class="saas-panel">
        <div class="saas-panel-head">
          <div>
            <h3>Quick actions</h3>
            <p>Common admin tasks</p>
          </div>
        </div>
        <div class="quick-actions">
          <a href="index.php?page=product-edit"><span>New product</span><span>→</span></a>
          <a href="index.php?page=orders"><span>Fulfill orders</span><span>→</span></a>
          <a href="index.php?page=coupons"><span>Create coupon</span><span>→</span></a>
          <a href="index.php?page=banners"><span>Update banners</span><span>→</span></a>
          <?php if (admin_can_access('settings')): ?>
            <a href="index.php?page=settings"><span>Store settings</span><span>→</span></a>
          <?php endif; ?>
          <?php if (admin_can_access('team')): ?>
            <a href="index.php?page=team"><span>Team &amp; roles</span><span>→</span></a>
          <?php endif; ?>
        </div>
      </section>

      <section class="saas-panel">
        <div class="saas-panel-head">
          <div>
            <h3>Order pipeline</h3>
            <p>By status</p>
          </div>
        </div>
        <div class="pipeline">
          <?php
          $pipeline = ['pending', 'paid', 'packed', 'shipped', 'delivered', 'cancelled'];
          foreach ($pipeline as $st):
              $count = $statusMap[$st] ?? 0;
              if ($count < 1 && !in_array($st, ['pending', 'delivered'], true)) {
                  continue;
              }
          ?>
            <div class="pipeline-row">
              <span class="badge <?= e($st) ?>"><?= e($st) ?></span>
              <div class="pipeline-bar"><span style="width:<?= min(100, $count * 12) ?>%"></span></div>
              <strong><?= $count ?></strong>
            </div>
          <?php endforeach; ?>
          <?php if (!$statusMap): ?>
            <p class="cell-muted">No order data yet.</p>
          <?php endif; ?>
        </div>
      </section>

      <section class="saas-panel">
        <div class="saas-panel-head">
          <div>
            <h3>Low stock</h3>
            <p>5 or fewer units</p>
          </div>
          <a class="btn btn-sm btn-outline" href="index.php?page=products">Inventory</a>
        </div>
        <?php if ($low): ?>
          <ul class="stock-list">
            <?php foreach ($low as $p): ?>
              <li>
                <a href="index.php?page=product-edit&id=<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a>
                <span class="stock-pill <?= (int) $p['stock'] === 0 ? 'out' : 'low' ?>"><?= (int) $p['stock'] ?> left</span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <div class="stock-ok">Inventory looks healthy ✓</div>
        <?php endif; ?>
      </section>
    </aside>
  </div>
</div>
