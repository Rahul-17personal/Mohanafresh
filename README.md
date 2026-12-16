# MohanaFresh

MohanaFresh is being developed as a modular PHP/MySQL e-commerce platform with a public storefront and a secure administration area.

## Project packages

- [Phase 1 foundation](artifacts/MohanaFresh-Phase1.tar.xz)
- [Phase 2 admin dashboard and product management](artifacts/MohanaFresh-Phase2.tar.xz)

The archives are full source snapshots. Download and extract the required phase archive to a working directory.

## Phase 2 delivered

- Admin authentication, secure sessions, CSRF protection, login throttling and role-based permissions.
- Dashboard metrics and recent activity.
- Product create/edit, visibility controls, category filters and pagination.
- Product variants, SKU, price checks and opening inventory.
- Product image galleries, uploads, replacement, primary-image selection and removal.
- Category management with safe deletion rules.
- Inventory adjustment ledger, low-stock reporting and stock history.

## Technology

- PHP 8.2+ and PDO
- MySQL 8.0.16+ or MariaDB 10.6+
- HTML, CSS and JavaScript
- Intended for standard PHP shared hosting

## Installation

Follow the README inside the extracted Phase 2 archive. It includes database import, environment setup, first Super Admin creation and hosting guidance.

Keep the web document root pointed at `public_html/`. Keep `.env`, `app/`, `bin/`, `database/`, `docs/` and `storage/` outside the public web root where hosting permits.

## Current status

Phase 2 provides the admin management foundation. The public storefront/CMS/SEO, customer accounts, shopping cart, checkout, Razorpay, orders, shipping, coupons, sales reports and final production hardening remain later phases.

**Do not accept real customer orders yet.** Payment, order, inventory reservation and customer-facing purchase workflows are not yet complete and tested.

New products are hidden by default. Replace generic placeholder artwork and sample catalogue content with approved MohanaFresh assets and verified legal, product and food-compliance details before publishing.
