# MohanaFresh Architecture

MohanaFresh is a modular PHP and MySQL application designed for standard PHP shared hosting.

## Layers

- `public_html/`: web document root, public routes, admin routes, static assets and protected uploads.
- `app/`: bootstrap, configuration, helpers, authentication, services, cart and storefront models, reusable views.
- `database/`: canonical MySQL schema, seed data and incremental migrations.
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
- Customer passwords stored with PHP's password hashing API.
- Customer sessions stored by token hash with server-side expiry.
- Guest cart credentials are random, HttpOnly cookie values stored as hashes in MySQL.
- Cart prices and stock are re-read from the database; client-submitted amounts are never trusted.
- Product and category images stored as files, with relative paths held in MySQL.
- Sample products are hidden by default until reviewed and approved.
- CMS pages and website settings are database-driven.
- Live secrets, uploads and runtime data must be preserved during code upgrades.

## Development phases

1. Architecture and database foundation.
2. Admin dashboard and catalogue/inventory management.
3. Public storefront, content management, enquiries and SEO.
4. Customer accounts, addresses and cart.
5. Checkout order snapshots, Razorpay/COD and payment verification foundation.
6. Fulfilment service foundation: stock reservations, dispatch/tracking, cancellations, returns and refund/COD workflows (inventory adapter and UI integration required).
7. Coupons, reports and analytics service foundation (checkout adapter, admin UI and route integration required).
8. Security/performance hardening, end-to-end tests, deployment and recovery.

Do not enable real checkout until payment verification, order handling, inventory reservation and security testing are complete.
