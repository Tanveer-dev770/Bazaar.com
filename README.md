# Bazaar — Multi-Category E-Commerce Marketplace

A complete PHP/MySQL e-commerce store with a customer-facing shop and a full admin panel.

## Features

### Storefront
- Homepage with hero slider, category grid, promotional banners, flash-sale countdown, featured / best-selling / new-arrivals / recommended product rows
- Product listing pages with filtering (category, price, brand, rating), sorting and pagination
- Product detail page with image gallery, reviews, ratings, specifications, related & recommended products
- Search with live suggestions
- Cart (guest session + logged-in sync) and wishlist
- Checkout with COD / Bank transfer, coupon codes, shipping rules
- User accounts: register, login (rate-limited), forgot password, profile, addresses, order history & details

### Admin panel (`/admin`)
- Dashboard with sales/order/product stats, 7-day sales chart, order-status doughnut
- Products: list/filter, create, edit, multi-image upload + primary image + delete
- Categories (nested) with images, Brands with logos
- Orders: list with filters + status/payment updates, per-order detail
- Customers: list, search, order history, addresses, block/unblock
- Marketing: banners (scheduled), coupons, product reviews moderation
- Settings: general, store (currency), shipping, payment methods, SEO meta

## Requirements
- PHP 8.0+ (8.2/8.4 recommended)
- MySQL 5.7+ / MariaDB 10.3+
- Extensions: `pdo_mysql`, `mbstring`, `gd` (image uploads), `fileinfo`

## Setup

1. Copy the project into your web root (e.g. `htdocs/bazaar` or `/var/www/html/bazaar`).
2. Create the database and load the schema + seed data:

   ```
   mysql -u root -p -e "CREATE DATABASE bazaar_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u root -p bazaar_db < database.sql
   ```

3. Edit `config/config.php` and set your database credentials and `BASE_URL` (no trailing slash).

   > IMPORTANT: If you change the base URL or run from a sub-folder, update `BASE_URL` — the whole site (store + admin) is built against it.

4. Make sure the `uploads/` and `security-logs/` directories exist and are writable by PHP.
5. Serve the site:

   - XAMPP: place in `htdocs`, open `http://localhost/bazaar/`
   - PHP built-in server: `php -S localhost:8000` (run from project root)

## Default logins

| Role     | Username / Email | Password  |
|----------|------------------|-----------|
| Admin    | `admin`          | `admin123`|
| Customer | `customer@bazaar.local` | `password123` |

Change both after your first login.

## Directory layout

```
bazaar/
├─ admin/             Admin panel (login-protected)
├─ ajax/              Cart / wishlist / review actions
├─ assets/            css, js
├─ config/            config.php, database.php
├─ includes/          shared header/footer/nav + helpers
├─ uploads/           uploaded product/category/banner/brand images
├─ security-logs/     runtime logs (production only)
├─ database.sql       schema + demo data
└─ *.php              storefront pages
```

## Notes
- `robots.txt` and `sitemap.php` are included for SEO; point the sitemap URL at your real domain in production.
- The admin is at `/admin/` — an `.htaccess`-free setup is intentional so it works on the PHP built-in server; restrict it with server config in production.
- In `production` mode errors are logged to `security-logs/php-error.log` instead of being displayed.

## Security
- PDO prepared statements throughout
- CSRF tokens on all forms
- Password hashing via `password_hash`
- XSS output escaping via `e()`
- Login rate limiting (`login_attempts`)
- Upload validation (type + size + random filename)
