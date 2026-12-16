# MohanaFresh Phase 8 — Security, performance, verification and release

## Delivery status

Phase 8 is delivered as an incremental hardening and release-readiness layer. It does not replace the Phase 1–7 application or silently enable checkout, fulfilment, refunds, coupons or other production operations.

The repository stores the Phase 1–2 application as compressed snapshots and Phases 3–7 as overlays. Application-specific route, session, permission, inventory and payment code must be inspected in the assembled application before making code-level changes. This phase therefore adds repeatable archive validation, CI checks, a deployment preflight, and an operator runbook without guessing unknown application internals.

## Workstreams

### 8.1 Security baseline

- Keep `.env`, credentials, database dumps, uploads and runtime data out of the web document root and source control.
- Serve only `public_html/`; deny direct web access to private application, database, backup and storage paths.
- Require HTTPS; set secure, HttpOnly and SameSite cookie attributes; rotate session identifiers after authentication and privilege changes.
- Enforce server-side authorization at every admin route and object-level ownership checks for customer resources.
- Use PDO prepared statements, contextual output escaping, CSRF tokens for state-changing browser requests, and strict input validation.
- Validate upload MIME type, extension, size and image decoding; generate server-side filenames; store uploads outside executable paths.
- Rate-limit authentication, password reset, enquiry and other abuse-prone endpoints.
- Verify payment and carrier webhook signatures against the exact raw request body; make handlers idempotent.
- Store secrets outside the repository; rotate any credential that has ever been committed or exposed.
- Do not enable live payment, stock dispatch, refunds or coupon campaigns until the relevant staging gates below pass.

### 8.2 Performance baseline

- Capture a baseline for homepage, catalogue, product detail, cart and admin reporting before optimization.
- Use `EXPLAIN` on slow/high-volume queries; add indexes only after confirming query predicates and existing schema.
- Paginate catalogue, order and admin lists; bound report date ranges and export row counts.
- Avoid N+1 queries; aggregate analytics in SQL and cache only data with a documented invalidation strategy.
- Configure PHP OPcache and production error logging; never display stack traces or secrets to visitors.
- Re-test checkout, inventory reservation and coupon-cap concurrency after any query or transaction change.

### 8.3 Verification

The GitHub Actions workflow validates shell syntax and all published phase archives/overlay assemblers. The deployment preflight validates the assembled application's PHP runtime, required extensions, expected directories, environment-file placement and PHP syntax.

These checks are not a substitute for staging integration tests. Before release, execute the full database migration sequence on a disposable database, test payment and webhook flows with provider test credentials, run concurrent inventory/coupon tests, and complete customer/admin browser journeys.

### 8.4 Deployment and recovery

1. Deploy to a staging environment matching production PHP, database engine, extensions and web-server configuration.
2. Take a consistent database backup and a separate application/uploads backup. Protect backups with encryption and access controls.
3. Preserve `.env`, customer uploads and private runtime data; never overwrite them with an application archive.
4. Apply migrations in order: Phase 5, Phase 6, Phase 7, then any later migration. Record the migration result.
5. Run `scripts/phase8_preflight.sh /path/to/assembled-project`.
6. Run smoke tests and verify HTTPS, document root, permissions, logs, payment webhooks and scheduled jobs.
7. Promote the tested release. Keep the previous release and verified backups available for rollback.
8. For rollback, restore code and database from a compatible recovery point. Do not roll back schema independently of application code without a tested reverse/forward migration plan.

## Release gates

- [ ] Web server document root points only to `public_html/`.
- [ ] Private `.env`, `app/`, `bin/`, `database/`, `storage/` and backups are not web-accessible.
- [ ] HTTPS is enforced; secure cookie flags and session rotation are verified.
- [ ] Admin permissions, customer ownership checks and CSRF validation are tested on every mutating route.
- [ ] Upload validation and non-executable storage are verified.
- [ ] No production credentials or customer data are committed to Git.
- [ ] Phase 5 payment verification and webhook signature/idempotency tests pass.
- [ ] Phase 6 inventory adapter, reservation concurrency, dispatch idempotency and refund reconciliation tests pass.
- [ ] Phase 7 coupon cap concurrency, payment capture/failure/cancellation and analytics access tests pass.
- [ ] Full customer and admin browser journeys pass on staging.
- [ ] Backup restore has been demonstrated, not merely scheduled.
- [ ] Monitoring, log rotation, error alerting and an incident contact are configured.

## Operational limits

The repository's published packages do not expose the complete expanded application tree in source form. No route names, database column names, hosting provider, web-server configuration or production credentials are assumed by this phase. The operator must adapt server configuration to the actual hosting platform and complete the release gates against the assembled application.
