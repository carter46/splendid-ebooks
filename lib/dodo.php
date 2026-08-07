<?php
declare(strict_types=1);

/**
 * Dodo Payments API client (cURL, no SDK).
 * @see https://docs.dodopayments.com/
 */

function dodo_config(array $config): array
{
    return $config['dodo'] ?? [];
}

function dodo_api_base(array $config): string
{
    $d = dodo_config($config);
    return rtrim((string)($d['api_base'] ?? 'https://test.dodopayments.com'), '/');
}

function dodo_api_key(array $config): string
{
    return trim((string)(dodo_config($config)['api_key'] ?? ''));
}

function dodo_return_base(array $config): string
{
    $d = dodo_config($config);
    $base = trim((string)($d['return_url_base'] ?? ''));
    if ($base === '') {
        $base = defined('SITE_URL') ? (string)SITE_URL : '';
    }
    return rtrim($base, '/');
}

function dodo_log_webhook(array $config, string $message): void
{
    $path = (string)(dodo_config($config)['webhook_log'] ?? '');
    if ($path === '' && defined('DODO_WEBHOOK_LOG')) {
        $path = (string)DODO_WEBHOOK_LOG;
    }
    if ($path === '') {
        return;
    }
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
}

/**
 * @return array{ok:bool,status:int,data:?array,raw:string,error:?string}
 */
function dodo_request(array $config, string $method, string $path, ?array $jsonBody = null, ?array $multipart = null): array
{
    $apiKey = dodo_api_key($config);
    if ($apiKey === '') {
        return ['ok' => false, 'status' => 0, 'data' => null, 'raw' => '', 'error' => 'DODO_API_KEY is not configured'];
    }

    $url = dodo_api_base($config) . '/' . ltrim($path, '/');
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'raw' => '', 'error' => 'curl_init failed'];
    }

    $headers = ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'];
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);

    if ($multipart !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart);
    } elseif ($jsonBody !== null) {
        $payload = json_encode($jsonBody, JSON_THROW_ON_ERROR);
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $raw = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($raw === '' && $curlErr !== '') {
        return ['ok' => false, 'status' => $status, 'data' => null, 'raw' => '', 'error' => $curlErr];
    }

    $data = null;
    if ($raw !== '') {
        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            $data = is_array($decoded) ? $decoded : null;
        } catch (Throwable) {
            $data = null;
        }
    }

    $ok = $status >= 200 && $status < 300;
    $error = $ok ? null : (is_array($data) ? (string)($data['message'] ?? $data['error'] ?? json_encode($data)) : $raw);

    return ['ok' => $ok, 'status' => $status, 'data' => $data, 'raw' => $raw, 'error' => $error];
}

function dodo_id_from_response(?array $data, string ...$keys): ?string
{
    if (!is_array($data)) {
        return null;
    }
    foreach ($keys as $k) {
        if (!empty($data[$k]) && is_string($data[$k])) {
            return $data[$k];
        }
    }
    return null;
}

function dodo_resolve_ebook_file_path(string $filePath): ?string
{
    if ($filePath === '') {
        return null;
    }
    if (is_file($filePath)) {
        return $filePath;
    }
    $base = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__);
    $candidate = $base . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $filePath), DIRECTORY_SEPARATOR);
    return is_file($candidate) ? $candidate : null;
}

function dodo_create_product(array $config, array $ebook): array
{
    $currency = strtoupper((string)($ebook['currency'] ?? 'USD'));
    $priceCents = (int)($ebook['price_cents'] ?? 0);

    $body = [
        'name' => (string)($ebook['title'] ?? 'eBook'),
        'description' => (string)($ebook['description'] ?? ''),
        'tax_category' => 'digital_products',
        'price' => [
            'type' => 'one_time_price',
            'currency' => $currency,
            'price' => $priceCents,
            'discount' => 0,
            'purchasing_power_parity' => false,
        ],
    ];

    $res = dodo_request($config, 'POST', '/products', $body);
    if (!$res['ok']) {
        throw new RuntimeException('Create product failed: ' . (string)$res['error']);
    }
    $id = dodo_id_from_response($res['data'], 'product_id', 'id');
    if ($id === null) {
        throw new RuntimeException('Create product: missing product id in response');
    }
    return ['product_id' => $id, 'response' => $res['data']];
}

