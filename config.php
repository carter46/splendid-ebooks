<?php
declare(strict_types=1);

// Core Configuration File (Axion-style, but NO .env)
// This file defines constants and also exposes a $config array for internal use.

// Auto-detect SITE_URL from current request (supports multiple domains)
if (!defined('SITE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (!empty($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
        ? 'https'
        : 'http';

    $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
    $port = $_SERVER['SERVER_PORT'] ?? null;
    if ($port && (($protocol === 'http' && (int)$port !== 80) || ($protocol === 'https' && (int)$port !== 443))) {
        $host .= ':' . $port;
    }
    define('SITE_URL', $protocol . '://' . $host);
}

if (!defined('BASE_PATH')) {
    define('BASE_PATH', __DIR__);
}

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'u502532383_splended');
define('DB_USER', 'u502532383_splended');
define('DB_PASS', 'Secretpass0721//');
define('DB_CHARSET', 'utf8mb4');

// Site settings (can later be loaded from DB settings table if desired)
define('SITE_NAME', 'splendidhooddigital');

// Email Configuration (PHPMailer SMTP)
define('SMTP_HOST', 'smtp.hostinger.com');      // e.g. smtp.hostinger.com
define('SMTP_PORT', 465);     // 465 or 587
define('SMTP_USER', 'mail@splendidhooddigital.shop');
define('SMTP_PASS', 'Secretpass0721//');
define('SMTP_FROM', 'mail@splendidhooddigital.shop');
define('SMTP_FROM_NAME', 'Splendid Books');
define('SMTP_REPLY_TO', '');  // optional

// Public inbox for Contact form submissions (shown on site & used as recipient)
define('CONTACT_INBOX_EMAIL', 'info@splendidhooddigital.shop');

// Dodo Payments (Phase 1 — hosted checkout + digital delivery)
define('DODO_API_KEY', '4u_5qtNtxI0kUAqZ.4qshjI5ssdwtw7pHwYEdqRvhM8NRAiyHxgn3Ly93Ax9JGZxM'); // Bearer token from Dodo dashboard
define('DODO_ENV', 'test'); // 'test' or 'live' — must match Dodo dashboard + API key + webhook secret
define('DODO_WEBHOOK_SECRET', 'whsec_db3ZpeVOrzlYCcH1CazLZMbYVXI6Thy1'); // Webhook signing secret from Dodo dashboard
define('DODO_RETURN_URL_BASE', ''); // Optional; leave empty to use SITE_URL

// Bank transfer (legacy / Phase 2 — not used in public checkout)
define('BANK_NAME', 'Zenith bank');
define('BANK_ACCOUNT_NAME', 'Splendid hood enterprise');
define('BANK_ACCOUNT_NUMBER', '1311795728');
define('BANK_NOTES', 'Please use your Order Code as payment reference.');

// Upload/storage paths
define('STORAGE_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'storage');
define('EBOOKS_DIR', STORAGE_DIR . DIRECTORY_SEPARATOR . 'ebooks');
define('COVERS_DIR', STORAGE_DIR . DIRECTORY_SEPARATOR . 'covers');
define('BRANDING_DIR', STORAGE_DIR . DIRECTORY_SEPARATOR . 'branding');
define('LOGS_DIR', STORAGE_DIR . DIRECTORY_SEPARATOR . 'logs');
define('DODO_WEBHOOK_LOG', LOGS_DIR . DIRECTORY_SEPARATOR . 'dodo-webhook.log');
define('REMITA_WEBHOOK_LOG', LOGS_DIR . DIRECTORY_SEPARATOR . 'remita.log');

// Remita Direct Debit defaults (overridden by Admin → Payments / settings table)
define('REMITA_ENV', 'demo'); // demo | live
define('REMITA_MERCHANT_ID', '');
define('REMITA_SERVICE_TYPE_ID', '');
define('REMITA_API_KEY', '');
define('REMITA_API_TOKEN', '');
define('REMITA_WEBHOOK_SECRET', '');
define('REMITA_CRON_KEY', '');
define('REMITA_PII_KEY', ''); // 32+ char secret for AES; generate in admin if empty

// Session configuration (safe defaults similar to Axion)
ini_set('session.cookie_httponly', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.cookie_secure', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? '1' : '0');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Compatibility layer: keep the app using a single $config array internally
$GLOBALS['config'] = [
    'site' => [
        'base_url' => SITE_URL,
        'name' => SITE_NAME,
    ],
    'db' => [
        'host' => DB_HOST,
        'name' => DB_NAME,
        'user' => DB_USER,
        'pass' => DB_PASS,
        'charset' => DB_CHARSET,
    ],
    'email' => [
        'smtp_host' => SMTP_HOST,
        'smtp_port' => SMTP_PORT,
        'smtp_user' => SMTP_USER,
        'smtp_pass' => SMTP_PASS,
        // PHPMailer expects 'ssl' or 'tls' typically
        'smtp_secure' => (SMTP_PORT === 465) ? 'ssl' : ((SMTP_PORT === 587) ? 'tls' : ''),
        'from_email' => SMTP_FROM,
        'from_name' => SMTP_FROM_NAME,
        'reply_to_email' => SMTP_REPLY_TO,
        'reply_to_name' => SMTP_FROM_NAME,
    ],
    'bank_transfer' => [
        'bank_name' => BANK_NAME,
        'account_name' => BANK_ACCOUNT_NAME,
        'account_number' => BANK_ACCOUNT_NUMBER,
        'notes' => BANK_NOTES,
    ],
    'uploads' => [
        'storage_dir' => STORAGE_DIR,
        'ebooks_dir' => EBOOKS_DIR,
        'covers_dir' => COVERS_DIR,
        'branding_dir' => BRANDING_DIR,
        'max_upload_mb' => 200,
    ],
    'dodo' => [
        'enabled' => true,
        'api_key' => DODO_API_KEY,
        'env' => DODO_ENV,
        'webhook_secret' => DODO_WEBHOOK_SECRET,
        'return_url_base' => DODO_RETURN_URL_BASE !== '' ? rtrim(DODO_RETURN_URL_BASE, '/') : SITE_URL,
        'api_base' => (DODO_ENV === 'live')
            ? 'https://live.dodopayments.com'
            : 'https://test.dodopayments.com',
        'webhook_log' => DODO_WEBHOOK_LOG,
    ],
    'remita' => [
        'enabled' => false,
        'env' => REMITA_ENV,
        'merchant_id' => REMITA_MERCHANT_ID,
        'service_type_id' => REMITA_SERVICE_TYPE_ID,
        'api_key' => REMITA_API_KEY,
        'api_token' => REMITA_API_TOKEN,
        'webhook_secret' => REMITA_WEBHOOK_SECRET,
        'cron_key' => REMITA_CRON_KEY,
        'pii_key' => REMITA_PII_KEY,
        'debit_include_account' => true,
        'webhook_wait_minutes' => 20,
        'webhook_log' => REMITA_WEBHOOK_LOG,
        'api_base' => (REMITA_ENV === 'live')
            ? 'https://login.remita.net'
            : 'https://remitademo.net',
    ],
];

