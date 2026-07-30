<?php
declare(strict_types=1);

function settings_get(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = ? LIMIT 1");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? (string)($row['value'] ?? $default) : $default;
}

function settings_apply_to_config(PDO $pdo, array &$config): void
{
    $siteName = settings_get($pdo, 'site_name', (string)($config['site']['name'] ?? ''));
    if ($siteName !== '') {
        $config['site']['name'] = $siteName;
    }

    $config['site']['logo_path'] = settings_get($pdo, 'logo_path', '');
    $config['site']['favicon_path'] = settings_get($pdo, 'favicon_path', '');
}

