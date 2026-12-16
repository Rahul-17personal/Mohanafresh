# MohanaFresh

MohanaFresh is being developed as a modular PHP/MySQL e-commerce platform with a public storefront and a secure administration area.

## Phase 1 source package

The complete Phase 1 project folder is stored in:

`artifacts/MohanaFresh-Phase1.tar.xz`

Download that archive and extract it from the repository root. It contains the initial PHP application structure, database schema and seed data, setup instructions, architecture notes, and generic SVG product placeholders.

### Extract

Linux/macOS:

```bash
tar -xJf artifacts/MohanaFresh-Phase1.tar.xz
```

Windows: use 7-Zip or another archive utility that supports `.tar.xz`.

## Technology

- PHP with PDO and prepared statements
- MySQL
- HTML, CSS and JavaScript
- Designed for deployment on standard PHP hosting

## Scope and status

This is the Phase 1 foundation only. The production storefront, admin product-management interface, customer accounts, cart, checkout, Razorpay payments, order handling, shipping, coupons, notifications, and analytics are scheduled for later phases.

The sample product records are not published by default. Do not accept real orders until payment, order, inventory and security workflows have been implemented and tested.

## Setup

Follow the README inside the extracted project for database import, environment configuration, initial administrator setup and deployment guidance.

Replace generic artwork and sample content with approved MohanaFresh assets and verified product, pricing and compliance information before launch.

## Security

- Do not commit production `.env` files or secrets.
- Keep database and payment credentials outside the public web root where hosting permits.
- Use HTTPS in production.
