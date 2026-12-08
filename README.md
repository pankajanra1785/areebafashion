# Areeba Fashion — Installable PHP/MySQL Ecommerce Platform

WordPress-style installer. No Laravel. Pure PHP 8 + MySQL.

## Local install (MAMP)

1. Ensure folder is at `htdocs/areeba`
2. Start MAMP (Apache + MySQL). Default ports: Apache **8888**, MySQL **8889**
3. Open: `http://localhost:8888/areeba/install/`
4. Step through requirements → database → admin account
5. MAMP DB defaults: host `127.0.0.1`, port `8889`, user `root`, password `root`, database `areeba`

## After install

- Storefront: `http://localhost:8888/areeba/`
- Admin: `http://localhost:8888/areeba/admin/`
- Merchant feed: `/feeds/google-merchant.xml`
- Sitemap: `/sitemap.xml`

## Deploy to domain

1. Zip the project (exclude `config/config.php` and `install/installed.lock` if reinstalling)
2. Upload to hosting, point domain to this folder
3. Visit `https://yourdomain.com/install/`
4. Enter live DB credentials and site URL
5. Delete or protect the `install/` folder after success

## Features

- Catalog, cart, checkout (COD + Razorpay)
- Orders, customers, coupons, banners, CMS pages
- SEO meta, Product schema, sitemap, robots
- Meta Pixel, GA4, GTM, Google Ads IDs in admin
- Google Merchant Center XML feed
- Reusable luxury theme (colors/logo via settings)
- App-like mobile bottom navigation

## Theme reuse

Copy `themes/luxury` to a new folder, change CSS variables / settings, set `app.theme` in config.
