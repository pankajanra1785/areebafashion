<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';
if (!is_installed()) {
    http_response_code(503);
    exit;
}
header('Content-Type: application/xml; charset=utf-8');
$urls = [
    ['loc' => base_url(), 'priority' => '1.0'],
    ['loc' => base_url('shop'), 'priority' => '0.9'],
];
foreach (Category::all() as $c) {
    $urls[] = ['loc' => base_url('shop/' . $c['slug']), 'priority' => '0.8'];
}
foreach (Product::all([], 500) as $p) {
    $urls[] = ['loc' => base_url('product/' . $p['slug']), 'priority' => '0.7'];
}
foreach (Page::all() as $p) {
    if ((int) $p['status']) {
        $urls[] = ['loc' => base_url('page/' . $p['slug']), 'priority' => '0.5'];
    }
}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
  <url>
    <loc><?= htmlspecialchars($u['loc']) ?></loc>
    <changefreq>weekly</changefreq>
    <priority><?= $u['priority'] ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
