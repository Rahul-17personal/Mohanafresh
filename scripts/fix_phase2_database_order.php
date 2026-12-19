<?php
declare(strict_types=1);

/**
 * Move guest_order_access_tokens after orders in the Phase 2 schema.
 *
 * The Phase 2 snapshot currently declares guest_order_access_tokens before
 * orders, even though the former has a foreign key to orders(id). MySQL
 * requires the referenced table to exist before that foreign key is created.
 *
 * Usage:
 *   php scripts/fix_phase2_database_order.php [path/to/database.sql]
 *
 * When no path is supplied, the script targets the sibling
 * MohanaFresh-local/database/database.sql folder used by the local setup guide.
 */

$defaultPath = dirname(__DIR__, 2)
    . DIRECTORY_SEPARATOR . 'MohanaFresh-local'
    . DIRECTORY_SEPARATOR . 'database'
    . DIRECTORY_SEPARATOR . 'database.sql';

$databasePath = $argv[1] ?? $defaultPath;

if (!is_file($databasePath) || !is_readable($databasePath)) {
    fwrite(STDERR, "Database SQL file not found or unreadable: {$databasePath}\n");
    fwrite(STDERR, "Pass the extracted Phase 2 database.sql path as the first argument.\n");
    exit(1);
}

$sql = file_get_contents($databasePath);
if ($sql === false) {
    fwrite(STDERR, "Unable to read database SQL file: {$databasePath}\n");
    exit(1);
}

$blockStart = 'CREATE TABLE IF NOT EXISTS guest_order_access_tokens (';
$blockEnd = ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';
$ordersMarker = 'CREATE TABLE IF NOT EXISTS orders (';
$orderItemsMarker = 'CREATE TABLE IF NOT EXISTS order_items (';

$tokenPosition = strpos($sql, $blockStart);
$ordersPosition = strpos($sql, $ordersMarker);
$orderItemsPosition = strpos($sql, $orderItemsMarker);

if ($ordersPosition === false || $orderItemsPosition === false || $ordersPosition >= $orderItemsPosition) {
    fwrite(STDERR, "Could not locate the orders and order_items table definitions in the expected order. No changes made.\n");
    exit(1);
}

if ($tokenPosition === false) {
    fwrite(STDERR, "Could not locate the guest_order_access_tokens table definition. No changes made.\n");
    exit(1);
}

$blockEndPosition = strpos($sql, $blockEnd, $tokenPosition);
if ($blockEndPosition === false) {
    fwrite(STDERR, "Could not locate the end of the guest_order_access_tokens definition. No changes made.\n");
    exit(1);
}

$blockEndPosition += strlen($blockEnd);
$tokenBlock = trim(substr($sql, $tokenPosition, $blockEndPosition - $tokenPosition));

if ($tokenPosition > $ordersPosition && $tokenPosition < $orderItemsPosition) {
    echo "Schema order is already correct; no changes needed.\n";
    exit(0);
}

if ($tokenPosition > $orderItemsPosition) {
    fwrite(STDERR, "guest_order_access_tokens appears after order_items; refusing to change the schema automatically.\n");
    exit(1);
}

$sqlWithoutTokenTable = substr($sql, 0, $tokenPosition)
    . substr($sql, $blockEndPosition);

$newOrderItemsPosition = strpos($sqlWithoutTokenTable, $orderItemsMarker);
$newOrdersPosition = strpos($sqlWithoutTokenTable, $ordersMarker);

if ($newOrderItemsPosition === false || $newOrdersPosition === false || $newOrdersPosition >= $newOrderItemsPosition) {
    fwrite(STDERR, "Could not determine a safe insertion point after orders. No changes made.\n");
    exit(1);
}

$separator = "\n\n";
$fixedSql = substr($sqlWithoutTokenTable, 0, $newOrderItemsPosition)
    . $tokenBlock . $separator
    . substr($sqlWithoutTokenTable, $newOrderItemsPosition);

$newTokenPosition = strpos($fixedSql, $blockStart);
$newOrdersPosition = strpos($fixedSql, $ordersMarker);
$newOrderItemsPosition = strpos($fixedSql, $orderItemsMarker);

if (
    $newTokenPosition === false
    || $newOrdersPosition === false
    || $newOrderItemsPosition === false
    || !($newOrdersPosition < $newTokenPosition && $newTokenPosition < $newOrderItemsPosition)
) {
    fwrite(STDERR, "Post-edit validation failed. Original file was not changed.\n");
    exit(1);
}

$backupPath = $databasePath . '.bak';
if (file_exists($backupPath)) {
    $backupPath .= '.' . date('Ymd-His');
}

if (!copy($databasePath, $backupPath)) {
    fwrite(STDERR, "Could not create backup at {$backupPath}. Original file was not changed.\n");
    exit(1);
}

$tempPath = $databasePath . '.tmp';
if (file_put_contents($tempPath, $fixedSql, LOCK_EX) === false) {
    @unlink($tempPath);
    fwrite(STDERR, "Could not write the corrected SQL file. Original file was not changed.\n");
    exit(1);
}

if (!rename($tempPath, $databasePath)) {
    @unlink($tempPath);
    fwrite(STDERR, "Could not replace the SQL file. Original file remains at {$databasePath}.\n");
    exit(1);
}

echo "Fixed schema order: orders is now created before guest_order_access_tokens.\n";
echo "Backup: {$backupPath}\n";
echo "Updated: {$databasePath}\n";
