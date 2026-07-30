<?php
declare(strict_types=1);

/**
 * Remita Direct Debit client (cURL, no SDK).
 * @see https://www.remita.net/developers/#/payment/recurring-payments
 */

function remita_config(array $config): array
{
    return $config['remita'] ?? [];
}

function remita_log(array $config, string $message): void
{
    $path = (string)(remita_config($config)['webhook_log'] ?? '');
    if ($path === '' && defined('REMITA_WEBHOOK_LOG')) {
        $path = (string)REMITA_WEBHOOK_LOG;
    }
    if ($path === '') {
        return;
    }
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents($path, '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function remita_api_base(array $config): string
{
    return rtrim((string)(remita_config($config)['api_base'] ?? 'https://remitademo.net'), '/');
}

function remita_mask_account(string $account): string
{
    $account = preg_replace('/\D+/', '', $account) ?? '';
    $len = strlen($account);
    if ($len <= 4) {
        return str_repeat('*', $len);
    }
    return substr($account, 0, 4) . str_repeat('*', max(0, $len - 6)) . substr($account, -2);
}

function remita_encrypt_account(array $config, string $account): string
{
    $key = (string)(remita_config($config)['pii_key'] ?? '');
    if ($key === '') {
        throw new RuntimeException('Remita PII key is not configured (Admin → Payments).');
    }
    $binKey = hash('sha256', $key, true);
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($account, 'aes-256-gcm', $binKey, OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) {
        throw new RuntimeException('Failed to encrypt account number.');
    }
    return base64_encode($iv . $tag . $cipher);
}

function remita_decrypt_account(array $config, string $encrypted): string
{
    $key = (string)(remita_config($config)['pii_key'] ?? '');
    if ($key === '' || $encrypted === '') {
        return '';
    }
    $raw = base64_decode($encrypted, true);
    if ($raw === false || strlen($raw) < 28) {
        return '';
    }
    $binKey = hash('sha256', $key, true);
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    $cipher = substr($raw, 28);
    $plain = openssl_decrypt($cipher, 'aes-256-gcm', $binKey, OPENSSL_RAW_DATA, $iv, $tag);
    return $plain === false ? '' : $plain;
}

/** Nigerian banks commonly used with Remita (code => name). */
function remita_bank_list(): array
{
    return [
        '044' => 'Access Bank',
        '023' => 'Citibank',
        '050' => 'Ecobank',
        '011' => 'First Bank',
        '214' => 'FCMB',
        '070' => 'Fidelity Bank',
        '058' => 'Guaranty Trust Bank',
        '030' => 'Heritage Bank',
        '301' => 'Jaiz Bank',
        '082' => 'Keystone Bank',
        '526' => 'Parallex Bank',
        '076' => 'Polaris Bank',
        '101' => 'Providus Bank',
        '221' => 'Stanbic IBTC',
        '068' => 'Standard Chartered',
        '232' => 'Sterling Bank',
        '100' => 'Suntrust Bank',
        '032' => 'Union Bank',
        '033' => 'United Bank for Africa',
        '215' => 'Unity Bank',
        '035' => 'Wema Bank',
        '057' => 'Zenith Bank',
    ];
}

/**
 * @return array{ok:bool,status:int,data:?array,raw:string,error:?string}
 */
function remita_request(array $config, string $method, string $path, ?array $jsonBody = null, array $extraHeaders = []): array
{
    $url = remita_api_base($config) . '/' . ltrim($path, '/');
    $ch = curl_init($url);
    if ($ch === false) {
        return ['ok' => false, 'status' => 0, 'data' => null, 'raw' => '', 'error' => 'curl_init failed'];
    }

    $headers = array_merge(['Content-Type: application/json', 'Accept: application/json'], $extraHeaders);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
    curl_setopt($ch, CURLOPT_TIMEOUT, 120);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($jsonBody !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($jsonBody, JSON_THROW_ON_ERROR));
    }

    $raw = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($raw === '' && $curlErr !== '') {
        return ['ok' => false, 'status' => $status, 'data' => null, 'raw' => '', 'error' => $curlErr];
    }

    // Remita sometimes wraps JSONP
    $clean = preg_replace('/^[^{\[]+/', '', $raw) ?? $raw;
    $clean = preg_replace('/[^}\]]+$/', '', $clean) ?? $clean;
    $data = null;
    try {
        $decoded = json_decode($clean !== '' ? $clean : $raw, true, 512, JSON_THROW_ON_ERROR);
        $data = is_array($decoded) ? $decoded : null;
    } catch (Throwable) {
        $data = null;
    }

    $ok = $status >= 200 && $status < 300;
    if ($data && isset($data['status']) && is_string($data['status'])) {
        // Remita business status codes (00 = success often)
        $code = (string)$data['status'];
        if (in_array($code, ['00', '0', '01'], true)) {
            $ok = true;
        }
    }

    $error = $ok ? null : (is_array($data)
        ? (string)($data['statusmessage'] ?? $data['message'] ?? $data['error'] ?? json_encode($data))
        : ($raw !== '' ? $raw : 'Remita request failed'));

    return ['ok' => $ok, 'status' => $status, 'data' => $data, 'raw' => $raw, 'error' => $error];
}

function remita_auth_headers(array $config, string $requestId, string $amountForHash = ''): array
{
    $r = remita_config($config);
    $merchantId = (string)$r['merchant_id'];
    $apiKey = (string)$r['api_key'];
    $apiToken = (string)($r['api_token'] ?? '');
    $serviceTypeId = (string)$r['service_type_id'];

    $headers = [
        'MERCHANT_ID: ' . $merchantId,
        'API_KEY: ' . $apiKey,
        'REQUEST_ID: ' . $requestId,
        'REQUEST_TS: ' . gmdate('Y-m-d\TH:i:s+000000'),
    ];

    if ($apiToken !== '') {
        $hash = hash('sha512', $apiKey . $requestId . $apiToken);
        $headers[] = 'API_DETAILS_HASH: ' . $hash;
    } elseif ($amountForHash !== '') {
        $hash = hash('sha512', $merchantId . $serviceTypeId . $requestId . $amountForHash . $apiKey);
        $headers[] = 'Authorization: remitaConsumerKey=' . $merchantId . ',remitaConsumerToken=' . $hash;
    }

    return $headers;
}

/**
 * @return array{mandate_id:string,request_id:string,raw:array}
 */
function remita_generate_mandate(array $config, array $payload): array
{
    $r = remita_config($config);
    $requestId = (string)($payload['request_id'] ?? ('MD' . bin2hex(random_bytes(8))));
    $amount = (string)$payload['amount']; // Naira major units as Remita expects string e.g. "5000"

    $body = [
        'merchantId' => (string)$r['merchant_id'],
        'serviceTypeId' => (string)$r['service_type_id'],
        'requestId' => $requestId,
        'hash' => hash('sha512', (string)$r['merchant_id'] . (string)$r['service_type_id'] . $requestId . $amount . (string)$r['api_key']),
        'payerName' => (string)$payload['payer_name'],
        'payerEmail' => (string)$payload['payer_email'],
        'payerPhone' => (string)$payload['payer_phone'],
        'payerBankCode' => (string)$payload['bank_code'],
        'payerAccount' => (string)$payload['account_number'],
        'amount' => $amount,
        'startDate' => (string)$payload['start_date'],
        'endDate' => (string)$payload['end_date'],
        'mandateType' => 'DD',
        'maxNoOfDebits' => (string)($payload['max_no_of_debits'] ?? '12'),
        'frequency' => (string)($payload['frequency'] ?? '1'),
    ];

    $headers = remita_auth_headers($config, $requestId, $amount);
    $res = remita_request($config, 'POST', '/remita/exapp/api/v1/send/api/echannelsvc/echannel/mandate/setup', $body, $headers);
    // Fallback legacy path
    if (!$res['ok']) {
        $res = remita_request($config, 'POST', '/remita/ecomm/mandate/setup.reg', $body, $headers);
    }
    if (!$res['ok'] || !is_array($res['data'])) {
        remita_log($config, 'mandate setup failed: ' . (string)$res['error']);
        throw new RuntimeException('Remita mandate setup failed: ' . (string)$res['error']);
    }

    $data = $res['data'];
    $mandateId = (string)($data['mandateId'] ?? $data['mandateid'] ?? $data['mandate_id'] ?? '');
    if ($mandateId === '') {
        remita_log($config, 'mandate setup missing id raw=' . substr($res['raw'], 0, 500));
        throw new RuntimeException('Remita mandate setup returned no mandateId.');
    }

    remita_log($config, 'mandate created id=' . $mandateId . ' request=' . $requestId);
    return ['mandate_id' => $mandateId, 'request_id' => $requestId, 'raw' => $data];
}

function remita_print_mandate_url(array $config, string $mandateId, string $requestId): string
{
    $r = remita_config($config);
    $merchantId = (string)$r['merchant_id'];
    $apiKey = (string)$r['api_key'];
    $hash = hash('sha512', $merchantId . $apiKey . $requestId);
    return remita_api_base($config) . '/remita/ecomm/mandate/form/' . rawurlencode($merchantId) . '/' . rawurlencode($mandateId) . '/' . $hash . '/print.reg';
}

/**
 * @return array{remita_trans_ref:string,raw:array}
 */
function remita_request_otp(array $config, string $mandateId, string $requestId): array
{
    $body = [
        'mandateId' => $mandateId,
        'requestId' => $requestId,
    ];
    $headers = remita_auth_headers($config, $requestId);
    $res = remita_request(
        $config,
        'POST',
        '/remita/exapp/api/v1/send/api/echannelsvc/echannel/mandate/requestAuthorization',
        $body,
        $headers
    );
    if (!$res['ok'] || !is_array($res['data'])) {
        remita_log($config, 'otp request failed: ' . (string)$res['error']);
        throw new RuntimeException('Remita OTP request failed: ' . (string)$res['error']);
    }
    $ref = (string)($res['data']['remitaTransRef'] ?? $res['data']['remitaTransRef '] ?? $res['data']['transactionRef'] ?? '');
    if ($ref === '') {
        remita_log($config, 'otp request missing remitaTransRef raw=' . substr($res['raw'] ?? '', 0, 500));
        throw new RuntimeException('Remita OTP request returned no transaction reference.');
    }
    remita_log($config, 'otp requested mandate=' . $mandateId . ' ref=' . $ref);
    return ['remita_trans_ref' => $ref, 'raw' => $res['data']];
}

function remita_validate_otp(array $config, string $remitaTransRef, string $otp, string $card): array
{
    $requestId = 'OTP' . bin2hex(random_bytes(6));
    $body = [
        'remitaTransRef' => $remitaTransRef,
        'authParams' => [
            ['param1' => 'OTP', 'value' => $otp],
            ['param2' => 'CARD', 'value' => $card],
        ],
    ];
    $headers = remita_auth_headers($config, $requestId);
    $res = remita_request(
        $config,
        'POST',
        '/remita/exapp/api/v1/send/api/echannelsvc/echannel/mandate/validateAuthorization',
        $body,
        $headers
    );
    if (!$res['ok']) {
        remita_log($config, 'otp validate failed: ' . (string)$res['error']);
        throw new RuntimeException('Remita OTP validation failed: ' . (string)$res['error']);
    }
    remita_log($config, 'otp validated ref=' . $remitaTransRef);
    return is_array($res['data']) ? $res['data'] : [];
}

function remita_mandate_status(array $config, string $mandateId, string $requestId): array
{
    $headers = remita_auth_headers($config, $requestId);
    $path = '/remita/exapp/api/v1/send/api/echannelsvc/' . rawurlencode((string)remita_config($config)['merchant_id'])
        . '/' . rawurlencode($requestId) . '/' . hash('sha512', (string)remita_config($config)['api_key'] . (string)remita_config($config)['merchant_id'] . $requestId)
        . '/mandate/status.reg';
    $res = remita_request($config, 'GET', $path, null, $headers);
    return is_array($res['data']) ? $res['data'] : ['ok' => $res['ok'], 'raw' => $res['raw']];
}

/**
 * Send debit. Includes funding account when remita.debit_include_account is true (default; verify vs docs).
 * @return array{request_id:string,raw:array}
 */
function remita_send_debit(
    array $config,
    string $mandateId,
    string $amountNaira,
    string $requestId,
    string $fundingAccount = '',
    string $fundingBankCode = ''
): array {
    $r = remita_config($config);
    $includeAccount = !empty($r['debit_include_account']);

    $body = [
        'merchantId' => (string)$r['merchant_id'],
        'serviceTypeId' => (string)$r['service_type_id'],
        'hash' => hash('sha512', (string)$r['merchant_id'] . (string)$r['service_type_id'] . $requestId . $amountNaira . (string)$r['api_key']),
        'requestId' => $requestId,
        'totalAmount' => $amountNaira,
        'mandateId' => $mandateId,
    ];
    if ($includeAccount) {
        $body['fundingAccount'] = $fundingAccount;
        $body['fundingBankCode'] = $fundingBankCode;
    }

    $headers = remita_auth_headers($config, $requestId, $amountNaira);
    $res = remita_request(
        $config,
        'POST',
        '/remita/exapp/api/v1/send/api/echannelsvc/echannel/mandate/payment/send',
        $body,
        $headers
    );
    if (!$res['ok']) {
        remita_log($config, 'send debit failed request=' . $requestId . ' err=' . (string)$res['error']);
        throw new RuntimeException('Remita send debit failed: ' . (string)$res['error']);
    }
    remita_log($config, 'send debit accepted request=' . $requestId . ' mandate=' . $mandateId);
    return ['request_id' => $requestId, 'raw' => is_array($res['data']) ? $res['data'] : []];
}

function remita_debit_status(array $config, string $mandateId, string $requestId): array
{
    $r = remita_config($config);
    $hash = hash('sha512', (string)$r['merchant_id'] . (string)$r['api_key'] . $requestId);
    $path = '/remita/exapp/api/v1/send/api/echannelsvc/' . rawurlencode((string)$r['merchant_id'])
        . '/' . rawurlencode($requestId) . '/' . $hash . '/payment/status.reg';
    $headers = remita_auth_headers($config, $requestId);
    $res = remita_request($config, 'GET', $path, null, $headers);
    remita_log($config, 'debit status request=' . $requestId . ' ok=' . ($res['ok'] ? '1' : '0'));
    return [
        'ok' => $res['ok'],
        'data' => $res['data'],
        'succeeded' => remita_response_looks_succeeded($res['data']),
    ];
}

function remita_response_looks_succeeded(?array $data): bool
{
    if (!is_array($data)) {
        return false;
    }
    $status = strtolower((string)($data['status'] ?? $data['statuscode'] ?? $data['statusCode'] ?? ''));
    $msg = strtolower((string)($data['statusmessage'] ?? $data['message'] ?? ''));
    if (in_array($status, ['00', '0', '01', 'success', 'successful', 'completed'], true)) {
        return true;
    }
    return str_contains($msg, 'success') || str_contains($msg, 'approved');
}

function remita_response_looks_failed(?array $data): bool
{
    if (!is_array($data)) {
        return false;
    }
    if (remita_response_looks_succeeded($data)) {
        return false;
    }
    $status = strtolower((string)($data['status'] ?? $data['statuscode'] ?? $data['statusCode'] ?? ''));
    $msg = strtolower((string)($data['statusmessage'] ?? $data['message'] ?? ''));
    if ($status === '') {
        return false;
    }
    // Known Remita failure / reject codes (anything non-success once a status exists)
    if (in_array($status, ['02', '12', '21', '22', '23', '25', '26', '30', '32', '99', 'failed', 'failure', 'declined', 'rejected'], true)) {
        return true;
    }
    return str_contains($msg, 'fail') || str_contains($msg, 'declin') || str_contains($msg, 'reject') || str_contains($msg, 'invalid');
}

function remita_cancel_debit(array $config, string $mandateId, string $requestId, string $transactionRef = ''): array
{
    $body = [
        'mandateId' => $mandateId,
        'requestId' => $requestId,
        'transactionRef' => $transactionRef,
    ];
    $headers = remita_auth_headers($config, $requestId);
    $res = remita_request(
        $config,
        'POST',
        '/remita/exapp/api/v1/send/api/echannelsvc/echannel/mandate/payment/stop',
        $body,
        $headers
    );
    return is_array($res['data']) ? $res['data'] : [];
}

function remita_stop_mandate(array $config, string $mandateId, string $requestId): array
{
    $r = remita_config($config);
    $body = [
        'merchantId' => (string)$r['merchant_id'],
        'mandateId' => $mandateId,
        'requestId' => $requestId,
        'hash' => hash('sha512', (string)$r['api_key'] . (string)$r['merchant_id'] . $requestId),
    ];
    $headers = remita_auth_headers($config, $requestId);
    $res = remita_request(
        $config,
        'POST',
        '/remita/exapp/api/v1/send/api/echannelsvc/echannel/mandate/stop',
        $body,
        $headers
    );
    remita_log($config, 'stop mandate id=' . $mandateId . ' ok=' . ($res['ok'] ? '1' : '0'));
    return is_array($res['data']) ? $res['data'] : [];
}

function remita_kobo_to_naira_string(int $kobo): string
{
    return number_format($kobo / 100, 2, '.', '');
}

function remita_verify_webhook_secret(array $config, array $headers, string $rawBody): bool
{
    $secret = trim((string)(remita_config($config)['webhook_secret'] ?? ''));
    if ($secret === '') {
        // If no secret configured, accept but log (merchant may use IP allowlist only)
        remita_log($config, 'webhook accepted without secret (configure remita_webhook_secret)');
        return true;
    }
    $normalized = [];
    foreach ($headers as $k => $v) {
        $normalized[strtoupper(str_replace('-', '_', (string)$k))] = $v;
    }
    $provided = '';
    foreach ([
        'HTTP_X_REMITA_SIGNATURE',
        'X_REMITA_SIGNATURE',
        'HTTP_REMITA_SIGNATURE',
        'REMITA_SIGNATURE',
        'HTTP_X_SIGNATURE',
        'X_SIGNATURE',
        'WEBHOOK_SIGNATURE',
    ] as $k) {
        if (!empty($normalized[$k])) {
            $provided = is_array($normalized[$k]) ? (string)$normalized[$k][0] : (string)$normalized[$k];
            break;
        }
    }
    if ($provided === '') {
        return false;
    }
    $expected = hash_hmac('sha512', $rawBody, $secret);
    return hash_equals($expected, $provided) || hash_equals($secret, $provided);
}
