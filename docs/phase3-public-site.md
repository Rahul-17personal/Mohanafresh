# MohanaFresh Phase 3 — Public Storefront and CMS

## Delivery model

Phase 3 is an incremental overlay on the Phase 2 project. It changes 26 files and adds the public storefront/CMS layer. It does not require a database schema migration. The overlay archive is stored as four base64 text parts under artifacts/; run bash scripts/assemble_phase3_overlay.sh from the repository root to reconstruct and verify the TAR.XZ archive.

Extract Phase 2 first, then extract the overlay into the Phase 2 project directory. Back up the application before updating. Preserve the live .env, product uploads and private runtime files.

## Public routes

- / — database-driven homepage.
- /products/ — searchable and filterable catalogue.
- /products/{slug} — product details, image gallery, variant selection and specifications.
- /about-us — About Us CMS page.
- /contact-us — contact form.
- /faq — published FAQs.
- /privacy-policy, /terms-and-conditions, /shipping-policy, /returns-refunds — CMS policy pages.
- /sitemap.xml, /robots.txt — SEO endpoints.

The clean routes require Apache rewrite support and .htaccess overrides. Verify all routes on the target host.

## Admin CMS additions

- Page content editor with draft/publish controls and SEO title/description.
- Website settings for brand copy, hero image and text, announcement bar, contact information, WhatsApp and social links, footer and an FSSAI display field.
- FAQ create/edit/show/hide/delete.
- Customer enquiry inbox with New / In Progress / Resolved status and internal notes.
- Newsletter interest list and CSV export.

## Data and security behaviour

- Product data, active variants and galleries are read from MySQL.
- Public product listings expose active products only.
- Forms use CSRF protection, server-side validation, honeypot and session-based submission throttling.
- Contact enquiries are saved in MySQL before any email delivery attempt.
- Newsletter records remain unconfirmed; no confirmation/marketing automation is implemented.
- CMS content is escaped and rendered as plain text rather than executing arbitrary HTML.
- Product JSON-LD does not contain fabricated ratings or reviews.

## Important non-features

Cart, customer accounts, checkout, Razorpay, order capture, shipping and refunds are not included. The product action is an enquiry, not a purchase. Do not accept real online orders until the later commerce phases and production tests are complete.

## Tests and verification limits

- PHP syntax validation: passed.
- JavaScript syntax validation: passed.
- Phase 2 smoke tests: 23 passed.
- Phase 3 smoke tests: 26/26 passed.
- Archive integrity: passed.

A live MySQL integration test and browser-driven end-to-end test were not run because the build environment did not provide a MySQL server or PDO MySQL driver. Verify database access, clean URL rewriting, admin permissions, form submissions, email delivery and image handling on the target hosting environment.
