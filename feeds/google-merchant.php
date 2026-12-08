<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
if (!is_installed()) {
    http_response_code(503);
    exit('Not installed');
}

header('Content-Type: application/xml; charset=utf-8');
$products = Product::forMerchantFeed();
$currency = config('app.currency', 'INR');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
  <channel>
    <title><?= htmlspecialchars(setting('store_name', 'Store')) ?></title>
    <link><?= htmlspecialchars(base_url()) ?></link>
    <description>Product feed for Google Merchant Center</description>
    <?php foreach ($products as $p): ?>
      <item>
        <g:id><?= (int) $p['id'] ?></g:id>
        <g:title><?= htmlspecialchars($p['name']) ?></g:title>
        <g:description><?= htmlspecialchars($p['short_description'] ?: strip_tags((string) $p['description'])) ?></g:description>
        <g:link><?= htmlspecialchars(base_url('product/' . $p['slug'])) ?></g:link>
        <g:image_link><?= htmlspecialchars(upload_url((string) $p['image'])) ?></g:image_link>
        <g:availability><?= ((int) $p['stock'] > 0) ? 'in stock' : 'out of stock' ?></g:availability>
        <g:price><?= number_format((float) $p['price'], 2, '.', '') ?> <?= $currency ?></g:price>
        <?php if (!empty($p['compare_price']) && $p['compare_price'] > $p['price']): ?>
          <g:sale_price><?= number_format((float) $p['price'], 2, '.', '') ?> <?= $currency ?></g:sale_price>
        <?php endif; ?>
        <g:brand><?= htmlspecialchars($p['brand'] ?: setting('store_name', 'Store')) ?></g:brand>
        <g:condition>new</g:condition>
        <?php if (!empty($p['gtin'])): ?><g:gtin><?= htmlspecialchars($p['gtin']) ?></g:gtin><?php endif; ?>
        <?php if (!empty($p['mpn'])): ?><g:mpn><?= htmlspecialchars($p['mpn']) ?></g:mpn><?php endif; ?>
        <?php if (!empty($p['category_name'])): ?><g:product_type><?= htmlspecialchars($p['category_name']) ?></g:product_type><?php endif; ?>
        <g:identifier_exists><?= (!empty($p['gtin']) || !empty($p['mpn'])) ? 'yes' : 'no' ?></g:identifier_exists>
      </item>
    <?php endforeach; ?>
  </channel>
</rss>
