# MohanaFresh Phase 4 — Customer Accounts and Shopping Cart

## Scope delivered

Phase 4 adds the customer identity and cart layer on top of Phase 3:

- Customer registration with email uniqueness checks and password hashing.
- Customer sign-in and sign-out with session ID rotation, server-side session records and login throttling.
- Customer profile editing for name and phone number. Email remains the sign-in identifier and is not editable in this release.
- Saved delivery/billing addresses with add, edit, remove and default-address controls.
- Guest and signed-in shopping carts.
- Product variant selection and add-to-cart controls on product detail pages.
- Quantity updates, item removal, stock/visibility checks and guest-cart merge on sign-in.
- Cart count in the public navigation.

## Routes

- `/account/register.php` — create customer account.
- `/account/login.php` — customer sign-in.
- `/account/` — profile and account overview.
- `/account/addresses.php` — manage saved addresses.
- `/account/logout.php` — POST-only sign-out.
- `/cart.php` — review and update cart.
- `/cart-action.php` — POST-only cart mutations.

Clean aliases are available for `/register`, `/login`, `/account`, `/account/addresses` and `/cart` when Apache rewrite rules are enabled.

## Database

The Phase 3 schema already includes the required `customers`, `customer_addresses`, `customer_sessions`, `login_attempts`, `carts` and `cart_items` tables. The idempotent upgrade script at `database/migrations/phase4_customer_accounts_cart.sql` is provided for installations that need to ensure these tables exist. It also extends the `login_attempts.login_type` enum to include `customer`.

Apply the migration using a database account with the required DDL permissions. Back up the database before applying migrations. If the tables already exist, `CREATE TABLE IF NOT EXISTS` leaves them in place.

## Security and data handling

- Passwords are stored using PHP `password_hash()` and checked using `password_verify()`.
- Customer sign-in uses the existing `APP_KEY`-backed HMAC helper for identity/IP/session hashes. Configure a unique, long random `APP_KEY` in the private `.env` file.
- Customer POST forms use the existing CSRF token and verification helpers.
- Login attempts are counted by hashed identity and IP; five failures per identity or twenty per IP in a rolling 15-minute window block further attempts during the window.
- Customer session IDs are regenerated after registration/sign-in and stored as hashes with a 12-hour expiry.
- Guest cart tokens are cryptographically random, stored only as SHA-256 hashes in MySQL, and held in HttpOnly, SameSite=Lax cookies. Set HTTPS in production so the cookie is marked Secure.
- Cart writes validate that products and variants are active and available and that the requested quantity does not exceed current stock. Stock and price are re-read from the catalogue; no client-supplied price is trusted.
- Customer address operations are scoped to the signed-in customer.

## Explicitly not included

Phase 4 does not create orders or collect money. Checkout, Razorpay/payment verification, COD, tax/shipping calculations, inventory reservation, order history, shipment tracking, cancellations, returns and refunds remain later-phase work. The subtotal shown in the cart is indicative only; no payable total is calculated. Cart contents and stock must be revalidated during a future checkout flow.

## Deployment checklist

1. Back up the current Phase 3 application and MySQL database.
2. Apply the Phase 4 overlay to the Phase 3 project directory, preserving `.env`, uploads and runtime logs.
3. Run `database/migrations/phase4_customer_accounts_cart.sql` if this is an existing deployment and the customer/cart tables are not already present.
4. Confirm a unique `APP_KEY` is configured and set `APP_URL` to the HTTPS production origin.
5. Test registration, duplicate email, login, throttling, sign-out, profile update and address CRUD.
6. Test guest add/update/remove, sign-in cart merge, quantity caps, unavailable variants and stock reduction.
7. Verify the public aliases work under the target Apache hosting configuration.
8. Do not enable checkout or describe the cart as an order until the subsequent commerce phase is complete.

## Verification limits

The available build environment has no live MySQL server/PDO MySQL driver, so database integration and real browser/session-cookie behaviour could not be exercised here. Static checks and source-level smoke tests are run as part of the package build. Complete the deployment checklist against a staging database and HTTPS test host before production use.
