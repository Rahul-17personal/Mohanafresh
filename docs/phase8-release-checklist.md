# Phase 8 Release Checklist

Use this checklist for each staging/production release. Record evidence and the release identifier; do not mark a gate complete based only on configuration intent.

## Build and configuration
- [ ] Build from a tagged commit.
- [ ] Confirm PHP 8.2+ and required extensions.
- [ ] Confirm production document root is `public_html/`.
- [ ] Confirm `.env` and private directories are outside the document root.
- [ ] Confirm secrets are injected by the deployment environment, not committed.
- [ ] Run `scripts/phase8_preflight.sh /path/to/assembled-project`.

## Security
- [ ] HTTPS redirect and HSTS policy reviewed for the hosting environment.
- [ ] Secure, HttpOnly, SameSite session cookies verified.
- [ ] Session ID rotates on login and privilege elevation.
- [ ] Admin route authorization and customer object ownership tested.
- [ ] CSRF protections tested on every state-changing browser route.
- [ ] Upload validation and executable-file blocking tested.
- [ ] Error pages do not disclose paths, SQL, stack traces or secrets.
- [ ] Payment/refund/carrier webhook signatures and replay handling tested.
- [ ] Authentication and sensitive endpoints have rate limits.

## Data and commerce
- [ ] Phase 5/6/7 migrations applied in order on a production-like clone.
- [ ] Payment success, failure, duplicate webhook and delayed webhook tested.
- [ ] Concurrent stock reservation and duplicate dispatch tested.
- [ ] Refund unknown/pending/processed reconciliation tested.
- [ ] Coupon global/per-customer caps tested under concurrency.
- [ ] Customer cart, checkout and order history tested.
- [ ] Admin product, inventory, order, coupon and analytics journeys tested.

## Operations and recovery
- [ ] Database backup completed and checksum recorded.
- [ ] Application and upload backup completed.
- [ ] Backup encryption and access permissions verified.
- [ ] Restore rehearsal completed in an isolated environment.
- [ ] Logs, rotation, monitoring and alert routing verified.
- [ ] Rollback release and database recovery point identified.
- [ ] Release owner and incident contact recorded.

Release decision: **GO only when every applicable critical gate has evidence and the business owner approves production activation.**
