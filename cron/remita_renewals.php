<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

/** @var PDO $pdo */
/** @var array $config */

header('Content-Type: text/plain; charset=utf-8');

$key = (string)($_GET['key'] ?? '');
$expected = trim((string)($config['remita']['cron_key'] ?? ''));
if ($expected === '' || !hash_equals($expected, $key)) {
    http_response_code(403);
    echo "Forbidden\n";
    exit;
}

$stats = subscription_run_billing_cron($pdo, $config);
remita_log($config, 'cron done ' . json_encode($stats));
echo "OK " . json_encode($stats) . "\n";
