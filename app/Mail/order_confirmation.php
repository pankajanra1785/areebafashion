<?php
/** @var array $order */
/** @var array $items */
/** @var string $storeName */
/** @var string $trackUrl */
/** @var string $shopUrl */
$storeName = $storeName ?? setting('store_name', 'Areeba Fashion');
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Order <?= e($order['order_number'] ?? '') ?></title></head>
<body style="margin:0;padding:0;background:#f5f1ea;font-family:Arial,Helvetica,sans-serif;color:#111">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f5f1ea;padding:24px 12px">
    <tr><td align="center">
      <table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;max-width:560px;width:100%">
        <tr>
          <td style="background:#0a0a0a;padding:22px 24px;color:#D4AF37;font-size:20px;font-weight:700">
            <?= e($storeName) ?>
          </td>
        </tr>
        <tr>
          <td style="padding:28px 24px">
            <h1 style="margin:0 0 8px;font-size:22px;color:#111">Order confirmed</h1>
            <p style="margin:0 0 18px;color:#666;font-size:14px;line-height:1.5">
              Hi <?= e($order['billing_name'] ?? 'there') ?>, thanks for shopping with us.
              Your order <strong><?= e($order['order_number'] ?? '') ?></strong> has been placed.
            </p>

            <table width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #eee;border-radius:8px;margin-bottom:18px">
              <tr>
                <td style="padding:12px 14px;font-size:13px;color:#666">Payment</td>
                <td style="padding:12px 14px;font-size:13px;text-align:right;font-weight:700">
                  <?= e(strtoupper((string) ($order['payment_method'] ?? ''))) ?> · <?= e((string) ($order['payment_status'] ?? '')) ?>
                </td>
              </tr>
              <tr>
                <td style="padding:12px 14px;font-size:13px;color:#666;border-top:1px solid #eee">Total</td>
                <td style="padding:12px 14px;font-size:16px;text-align:right;font-weight:700;border-top:1px solid #eee;color:#111">
                  <?= money((float) ($order['total'] ?? 0)) ?>
                </td>
              </tr>
            </table>

            <h2 style="margin:0 0 10px;font-size:15px">Items</h2>
            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:22px">
              <?php foreach ($items as $item): ?>
                <tr>
                  <td style="padding:8px 0;font-size:13px;border-bottom:1px solid #f0ebe3;color:#333">
                    <?= e($item['product_name'] ?? '') ?>
                    <?php if (!empty($item['size']) || !empty($item['color'])): ?>
                      <span style="color:#888"> (<?= e(trim(($item['size'] ?? '') . ' ' . ($item['color'] ?? ''))) ?>)</span>
                    <?php endif; ?>
                    × <?= (int) ($item['qty'] ?? 1) ?>
                  </td>
                  <td style="padding:8px 0;font-size:13px;border-bottom:1px solid #f0ebe3;text-align:right;font-weight:600">
                    <?= money((float) ($item['total'] ?? 0)) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </table>

            <p style="margin:0 0 8px;font-size:13px;color:#666">
              Shipping to: <?= e($order['billing_address'] ?? '') ?>,
              <?= e($order['billing_city'] ?? '') ?> <?= e($order['billing_pincode'] ?? '') ?>
            </p>

            <p style="margin:22px 0 0">
              <a href="<?= e($trackUrl ?? '#') ?>" style="display:inline-block;background:#0a0a0a;color:#D4AF37;text-decoration:none;padding:12px 20px;border-radius:8px;font-size:13px;font-weight:700">
                Track order
              </a>
              &nbsp;
              <a href="<?= e($shopUrl ?? '#') ?>" style="display:inline-block;color:#8B6914;text-decoration:none;padding:12px 8px;font-size:13px;font-weight:600">
                Continue shopping
              </a>
            </p>
          </td>
        </tr>
        <tr>
          <td style="padding:14px 24px;background:#faf7f0;font-size:11px;color:#999;text-align:center">
            © <?= date('Y') ?> <?= e($storeName) ?>. Need help? <?= e(setting('store_email', '')) ?>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