function dodo_create_digital_entitlement(array $config, string $name, string $instructions = ''): array
{
    $integrationConfig = ['digital_file_ids' => []];
    if ($instructions !== '') {
        $integrationConfig['instructions'] = $instructions;
    }

    $body = [
        'name' => $name,
        'integration_type' => 'digital_files',
        'integration_config' => $integrationConfig,
    ];

    $res = dodo_request($config, 'POST', '/entitlements', $body);
    if (!$res['ok']) {
        throw new RuntimeException('Create entitlement failed: ' . (string)$res['error']);
    }
    $id = dodo_id_from_response($res['data'], 'id');
    if ($id === null) {
        throw new RuntimeException('Create entitlement: missing id in response');
    }
    return ['entitlement_id' => $id, 'response' => $res['data']];
}

function dodo_upload_entitlement_file(array $config, string $entitlementId, string $absoluteFilePath): void
{
    $filename = basename($absoluteFilePath);
    $mime = mime_content_type($absoluteFilePath) ?: 'application/octet-stream';
    $multipart = [
        'file' => new CURLFile($absoluteFilePath, $mime, $filename),
        'filename' => $filename,
    ];

    $res = dodo_request($config, 'POST', '/entitlements/' . rawurlencode($entitlementId) . '/files', null, $multipart);
    if (!$res['ok']) {
        throw new RuntimeException('Upload file failed: ' . (string)$res['error']);
    }
}

function dodo_attach_entitlement_to_product(array $config, string $productId, string $entitlementId): void
{
    $body = [
        'entitlements' => [
            ['entitlement_id' => $entitlementId],
        ],
    ];
    $res = dodo_request($config, 'PATCH', '/products/' . rawurlencode($productId), $body);
    if (!$res['ok']) {
        throw new RuntimeException('Attach entitlement to product failed: ' . (string)$res['error']);
    }
}

function dodo_get_product(array $config, string $productId): ?array
{
    $res = dodo_request($config, 'GET', '/products/' . rawurlencode($productId));
    if (!$res['ok'] || !is_array($res['data'])) {
        return null;
    }
    return $res['data'];
}

/** Confirm Digital Files entitlement is linked on the Dodo product (required for delivery flow). */
function dodo_product_has_entitlement(?array $product, string $entitlementId): bool
{
    if (!is_array($product) || $entitlementId === '') {
        return false;
    }
    $attached = $product['entitlements'] ?? [];
    if (!is_array($attached)) {
        return false;
    }
    foreach ($attached as $row) {
        if (!is_array($row)) {
            continue;
        }
        $id = (string)($row['entitlement_id'] ?? $row['id'] ?? '');
        if ($id === $entitlementId) {
            return true;
        }
    }
    return false;
}

function dodo_update_product_price(array $config, string $productId, array $ebook): void
{
    $currency = strtoupper((string)($ebook['currency'] ?? 'USD'));
    $priceCents = (int)($ebook['price_cents'] ?? 0);
    $body = [
        'price' => [
            'type' => 'one_time_price',
            'currency' => $currency,
            'price' => $priceCents,
            'discount' => 0,
            'purchasing_power_parity' => false,
        ],
    ];
    $res = dodo_request($config, 'PATCH', '/products/' . rawurlencode($productId), $body);
    if (!$res['ok']) {
        throw new RuntimeException('Update product price failed: ' . (string)$res['error']);
    }
}

/**
 * Full sync: product + entitlement + file upload + attach.
 * Recreates product/entitlement when stored IDs are missing from the current Dodo account/env.
 * @return array{success:bool,message:string,product_id?:string,entitlement_id?:string}
 */
