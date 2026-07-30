<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
$config = $GLOBALS['config'] ?? null;
if (!is_array($config)) {
    throw new RuntimeException('Config not loaded');
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/cart.php';
require_once __DIR__ . '/../lib/mailer.php';
require_once __DIR__ . '/../lib/settings.php';
require_once __DIR__ . '/../lib/dodo.php';
require_once __DIR__ . '/../lib/remita.php';
require_once __DIR__ . '/../lib/subscriptions.php';

// Ensure storage dirs exist (best-effort; ignore failures on locked-down hosts)
@mkdir($config['uploads']['storage_dir'], 0775, true);
@mkdir(defined('LOGS_DIR') ? LOGS_DIR : ($config['uploads']['storage_dir'] . '/logs'), 0775, true);
@mkdir($config['uploads']['ebooks_dir'], 0775, true);
@mkdir($config['uploads']['covers_dir'], 0775, true);
@mkdir($config['uploads']['branding_dir'], 0775, true);

$pdo = db_connect($config);

// Override site name/logo/favicon from DB settings
settings_apply_to_config($pdo, $config);

