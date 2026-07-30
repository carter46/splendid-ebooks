<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$token = (string)($_GET['token'] ?? '');
$orderItemId = (int)($_GET['item'] ?? 0);

if ($token === '' || strlen($token) < 20 || $orderItemId <= 0) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$orderStmt = $pdo->prepare("SELECT * FROM orders WHERE order_token = ? LIMIT 1");
$orderStmt->execute([$token]);
$order = $orderStmt->fetch();
if (!$order || (string)$order['status'] !== 'paid') {
    http_response_code(403);
    echo 'Not authorized';
    exit;
}

$provider = (string)($order['payment_provider'] ?? '');
$dodoPaymentId = trim((string)($order['dodo_payment_id'] ?? ''));
if ($provider === 'dodo' || $dodoPaymentId !== '') {
    http_response_code(403);
    echo 'Downloads for this order are available on your order page via secure Dodo delivery.';
    exit;
}

$itemStmt = $pdo->prepare("SELECT oi.*, e.file_path FROM order_items oi JOIN ebooks e ON e.id = oi.ebook_id WHERE oi.id = ? AND oi.order_id = ? LIMIT 1");
$itemStmt->execute([$orderItemId, (int)$order['id']]);
$item = $itemStmt->fetch();
if (!$item) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$path = (string)($item['file_path'] ?? '');
if ($path === '') {
    http_response_code(404);
    echo 'File not available';
    exit;
}

$resolved = $path;
if (!is_file($resolved)) {
    $candidate = BASE_PATH . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    $resolved = $candidate;
}
if (!is_file($resolved)) {
    http_response_code(404);
    echo 'File not available';
    exit;
}

$real = realpath($resolved) ?: $resolved;
$storageReal = realpath(STORAGE_DIR) ?: STORAGE_DIR;
if (strpos($real, $storageReal) !== 0) {
    http_response_code(403);
    echo 'Not authorized';
    exit;
}

$filename = basename($resolved);
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
header('Content-Length: ' . (string)filesize($resolved));
readfile($resolved);
exit;