function dodo_sync_ebook(PDO $pdo, array $config, int $ebookId, bool $fileOnly = false): array
{
    $stmt = $pdo->prepare('SELECT * FROM ebooks WHERE id = ? LIMIT 1');
    $stmt->execute([$ebookId]);
    $ebook = $stmt->fetch();
    if (!$ebook) {
        return ['success' => false, 'message' => 'eBook not found'];
    }

    $productId = trim((string)($ebook['dodo_product_id'] ?? ''));
    $entitlementId = trim((string)($ebook['dodo_entitlement_id'] ?? ''));
    $manualIds = ($productId !== '' && $entitlementId !== '');
    $recreated = false;

    try {
        if (!$fileOnly) {
            // Stale IDs after switching test/live or API key — verify product exists
            if ($productId !== '') {
                $existing = dodo_get_product($config, $productId);
                if ($existing === null) {
                    dodo_log_webhook($config, 'sync: product missing in Dodo env, recreating old_id=' . $productId);
                    $productId = '';
                    $entitlementId = '';
                    $manualIds = false;
                    $recreated = true;
                }
            }

            if ($productId === '') {
                $created = dodo_create_product($config, $ebook);
                $productId = $created['product_id'];
                $recreated = true;
            } else {
                try {
                    dodo_update_product_price($config, $productId, $ebook);
                } catch (Throwable $e) {
                    if (stripos($e->getMessage(), 'does not exist') !== false
                        || stripos($e->getMessage(), 'not found') !== false
                        || stripos($e->getMessage(), '404') !== false) {
                        dodo_log_webhook($config, 'sync: update failed for missing product, recreating id=' . $productId);
                        $created = dodo_create_product($config, $ebook);
                        $productId = $created['product_id'];
                        $entitlementId = '';
                        $manualIds = false;
                        $recreated = true;
                    } else {
                        throw $e;
                    }
                }
            }

            if ($entitlementId === '') {
                $title = (string)($ebook['title'] ?? 'eBook');
                $createdEnt = dodo_create_digital_entitlement(
                    $config,
                    $title . ' — Digital Files',
                    'Download your ebook from this order page or the email we sent after payment.'
                );
                $entitlementId = $createdEnt['entitlement_id'];
                $recreated = true;
            }
        }

        if ($productId === '' || $entitlementId === '') {
            throw new RuntimeException('Product ID and Entitlement ID are required before file sync');
        }

        $filePath = dodo_resolve_ebook_file_path((string)($ebook['file_path'] ?? ''));
        if ($filePath === null) {
            throw new RuntimeException('No local ebook file uploaded. Upload a file locally first, then sync.');
        }

        try {
            dodo_upload_entitlement_file($config, $entitlementId, $filePath);
        } catch (Throwable $e) {
            // Entitlement from old Dodo account/env
            if (stripos($e->getMessage(), 'does not exist') !== false
                || stripos($e->getMessage(), 'not found') !== false
                || stripos($e->getMessage(), '404') !== false
                || stripos($e->getMessage(), 'Unauthorized') !== false) {
                dodo_log_webhook($config, 'sync: entitlement missing, recreating old_id=' . $entitlementId);
                $title = (string)($ebook['title'] ?? 'eBook');
                $createdEnt = dodo_create_digital_entitlement(
                    $config,
                    $title . ' — Digital Files',
                    'Download your ebook from this order page or the email we sent after payment.'
                );
                $entitlementId = $createdEnt['entitlement_id'];
                $manualIds = false;
                $recreated = true;
                dodo_upload_entitlement_file($config, $entitlementId, $filePath);
            } else {
                throw $e;
            }
        }

        if (!$fileOnly) {
            dodo_attach_entitlement_to_product($config, $productId, $entitlementId);
            $productCheck = dodo_get_product($config, $productId);
            if (!dodo_product_has_entitlement($productCheck, $entitlementId)) {
                throw new RuntimeException(
                    'Product saved but Digital Files entitlement may not be attached in Dodo. '
                    . 'Open the product in Dodo Dashboard → Advanced → Entitlements and attach entitlement '
                    . $entitlementId . ', then set status to manual here.'
                );
            }
        }

        $syncStatus = $manualIds ? 'manual' : 'synced';
        $upd = $pdo->prepare(
            'UPDATE ebooks SET dodo_product_id = ?, dodo_entitlement_id = ?, dodo_sync_status = ?, dodo_sync_error = NULL, dodo_synced_at = NOW() WHERE id = ?'
        );
        $upd->execute([$productId, $entitlementId, $syncStatus, $ebookId]);

        $msg = $fileOnly ? 'File re-synced to Dodo.' : 'Synced to Dodo successfully.';
        if ($recreated && !$fileOnly) {
            $msg = 'Synced to Dodo successfully (created new product for current Dodo account/environment).';
        }

        return [
            'success' => true,
            'message' => $msg,
            'product_id' => $productId,
            'entitlement_id' => $entitlementId,
        ];
    } catch (Throwable $e) {
        $err = $e->getMessage();
        $pdo->prepare('UPDATE ebooks SET dodo_sync_status = ?, dodo_sync_error = ? WHERE id = ?')
            ->execute(['error', $err, $ebookId]);
        return ['success' => false, 'message' => $err];
    }
}

