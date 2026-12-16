# MohanaFresh Phase 6 — Fulfilment, tracking, cancellations and refunds

## Delivery scope

Phase 6 adds an operational service layer on top of Phase 5 checkout records:

- Transactional reservation of order quantities, with stock held separately from physical on-hand stock until dispatch.
- Inventory consumption through a required adapter at dispatch, writing to the canonical Phase 2 stock table and movement ledger in the same transaction.
- Full-order shipment creation, carrier/tracking references and an append-only tracking timeline.
- Customer-scoped shipment tracking lookup.
- Pre-shipment cancellation requests, admin approval/rejection and release of held reservations.
- Return requests after delivery, configurable merchant policy window, line-level quantities, admin decision and inspection-based restocking.
- Razorpay normal refund requests, provider idempotency, refund status/webhook processing and cumulative full/partial refund states.
- COD collection confirmation and audit-only manual COD refund records.

This is a backend/service package. The existing Phase 1–4 UI, session bootstrap, admin permissions, and Phase 2 inventory schema are inside compressed source archives; this overlay does not invent their route names or stock table columns.

## Apply

1. Back up application files and the MySQL database.
2. Extract `artifacts/MohanaFresh-Phase6-overlay.tar.xz` over the Phase 5 project.
3. Apply `database/migrations/phase6_fulfilment.sql` after Phase 5 tables exist.
4. Keep the existing Phase 5 Razorpay keys in the private `.env`; no live secrets are included here.
5. Set `ORDER_RETURN_WINDOW_DAYS` only after the business has approved its customer returns policy. The package does not assume a default return period.
6. Implement and inject `MohanaFresh\Phase6\InventoryStockAdapter` using the real Phase 2 inventory schema before enabling reservation, dispatch or return-restock operations.

## Required inventory adapter contract

`InventoryStockAdapter::lockOnHand(PDO $db, int $variantId): int` must lock the canonical active variant/inventory record with `SELECT ... FOR UPDATE` and return physical on-hand units. Unknown or inactive variants must return 0. `applyMovement(PDO $db, int $variantId, int $delta, string $reason, string $reference): void` must change the canonical on-hand count and append the matching stock movement ledger row using the same PDO connection.

Both methods are called inside a service-owned InnoDB transaction. They must not open or commit their own transaction. The caller locks variant rows in ascending ID order. The adapter is not optional: without it, the Phase 6 stock reservation cannot guarantee serialised availability against the real catalogue stock. Do not substitute a second inventory table or a cached stock count.

Reservation behaviour:

- Before reservation, the service checks physical on-hand minus all still-reserved quantities for each variant.
- Reservation rows are unique per order line, so retries do not hold stock twice.
- Reservation happens for paid Razorpay orders and COD orders accepted for processing.
- At dispatch, stock is deducted once through the inventory adapter and the reservation is marked committed.
- Approved pre-shipment cancellations release reservation rows without changing physical on-hand stock.
- Returned goods are restocked only after staff record accepted quantities following physical receipt and inspection.
- If the canonical on-hand stock has fallen below a reserved amount by dispatch time, shipment is stopped and requires reconciliation.

## Service wiring

Load the class files through the application's existing autoloader or explicitly require them in dependency order. Construct the services with the same configured PDO instance used by the application:

- `OrderFulfilmentService(PDO $db, InventoryStockAdapter $inventory)`
- `CancellationReturnService(PDO $db, InventoryStockAdapter $inventory)`
- `RefundService(PDO $db, RazorpayRefundClient $razorpay)`
- `RazorpayRefundClient($keyId, $keySecret)`

All customer-facing request methods need the authenticated customer ID from the server session. Admin decision, shipment, COD collection and refund methods must be behind existing server-side admin permission checks and CSRF protection. Do not trust customer IDs, order ownership, amounts, return quantities, or role names sent by the browser.

### Typical operational sequence

