# MohanaFresh Phase 7 — Coupons and Analytics

Apply this incremental overlay after Phase 6. Import `database/migrations/phase7_coupons_analytics.sql` once. The package includes the coupon engine, Phase 5 checkout adapter, order/sales/product/coupon analytics, aggregate CSV export and domain tests. See the full guide in `docs/phase7-coupons-analytics.md`.

Run `php tests/phase7_domain_test.php` for 15 domain checks. Live MySQL integration, coupon concurrency, admin routes/UI, CSRF/permission wiring and browser staging tests are still required before production activation.
