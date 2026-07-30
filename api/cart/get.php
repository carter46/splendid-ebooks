<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

header('Content-Type: application/json');

$cart = cart_details($pdo);
echo json_encode(['ok' => true, 'cart' => $cart]);

