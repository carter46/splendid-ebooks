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
    // One query instead of ~20 individual SELECTs on every page load
    $all = [];
    try {
        $result = $pdo->query('SELECT `key`, `value` FROM settings');
        if ($result !== false) {
            foreach ($result as $row) {
                $all[(string)$row['key']] = (string)($row['value'] ?? '');
            }
        }
    } catch (Throwable $e) {
        return;
    }

    $get = static function (string $key, string $default = '') use ($all): string {
        return array_key_exists($key, $all) ? (string)$all[$key] : $default;
    };

    $siteName = $get('site_name', (string)($config['site']['name'] ?? ''));
    if ($siteName !== '') {
        $config['site']['name'] = $siteName;
    }

    $config['site']['logo_path'] = $get('logo_path', '');
    $config['site']['favicon_path'] = $get('favicon_path', '');

    // Dodo overrides (blank secret fields keep config.php defaults)
    $dodoEnabled = $get('payments_dodo_enabled', '');
    if ($dodoEnabled !== '') {
        $config['dodo']['enabled'] = ($dodoEnabled === '1');
    }
    $dodoEnv = $get('dodo_env', '');
    if ($dodoEnv !== '') {
        $config['dodo']['env'] = $dodoEnv;
        $config['dodo']['api_base'] = ($dodoEnv === 'live')
            ? 'https://live.dodopayments.com'
            : 'https://test.dodopayments.com';
    }
    $dodoKey = $get('dodo_api_key', '');
    if ($dodoKey !== '') {
        $config['dodo']['api_key'] = $dodoKey;
    }
    $dodoWh = $get('dodo_webhook_secret', '');
    if ($dodoWh !== '') {
        $config['dodo']['webhook_secret'] = $dodoWh;
    }
    $dodoReturn = $get('dodo_return_url_base', '');
    if ($dodoReturn !== '') {
        $config['dodo']['return_url_base'] = rtrim($dodoReturn, '/');
    }

    // Remita overrides
    $remitaEnabled = $get('payments_remita_enabled', '');
    if ($remitaEnabled !== '') {
        $config['remita']['enabled'] = ($remitaEnabled === '1');
    }
    $remitaEnv = $get('remita_env', '');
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
        $val = $get($settingKey, '');
        if ($val !== '') {
            $config['remita'][$cfgKey] = $val;
        }
    }
    $includeAcct = $get('remita_debit_include_account', '');
    if ($includeAcct !== '') {
        $config['remita']['debit_include_account'] = ($includeAcct === '1');
    }
    $wait = $get('remita_webhook_wait_minutes', '');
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
