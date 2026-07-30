<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

header('Content-Type: application/json');
csrf_require();

$raw = file_get_contents('php://input') ?: '';
$data = json_decode($raw, true);
if (!is_array($data)) $data = [];

$ebookId = (int)($data['ebook_id'] ?? 0);
$qty = (int)($data['qty'] ?? 1);
if ($ebookId <= 0) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Invalid ebook_id']);
    exit;
}

cart_add($ebookId, max(1, $qty));
$cart = cart_details($pdo);
echo json_encode(['ok' => true, 'cart' => $cart]);

