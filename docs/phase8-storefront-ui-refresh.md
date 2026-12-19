# Phase 8 — MohanaFresh storefront UI refresh

Phase 8 is a presentation-layer refresh inspired by premium, category-led Indian food storefronts. It updates the homepage, shared public header/navigation, and product card presentation while retaining the existing PHP/MySQL commerce foundation.

## Included files

- `public_html/index.php` — new homepage hierarchy: editorial hero, shopping highlights, database-driven category cards, catalogue-backed product collection, brand introduction, value points and newsletter.
- `public_html/assets/css/home-refresh.css` — isolated responsive visual overrides. The existing `site.css` and its catalogue/account/content-page rules remain untouched.
- `app/storefront_view.php` — refined shopping navigation, catalogue category strip, accessible GET product search, account and cart links. Existing customer/cart behavior remains.
- `app/storefront.php` — product card presentation, using the existing database fields and product-detail routes.

## Apply

From the repository root, run:

```bash
bash scripts/assemble_phase8_overlay.sh
tar -xJf artifacts/MohanaFresh-Phase8-ui-overlay.tar.xz -C ../MohanaFresh-local
```

Back up the four matching application files first. Extract the overlay into the current Phase 7 application directory, preserving paths and replacing the matching files. No SQL migration is required. Do not replace `.env`, uploads, database content or private runtime data.

Run PHP syntax checks on `public_html/index.php`, `app/storefront_view.php` and `app/storefront.php`, then refresh the storefront with `Ctrl+Shift+R`.

## Behaviour preserved

- Homepage categories and products remain database-driven.
- Product cards continue to link to existing product detail pages.
- Product catalogue price/stock data is not hardcoded.
- Existing category filters, customer sign-in/account links, cart count, newsletter CSRF token and newsletter endpoint remain in use.
- This overlay does not add direct add-to-cart actions or activate checkout, payment, shipment, refund or coupon flows.

Replace temporary placeholder artwork with approved MohanaFresh product photography before launch. Do not add unverified sourcing, health, organic, certification or quality claims.
