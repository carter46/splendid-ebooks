<?php
declare(strict_types=1);

function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function money_format_cents(int $cents, string $currency = 'USD'): string
{
    $amount = number_format($cents / 100, 2, '.', ',');
    $symbol = match (strtoupper($currency)) {
        'USD' => '$',
        'NGN' => '₦',
        'EUR' => '€',
        'GBP' => '£',
        default => '',
    };
    return $symbol . $amount;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return (string)$_SESSION['csrf_token'];
}

function csrf_require(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)$token)) {
        http_response_code(419);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
        exit;
    }
}

function request_base_url(array $config): string
{
    if (defined('SITE_URL') && trim((string)SITE_URL) !== '') {
        return rtrim((string)SITE_URL, '/');
    }

    $configured = trim((string)($config['site']['base_url'] ?? ''));
    if ($configured !== '') {
        return rtrim($configured, '/');
    }

    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $proto . '://' . $host;
}

