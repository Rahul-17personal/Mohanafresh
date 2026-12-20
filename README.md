# MohanaFresh

MohanaFresh is a phased PHP/MySQL commerce website with a public storefront and an administration area.

## Phase packages

- **Phase 1 — foundation:** `artifacts/MohanaFresh-Phase1.tar.xz`
- **Phase 2 — admin and catalogue:** `artifacts/MohanaFresh-Phase2.tar.xz`
- **Phase 3 — public storefront and CMS:** four base64 parts under `artifacts/`, assembled using `scripts/assemble_phase3_overlay.sh`.
- **Phase 4 — customer accounts and cart:** three base64 parts under `artifacts/`, assembled using `scripts/assemble_phase4_overlay.sh`.
- **Phase 5 — checkout and payment foundation:** `artifacts/MohanaFresh-Phase5-overlay.tar.xz`.
- **Phase 6 — fulfilment, tracking, returns and refunds foundation:** `artifacts/MohanaFresh-Phase6-overlay.tar.xz`.
- **Phase 7 — coupons and analytics:** eleven base64 parts under `artifacts/`, assembled using `scripts/assemble_phase7_overlay.sh`.
- **Phase 8 — storefront UI refresh:** three base64 parts under `artifacts/`, assembled using `scripts/assemble_phase8_overlay.sh`.

Phase 1 and Phase 2 are complete source snapshots. Phases 3–7 are incremental overlays and must be applied in order. Phase 8 is an optional presentation-only overlay for the completed Phase 7 storefront. Preserve the current `.env`, product uploads, database content and private runtime data during upgrades.


## Repair the Phase 2 database schema before import

The Phase 2 snapshot places `guest_order_access_tokens` before `orders`, although the former has a foreign key to `orders(id)`. MySQL requires the referenced table to exist first. After extracting Phase 2 and before importing `database/database.sql`, run the repair script from the repository root:

```bash
php scripts/fix_phase2_database_order.php /path/to/phase2-project/database/database.sql
```

For the local Windows setup that uses the sibling `MohanaFresh-local` folder, run:

```bash
/c/xampp/php/php.exe scripts/fix_phase2_database_order.php ../MohanaFresh-local/database/database.sql
```

The script moves the guest order access-token table definition to immediately after the `orders` definition, validates the resulting order, and creates a backup beside the SQL file before writing. It is safe to run again after the schema has been corrected.


## Assemble and apply Phase 3

From a clone of this repository, run:

```bash
bash scripts/assemble_phase3_overlay.sh
```

This creates `artifacts/MohanaFresh-Phase3-overlay.tar.xz` and verifies the archive. Extract Phase 2 first, then extract the Phase 3 overlay into the Phase 2 project directory. Confirm the top-level project directory in the Phase 2 archive before extracting.

## Assemble and apply Phase 4

From a clone of this repository, run:

```bash
bash scripts/assemble_phase4_overlay.sh
```

This creates `artifacts/MohanaFresh-Phase4-overlay.tar.xz` and verifies the archive. Extract the Phase 4 overlay into the existing Phase 3 project directory. It adds customer registration/sign-in, profile and address management, and a guest/customer cart. See `docs/phase4-customer-accounts-cart.md` for migration and deployment steps.

## Apply Phase 5

Extract the Phase 5 overlay into the existing Phase 4 project directory:

```bash
tar -xJf artifacts/MohanaFresh-Phase5-overlay.tar.xz -C /path/to/phase4-project
```

Import `database/migrations/phase5_checkout.sql`, configure Razorpay test keys in the private `.env`, and follow `docs/phase5-checkout.md` for the Phase 4 cart/address adapter and staging checklist. The package provides checkout-order persistence, COD state, Razorpay order creation, server-side payment verification and webhook signature/idempotency services. The existing UI/session/cart/inventory integrations are not guessed or enabled automatically.

**Important:** stock reservation is not included in this overlay. Do not enable live checkout until the transactional inventory reservation/stock-ledger hook and browser routes are integrated and verified on staging.

## Apply Phase 6

Extract the Phase 6 overlay over the existing Phase 5 project:

```bash
tar -xJf artifacts/MohanaFresh-Phase6-overlay.tar.xz -C /path/to/phase5-project
```

Apply `database/migrations/phase6_fulfilment.sql` after Phase 5. The package adds order stock reservations, dispatch/shipment records, tracking events, pre-shipment cancellations, configurable returns, inspection-based restocking, Razorpay refund state and COD collection/refund audit services. Read `docs/phase6-fulfilment.md` before applying.

**Important:** implement `InventoryStockAdapter` against the actual Phase 2 inventory table and movement ledger, and connect the existing sessions, admin permissions, customer/admin routes and carrier callbacks before activating fulfilment. The overlay does not invent the compressed source's SQL schema or ship a live courier connection. Do not enable production dispatch/refunds until MySQL concurrency, webhook and end-to-end staging tests pass.

## Apply Phase 7

From the repository root, assemble and verify the Phase 7 archive, then extract it over the Phase 6 project:

```bash
bash scripts/assemble_phase7_overlay.sh
tar -xJf artifacts/MohanaFresh-Phase7-overlay.tar.xz -C /path/to/phase6-project
```

Apply `database/migrations/phase7_coupons_analytics.sql` once after Phase 5 and Phase 6 migrations. The package adds coupon campaign management, checkout coupon reservations/redemptions, and aggregate order/sales/product/coupon reporting with CSV export. Follow `docs/phase7-coupons-analytics.md` to wire the Phase 5 checkout adapter and payment-capture hook.

