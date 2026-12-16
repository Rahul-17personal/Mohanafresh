# MohanaFresh Architecture

MohanaFresh is a modular PHP and MySQL e-commerce application designed for standard PHP shared hosting.

## Layers

- `public_html/`: web document root, public routes, admin routes, static assets and protected uploads.
- `app/`: bootstrap, configuration, helpers, authentication, service classes and reusable views.
- `database/`: canonical MySQL schema and seed data.
- `bin/`: trusted command-line administration tasks.
- `storage/`: private logs and runtime files.
- `docs/`: architecture and operating guides.

## Application principles

- PDO prepared statements for database access.
- Centralised output escaping and CSRF protection.
- Permission checks at each protected admin route.
- Separate product visibility and product availability.
- Product variant pricing and quantity stored at variant level.
- Inventory adjustments written to a stock movement ledger.
- Product and category images stored as files, with relative paths held in MySQL.
- Products hidden by default; sample content is not approved production content.

## Phased capabilities

1. Architecture and database foundation.
2. Admin dashboard and catalogue/inventory management.
3. Public storefront, content management and SEO.
4. Customer accounts, addresses and cart.
5. Checkout, Razorpay/COD and payment verification.
6. Orders, shipping, tracking, cancellations, returns and refunds.
7. Coupons, reports and analytics.
8. Security/performance hardening, end-to-end tests, deployment and recovery.

Do not enable real checkout until payment verification, order handling, inventory reservation and security testing are complete.
