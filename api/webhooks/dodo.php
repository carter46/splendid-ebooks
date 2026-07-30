<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

/** @var PDO $pdo */
/** @var array $config */

$rawBody = (string)file_get_contents('php://input');
header('Content-Type: application/json');
$headers = array_merge($_SERVER, function_exists('getallheaders') ? (getallheaders() ?: []) : []);

dodo_log_webhook($config, 'received bytes=' . strlen($rawBody));

if (!dodo_verify_webhook($config, $rawBody, $headers)) {
    dodo_log_webhook($config, 'signature verification FAILED');
    http_response_code(401);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}

$parsed = dodo_parse_webhook_payload($rawBody);
$eventType = $parsed['type'];
$data = $parsed['data'];
$raw = $parsed['raw'] ?? [];

$eventId = '';
foreach (['webhook-id', 'HTTP_WEBHOOK_ID'] as $hk) {
    if (!empty($headers[$hk])) {
        $eventId = is_array($headers[$hk]) ? (string)$headers[$hk][0] : (string)$headers[$hk];
        break;
    }
}
if ($eventId === '' && isset($_SERVER['HTTP_WEBHOOK_ID'])) {
    $eventId = (string)$_SERVER['HTTP_WEBHOOK_ID'];
}
if ($eventId === '') {
    $eventId = hash('sha256', $rawBody);
}

try {
    $chk = $pdo->prepare('SELECT event_id FROM webhook_events WHERE event_id = ? LIMIT 1');
    $chk->execute([$eventId]);
    if ($chk->fetch()) {
        dodo_log_webhook($config, "duplicate event_id={$eventId} type={$eventType}");
        echo json_encode(['ok' => true, 'duplicate' => true]);
        exit;
    }
} catch (Throwable $e) {
    dodo_log_webhook($config, 'idempotency check error: ' . $e->getMessage());
}

try {
    if ($eventType === 'payment.succeeded') {
        $fields = dodo_extract_payment_fields($data);
        $order = dodo_find_order_for_payment($pdo, $fields);

        if (!$order) {
            dodo_log_webhook(
                $config,
                'payment.succeeded NO ORDER payment=' . $fields['payment_id']
                . ' session=' . $fields['checkout_session_id']
                . ' meta=' . json_encode($fields['metadata'])
            );
        } else {
            dodo_mark_order_paid($pdo, $order, $fields['payment_id'], $fields['customer_id']);
            dodo_log_webhook($config, 'payment.succeeded order_id=' . (int)$order['id'] . ' payment=' . $fields['payment_id']);
        }
    } elseif ($eventType === 'refund.succeeded') {
        $fields = dodo_extract_refund_fields($data);
        $paymentId = $fields['payment_id'];
        if ($paymentId !== '') {
            $st = $pdo->prepare("SELECT id FROM orders WHERE dodo_payment_id = ? LIMIT 1");
            $st->execute([$paymentId]);
            $order = $st->fetch();
            if ($order) {
                $pdo->prepare("UPDATE orders SET status = 'refunded' WHERE id = ?")->execute([(int)$order['id']]);
                dodo_log_webhook($config, 'refund.succeeded order_id=' . (int)$order['id']);
            } else {
                dodo_log_webhook($config, 'refund.succeeded NO ORDER payment=' . $paymentId);
            }
        }
    } else {
        dodo_log_webhook($config, 'ignored type=' . $eventType);
    }

    $pdo->prepare('INSERT INTO webhook_events (event_id, event_type) VALUES (?, ?)')->execute([$eventId, $eventType]);
} catch (Throwable $e) {
    dodo_log_webhook($config, 'handler error type=' . $eventType . ' ' . $e->getMessage());
}

echo json_encode(['ok' => true]);
