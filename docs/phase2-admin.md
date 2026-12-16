# MohanaFresh Phase 2 — Admin Dashboard

## Included features

### Access and security
- Secure admin sign-in and sign-out.
- Session ID regeneration, HttpOnly/SameSite cookies and secure-cookie flag on HTTPS.
- CSRF validation, failed-login throttling and database-backed role permissions.
- CLI-only first Super Admin creation.

### Dashboard
- Product, category, variant, low-stock, out-of-stock, enquiry, order and recorded-payment metrics.
- Recent products, stock alerts and admin activity.

### Product management
- Create, edit, search, filter, paginate, publish/hide and archive products.
- Product descriptions, ingredients, allergens, specifications, compliance fields and SEO metadata.
- Variants with SKU, pack size, MRP, regular/sale prices, availability and stock thresholds.
- MRP/price validation and hidden-by-default publishing behaviour.

### Images
- JPG, PNG and WebP upload.
- MIME and file-size validation, random filenames, gallery, primary image selection, replacement and removal.
- Upload directory blocks PHP/script execution.

### Categories and inventory
- Category create/edit, image, ordering, activation and safe empty-category deletion.
- Inventory search, low-stock view, positive/negative adjustments, row locking, negative-stock protection and movement ledger.

## Deployment

1. Use PHP 8.2+ with PDO, pdo_mysql, fileinfo, mbstring and openssl enabled.
2. Import `database/database.sql`, then `database/seed.sql`.
3. Copy `.env.example` to `.env`, set DB connection details and a unique random `APP_KEY`.
4. Set the web document root to `public_html/`.
5. Make `public_html/uploads/` and `storage/logs/` writable by PHP, without making them world-writable.
6. Run `php bin/create_admin.php` from a trusted shell to create the first Super Admin.
7. Open `/admin/login.php`.

The source package README documents the setup in more detail. Run only with HTTPS in production.

## Verification limitations

PHP syntax checks, JavaScript syntax checks and 23 smoke checks passed in the build environment. A live MySQL integration test and browser-driven database flows were not run because the build environment has no PDO MySQL driver or MySQL server. Test database import, authentication, uploads and admin workflows on the target host before production use.

Phase 3 public storefront work has not started. This phase does not implement customer checkout, Razorpay or real order fulfilment.
