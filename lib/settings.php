<?php
declare(strict_types=1);

function settings_get(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = ? LIMIT 1");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? (string)($row['value'] ?? $default) : $default;
}

function settings_set(PDO $pdo, string $key, ?string $value): void
{
    $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
    $stmt->execute([$key, $value]);
}

function settings_apply_to_config(PDO $pdo, array &$config): void
{
    $siteName = settings_get($pdo, 'site_name', (string)($config['site']['name'] ?? ''));
    if ($siteName !== '') {
        $config['site']['name'] = $siteName;
    }

    $config['site']['logo_path'] = settings_get($pdo, 'logo_path', '');
    $config['site']['favicon_path'] = settings_get($pdo, 'favicon_path', '');

    // Dodo overrides (blank secret fields keep config.php defaults)
    $dodoEnabled = settings_get($pdo, 'payments_dodo_enabled', '');
    if ($dodoEnabled !== '') {
        $config['dodo']['enabled'] = ($dodoEnabled === '1');
    }
    $dodoEnv = settings_get($pdo, 'dodo_env', '');
    if ($dodoEnv !== '') {
        $config['dodo']['env'] = $dodoEnv;
        $config['dodo']['api_base'] = ($dodoEnv === 'live')
            ? 'https://live.dodopayments.com'
            : 'https://test.dodopayments.com';
    }
    $dodoKey = settings_get($pdo, 'dodo_api_key', '');
    if ($dodoKey !== '') {
        $config['dodo']['api_key'] = $dodoKey;
    }
    $dodoWh = settings_get($pdo, 'dodo_webhook_secret', '');
    if ($dodoWh !== '') {
        $config['dodo']['webhook_secret'] = $dodoWh;
    }
    $dodoReturn = settings_get($pdo, 'dodo_return_url_base', '');
    if ($dodoReturn !== '') {
        $config['dodo']['return_url_base'] = rtrim($dodoReturn, '/');
    }

    // Remita overrides
    $remitaEnabled = settings_get($pdo, 'payments_remita_enabled', '');
    if ($remitaEnabled !== '') {
        $config['remita']['enabled'] = ($remitaEnabled === '1');
    }
    $remitaEnv = settings_get($pdo, 'remita_env', '');
    if ($remitaEnv !== '') {
        $config['remita']['env'] = $remitaEnv;
        $config['remita']['api_base'] = ($remitaEnv === 'live')
            ? 'https://login.remita.net'
            : 'https://remitademo.net';
    }
    foreach ([
        'remita_merchant_id' => 'merchant_id',
        'remita_service_type_id' => 'service_type_id',
        'remita_api_key' => 'api_key',
        'remita_api_token' => 'api_token',
        'remita_webhook_secret' => 'webhook_secret',
        'remita_cron_key' => 'cron_key',
        'remita_pii_key' => 'pii_key',
    ] as $settingKey => $cfgKey) {
        $val = settings_get($pdo, $settingKey, '');
        if ($val !== '') {
            $config['remita'][$cfgKey] = $val;
        }
    }
    $includeAcct = settings_get($pdo, 'remita_debit_include_account', '');
    if ($includeAcct !== '') {
        $config['remita']['debit_include_account'] = ($includeAcct === '1');
    }
    $wait = settings_get($pdo, 'remita_webhook_wait_minutes', '');
    if ($wait !== '' && ctype_digit($wait)) {
        $config['remita']['webhook_wait_minutes'] = max(5, min(120, (int)$wait));
    }
}

function payments_dodo_enabled(array $config): bool
{
    return !empty($config['dodo']['enabled']) && trim((string)($config['dodo']['api_key'] ?? '')) !== '';
}

function payments_remita_enabled(array $config): bool
{
    if (empty($config['remita']['enabled'])) {
        return false;
    }
    $r = $config['remita'];
    if (trim((string)($r['merchant_id'] ?? '')) === ''
        || trim((string)($r['service_type_id'] ?? '')) === ''
        || trim((string)($r['api_key'] ?? '')) === '') {
        return false;
    }
    // Account encryption required when funding account is sent on debit
    if (!empty($r['debit_include_account']) && trim((string)($r['pii_key'] ?? '')) === '') {
        return false;
    }
    return true;
}