function dodo_save_manual_ids(PDO $pdo, int $ebookId, string $productId, string $entitlementId): void
{
    $status = ($productId !== '' && $entitlementId !== '') ? 'manual' : 'not_synced';
    $pdo->prepare(
        'UPDATE ebooks SET dodo_product_id = ?, dodo_entitlement_id = ?, dodo_sync_status = ? WHERE id = ?'
    )->execute([
        $productId !== '' ? $productId : null,
        $entitlementId !== '' ? $entitlementId : null,
        $status,
        $ebookId,
    ]);
}

/**
 * @return array{session_id:?string,checkout_url:?string}
 */
function dodo_create_checkout_session(
    array $config,
    array $productCart,
    string $customerName,
    string $customerEmail,
    string $returnUrl,
    string $cancelUrl,
    array $metadata
): array {
    $body = [
        'product_cart' => $productCart,
        'customer' => [
            'email' => $customerEmail,
            'name' => $customerName,
        ],
        'return_url' => $returnUrl,
        'cancel_url' => $cancelUrl,
        'metadata' => $metadata,
    ];

    $res = dodo_request($config, 'POST', '/checkouts', $body);
    if (!$res['ok'] || !is_array($res['data'])) {
        throw new RuntimeException('Create checkout session failed: ' . (string)$res['error']);
    }

    return [
        'session_id' => dodo_id_from_response($res['data'], 'session_id', 'id'),
        'checkout_url' => isset($res['data']['checkout_url']) ? (string)$res['data']['checkout_url'] : null,
    ];
}

/**
 * List grants and extract download files for an entitlement + customer.
 * @return list<array{filename:string,download_url:string,expires_in:?int}>
 */
function dodo_list_download_files(array $config, string $entitlementId, string $customerId): array
{
    $path = '/entitlements/' . rawurlencode($entitlementId) . '/grants?customer_id=' . rawurlencode($customerId);
    $res = dodo_request($config, 'GET', $path);
    if (!$res['ok'] || !is_array($res['data'])) {
        return [];
    }

    $items = $res['data']['items'] ?? $res['data']['data'] ?? $res['data'];
    if (!is_array($items)) {
        return [];
    }

    $files = [];
    foreach ($items as $grant) {
        if (!is_array($grant)) {
            continue;
        }
        $delivery = $grant['digital_product_delivery'] ?? $grant['digital_files'] ?? null;
        if (!is_array($delivery)) {
            continue;
        }
        $grantFiles = $delivery['files'] ?? [];
        if (!is_array($grantFiles)) {
            continue;
        }
        foreach ($grantFiles as $f) {
            if (!is_array($f) || empty($f['download_url'])) {
                continue;
            }
            $files[] = [
                'filename' => (string)($f['filename'] ?? 'download'),
                'download_url' => (string)$f['download_url'],
                'expires_in' => isset($f['expires_in']) ? (int)$f['expires_in'] : null,
            ];
        }
    }

    return $files;
}

function dodo_customer_portal_url(array $config): string
{
    $base = dodo_api_base($config);
    if (str_contains($base, 'test.')) {
        return 'https://app.dodopayments.com/';
    }
    return 'https://app.dodopayments.com/';
}

function dodo_verify_webhook(array $config, string $rawBody, array $serverHeaders): bool
{
    $secret = trim((string)(dodo_config($config)['webhook_secret'] ?? ''));
    if ($secret === '') {
        return false;
    }

    $getHeader = static function (array $headers, string $name): string {
        $nameLower = strtolower($name);
        foreach ($headers as $k => $v) {
            if (strtolower((string)$k) === $nameLower) {
                return is_array($v) ? (string)($v[0] ?? '') : (string)$v;
            }
        }
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        if (!empty($headers[$serverKey])) {
            return (string)$headers[$serverKey];
        }
        if (isset($_SERVER[$serverKey])) {
            return (string)$_SERVER[$serverKey];
        }
        return '';
    };

    $msgId = $getHeader($serverHeaders, 'webhook-id');
    $timestamp = $getHeader($serverHeaders, 'webhook-timestamp');
    $sigHeader = $getHeader($serverHeaders, 'webhook-signature');

    if ($msgId === '' || $timestamp === '' || $sigHeader === '') {
        return false;
    }

  // Reject stale timestamps (> 5 min)
    if (abs(time() - (int)$timestamp) > 300) {
        return false;
    }

    $signedContent = $msgId . '.' . $timestamp . '.' . $rawBody;

    $secretKey = $secret;
    if (str_starts_with($secret, 'whsec_')) {
        $decoded = base64_decode(substr($secret, 6), true);
        if ($decoded !== false) {
            $secretKey = $decoded;
        }
    }

    $expected = base64_encode(hash_hmac('sha256', $signedContent, $secretKey, true));

    foreach (explode(' ', $sigHeader) as $part) {
        $part = trim($part);
        if ($part === '') {
            continue;
        }
        if (str_contains($part, ',')) {
            [, $sig] = explode(',', $part, 2);
        } else {
            $sig = $part;
        }
        $sig = trim($sig);
        if (hash_equals($expected, $sig)) {
            return true;
        }
    }

    return false;
}

