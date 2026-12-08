<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['_csrf'] ?? null)) {
    $keys = [
        'store_name', 'store_phone', 'store_email', 'store_address', 'whatsapp', 'announcement',
        'meta_description', 'free_shipping_over', 'shipping_flat', 'sale_ends_at',
        'cod_enabled', 'razorpay_enabled', 'razorpay_key', 'razorpay_secret',
        'theme_primary', 'theme_bg', 'theme_dark', 'theme_header',
        'smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_from', 'smtp_from_name', 'smtp_encryption',
    ];
    foreach ($keys as $key) {
        if ($key === 'cod_enabled' || $key === 'razorpay_enabled') {
            set_setting($key, isset($_POST[$key]) ? '1' : '0');
        } elseif (isset($_POST[$key])) {
            set_setting($key, trim((string) $_POST[$key]));
        }
    }

    // Logo upload
    if (!empty($_FILES['store_logo']['name']) && $_FILES['store_logo']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['store_logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true)) {
            @mkdir(UPLOAD_PATH . '/brand', 0755, true);
            $fname = 'logo_' . time() . '.png';
            $dest = UPLOAD_PATH . '/brand/' . $fname;
            $tmp = UPLOAD_PATH . '/brand/_tmp_' . time() . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            if (move_uploaded_file($_FILES['store_logo']['tmp_name'], $tmp)) {
                // Convert to PNG then optimize for black header
                if ($ext === 'png') {
                    copy($tmp, $dest);
                } else {
                    $srcIm = match ($ext) {
                        'jpg', 'jpeg' => @imagecreatefromjpeg($tmp),
                        'webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($tmp) : false,
                        'gif' => @imagecreatefromgif($tmp),
                        default => false,
                    };
                    if ($srcIm) {
                        imagepng($srcIm, $dest);
                        imagedestroy($srcIm);
                    } else {
                        copy($tmp, $dest);
                    }
                }
                @unlink($tmp);
                prepare_logo_for_dark($dest);
                set_setting('store_logo', 'brand/' . $fname);
            }
        }
    }
    if (!empty($_POST['remove_logo'])) {
        set_setting('store_logo', '');
    }

    $url = trim((string) ($_POST['site_url'] ?? ''));
    if ($url !== '' && file_exists(CONFIG_PATH . '/config.php')) {
        $cfg = require CONFIG_PATH . '/config.php';
        $cfg['app']['url'] = rtrim($url, '/');
        $cfg['app']['name'] = trim((string) $_POST['store_name']);
        $cfg['app']['currency_symbol'] = trim((string) ($_POST['currency_symbol'] ?? $cfg['app']['currency_symbol']));
        file_put_contents(CONFIG_PATH . '/config.php', "<?php\nreturn " . var_export($cfg, true) . ";\n");
    }
    if (isset($_POST['currency_symbol'])) {
        set_setting('currency_symbol', trim((string) $_POST['currency_symbol']));
    }
    flash('success', 'Settings saved.');
    header('Location: index.php?page=settings');
    exit;
}

