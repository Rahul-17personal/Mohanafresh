# Phase 5 — Checkout and payment integration

Phase 5 introduces server-side checkout order snapshots, Cash on Delivery (COD), Razorpay order creation, Checkout payment verification and idempotent webhook event intake as an incremental overlay on Phase 4.

## Package and installation

Download or clone the repository and extract:

```bash
tar -xJf artifacts/MohanaFresh-Phase5-overlay.tar.xz -C /path/to/phase4-project
```

Import `database/migrations/phase5_checkout.sql` after Phase 4. Copy the sample payment settings from `.env.phase5.example` into the private `.env` file. Start with Razorpay test-mode credentials. The sample credentials are placeholders only.

The overlay adds:
- `app/Commerce/Phase5/RazorpayClient.php`
- `app/Commerce/Phase5/PaymentVerifier.php`
- `app/Commerce/Phase5/CheckoutOrderService.php`
- `database/migrations/phase5_checkout.sql`
- `tests/phase5_payment_verifier_test.php`
- `docs/phase5-checkout.md`

## Security behaviour

INR amounts are stored as integer paise. A signed-in customer is required for order creation and order reads are scoped to that customer. The service stores an order and item/address snapshots, supports COD state, creates Razorpay Orders from a server-calculated total, verifies the Checkout signature against the server-stored Razorpay order ID, then fetches the payment from Razorpay and validates captured status, amount and currency. Webhook signature validation uses the original raw request body and a dedicated webhook secret; provider event IDs are stored uniquely to make retries idempotent.

Official provider references: [Orders API](https://razorpay.com/docs/api/orders/create/), [payment signature verification](https://razorpay.com/docs/payments/payment-gateway/web-integration/standard/) and [webhook validation](https://razorpay.com/docs/webhooks/validate-test/).

## Integration and production limitation

The source application for Phases 1–4 is stored as compressed archives in this repository, not as an expanded PHP tree. This overlay therefore does not guess the existing bootstrap, session helper, cart SQL columns or inventory ledger contract. The existing application must wire the service to its authenticated customer session, CSRF helper, cart repository, saved-address repository, checkout UI and payment callback/webhook routes.

The current service checks the server-side stock snapshot supplied by the adapter but does not reserve/decrement inventory. **Do not enable live checkout until a transactional inventory reservation/stock-ledger hook is integrated and tested**, including release behaviour for failed or expired Razorpay attempts. A stock check without reservation can oversell under concurrent checkouts.

Checkout is not production-ready until the Phase 4 adapter and browser routes are connected and all tests in the overlay's `docs/phase5-checkout.md` pass on a staging database and HTTPS host. No live payment credentials are included or required for the static tests.