function dodo_normalize_event_data(array $data): array
{
    if (isset($data['object']) && is_array($data['object'])) {
        return $data['object'];
    }
    return $data;
}

function dodo_get_payment(array $config, string $paymentId): ?array
{
    $paymentId = trim($paymentId);
    if ($paymentId === '') {
        return null;
    }
    $res = dodo_request($config, 'GET', '/payments/' . rawurlencode($paymentId));
    if (!$res['ok'] || !is_array($res['data'])) {
        return null;
    }
    return $res['data'];
}

function dodo_get_checkout_session(array $config, string $sessionId): ?array
{
    $sessionId = trim($sessionId);
    if ($sessionId === '') {
        return null;
    }
    $res = dodo_request($config, 'GET', '/checkouts/' . rawurlencode($sessionId));
    if (!$res['ok'] || !is_array($res['data'])) {
        return null;
    }
    return $res['data'];
}

function dodo_payment_is_succeeded(array $payment): bool
{
    $status = strtolower((string)($payment['status'] ?? $payment['payment_status'] ?? ''));
    return in_array($status, ['succeeded', 'success', 'paid'], true);
}

function dodo_extract_payment_fields(array $data): array
{
    $data = dodo_normalize_event_data($data);
    return [
        'payment_id' => (string)($data['payment_id'] ?? $data['id'] ?? ''),
        'customer_id' => (string)(
            $data['customer_id']
            ?? ($data['customer']['customer_id'] ?? null)
            ?? ($data['customer']['id'] ?? null)
            ?? ''
        ),
        'checkout_session_id' => (string)($data['checkout_session_id'] ?? $data['session_id'] ?? ''),
        'metadata' => is_array($data['metadata'] ?? null) ? $data['metadata'] : [],
    ];
}

function dodo_payment_matches_order(array $fields, array $order): bool
{
    $metadata = $fields['metadata'];
    $orderToken = (string)($metadata['order_token'] ?? '');
    if ($orderToken !== '' && hash_equals((string)$order['order_token'], $orderToken)) {
        return true;
    }
    $orderId = (int)($metadata['order_id'] ?? 0);
    if ($orderId > 0 && $orderId === (int)$order['id']) {
        return true;
    }
    $sessionId = trim($fields['checkout_session_id']);
    $orderSession = trim((string)($order['dodo_checkout_session_id'] ?? ''));
    if ($sessionId !== '' && $orderSession !== '' && hash_equals($orderSession, $sessionId)) {
        return true;
    }
    $paymentId = trim($fields['payment_id']);
    $orderPayment = trim((string)($order['dodo_payment_id'] ?? ''));
    if ($paymentId !== '' && $orderPayment !== '' && hash_equals($orderPayment, $paymentId)) {
        return true;
    }
    return false;
}

function dodo_find_order_for_payment(PDO $pdo, array $fields): ?array
{
    $metadata = $fields['metadata'];
    $orderToken = (string)($metadata['order_token'] ?? '');
    $orderId = (int)($metadata['order_id'] ?? 0);

    if ($orderToken !== '') {
        $st = $pdo->prepare('SELECT * FROM orders WHERE order_token = ? LIMIT 1');
        $st->execute([$orderToken]);
        $order = $st->fetch();
        if ($order) {
            return $order;
        }
    }
    if ($orderId > 0) {
        $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
        $st->execute([$orderId]);
        $order = $st->fetch();
        if ($order) {
            return $order;
        }
    }
    if ($fields['checkout_session_id'] !== '') {
        $st = $pdo->prepare('SELECT * FROM orders WHERE dodo_checkout_session_id = ? LIMIT 1');
        $st->execute([$fields['checkout_session_id']]);
        $order = $st->fetch();
        if ($order) {
            return $order;
        }
    }
    if ($fields['payment_id'] !== '') {
        $st = $pdo->prepare('SELECT * FROM orders WHERE dodo_payment_id = ? LIMIT 1');
        $st->execute([$fields['payment_id']]);
        $order = $st->fetch();
        if ($order) {
            return $order;
        }
    }
    return null;
}

