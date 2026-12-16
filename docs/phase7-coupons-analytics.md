# MohanaFresh Phase 7 — Coupons, reports and analytics

## Delivery scope

Phase 7 adds a server-side coupon engine and admin reporting queries over the Phase 5/6 order data:

- Coupon codes with percentage discounts (basis points), fixed INR-paise discounts, minimum cart subtotal, maximum discount, start/end date, usage caps, per-customer caps and first-order-only eligibility.
- Optional product allow-list. With no rows in `mf_coupon_products`, the coupon can apply to all products; with rows, only the listed product IDs contribute to the eligible discount base.
- Coupon usage reservations protected by the coupon row lock, unique checkout idempotency key and database uniqueness constraints.
- A Phase 5 checkout adapter that calculates and reserves a discount from the trusted server-side cart snapshot, passes the amount to `CheckoutOrderService`, and attaches the coupon snapshot to the resulting order.
- Coupon redemption only after Razorpay capture; accepted COD orders redeem on order creation. A reservation is released on a confirmed failed/cancelled unpaid order or an abandoned reservation which never became an order.
- Admin reporting services for sales by day, booked/collected/net totals, order/payment status breakdown, top products, coupon performance and aggregate CSV export without customer PII.

This is a service/schema package. Admin pages, charts, permissions, CSRF controllers and navigation wiring are not included because the Phase 1–4 application source is stored as compressed snapshots in the repository. The existing framework's route and permission conventions must be wired by the host application.

## Apply

1. Back up the application and database.
2. Extract `artifacts/MohanaFresh-Phase7-overlay.tar.xz` over the Phase 6 project.
3. Apply `database/migrations/phase7_coupons_analytics.sql` once, after Phase 5 and Phase 6 migrations.
4. Load Phase 7 classes through the existing autoloader or explicitly require them.
5. Add admin routes for coupon creation/activation and report views/CSV export. Apply the existing administrator permission checks and CSRF validation at every mutating route and export endpoint.

No new external API credentials are needed. All prices and discounts are integer INR paise; formatting into rupees belongs in the UI.

## Coupon checkout integration

Construct `CouponService($pdo)` and `CouponCheckoutService($phase5CheckoutOrderService, $couponService)`. Replace the direct Phase 5 call to `CheckoutOrderService::createOrder()` with `CouponCheckoutService::createOrder()` where the customer may enter a coupon code.

The adapter receives the trusted server-side item snapshot; never pass browser-calculated prices, product IDs, customer ID or discount amount without independently resolving/validating them using the existing Phase 5/cart rules. The adapter computes the discount and calls Phase 5 with the server-generated `discount_paise`, then associates `coupon_id` and `coupon_code` to the order. Before attachment it rechecks the stored Phase 5 order lines, eligible product subtotal, coupon identity and final order total against the reserved quote, so reusing a checkout idempotency key with a changed cart cannot silently attach a mismatched discount.

After `CheckoutOrderService::verifyRazorpayPayment()` returns true, call `CouponCheckoutService::finalizeAfterPayment($customerId, $orderId)`. If payment capture arrives through the Phase 5 webhook path, call `CouponService::finalizeAfterPayment()` after the Phase 5 webhook has verified and persisted `payment_status='paid'` for the matching order. For a verified failed payment or approved cancellation of an unpaid order, call `releaseForOrder()` after Phase 5/6 state has been persisted. Do not release a redeemed coupon automatically when a paid order is later cancelled/refunded; that is a business policy decision and requires a separate audited reissue process.

`quoteAndReserve()` counts both `reserved` and `redeemed` rows against usage limits, so simultaneous checkout attempts cannot overrun a campaign's cap. Reservations with no order are held for 15 minutes and can be released by `releaseExpiredUnattachedReservations()`. Once an order is attached, the reservation is intentionally not auto-expired: a late payment must not end up with a discounted order whose coupon capacity has been given to another customer.

## Coupon configuration

`discount_type='percentage'` uses basis points: 100 = 1%, 1000 = 10%, 10000 = 100%. `discount_type='fixed'` uses paise. `minimum_subtotal_paise` is checked against the whole cart subtotal, while a product allow-list restricts which line amounts form the discount base. `maximum_discount_paise` caps either type. Configure `starts_at` and `ends_at` in UTC as `YYYY-MM-DD HH:MM:SS`. Limits are null for unlimited usage.

Use `CouponService::listCoupons($limit)` to populate the admin coupon table, then call `CouponService::createCoupon($adminId, $input)` from an admin-only, CSRF-protected controller. The service expects `code`, `discount_type`, `discount_value`, with optional `description`, `minimum_subtotal_paise`, `maximum_discount_paise`, `total_usage_limit`, `per_customer_usage_limit`, `first_order_only`, `starts_at`, `ends_at`, and `product_ids`. Call `setActive()` to pause/unpause a campaign.

## Analytics and definitions

`AnalyticsService` provides:

- `dashboardSummary(start,end)`: order counts, accepted/cancelled orders, payment-method counts, gross collected, processed refunds, net collected, applied discounts, average accepted order value, paying customers and coupon orders.
- `salesByDay(start,end)`: daily order count, booked value, net collected and discounts.
- `topProducts(start,end,limit)`: units and line value grouped by product/variant snapshots.
- `couponPerformance(start,end)`: redeemed coupon count and discount totals by code.
- `orderStatusBreakdown(start,end)`: order/payment status matrix.
- `salesByDayCsv(start,end)`: UTF-8 BOM CSV for spreadsheet applications; aggregate data only, no customer contact details.

All dates use `YYYY-MM-DD`, are interpreted in UTC, include the end date, and have a maximum span of 731 calendar days. Monetary values are returned in paise. `net_collected_paise` subtracts processed refunds only; pending/unknown refunds remain visible through payment status but are not treated as completed money movements. Booked order value excludes cancelled, gateway-error and unpaid-awaiting-payment orders. Top-product figures are based on item line totals before order-level coupon discounts; they are gross item sales, not allocated net revenue.

## Tests and limitations

Run:

```bash
php tests/phase7_domain_test.php
```

These are pure domain/date validation checks. A live MySQL service, migration replay on an existing copy, concurrent coupon-cap test, Phase 5 integration test, browser/admin UI test and production CSV download test must still be run on staging. Ensure the chosen table engine is InnoDB and all application code uses the same configured PDO connection.

The analytics service deliberately returns aggregate metrics, not customer-level data. Any customer-level reports in a later phase should use explicit access controls and a data-minimisation review.
