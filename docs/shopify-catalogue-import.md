# Shopify catalogue import (products, inventory and images)

This importer combines the private Shopify exports on the local machine with the product-image map committed in this repository.

## Inputs

- Shopify **Products Export** CSV: product descriptions, titles, handles, variant pack options, prices, compare-at prices, publication status and product image URL.
- Shopify **Inventory Export** CSV: per-variant available quantities, location stock and optional HSN/COO fields.
- Repository image map: `database/imports/mohanafresh-product-image-map.csv`.
- Product image files (optional if images can be downloaded from Shopify CDN): the extracted `Product_Images` folder.

The two Shopify exports contain operational pricing and stock data. Keep them on your machine; do not commit them to this public repository.

## What the importer does

- Reads 47 Shopify products across 57 variants from the supplied exports.
- Matches product-image map names to Shopify product titles after normalising punctuation/case.
- Uses the image-map's suggested categories and product image URLs.
- Uses **Available (not editable)** from the inventory export as sellable stock, not On hand (which can include committed units).
- Falls back to the Products Export quantity only when a matching Inventory Export row is absent.
- Imports Shopify descriptions, prices, publication status, optional allergen, HSN and country-of-origin data.
- Preserves Shopify status: products marked active and published are active; archived, draft or unpublished products remain hidden.
- Generates deterministic internal SKUs where Shopify SKU is blank. The supplied export has blank SKU cells, so all imported variants receive an `MF-` generated SKU that can be replaced with your own SKU later.
- Downloads and validates product images from `cdn.shopify.com`, or reads matching files from `--image-dir`, then stores them under `public_html/uploads/products/imported/`.
- Reuses existing inactive demo product rows when their Shopify handle slug matches. It refuses a conflicting active product with a different name.
- Keeps previous product images as non-primary gallery images.
- Is idempotent for repeated runs using the same exports.

It does **not** invent prices, create customer records, create orders, or modify payment configuration.

## Important data-quality notes from the supplied exports

- 47 product handles, 57 variants, 35 active-and-published products and 12 archived/draft/unpublished products.
- 54 of 57 variants match the Inventory Export; the remaining three have no inventory row and use the Products Export quantity (zero in this export).
- The Inventory Export reports 2,065 available units in total. This is the quantity the importer uses.
- There are 45 unique product-image files for 47 product entries. The Dalchini and Whole Wheat Aata size variants share their corresponding product images.
- Nine variant compare-at prices are lower than the selling price. For these rows the importer uses selling price as MRP and prints a warning, avoiding an invalid `regular_price > mrp` combination.
- All Shopify SKU fields are blank. Generated internal SKUs are used so every local variant has a unique required SKU.

## Prepare local files

Place the two CSV exports and the extracted image folder somewhere outside the public document root, for example:

```text
C:\xampp\htdocs\MohanaFresh-local\storage\imports\products_export_1.csv
C:\xampp\htdocs\MohanaFresh-local\storage\imports\inventory_export_1.csv
C:\xampp\htdocs\MohanaFresh-local\storage\imports\Product_Images\
```

The import files contain internal stock and pricing data. Do not place them inside `public_html`.

## Run a dry run first

The easiest option is the file-picker runner. From PowerShell, run it from your repository checkout:

\`\`\`powershell
Set-Location C:\\xampp\\htdocs\\MohanaFresh
.\\scripts\\run_shopify_catalogue_preview.ps1
\`\`\`

It opens one file picker for the Products Export and one for the Inventory Export, then runs a read-only preview using XAMPP PHP. It assumes the assembled application is at `C:\\xampp\\htdocs\\MohanaFresh-local`.

For manual execution, use the XAMPP PHP executable because it has the MySQL PDO driver enabled:

```powershell
$php = 'C:\xampp\php\php.exe'
$script = 'C:\xampp\htdocs\MohanaFresh\scripts\import_shopify_catalogue.php'
$project = 'C:\xampp\htdocs\MohanaFresh-local'
$imports = Join-Path $project 'storage\imports'

& $php $script `
  "--project-root=$project" `
  "--products=$(Join-Path $imports 'products_export_1.csv')" `
  "--inventory=$(Join-Path $imports 'inventory_export_1.csv')" `
  "--image-dir=$(Join-Path $imports 'Product_Images')"
```

Dry run is the default. It reads the database to validate connections and product slug conflicts, but performs no writes and does not download images.

Review product names, category, variants, prices, stock and warnings. Expected high-level counts for the supplied exports are 47 products, 57 variants, 54 inventory matches, 3 inventory fallbacks, 45 unique images, 35 active/published and 12 hidden. Warnings include the nine compare-at values below selling price.

## Apply after reviewing the dry-run output

Only after the dry run looks correct:

```powershell
& $php $script `
  "--project-root=$project" `
  "--products=$(Join-Path $imports 'products_export_1.csv')" `
  "--inventory=$(Join-Path $imports 'inventory_export_1.csv')" `
  "--image-dir=$(Join-Path $imports 'Product_Images')" `
  --apply
```

The script downloads/validates images first, then applies product, category, variant and primary-image updates in one database transaction. If validation or database updates fail, the SQL transaction is rolled back.

## After import

1. Open the Admin Console and check several products and variants, including Haldi, Jeera, Makhana and mustard oil.
2. Confirm product prices and available quantities against Shopify.
3. Check the storefront. Archived/draft/unpublished products remain hidden.
4. Review the nine compare-at-price warnings in Shopify and update the local MRP values if the Shopify source data is corrected.

No schema migration is required.