1. After Phase 5 verifies a Razorpay payment (or a COD order is accepted), call `reserveForOrder($orderId)`.
2. When the warehouse is ready, call `shipOrder($orderId, $adminId, $carrier, $trackingNumber, $httpsTrackingUrl)`.
3. Append carrier milestones using `updateShipment($shipmentId, $actorId, $status, $description, $location, $providerEventId)`. Pass the carrier's stable event ID for idempotent updates. `delivered` changes the order to delivered; out-of-order/duplicate milestones are guarded.
4. Customers query tracking with `getTrackingForCustomer($customerId, $orderId)`; this checks order ownership before returning the shipment timeline.
5. Customers can request cancellation only while the order is placed/processing. Admins approve/reject with `decideCancellation`. Approval releases any reserved stock. For captured Razorpay orders, an admin must then start the appropriate refund; COD orders not collected do not have money to refund.
6. Customers request eligible returns using order-item IDs and quantities plus the merchant-configured `returnWindowDays`. Admins review with `decideReturn`, then call `completeReturn` only after the returned parcel is received and inspected. The accepted quantity map must be calculated from the physical inspection, not browser input.
7. After an approved cancellation/return, an admin may call `initiateRazorpayRefund`. Use a new stable key for each distinct refund and the same key/body only for a retry of that same provider operation. If the network outcome is unknown, the service deliberately retains the amount as `unknown`; reconcile the original receipt/key before any new request.
8. For an uncertain provider result, first reconcile the stored refund row and receipt. When it is confirmed safe to retry, call `retryUnknownRazorpayRefund($adminId, $idempotencyKey)`; it reuses the same stored receipt, amount, reason and idempotency key, or fetches the already-known provider refund ID. Never create a second refund with a fresh key to resolve an uncertain request.
9. For COD, call `markCodCollected` only after delivery/cash reconciliation. `recordManualCodRefund` stores the manual transfer reference for an audited offline refund; it does not send money.

## Refund and webhook handling

Razorpay normal refunds require a captured payment. Refund amount is in paise, and cumulative processed plus pending/unknown refund amounts cannot exceed the captured order total. The provider adapter sends the `X-Refund-Idempotency` header and a unique receipt. The `retryUnknownRazorpayRefund` operation reuses the exact stored request identity and payload; it does not generate a new receipt or idempotency key. Provider statuses are tracked as submitting, pending, processed, failed or unknown. Payment status is independently updated to refund_pending, partially_refunded or refunded; order fulfilment status is not changed for a partial refund.

For Razorpay refund webhooks, read the exact raw HTTP body before JSON middleware alters it. Verify `X-Razorpay-Signature` using the Phase 5 `PaymentVerifier::verifyWebhookSignature($rawBody, $signature, $webhookSecret)` first. Only then parse the event and call `RefundService::processVerifiedRefundWebhook($eventId, $eventType, $refundEntity)`. The service matches by provider refund ID or stored receipt and checks the amount, payment ID and INR currency before applying the event. A durable event ID table prevents duplicate event work. If it returns `false` because the refund cannot be matched or validated, return a retryable non-2xx response; do not record/acknowledge the event as complete. Add `refund.created`, `refund.processed` and `refund.failed` in the Razorpay Dashboard webhook configuration.

References: [Razorpay normal refunds API](https://razorpay.com/docs/api/refunds/), [webhook signature validation](https://razorpay.com/docs/webhooks/validate-test/). Razorpay documents operation-specific refund idempotency; retain and reuse the same key and identical request for a retry of the same refund. Webhook event deduplication is separate from refund API idempotency.

## Current limitations — do not enable production fulfilment yet

- The actual Phase 2 inventory SQL/table and movement-ledger column names have not been inspected in the compressed archive; an application-specific adapter must be implemented and tested against them.
- Admin/customer HTTP routes, session wiring, authorization and UI are not included in this overlay.
- No courier API integration is included. Tracking milestones are accepted by the service for an admin or a separately authenticated carrier webhook adapter.
- The current shipment model is one full-order shipment per order, and the current return flow supports one return batch per order. Split/partial shipments and repeated return batches are not supported.
- Return-window duration and refund/return eligibility are merchant policy decisions and must be configured, published and reviewed before use.
- Razorpay refund API and webhook requests have not been exercised with live or test credentials here.
- Live MySQL concurrency tests, carrier callback tests, end-to-end UI tests and warehouse process tests remain mandatory on staging.

Do not enable Phase 6 in production until the inventory adapter passes concurrent reservation tests, no order can be dispatched twice, duplicate/out-of-order carrier events are safe, return restocking requires inspection, refund retries are reconciled by the original idempotency key, and role/CSRF protection is applied at the routes.
