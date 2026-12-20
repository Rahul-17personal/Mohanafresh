<?php
declare(strict_types=1);

/**
 * Import Shopify product + inventory exports into MohanaFresh.
 *
 * DRY RUN is the default. No writes or downloads happen without --apply.
 *
 * Example:
 * php scripts/import_shopify_catalogue.php --project-root="C:\xampp\htdocs\MohanaFresh-local" --products="C:\path\products_export_1.csv" --inventory="C:\path\inventory_export_1.csv"
 *
 * Add --apply only after reviewing the report.
 * Optional: --image-dir="C:\path\Product_Images"
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found\n");
}

$options = [];
foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--apply') {
        $options['apply'] = true;
        continue;
    }
    if (str_starts_with($argument, '--') && str_contains($argument, '=')) {
        [$key, $value] = explode('=', substr($argument, 2), 2);
        $options[$key] = trim($value, " \t\n\r\0\x0B\"'");
    }
}

function mf_fail(string $message, int $code = 1): never
{
    fwrite(STDERR, "ERROR: {$message}\n");
    exit($code);
}

function mf_normalize(string $value): string
{
    $value = trim($value);
    if (function_exists('iconv')) {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if (is_string($ascii)) {
            $value = $ascii;
        }
    }
    return preg_replace('/[^a-z0-9]+/i', '', strtolower($value)) ?? '';
}

function mf_slug(string $value): string
{
    $value = trim($value);
    if (function_exists('iconv')) {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if (is_string($ascii)) {
            $value = $ascii;
        }
    }
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim($value, '-');
}

function mf_csv_rows(string $path): array
{
    if (!is_file($path)) {
        mf_fail("CSV file not found: {$path}");
    }
    $handle = fopen($path, 'rb');
    if ($handle === false) {
        mf_fail("Cannot open CSV: {$path}");
    }
    $headers = fgetcsv($handle, 0, ',', '"', '');
    if (!is_array($headers)) {
        fclose($handle);
        mf_fail("CSV is empty: {$path}");
    }
    $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? (string) $headers[0];
    $rows = [];
    while (($values = fgetcsv($handle, 0, ',', '"', '')) !== false) {
        if ($values === [null] || $values === []) {
            continue;
        }
        $row = [];
        foreach ($headers as $index => $header) {
            $row[(string) $header] = (string) ($values[$index] ?? '');
        }
        $rows[] = $row;
    }
    fclose($handle);
    return $rows;
}

function mf_number(string $value): ?float
{
    $value = trim(str_replace([',', '₹'], '', $value));
    if ($value === '' || !is_numeric($value)) {
        return null;
    }
    return (float) $value;
}

function mf_variant_key(string $handle, array $row): string
{
    return $handle . '|' . mf_normalize($row['Option1 Value'] ?? '') . '|'
        . mf_normalize($row['Option2 Value'] ?? '') . '|'
        . mf_normalize($row['Option3 Value'] ?? '');
}

function mf_variant_measure(string $label, string $productTitle, bool $isBundle): array
{
    $label = trim($label);
    if ($label === '' || mf_normalize($label) === 'defaulttitle') {
        if (preg_match('/(\d+(?:\.\d+)?)\s*(kg|kgs|kilograms?|gms?|grams?|ltr?s?|litres?|ml)\b/i', $productTitle, $match)) {
            $label = $match[0];
        } elseif ($isBundle) {
            return ['name' => 'Combo Pack', 'quantity' => null, 'unit' => 'pack'];
        } else {
            return ['name' => 'Standard pack', 'quantity' => null, 'unit' => 'pcs'];
        }
    }

    if (preg_match('/(\d+(?:\.\d+)?)\s*(kg|kgs|kilograms?|gms?|grams?|ltr?s?|litres?|ml)\b/i', $label, $match)) {
        $amount = (float) $match[1];
        $rawUnit = strtolower($match[2]);
        $unit = match (true) {
            in_array($rawUnit, ['kg', 'kgs', 'kilogram', 'kilograms'], true) => 'kg',
            in_array($rawUnit, ['g', 'gm', 'gms', 'gram', 'grams'], true) => 'g',
            in_array($rawUnit, ['ml'], true) => 'ml',
            default => 'l',
        };
        return ['name' => $label, 'quantity' => $amount, 'unit' => $unit];
    }

    return ['name' => mb_substr($label, 0, 100), 'quantity' => null, 'unit' => 'pcs'];
}

function mf_download_image(string $url): string
{
    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if (parse_url($url, PHP_URL_SCHEME) !== 'https' || $host !== 'cdn.shopify.com') {
        throw new RuntimeException('Image URL is not an approved HTTPS Shopify CDN URL.');
    }

    if (function_exists('curl_init')) {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_USERAGENT => 'MohanaFreshCatalogueImporter/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $finalUrl = (string) curl_getinfo($curl, CURLINFO_EFFECTIVE_URL);
        $error = curl_error($curl);
        curl_close($curl);
        if ($body === false || $status < 200 || $status >= 300) {
            throw new RuntimeException("Shopify image download failed (HTTP {$status}): {$error}");
        }
        if (strtolower((string) parse_url($finalUrl, PHP_URL_HOST)) !== 'cdn.shopify.com') {
            throw new RuntimeException('Image redirect left the Shopify CDN host.');
        }
    } else {
        $context = stream_context_create([
            'http' => ['timeout' => 45, 'follow_location' => 0, 'header' => "User-Agent: MohanaFreshCatalogueImporter/1.0\r\n"],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $body = file_get_contents($url, false, $context);
        if (!is_string($body) || $body === '') {
            throw new RuntimeException('Download failed. Enable PHP cURL or allow_url_fopen.');
        }
    }

    if (!is_string($body) || $body === '' || strlen($body) > 12 * 1024 * 1024) {
        throw new RuntimeException('Image is empty or larger than the 12 MB limit.');
    }
    return $body;
}

function mf_image_extension(string $mime): string
{
    return match (strtolower($mime)) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => throw new RuntimeException("Unsupported image type: {$mime}"),
    };
}

function mf_read_image(string $filename, string $url, string $imageDir): array
{
    $bytes = false;
    if ($imageDir !== '') {
        $local = rtrim($imageDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . basename($filename);
        if (is_file($local)) {
            $bytes = file_get_contents($local);
        }
    }
    if (!is_string($bytes) || $bytes === '') {
        $bytes = mf_download_image($url);
    }
    $info = getimagesizefromstring($bytes);
    if (!is_array($info) || empty($info['mime'])) {
        throw new RuntimeException("Invalid raster image: {$filename}");
    }
    $extension = mf_image_extension((string) $info['mime']);
    return [$bytes, hash('sha256', $url) . '.' . $extension];
}

$projectRoot = $options['project-root'] ?? dirname(__DIR__);
$productsCsv = $options['products'] ?? '';
$inventoryCsv = $options['inventory'] ?? '';
$mappingCsv = $options['mapping'] ?? (dirname(__DIR__) . '/database/imports/mohanafresh-product-image-map.csv');
$imageDir = $options['image-dir'] ?? '';
$apply = !empty($options['apply']);

if ($productsCsv === '' || $inventoryCsv === '') {
    mf_fail('Supply --products="path" and --inventory="path".');
}
$bootstrap = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
if (!is_file($bootstrap)) {
    mf_fail("Application bootstrap not found: {$bootstrap}");
}
require_once $bootstrap;
if (!function_exists('database_connection')) {
    mf_fail('database_connection() was not loaded by app/bootstrap.php.');
}
$pdo = database_connection();
if (!$pdo instanceof PDO) {
    mf_fail('Database connection did not return PDO.');
}

$rawProducts = mf_csv_rows($productsCsv);
$inventoryRows = mf_csv_rows($inventoryCsv);
$mappingRows = mf_csv_rows($mappingCsv);

$mappingByName = [];
foreach ($mappingRows as $row) {
    $key = mf_normalize($row['product_name'] ?? '');
    if ($key !== '') {
        $mappingByName[$key] = $row;
    }
}

$inventoryByVariant = [];
foreach ($inventoryRows as $row) {
    $handle = trim($row['Handle'] ?? '');
    if ($handle === '') {
        continue;
    }
    $inventoryByVariant[mf_variant_key($handle, $row)] = $row;
}

$products = [];
$currentHandle = '';
foreach ($rawProducts as $row) {
    $rowHandle = trim($row['Handle'] ?? '');
    if ($rowHandle !== '') {
        $currentHandle = $rowHandle;
        if (!isset($products[$currentHandle])) {
            $products[$currentHandle] = [
                'handle' => $currentHandle,
                'variants' => [],
                'image_url' => '',
                'image_alt' => '',
            ];
        }
        foreach (['Title', 'Body (HTML)', 'Vendor', 'Product Category', 'Type', 'Tags', 'Published', 'Status', 'SEO Title', 'SEO Description', 'Allergen information (product.metafields.shopify.allergen-information)'] as $field) {
            if (trim($row[$field] ?? '') !== '') {
                $products[$currentHandle][$field] = trim($row[$field]);
            }
        }
    }
    if ($currentHandle === '') {
        continue;
    }
    if (trim($row['Image Src'] ?? '') !== '') {
        $products[$currentHandle]['image_url'] = trim($row['Image Src']);
        $products[$currentHandle]['image_alt'] = trim($row['Image Alt Text'] ?? '');
    }
    $products[$currentHandle]['variants'][] = $row;
}
if ($products === []) {
    mf_fail('No products were read from the Shopify Products Export.');
}

$importPlan = [];
$warnings = [];
$errors = [];
$totalVariants = 0;
$matchedInventory = 0;
$unmatchedInventory = 0;
$uniqueImages = [];
$stockTotal = 0;
$activeProducts = 0;
$hiddenProducts = 0;

foreach ($products as $handle => $product) {
    $title = trim((string) ($product['Title'] ?? ''));
    $title = preg_replace('/[\s"“”]+$/u', '', $title) ?? $title;
    if ($title === '') {
        $errors[] = "Product handle {$handle} has no title.";
        continue;
    }
    $mapping = $mappingByName[mf_normalize($title)] ?? null;
    if (!is_array($mapping)) {
        $warnings[] = "No image-map category row for {$title}; category will need review.";
    }
    $categoryName = trim((string) ($mapping['suggested_category'] ?? ''));
    $imageFilename = trim((string) ($mapping['image_filename'] ?? ''));
    $imageUrl = trim((string) ($mapping['original_image_url'] ?? ''));
    if ($imageUrl === '') {
        $imageUrl = (string) ($product['image_url'] ?? '');
    }
    if ($imageUrl === '') {
        $errors[] = "{$title} has no product image URL.";
    }
    if ($imageFilename === '') {
        $imageFilename = basename((string) parse_url($imageUrl, PHP_URL_PATH));
    }
    if ($categoryName === '') {
        $type = strtolower((string) ($product['Type'] ?? ''));
        $categoryName = str_contains($type, 'bundle') ? 'Combo Packs' : 'Uncategorized';
    }

    $published = strtolower((string) ($product['Published'] ?? 'false')) === 'true';
    $status = strtolower((string) ($product['Status'] ?? 'draft'));
    $isActive = $published && $status === 'active';
    if ($isActive) {
        $activeProducts++;
    } else {
        $hiddenProducts++;
    }

    $variantPlans = [];
    $productHsnCode = '';
    $productCountryOfOrigin = '';
    foreach ($product['variants'] as $variantRow) {
        $variantPrice = mf_number((string) ($variantRow['Variant Price'] ?? ''));
        if ($variantPrice === null || $variantPrice < 0) {
            $errors[] = "{$title} has a missing or invalid Variant Price.";
            continue;
        }
        $compareAt = mf_number((string) ($variantRow['Variant Compare At Price'] ?? ''));
        $mrp = ($compareAt !== null && $compareAt >= $variantPrice) ? $compareAt : $variantPrice;
        if ($compareAt !== null && $compareAt < $variantPrice) {
            $warnings[] = "{$title} / " . ($variantRow['Option1 Value'] ?? 'Default') . ": compare-at price ₹{$compareAt} is below selling price ₹{$variantPrice}; MRP set to selling price for this import.";
        }

        $key = mf_variant_key($handle, $variantRow);
        $inventory = $inventoryByVariant[$key] ?? null;
        if (is_array($inventory)) {
            if ($productHsnCode === '' && trim((string) ($inventory['HS Code'] ?? '')) !== '') {
                $productHsnCode = trim((string) $inventory['HS Code']);
            }
            if ($productCountryOfOrigin === '' && trim((string) ($inventory['COO'] ?? '')) !== '') {
                $coo = strtoupper(trim((string) $inventory['COO']));
                $productCountryOfOrigin = $coo === 'IN' ? 'India' : $coo;
            }
            $available = mf_number((string) ($inventory['Available (not editable)'] ?? ''));
            $stock = $available !== null ? (int) max(0, $available) : 0;
            $matchedInventory++;
        } else {
            $fallback = mf_number((string) ($variantRow['Variant Inventory Qty'] ?? ''));
            $stock = $fallback !== null ? (int) max(0, $fallback) : 0;
            $unmatchedInventory++;
        }
        $stockTotal += $stock;

        $optionValue = trim((string) ($variantRow['Option1 Value'] ?? ''));
        $isBundle = strtolower((string) ($product['Type'] ?? '')) === 'bundle';
        $measure = mf_variant_measure($optionValue, $title, $isBundle);
        $sku = trim((string) ($variantRow['Variant SKU'] ?? ''));
        if ($sku === '') {
            $sku = 'MF-' . strtoupper(substr(hash('sha256', $handle . '|' . $key), 0, 14));
        }
        $variantPlans[] = [
            'key' => $key,
            'name' => $measure['name'],
            'quantity' => $measure['quantity'],
            'unit' => $measure['unit'],
            'sku' => $sku,
            'mrp' => number_format($mrp, 2, '.', ''),
            'regular_price' => number_format($variantPrice, 2, '.', ''),
            'stock' => $stock,
            'is_active' => $isActive ? 1 : 0,
        ];
        $totalVariants++;
    }

    $bodyHtml = (string) ($product['Body (HTML)'] ?? '');
    $plainText = trim(html_entity_decode(strip_tags($bodyHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $plainText = preg_replace('/\s+/', ' ', $plainText) ?? $plainText;
    $shortDescription = mb_substr($plainText, 0, 490);
    $nameSlug = mf_slug($handle);
    if ($nameSlug === '') {
        $errors[] = "Product {$title} has an invalid/empty slug.";
        continue;
    }
    if (strlen($nameSlug) > 220) {
        $errors[] = "Product handle {$handle} exceeds the 220-character slug limit.";
    }
    $importPlan[] = [
        'handle' => $handle,
        'title' => mb_substr($title, 0, 200),
        'slug' => $nameSlug,
        'description' => $bodyHtml,
        'short_description' => $shortDescription,
        'category' => $categoryName,
        'status' => $status,
        'published' => $published,
        'is_active' => $isActive ? 1 : 0,
        'availability' => array_sum(array_column($variantPlans, 'stock')) > 0 ? 'available' : 'out_of_stock',
        'meta_title' => trim((string) ($product['SEO Title'] ?? '')) ?: null,
        'meta_description' => trim((string) ($product['SEO Description'] ?? '')) ?: null,
        'meta_keywords' => trim((string) ($product['Tags'] ?? '')) ?: null,
        'allergens' => trim((string) ($product['Allergen information (product.metafields.shopify.allergen-information)'] ?? '')) ?: null,
        'country_of_origin' => $productCountryOfOrigin !== '' ? $productCountryOfOrigin : null,
        'hsn_code' => $productHsnCode !== '' ? $productHsnCode : null,
        'image_filename' => $imageFilename,
        'image_url' => $imageUrl,
        'image_alt' => trim((string) ($mapping['alt_text'] ?? $product['image_alt'] ?? $title)),
        'variants' => $variantPlans,
        'mapping_found' => is_array($mapping),
    ];
    if ($imageUrl !== '') {
        $uniqueImages[$imageFilename] = $imageUrl;
    }
}

echo "MohanaFresh Shopify catalogue import preview\n";
echo "Project: {$projectRoot}\n";
echo "Mode: " . ($apply ? 'APPLY' : 'DRY RUN — no files or database rows will be changed') . "\n";
echo "Products: " . count($importPlan) . "\n";
echo "Variants: {$totalVariants}\n";
echo "Active & published: {$activeProducts}\n";
echo "Archived/draft/unpublished (kept hidden): {$hiddenProducts}\n";
echo "Inventory matches: {$matchedInventory}\n";
echo "Inventory fallback rows: {$unmatchedInventory}\n";
echo "Available stock total used: {$stockTotal}\n";
echo "Unique images: " . count($uniqueImages) . "\n";
echo "Warnings: " . count($warnings) . "\n";
echo "Errors: " . count($errors) . "\n\n";

foreach ($importPlan as $product) {
    $variantText = [];
    foreach ($product['variants'] as $variant) {
        $variantText[] = "{$variant['name']} / SKU {$variant['sku']} / ₹{$variant['regular_price']} / stock {$variant['stock']}";
    }
    echo sprintf(
        "[%s] %s | %s | %d variant(s) | %s\n",
        $product['is_active'] ? 'PUBLISH' : 'HIDDEN',
        $product['title'],
        $product['category'],
        count($product['variants']),
        implode('; ', $variantText)
    );
}
foreach ($warnings as $warning) {
    echo "[WARNING] {$warning}\n";
}
foreach ($errors as $error) {
    echo "[ERROR] {$error}\n";
}
if ($errors !== []) {
    mf_fail('Validation failed. No database changes were made.');
}
if (!$apply) {
    echo "\nDry run complete. Review all product names, prices, stock and warnings. Add --apply only after approval.\n";
    exit(0);
}

$destinationDir = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
    . 'public_html' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products' . DIRECTORY_SEPARATOR . 'imported';
$publicPrefix = '/uploads/products/imported/';
if (!is_dir($destinationDir) && !mkdir($destinationDir, 0775, true) && !is_dir($destinationDir)) {
    mf_fail("Could not create product image directory: {$destinationDir}");
}

$preparedImages = [];
$imageErrors = [];
foreach ($uniqueImages as $filename => $url) {
    try {
        [$bytes, $storedName] = mf_read_image($filename, $url, $imageDir);
        $diskPath = $destinationDir . DIRECTORY_SEPARATOR . $storedName;
        if (!is_file($diskPath) && file_put_contents($diskPath, $bytes, LOCK_EX) === false) {
            throw new RuntimeException("Could not write image file: {$diskPath}");
        }
        $preparedImages[$filename] = $publicPrefix . $storedName;
    } catch (Throwable $error) {
        $imageErrors[] = "{$filename}: {$error->getMessage()}";
    }
}
if ($imageErrors !== []) {
    foreach ($imageErrors as $error) {
        fwrite(STDERR, "[IMAGE ERROR] {$error}\n");
    }
    mf_fail('One or more images could not be prepared. Database transaction was not started.');
}

$categoryIds = [];
$productIds = [];
$imageMappingsApplied = 0;
$pdo->beginTransaction();
try {
    $categoryFind = $pdo->prepare('SELECT id FROM categories WHERE slug = :slug LIMIT 1');
    $categoryInsert = $pdo->prepare('INSERT INTO categories (name, slug, description, sort_order, is_active) VALUES (:name, :slug, :description, :sort_order, 1)');
    $categoryOrder = 1;
    foreach (array_values(array_unique(array_column($importPlan, 'category'))) as $categoryName) {
        if ($categoryName === 'Uncategorized') {
            continue;
        }
        $slug = mf_slug($categoryName);
        $categoryFind->execute(['slug' => $slug]);
        $id = $categoryFind->fetchColumn();
        if (!$id) {
            $categoryInsert->execute([
                'name' => $categoryName,
                'slug' => $slug,
                'description' => 'Imported from the MohanaFresh Shopify catalogue.',
                'sort_order' => $categoryOrder,
            ]);
            $id = (int) $pdo->lastInsertId();
        }
        $categoryIds[$categoryName] = (int) $id;
        $categoryOrder++;
    }

    $productFind = $pdo->prepare('SELECT id, name, is_active FROM products WHERE slug = :slug LIMIT 1');
    $productInsert = $pdo->prepare('INSERT INTO products
        (category_id, name, slug, short_description, description, allergens, hsn_code, availability_status,
         country_of_origin, is_active, is_featured, meta_title, meta_description, meta_keywords)
        VALUES
        (:category_id, :name, :slug, :short_description, :description, :allergens, :hsn_code, :availability_status,
         :country_of_origin, :is_active, 0, :meta_title, :meta_description, :meta_keywords)');
    $productUpdate = $pdo->prepare('UPDATE products SET
        category_id = :category_id, name = :name, short_description = :short_description,
        description = :description, allergens = :allergens, hsn_code = :hsn_code, availability_status = :availability_status,
        country_of_origin = :country_of_origin, is_active = :is_active,
        meta_title = :meta_title, meta_description = :meta_description, meta_keywords = :meta_keywords
        WHERE id = :id');
    $variantDeactivate = $pdo->prepare('UPDATE product_variants SET is_active = 0 WHERE product_id = :product_id');
    $variantFind = $pdo->prepare('SELECT id, product_id FROM product_variants WHERE sku = :sku LIMIT 1');
    $variantInsert = $pdo->prepare('INSERT INTO product_variants
        (product_id, variant_name, net_quantity, quantity_unit, sku, mrp, regular_price, sale_price, stock_quantity, low_stock_threshold, is_active)
        VALUES
        (:product_id, :variant_name, :net_quantity, :quantity_unit, :sku, :mrp, :regular_price, NULL, :stock_quantity, 5, :is_active)');
    $variantUpdate = $pdo->prepare('UPDATE product_variants SET
        variant_name = :variant_name, net_quantity = :net_quantity, quantity_unit = :quantity_unit,
        mrp = :mrp, regular_price = :regular_price, sale_price = NULL,
        stock_quantity = :stock_quantity, is_active = :is_active
        WHERE id = :id');
    $imageFind = $pdo->prepare('SELECT id FROM product_images WHERE product_id = :product_id AND image_path = :image_path LIMIT 1');
    $imageClear = $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = :product_id');
    $imageInsert = $pdo->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (:product_id, :image_path, :alt_text, 1, 0)');
    $imageUpdate = $pdo->prepare('UPDATE product_images SET alt_text = :alt_text, is_primary = 1, sort_order = 0 WHERE id = :id');

    foreach ($importPlan as $product) {
        $categoryId = $categoryIds[$product['category']] ?? null;
        $params = [
            'category_id' => $categoryId,
            'name' => $product['title'],
            'slug' => $product['slug'],
            'short_description' => $product['short_description'] ?: null,
            'description' => $product['description'] ?: null,
            'allergens' => $product['allergens'],
            'hsn_code' => $product['hsn_code'],
            'availability_status' => $product['availability'],
            'country_of_origin' => $product['country_of_origin'],
            'is_active' => $product['is_active'],
            'meta_title' => $product['meta_title'],
            'meta_description' => $product['meta_description'],
            'meta_keywords' => $product['meta_keywords'],
        ];
        $productFind->execute(['slug' => $product['slug']]);
        $existing = $productFind->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            $sameName = mf_normalize((string) $existing['name']) === mf_normalize($product['title']);
            if (!$sameName && (int) $existing['is_active'] === 1) {
                throw new RuntimeException("Active product slug conflict: {$product['slug']} belongs to {$existing['name']}.");
            }
            // The UPDATE statement does not contain :slug, so exclude it from the bindings.
            $productUpdateParams = $params;
            unset($productUpdateParams['slug']);
            $productUpdate->execute($productUpdateParams + ['id' => (int) $existing['id']]);
            $productId = (int) $existing['id'];
        } else {
            $productInsert->execute($params);
            $productId = (int) $pdo->lastInsertId();
        }
        $productIds[$product['handle']] = $productId;

        $variantDeactivate->execute(['product_id' => $productId]);
        foreach ($product['variants'] as $variant) {
            $sku = $variant['sku'];
            $variantFind->execute(['sku' => $sku]);
            $existingVariant = $variantFind->fetch(PDO::FETCH_ASSOC);
            $variantParams = [
                'product_id' => $productId,
                'variant_name' => $variant['name'],
                'net_quantity' => $variant['quantity'],
                'quantity_unit' => $variant['unit'],
                'sku' => $sku,
                'mrp' => $variant['mrp'],
                'regular_price' => $variant['regular_price'],
                'stock_quantity' => $variant['stock'],
                'is_active' => 1,
            ];
            if ($existingVariant) {
                if ((int) $existingVariant['product_id'] !== $productId) {
                    throw new RuntimeException("SKU conflict: {$sku} already belongs to another product.");
                }
                // The UPDATE statement does not contain :product_id or :sku, so exclude both.
                $variantUpdateParams = $variantParams;
                unset($variantUpdateParams['product_id'], $variantUpdateParams['sku']);
                $variantUpdate->execute($variantUpdateParams + ['id' => (int) $existingVariant['id']]);
            } else {
                $variantInsert->execute($variantParams);
            }
        }

        $imagePath = $preparedImages[$product['image_filename']] ?? null;
        if ($imagePath !== null) {
            $imageClear->execute(['product_id' => $productId]);
            $imageFind->execute(['product_id' => $productId, 'image_path' => $imagePath]);
            $existingImageId = $imageFind->fetchColumn();
            if ($existingImageId) {
                $imageUpdate->execute([
                    'alt_text' => $product['image_alt'],
                    'id' => (int) $existingImageId,
                ]);
            } else {
                $imageInsert->execute([
                    'product_id' => $productId,
                    'image_path' => $imagePath,
                    'alt_text' => $product['image_alt'],
                ]);
            }
            $imageMappingsApplied++;
        }
    }

    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    mf_fail('Import rolled back: ' . $error->getMessage());
}

echo "\nImport completed successfully.\n";
echo "Products imported/updated: " . count($productIds) . "\n";
echo "Variants imported/updated: {$totalVariants}\n";
echo "Unique image files stored: " . count($preparedImages) . "\n";
echo "Product-image mappings applied: {$imageMappingsApplied}\n";
echo "Active products follow Shopify active + published status; archived/draft products remain hidden.\n";
echo "Generated internal SKUs where Shopify SKU was blank (all blank SKUs in supplied export).\n";
echo "Images saved under: {$destinationDir}\n";