$logo = setting('store_logo', 'brand/logo.png');
?>
<form method="post" enctype="multipart/form-data" class="panel form-grid">
  <?= csrf_field() ?>
  <h3>Store</h3>
  <div class="form-grid two">
    <label>Store name<input name="store_name" value="<?= e(setting('store_name')) ?>"></label>
    <label>Site URL<input name="site_url" value="<?= e(config('app.url')) ?>"></label>
    <label>Phone<input name="store_phone" value="<?= e(setting('store_phone')) ?>"></label>
    <label>WhatsApp<input name="whatsapp" value="<?= e(setting('whatsapp')) ?>"></label>
    <label>Email<input name="store_email" value="<?= e(setting('store_email')) ?>"></label>
    <label>Currency symbol<input name="currency_symbol" value="<?= e(setting('currency_symbol', '₹')) ?>"></label>
  </div>
  <label>Address<textarea name="store_address" rows="2"><?= e(setting('store_address')) ?></textarea></label>

  <h3 style="margin-top:12px">Brand logo</h3>
  <div class="logo-upload-box">
    <?php if ($logo): ?>
      <div class="logo-preview-dark">
        <img src="<?= e(upload_url($logo)) ?>" alt="Store logo">
      </div>
      <label class="check"><input type="checkbox" name="remove_logo" value="1"> Remove current logo</label>
    <?php endif; ?>
    <label>Upload logo (PNG / JPG / WebP / SVG)
      <input type="file" name="store_logo" accept="image/png,image/jpeg,image/webp,image/svg+xml,image/gif">
    </label>
    <p class="hint">Recommended: transparent or black-background gold logo, wide format (~600×200).</p>
  </div>

  <label>Announcement bar<input name="announcement" value="<?= e(setting('announcement')) ?>"></label>
  <label>Sale countdown ends (YYYY-MM-DD HH:MM:SS)<input name="sale_ends_at" value="<?= e(setting('sale_ends_at')) ?>"></label>
  <label>Default meta description<textarea name="meta_description" rows="2"><?= e(setting('meta_description')) ?></textarea></label>

  <h3 style="margin-top:12px">Shipping</h3>
  <div class="form-grid two">
    <label>Free shipping over<input name="free_shipping_over" value="<?= e(setting('free_shipping_over', '5000')) ?>"></label>
    <label>Flat shipping rate<input name="shipping_flat" value="<?= e(setting('shipping_flat', '99')) ?>"></label>
  </div>

  <h3 style="margin-top:12px">Payments</h3>
  <label class="check"><input type="checkbox" name="cod_enabled" <?= setting('cod_enabled', '1') === '1' ? 'checked' : '' ?>> Enable COD</label>
  <label class="check"><input type="checkbox" name="razorpay_enabled" <?= setting('razorpay_enabled') === '1' ? 'checked' : '' ?>> Enable Razorpay</label>
  <div class="form-grid two">
    <label>Razorpay Key ID<input name="razorpay_key" value="<?= e(setting('razorpay_key')) ?>"></label>
    <label>Razorpay Secret<input name="razorpay_secret" value="<?= e(setting('razorpay_secret')) ?>"></label>
  </div>

  <h3 style="margin-top:12px">Email (SMTP)</h3>
  <p class="hint">Used for order confirmation + account password emails. Leave host empty to use PHP mail() (often blocked on MAMP).</p>
  <div class="form-grid two">
    <label>SMTP host<input name="smtp_host" value="<?= e(setting('smtp_host')) ?>" placeholder="smtp.gmail.com"></label>
    <label>Port<input name="smtp_port" value="<?= e(setting('smtp_port', '587')) ?>" placeholder="587"></label>
    <label>Username<input name="smtp_user" value="<?= e(setting('smtp_user')) ?>" autocomplete="off"></label>
    <label>Password<input type="password" name="smtp_pass" value="<?= e(setting('smtp_pass')) ?>" autocomplete="new-password"></label>
    <label>From email<input name="smtp_from" value="<?= e(setting('smtp_from', setting('store_email'))) ?>" placeholder="orders@yourdomain.com"></label>
    <label>From name<input name="smtp_from_name" value="<?= e(setting('smtp_from_name', setting('store_name'))) ?>"></label>
    <label>Encryption
      <select name="smtp_encryption">
        <?php $enc = setting('smtp_encryption', 'tls'); ?>
        <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>TLS (587)</option>
        <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
        <option value="none" <?= $enc === 'none' ? 'selected' : '' ?>>None</option>
      </select>
    </label>
  </div>

  <h3 style="margin-top:12px">Theme colors (logo-matched)</h3>
  <div class="form-grid two">
    <label>Gold / primary<input name="theme_primary" type="color" value="<?= e(setting('theme_primary', '#D4AF37')) ?>"></label>
    <label>Page background<input name="theme_bg" type="color" value="<?= e(setting('theme_bg', '#FAF7F0')) ?>"></label>
    <label>Ink / text dark<input name="theme_dark" type="color" value="<?= e(setting('theme_dark', '#000000')) ?>"></label>
    <label>Header background<input name="theme_header" type="color" value="<?= e(setting('theme_header', '#FFFFFF')) ?>"></label>
  </div>
  <p class="hint">Defaults match Areeba logo: black + metallic gold.</p>

  <div><button class="btn" type="submit">Save settings</button></div>
</form>

<style>
.logo-upload-box{display:grid;gap:12px;padding:14px;background:var(--bg);border-radius:12px;border:1px solid var(--border)}
.logo-preview-dark{background:#000;padding:16px 20px;border-radius:10px;display:inline-flex;max-width:100%}
.logo-preview-dark img{max-height:72px;width:auto;max-width:280px;object-fit:contain}
label input[type=color]{height:42px;padding:4px;cursor:pointer}
</style>
