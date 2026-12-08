<?php
declare(strict_types=1);

class Seo
{
    public static function metaTags(array $opts = []): string
    {
        $title = $opts['title'] ?? setting('store_name', config('app.name'));
        $desc = $opts['description'] ?? setting('meta_description', 'Premium fashion ecommerce store.');
        $image = $opts['image'] ?? setting('og_image', '');
        $url = $opts['url'] ?? base_url();
        $site = setting('store_name', config('app.name'));

        $html = '<title>' . e($title) . '</title>' . "\n";
        $html .= '<meta name="description" content="' . e($desc) . '">' . "\n";
        $html .= '<link rel="canonical" href="' . e($url) . '">' . "\n";
        $html .= '<meta property="og:type" content="' . e($opts['type'] ?? 'website') . '">' . "\n";
        $html .= '<meta property="og:title" content="' . e($title) . '">' . "\n";
        $html .= '<meta property="og:description" content="' . e($desc) . '">' . "\n";
        $html .= '<meta property="og:url" content="' . e($url) . '">' . "\n";
        $html .= '<meta property="og:site_name" content="' . e($site) . '">' . "\n";
        if ($image) {
            $html .= '<meta property="og:image" content="' . e($image) . '">' . "\n";
        }
        $html .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
        return $html;
    }

    public static function productSchema(array $product): string
    {
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product['name'],
            'description' => $product['short_description'] ?: strip_tags((string) $product['description']),
            'sku' => $product['sku'],
            'image' => upload_url((string) $product['image']),
            'brand' => [
                '@type' => 'Brand',
                'name' => $product['brand'] ?: setting('store_name', 'Store'),
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => base_url('product/' . $product['slug']),
                'priceCurrency' => config('app.currency', 'INR'),
                'price' => number_format((float) $product['price'], 2, '.', ''),
                'availability' => ((int) $product['stock'] > 0)
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
        ];
        if (!empty($product['gtin'])) {
            $data['gtin'] = $product['gtin'];
        }
        if (!empty($product['mpn'])) {
            $data['mpn'] = $product['mpn'];
        }
        return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
    }

    public static function breadcrumbSchema(array $items): string
    {
        $list = [];
        foreach ($items as $i => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item['name'],
                'item' => $item['url'],
            ];
        }
        $data = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
        return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_SLASHES) . '</script>';
    }

    public static function trackingHead(): string
    {
        $html = '';
        $gtm = setting('gtm_id');
        if ($gtm) {
            $html .= "<!-- Google Tag Manager -->\n<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . e($gtm) . "');</script>\n";
        }
        $ga4 = setting('ga4_id');
        if ($ga4) {
            $html .= '<script async src="https://www.googletagmanager.com/gtag/js?id=' . e($ga4) . '"></script>' . "\n";
            $html .= "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . e($ga4) . "');";
            $ads = setting('google_ads_id');
            if ($ads) {
                $html .= "gtag('config','" . e($ads) . "');";
            }
            $html .= "</script>\n";
        }
        $pixel = setting('meta_pixel_id');
        if ($pixel) {
            $html .= "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','" . e($pixel) . "');fbq('track','PageView');</script>\n";
        }
        return $html;
    }

    public static function trackingBody(): string
    {
        $gtm = setting('gtm_id');
        if (!$gtm) {
            return '';
        }
        return '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . e($gtm) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
    }

    public static function trackEvent(string $event, array $params = []): string
    {
        $js = '';
        if (setting('meta_pixel_id')) {
            $js .= "if(typeof fbq==='function'){fbq('track','" . e($event) . "'," . json_encode($params) . ");}";
        }
        if (setting('ga4_id')) {
            $js .= "if(typeof gtag==='function'){gtag('event','" . e(strtolower($event)) . "'," . json_encode($params) . ");}";
        }
        return $js ? '<script>' . $js . '</script>' : '';
    }
}
