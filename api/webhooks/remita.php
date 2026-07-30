<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

/** @var PDO $pdo */
/** @var array $config */

$rawBody = (string)file_get_contents('php://input');
header('Content-Type: application/json');
$headers = array_merge($_SERVER, function_exists('getallheaders') ? (getallheaders() ?: []) : []);

remita_log($config, 'webhook received bytes=' . strlen($rawBody));

if (!remita_verify_webhook_secret($config, $headers, $rawBody)) {
    remita_log($config, 'webhook signature FAILED');
    http_response_code(401);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    // Some Remita posts are form-encoded
    parse_str($rawBody, $parsed);
    $payload = is_array($parsed) ? $parsed : [];
}

$data = (isset($payload['data']) && is_array($payload['data'])) ? $payload['data'] : [];
$requestId = (string)($payload['requestId'] ?? $payload['request_id'] ?? $data['requestId'] ?? $data['request_id'] ?? '');
$mandateId = (string)($payload['mandateId'] ?? $payload['mandate_id'] ?? $data['mandateId'] ?? $data['mandate_id'] ?? '');
$txnRef = (string)($payload['transactionRef'] ?? $payload['transaction_ref'] ?? $payload['rrr'] ?? $data['transactionRef'] ?? $data['rrr'] ?? '');
$status = strtolower((string)($payload['status'] ?? $payload['statuscode'] ?? $payload['statusCode'] ?? $data['status'] ?? $data['statuscode'] ?? ''));
$eventId = (string)($payload['eventId'] ?? $payload['id'] ?? $data['eventId'] ?? '');
if ($eventId === '') {
    $eventId = hash('sha256', $rawBody !== '' ? $rawBody : (microtime(true) . $requestId));
}

try {
    $chk = $pdo->prepare('SELECT event_id FROM webhook_events WHERE event_id = ? LIMIT 1');
    $chk->execute(['remita:' . $eventId]);
    if ($chk->fetch()) {
        echo json_encode(['ok' => true, 'duplicate' => true]);
        exit;
    }
} catch (Throwable $e) {
    remita_log($config, 'idempotency error: ' . $e->getMessage());
}

$checkPayload = $payload;
if ($data !== []) {
    $checkPayload = array_merge($payload, $data);
}
$succeeded = remita_response_looks_succeeded($checkPayload)
    || in_array($status, ['00', '0', '01', 'success', 'successful', 'paid', 'completed'], true);
$failed = !$succeeded && (
    remita_response_looks_failed($checkPayload)
    || in_array($status, ['02', '12', '21', '22', '23', '25', '26', '30', '32', '99', 'failed', 'failure', 'declined', 'rejected'], true)
);

try {
    if ($requestId !== '' && $succeeded) {
        $ok = subscription_apply_debit_success($pdo, $requestId, $txnRef !== '' ? $txnRef : null);
        remita_log($config, 'webhook success apply request=' . $requestId . ' ok=' . ($ok ? '1' : '0'));
    } elseif ($requestId !== '' && $failed) {
        subscription_apply_debit_failure($pdo, $requestId, 'webhook status=' . $status);
        remita_log($config, 'webhook failure request=' . $requestId . ' status=' . $status);
    } else {
        remita_log($config, 'webhook ignored mandate=' . $mandateId . ' request=' . $requestId . ' status=' . $status);
    }

    try {
        $pdo->prepare('INSERT INTO webhook_events (event_id, event_type, provider) VALUES (?, ?, ?)')
            ->execute(['remita:' . $eventId, 'remita.debit', 'remita']);
    } catch (Throwable $e) {
        // provider column may be missing before migration — fall back
        try {
            $pdo->prepare('INSERT INTO webhook_events (event_id, event_type) VALUES (?, ?)')
                ->execute(['remita:' . $eventId, 'remita.debit']);
        } catch (Throwable $e2) {
            remita_log($config, 'webhook_events insert failed: ' . $e2->getMessage());
        }
    }
} catch (Throwable $e) {
    remita_log($config, 'webhook handler error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'handler failed']);
    exit;
}

echo json_encode(['ok' => true]);