**Important:** the package contains backend services/schema, not the admin pages, charts, navigation, route permissions or CSRF controllers. Wire these through the existing app's access-control patterns. Run staging MySQL concurrency tests for coupon caps and verify capture/failure/cancellation flows before enabling coupons in production.


## Apply Phase 8 — storefront UI refresh

From the repository root, assemble and verify the Phase 8 archive:

```bash
bash scripts/assemble_phase8_overlay.sh
tar -xJf artifacts/MohanaFresh-Phase8-ui-overlay.tar.xz -C ../MohanaFresh-local
```

The example extraction path assumes the repository clone and `MohanaFresh-local` are sibling folders under `C:\\xampp\\htdocs`. Adjust the destination if your local folders differ.

Back up the four matching application files before extraction. Phase 8 refreshes the homepage, shared public navigation, responsive styling and product-card presentation. Homepage categories/products continue to use the existing database catalogue and customer/cart/newsletter routes remain in place. This is a UI-only overlay: **no SQL migration is required**. It does not activate direct add-to-cart, checkout, payment, shipment, refund or coupon flows. See `docs/phase8-storefront-ui-refresh.md` for the file list and staging notes.

## Legal policies, sitemap and MohanaFresh Journal

The current storefront adds the following public pages:

- `privacy-policy.php`
- `cancellation-policy.php`
- `shipping-policy.php`
- `refund-policy.php` (also linked as Returns & Refunds)
- `terms-of-service.php`
- `sitemap.php` — generated from active database categories and products
- `blogs/` — journal index with individual article pages at `blogs/article.php?slug=...`

The journal content is maintained in `app/blog_content.php`. The legal policy copy is maintained in `app/legal_pages.php`. Contact email and phone details are read from public website settings at render time.

Before publishing these pages on a live store, apply the additive settings migration once:

```sql
database/migrations/20261220_legal_contact_settings.sql
```

It creates public website-setting keys for the legal entity name, registered business address and grievance-officer name, email and phone. It does not change table structure or existing setting values. Apply it through phpMyAdmin or your MySQL client, then populate the fields with verified business details.

Before publishing these pages on a live store, add and verify the operating legal entity name, registered/principal business address, customer-support contact details and designated grievance contact. Have the final policies reviewed for the actual order, payment, shipping and refund operations that are enabled. Do not publish any support email, phone number, address, tax or licence detail until it has been verified.

The local PowerShell storefront deployment script copies the policy pages, sitemap, journal pages, shared content files and their stylesheets. It backs up replaced application files and does not alter `.env`, the database or product uploads.

## Phase 4 scope

- Customer registration and sign-in with hashed passwords and login throttling.
- Customer profile editing and saved delivery/billing addresses.
- Guest and signed-in shopping carts, product variant selection, quantity updates and item removal.
- Guest cart merge after customer sign-in and a cart count in the public navigation.

Checkout, Razorpay, COD, order placement, shipping, returns and refunds are not enabled in Phase 4. A cart is not an order and the displayed subtotal is indicative only.

## Phase 3 scope

- Responsive homepage with database-driven hero, category collections and featured products.
- Product catalogue with search, category, availability and price filters, sorting and pagination.
- Product detail pages with image galleries, variants, specifications and SEO structured data.
- CMS pages for About Us, FAQ and policy content.
- Contact enquiries with an admin inbox and status tracking.
- Newsletter-interest list and CSV export.
- Admin tools for pages, FAQs, public website settings, enquiries and newsletter-interest records.
- Canonical URLs, meta and social metadata, sitemap and robots.txt.

## Technology and hosting

- PHP 8.2+ with PDO, `pdo_mysql`, fileinfo, mbstring and OpenSSL.
- MySQL 8.0.16+ or MariaDB 10.6+.
- HTML5, CSS and JavaScript.
- Intended for standard PHP hosting with HTTPS.

Set the document root to `public_html/`. Keep `.env`, `app/`, `bin/`, `database/`, `docs/` and `storage/` outside the public document root where hosting permits. Configure a unique `APP_KEY` and a correct HTTPS `APP_URL` in the private `.env` file.

## Launch limitations

Generic placeholder artwork and draft content must be replaced/reviewed before launch. Newsletter addresses are stored as unconfirmed interest. Contact enquiry delivery depends on the hosting provider's PHP mail configuration. Do not publish unverified licence, tax, food, ingredient, health or product claims. Complete staging database and browser-based testing before production use.

## Product image mapping

The submitted MohanaFresh product image manifest and safe importer are available:

- Mapping manifest: `database/imports/mohanafresh-product-image-map.csv` (47 product-name rows, 45 unique image files).
- Import command: `scripts/import_product_images.php` (dry-run by default; requires `--apply` to write).
- Guide: `docs/product-image-import.md`.

The importer maps images to existing product records by normalized product name. It does not create products or change prices, stock or categories.

## Shopify catalogue import

To import the private Shopify Products and Inventory CSV exports together with the repository product-image map, use `scripts/import_shopify_catalogue.php`. It is dry-run by default, creates deterministic internal SKUs if the source SKU fields are blank, preserves archived/draft visibility, and uses available inventory quantities. See `docs/shopify-catalogue-import.md` for the exact XAMPP commands. Do not commit the raw Shopify exports; they contain operational price and stock data.
