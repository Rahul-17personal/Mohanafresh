<?php
declare(strict_types=1);

/**
 * Import the MohanaFresh Shopify product-image mapping into an existing install.
 *
 * Safe by default: this script only reports matches unless --apply is supplied.
 *
 * Usage:
 *   php scripts/import_product_images.php --project-root="C:\\xampp\\htdocs\\MohanaFresh-local"
 *   php scripts/import_product_images.php --project-root="C:\\xampp\\htdocs\\MohanaFresh-local" --apply
 *   php scripts/import_product_images.php --project-root="..." --source-dir="C:\\path\\to\\Product_Images" --apply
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
        $options[$key] = trim($value, " \"'");
    }
}

$repositoryRoot = dirname(__DIR__);
$projectRoot = $options['project-root'] ?? $repositoryRoot;
$csvPath = $options['csv'] ?? ($repositoryRoot . '/database/imports/mohanafresh-product-image-map.csv');
$sourceDir = $options['source-dir'] ?? '';
$apply = !empty($options['apply']);

function import_fail(string $message, int $code = 1): never
{
    fwrite(STDERR, "ERROR: {$message}\n");
    exit($code);
}

function normalize_product_name(string $value): string
{
    $value = trim($value);
    if (function_exists('iconv')) {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        if (is_string($ascii)) {
            $value = $ascii;
        }
    }
    $value = strtolower($value);
    return preg_replace('/[^a-z0-9]+/', '', $value) ?? '';
}

function fetch_shopify_image(string $url): string
{
    $parts = parse_url($url);
    if (
        !is_array($parts)
        || ($parts['scheme'] ?? '') !== 'https'
        || strtolower((string) ($parts['host'] ?? '')) !== 'cdn.shopify.com'
    ) {
        throw new RuntimeException('Image URL is not an approved HTTPS Shopify CDN URL.');
    }

    if (function_exists('curl_init')) {
        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_USERAGENT => 'MohanaFreshProductImageImporter/1.0',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $body = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $finalUrl = (string) curl_getinfo($handle, CURLINFO_EFFECTIVE_URL);
        $error = curl_error($handle);
        curl_close($handle);

        $finalHost = strtolower((string) (parse_url($finalUrl, PHP_URL_HOST) ?: ''));
        if ($body === false || $status < 200 || $status >= 300) {
            throw new RuntimeException("Image download failed (HTTP {$status}): {$error}");
        }
        if ($finalHost !== 'cdn.shopify.com') {
            throw new RuntimeException('Image download redirected outside cdn.shopify.com.');
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 45,
                'follow_location' => 0,
                'header' => "User-Agent: MohanaFreshProductImageImporter/1.0\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $body = file_get_contents($url, false, $context);
        if (!is_string($body) || $body === '') {
            throw new RuntimeException('Could not download image. Enable PHP cURL or allow_url_fopen.');
        }
    }

    if (!is_string($body) || $body === '' || strlen($body) > 12 * 1024 * 1024) {
        throw new RuntimeException('Downloaded file is empty or exceeds the 12 MB safety limit.');
    }
    return $body;
}

function image_extension_from_mime(string $mime): string
{
    return match (strtolower($mime)) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        default => throw new RuntimeException("Unsupported image MIME type: {$mime}"),
    };
}

if (!is_dir($projectRoot)) {
    import_fail("Project root does not exist: {$projectRoot}");
}
$bootstrap = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'bootstrap.php';
if (!is_file($bootstrap)) {
    import_fail("Cannot find app/bootstrap.php under project root: {$projectRoot}");
}
if (!is_file($csvPath)) {
    import_fail("Mapping CSV not found: {$csvPath}");
}

require_once $bootstrap;
if (!function_exists('database_connection')) {
    import_fail('database_connection() was not loaded from app/bootstrap.php');
}

$pdo = database_connection();
if (!$pdo instanceof PDO) {
    import_fail('Database connection did not return PDO.');
}

$requiredColumns = ['product_id', 'image_path', 'alt_text', 'is_primary', 'sort_order'];
$columnRows = $pdo->query('SHOW COLUMNS FROM product_images')->fetchAll(PDO::FETCH_ASSOC);
$availableColumns = array_column($columnRows, 'Field');
$missingColumns = array_values(array_diff($requiredColumns, $availableColumns));
if ($missingColumns !== []) {
    import_fail('product_images is missing required columns: ' . implode(', ', $missingColumns));
}

$productRows = $pdo->query('SELECT id, name FROM products')->fetchAll(PDO::FETCH_ASSOC);
if ($productRows === []) {
    import_fail('No products exist yet. Create/import products first; this tool only maps images to existing products.');
}

$productIndex = [];
$productNames = [];
foreach ($productRows as $product) {
    $key = normalize_product_name((string) $product['name']);
    if ($key !== '') {
        $productIndex[$key][] = $product;
    }
    $productNames[] = (string) $product['name'];
}

$handle = fopen($csvPath, 'rb');
if ($handle === false) {
    import_fail("Cannot open mapping CSV: {$csvPath}");
}
$headers = fgetcsv($handle);
if (!is_array($headers)) {
    import_fail('Mapping CSV is empty.');
}
$headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]) ?? (string) $headers[0];
$headerMap = array_flip($headers);
foreach (['product_name', 'image_filename', 'original_image_url', 'alt_text'] as $needed) {
    if (!array_key_exists($needed, $headerMap)) {
        import_fail("Mapping CSV is missing column: {$needed}");
    }
}

$matched = [];
$missing = [];
$ambiguous = [];
$rowNumber = 1;
while (($row = fgetcsv($handle)) !== false) {
    $rowNumber++;
    if ($row === [null] || $row === []) {
        continue;
    }
    $record = [];
    foreach ($headerMap as $name => $index) {
        $record[$name] = (string) ($row[$index] ?? '');
    }
    $name = trim($record['product_name'] ?? '');
    if ($name === '') {
        continue;
    }
    $key = normalize_product_name($name);
    $candidates = $productIndex[$key] ?? [];
    if (count($candidates) === 1) {
        $matched[] = ['product' => $candidates[0], 'mapping' => $record, 'row' => $rowNumber];
    } elseif (count($candidates) > 1) {
        $ambiguous[] = ['name' => $name, 'candidates' => array_column($candidates, 'name'), 'row' => $rowNumber];
    } else {
        $missing[] = ['name' => $name, 'row' => $rowNumber];
    }
}
fclose($handle);

$uniquePaths = [];
foreach ($matched as $item) {
    $uniquePaths[$item['mapping']['image_filename']] = true;
}

echo "MohanaFresh product image mapping\n";
echo "Project: {$projectRoot}\n";
echo "Mode: " . ($apply ? 'APPLY' : 'DRY RUN — no files or database rows will be changed') . "\n";
echo "Mapping rows matched: " . count($matched) . "\n";
echo "Unique image files needed: " . count($uniquePaths) . "\n";
echo "Missing products: " . count($missing) . "\n";
echo "Ambiguous products: " . count($ambiguous) . "\n\n";

foreach ($matched as $item) {
    echo "[MATCH] {$item['mapping']['product_name']} -> {$item['product']['name']} [product_id={$item['product']['id']}]\n";
}
foreach ($missing as $item) {
    echo "[MISSING] {$item['name']} (CSV row {$item['row']})\n";
}
foreach ($ambiguous as $item) {
    echo "[AMBIGUOUS] {$item['name']} -> " . implode(' | ', $item['candidates']) . "\n";
}

if (!$apply) {
    echo "\nDry run complete. Review the matches above. Re-run with --apply to download/copy images and set them as primary product images.\n";
    exit(0);
}
if ($matched === []) {
    import_fail('No product names matched. No changes were made.');
}

$destinationDir = rtrim($projectRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
    . 'public_html' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR
    . 'products' . DIRECTORY_SEPARATOR . 'imported';
$publicPrefix = '/uploads/products/imported/';
if (!is_dir($destinationDir) && !mkdir($destinationDir, 0775, true) && !is_dir($destinationDir)) {
    import_fail("Could not create image destination: {$destinationDir}");
}

$preparedImages = [];
$imageFailures = [];
foreach ($matched as $item) {
    $mapping = $item['mapping'];
    $filename = basename((string) $mapping['image_filename']);
    if ($filename === '' || $filename !== (string) $mapping['image_filename']) {
        $imageFailures[] = "{$mapping['product_name']}: unsafe image filename";
        continue;
    }

    $bytes = false;
    if ($sourceDir !== '') {
        $localPath = rtrim($sourceDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if (is_file($localPath)) {
            $bytes = file_get_contents($localPath);
        }
    }

    try {
        if (!is_string($bytes) || $bytes === '') {
            $bytes = fetch_shopify_image((string) $mapping['original_image_url']);
        }
        $imageInfo = getimagesizefromstring($bytes);
        if (!is_array($imageInfo) || empty($imageInfo['mime'])) {
            throw new RuntimeException('File is not a valid raster image.');
        }
        $extension = image_extension_from_mime((string) $imageInfo['mime']);
        $storedName = hash('sha256', $filename) . '.' . $extension;
        $diskPath = $destinationDir . DIRECTORY_SEPARATOR . $storedName;
        if (!is_file($diskPath) && file_put_contents($diskPath, $bytes, LOCK_EX) === false) {
            throw new RuntimeException('Could not write image to public upload directory.');
        }
        $preparedImages[$filename] = [
            'path' => $publicPrefix . $storedName,
            'alt' => (string) $mapping['alt_text'],
        ];
    } catch (Throwable $error) {
        $imageFailures[] = "{$mapping['product_name']}: {$error->getMessage()}";
    }
}

if ($imageFailures !== []) {
    foreach ($imageFailures as $failure) {
        fwrite(STDERR, "[IMAGE ERROR] {$failure}\n");
    }
    import_fail('At least one image could not be prepared. Database mappings were not changed.');
}

$updated = 0;
$pdo->beginTransaction();
try {
    $findExisting = $pdo->prepare('SELECT COUNT(*) FROM product_images WHERE product_id = :product_id AND image_path = :image_path');
    $clearPrimary = $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = :product_id');
    $updateExisting = $pdo->prepare('UPDATE product_images SET alt_text = :alt_text, is_primary = 1, sort_order = 0 WHERE product_id = :product_id AND image_path = :image_path');
    $insertImage = $pdo->prepare('INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES (:product_id, :image_path, :alt_text, 1, 0)');

    foreach ($matched as $item) {
        $productId = (int) $item['product']['id'];
        $filename = (string) $item['mapping']['image_filename'];
        $prepared = $preparedImages[$filename] ?? null;
        if (!is_array($prepared)) {
            throw new RuntimeException("Prepared image missing for {$filename}");
        }

        $clearPrimary->execute(['product_id' => $productId]);
        $findExisting->execute(['product_id' => $productId, 'image_path' => $prepared['path']]);
        if ((int) $findExisting->fetchColumn() > 0) {
            $updateExisting->execute([
                'alt_text' => $prepared['alt'],
                'product_id' => $productId,
                'image_path' => $prepared['path'],
            ]);
        } else {
            $insertImage->execute([
                'product_id' => $productId,
                'image_path' => $prepared['path'],
                'alt_text' => $prepared['alt'],
            ]);
        }
        $updated++;
    }

    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    import_fail('Database transaction rolled back: ' . $error->getMessage());
}

echo "\nApplied image mappings to {$updated} product entries. Existing image rows were retained as non-primary gallery images.\n";
echo "Image files saved in: {$destinationDir}\n";
