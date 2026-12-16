# MohanaFresh

MohanaFresh is a phased PHP/MySQL commerce website with a public storefront and an administration area.

## Phase packages

- Phase 1 — foundation: artifacts/MohanaFresh-Phase1.tar.xz
- Phase 2 — admin and catalogue: artifacts/MohanaFresh-Phase2.tar.xz
- Phase 3 — storefront and CMS upgrade: four base64 parts under artifacts/, assembled using scripts/assemble_phase3_overlay.sh.

Phase 1 and Phase 2 are complete source snapshots. Phase 3 is an overlay to apply on top of the Phase 2 source, preserving the existing database and product data.

## Assemble and apply Phase 3

From a clone of this repository, run:

    bash scripts/assemble_phase3_overlay.sh

This creates artifacts/MohanaFresh-Phase3-overlay.tar.xz and verifies the archive. Extract Phase 2 first, then extract the overlay into the Phase 2 project directory:

    mkdir -p /path/to/mohanafresh
    tar -xJf artifacts/MohanaFresh-Phase2.tar.xz -C /path/to/mohanafresh
    tar -xJf artifacts/MohanaFresh-Phase3-overlay.tar.xz -C /path/to/mohanafresh/mohanafresh-phase2

The Phase 2 archive contains the project in its own top-level directory. Confirm the extracted directory name before applying the overlay. Back up application files and the database first. Preserve the live .env, product uploads and private runtime data; do not replace these with sample content.

See docs/phase3-public-site.md for upgrade and deployment notes.

## Phase 3 features

- Responsive homepage with database-driven hero, category collections and featured products.
- Product catalogue with search, category, availability and price filters, sorting and pagination.
- Product detail pages with image galleries, variants, specifications and SEO structured data.
- CMS pages for About Us, FAQ and policy content.
- Contact enquiries with an admin inbox and status tracking.
- Newsletter-interest list and CSV export.
- Admin tools for pages, FAQs, public website settings, enquiries and newsletter-interest records.
- Canonical URLs, meta and social metadata, sitemap and robots.txt.

## Current scope and launch limitations

Phase 3 does not implement customer registration, cart, checkout, Razorpay, orders, shipping, refunds, coupons or sales reporting. Those remain future phases. Do not accept online purchases until those flows and payment verification are implemented and tested.

Newsletter addresses are stored as unconfirmed interest. Contact enquiry delivery depends on the hosting provider's PHP mail configuration; verify delivery on the target host. Generic placeholder artwork and draft content must be replaced/reviewed before launch. Do not publish unverified licence, tax, food, ingredient, health or product claims.

## Technology and hosting

- PHP 8.2+ with PDO, pdo_mysql, fileinfo, mbstring and OpenSSL.
- MySQL 8.0.16+ or MariaDB 10.6+.
- HTML5, CSS and JavaScript.
- Intended for standard PHP hosting with HTTPS.

Set the document root to public_html/. Keep .env, app/, bin/, database/, docs/ and storage/ outside the public document root where hosting permits.
