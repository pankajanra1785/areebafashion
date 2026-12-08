<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['_csrf'] ?? null)) {
    foreach ([
        'meta_pixel_id', 'meta_capi_token', 'ga4_id', 'gtm_id',
        'google_ads_id', 'google_ads_label', 'og_image',
    ] as $key) {
        set_setting($key, trim((string) ($_POST[$key] ?? '')));
    }
    flash('success', 'Marketing settings saved.');
    header('Location: index.php?page=marketing');
    exit;
}
$feedUrl = base_url('feeds/google-merchant.xml');
$sitemapUrl = base_url('sitemap.xml');
?>
<div class="panel">
  <h3 style="margin-bottom:8px">Tracking & ads (built-in)</h3>
  <p class="hint" style="margin-bottom:16px">Paste IDs from Meta Events Manager, Google Analytics, Google Ads, and Tag Manager. Tags inject automatically on the storefront.</p>
  <form method="post" class="form-grid two">
    <?= csrf_field() ?>
    <label>Meta Pixel ID<input name="meta_pixel_id" value="<?= e(setting('meta_pixel_id')) ?>" placeholder="1234567890"></label>
    <label>Meta CAPI Access Token <span class="hint">(stored for Phase 2 server events)</span><input name="meta_capi_token" value="<?= e(setting('meta_capi_token')) ?>"></label>
    <label>Google Analytics 4 ID<input name="ga4_id" value="<?= e(setting('ga4_id')) ?>" placeholder="G-XXXXXXXX"></label>
    <label>Google Tag Manager ID<input name="gtm_id" value="<?= e(setting('gtm_id')) ?>" placeholder="GTM-XXXXXXX"></label>
    <label>Google Ads ID<input name="google_ads_id" value="<?= e(setting('google_ads_id')) ?>" placeholder="AW-XXXXXXXX"></label>
    <label>Google Ads conversion label<input name="google_ads_label" value="<?= e(setting('google_ads_label')) ?>"></label>
    <label>Default OG image URL<input name="og_image" value="<?= e(setting('og_image')) ?>"></label>
    <div style="align-self:end"><button class="btn" type="submit">Save</button></div>
  </form>
</div>

<div class="panel">
  <h3 style="margin-bottom:10px">Google Merchant Center feed</h3>
  <p>Submit this feed URL in Google Merchant Center:</p>
  <p style="margin:10px 0"><code><?= e($feedUrl) ?></code></p>
  <a class="btn btn-sm" href="<?= e($feedUrl) ?>" target="_blank">Open feed</a>
</div>

<div class="panel">
  <h3 style="margin-bottom:10px">SEO files</h3>
  <p>Sitemap: <a href="<?= e($sitemapUrl) ?>" target="_blank"><?= e($sitemapUrl) ?></a></p>
  <p>Robots: <a href="<?= e(base_url('robots.txt')) ?>" target="_blank"><?= e(base_url('robots.txt')) ?></a></p>
  <p class="hint" style="margin-top:10px">Products include schema.org JSON-LD, Open Graph tags, and canonical URLs for Google ranking signals.</p>
</div>