function dodo_mark_order_paid(PDO $pdo, array $order, string $paymentId, string $customerId): void
{
    if ((string)$order['status'] === 'paid') {
        return;
    }
    $pdo->prepare(
        "UPDATE orders SET status = 'paid', paid_at = NOW(), dodo_payment_id = ?, dodo_customer_id = ? WHERE id = ?"
    )->execute([
        $paymentId !== '' ? $paymentId : null,
        $customerId !== '' ? $customerId : null,
        (int)$order['id'],
    ]);
}

/**
 * Confirm payment when customer returns from Dodo checkout (fallback if webhook is delayed).
 */
function dodo_confirm_order_from_return(PDO $pdo, array $config, array $order): array
{
    if ((string)$order['status'] === 'paid') {
        return $order;
    }

    $returnStatus = strtolower(trim((string)($_GET['status'] ?? '')));
    $returnPaymentId = trim((string)($_GET['payment_id'] ?? ''));
    if ($returnStatus !== 'succeeded' && $returnPaymentId === '') {
        return $order;
    }

    $paymentId = $returnPaymentId;
    if ($paymentId === '') {
        $sessionId = trim((string)($order['dodo_checkout_session_id'] ?? ''));
        if ($sessionId !== '') {
            $session = dodo_get_checkout_session($config, $sessionId);
            if (is_array($session)) {
                $paymentId = trim((string)($session['payment_id'] ?? ''));
                if ($returnStatus === '') {
                    $returnStatus = strtolower((string)($session['payment_status'] ?? ''));
                }
            }
        }
    }

    if ($paymentId === '') {
        return $order;
    }

    $payment = dodo_get_payment($config, $paymentId);
    if (!is_array($payment) || !dodo_payment_is_succeeded($payment)) {
        dodo_log_webhook(
            $config,
            'return confirm pending payment=' . $paymentId . ' order=' . (int)$order['id'] . ' status=' . $returnStatus
        );
        return $order;
    }

    $fields = dodo_extract_payment_fields($payment);
    if ($fields['payment_id'] === '') {
        $fields['payment_id'] = $paymentId;
    }
    if (!dodo_payment_matches_order($fields, $order)) {
        dodo_log_webhook($config, 'return confirm mismatch payment=' . $paymentId . ' order=' . (int)$order['id']);
        return $order;
    }

    dodo_mark_order_paid($pdo, $order, $fields['payment_id'], $fields['customer_id']);
    dodo_log_webhook($config, 'return confirm paid order_id=' . (int)$order['id'] . ' payment=' . $fields['payment_id']);

    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $st->execute([(int)$order['id']]);
    return $st->fetch() ?: $order;
}

/**
 * Parse webhook JSON into normalized fields.
 * @return array{type:string,data:array}
 */
function dodo_parse_webhook_payload(string $rawBody): array
{
    $payload = json_decode($rawBody, true);
    if (!is_array($payload)) {
        return ['type' => '', 'data' => []];
    }
    $type = (string)($payload['type'] ?? '');
    $data = $payload['data'] ?? $payload;
    if (!is_array($data)) {
        $data = [];
    }
    $data = dodo_normalize_event_data($data);
    return ['type' => $type, 'data' => $data, 'raw' => $payload];
}

function dodo_extract_refund_fields(array $data): array
{
    $data = dodo_normalize_event_data($data);
    return [
        'payment_id' => (string)($data['payment_id'] ?? $data['original_payment_id'] ?? ''),
        'refund_id' => (string)($data['refund_id'] ?? $data['id'] ?? ''),
    ];
}

function dodo_ebook_is_purchasable(array $ebook): bool
{
    $productId = trim((string)($ebook['dodo_product_id'] ?? ''));
    $status = (string)($ebook['dodo_sync_status'] ?? 'not_synced');
    if ($productId === '') {
        return false;
    }
    return in_array($status, ['synced', 'manual'], true);
}
