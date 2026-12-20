# MohanaFresh product image mapping

The image mapping source was supplied in the uploaded product-image archive. The repository now contains a 47-row manifest and a CLI importer:

- Manifest: `database/imports/mohanafresh-product-image-map.csv`
- Importer: `scripts/import_product_images.php`

The manifest covers 47 product-name entries and 45 distinct image files. Two files are shared across size variants:
- `Whole Wheat Aata 5 KG` and `Whole Wheat Aata 10 Kg`
- `Dalchini` and `Dalchini - 200 Gms`

## What the importer does

- Matches rows to existing `products.name` values after normalising case, punctuation and spacing.
- Reports missing or duplicate/ambiguous matches.
- In apply mode, downloads the source image from the Shopify CDN (or reads the matching local image when `--source-dir` is supplied).
- Validates the downloaded bytes as a supported raster image.
- Saves the image under `public_html/uploads/products/imported/`.
- Inserts or reuses a `product_images` row and makes the mapped image the primary image.
- Keeps existing image rows as non-primary gallery images.

It does **not** create products, set prices, change stock, or assign categories. Suggested categories in the CSV are reference information only. It only applies mappings for product names that match exactly after normalisation.

## Run on the local XAMPP application

The Git repository checkout and assembled/running application are separate directories in the current local setup. Pull the repository first:

```powershell
git -C C:\xampp\htdocs\MohanaFresh pull origin main
```

Run a read-only matching preview:

```powershell
php C:\xampp\htdocs\MohanaFresh\scripts\import_product_images.php --project-root="C:\xampp\htdocs\MohanaFresh-local"
```

The script reads the CSV from the repository checkout and the database connection from the assembled application's `app/bootstrap.php`.

If you extracted the image ZIP locally and want to use those files instead of downloading from Shopify, provide the folder containing the 45 image files:

```powershell
php C:\xampp\htdocs\MohanaFresh\scripts\import_product_images.php --project-root="C:\xampp\htdocs\MohanaFresh-local" --source-dir="C:\path\to\Product_Images"
```

Review all `[MATCH]`, `[MISSING]`, and `[AMBIGUOUS]` lines. The default mode is dry-run and performs no writes.

Only after reviewing the output, apply the mappings:

```powershell
php C:\xampp\htdocs\MohanaFresh\scripts\import_product_images.php --project-root="C:\xampp\htdocs\MohanaFresh-local" --apply
```

For locally extracted images, include the same `--source-dir` option with `--apply`.

## Verification

After a successful apply:
1. Open the Admin Console and inspect a few mapped products.
2. Open the storefront and check the product cards and product detail pages.
3. Confirm shared-image variants show the same intended packaging image.

No SQL migration is required. The importer writes to the existing `product_images` table inside a database transaction. Image files are stored beneath the public uploads directory so the current storefront can serve them.

## Important

The import script only maps products that already exist in the local database. If a product is reported as `[MISSING]`, create it in Admin first or reconcile its name with the CSV; do not rename unrelated products merely to force a match. The script refuses ambiguous normalized matches rather than choosing one at random.
