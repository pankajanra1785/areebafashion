<?php
/** @var array $user */
/** @var string $password */
/** @var string $loginUrl */
/** @var string $storeName */
$storeName = $storeName ?? setting('store_name', 'Areeba Fashion');
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><title>Your <?= e($storeName) ?> account</title></head>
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
            <h1 style="margin:0 0 8px;font-size:22px;color:#111">Welcome — your account is ready</h1>
            <p style="margin:0 0 18px;color:#666;font-size:14px;line-height:1.5">
              Hi <?= e($user['name'] ?? 'there') ?>, we created an account for you so you can track orders anytime.
              Keep these login details safe:
            </p>

            <table width="100%" cellpadding="0" cellspacing="0" style="background:#faf7f0;border-radius:10px;margin-bottom:20px">
              <tr>
                <td style="padding:14px 16px;font-size:13px;color:#666">Login email (User ID)</td>
                <td style="padding:14px 16px;font-size:14px;text-align:right;font-weight:700"><?= e($user['email'] ?? '') ?></td>
              </tr>
              <tr>
                <td style="padding:14px 16px;font-size:13px;color:#666;border-top:1px solid #efe8dc">Temporary password</td>
                <td style="padding:14px 16px;font-size:14px;text-align:right;font-weight:700;border-top:1px solid #efe8dc;font-family:Consolas,Monaco,monospace"><?= e($password ?? '') ?></td>
              </tr>
            </table>

            <p style="margin:0 0 18px;font-size:13px;color:#888;line-height:1.5">
              After logging in you can view orders, wishlist and update your profile.
              We recommend changing your password from My Account.
            </p>

            <p style="margin:0">
              <a href="<?= e($loginUrl ?? '#') ?>" style="display:inline-block;background:#0a0a0a;color:#D4AF37;text-decoration:none;padding:12px 20px;border-radius:8px;font-size:13px;font-weight:700">
                Login to My Account
              </a>
            </p>
          </td>
        </tr>
        <tr>
          <td style="padding:14px 24px;background:#faf7f0;font-size:11px;color:#999;text-align:center">
            © <?= date('Y') ?> <?= e($storeName) ?>. If you did not place an order, contact <?= e(setting('store_email', '')) ?>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
