<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$path = (string)($config['site']['logo_path'] ?? '');
if ($path === '') {
    http_response_code(404);
    exit;
}

$resolved = $path;
if (!is_file($resolved)) {
    $candidate = BASE_PATH . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    $resolved = $candidate;
}
if (!is_file($resolved)) {
    http_response_code(404);
    exit;
}

$real = realpath($resolved) ?: $resolved;
$storageReal = realpath(STORAGE_DIR) ?: STORAGE_DIR;
if (strpos($real, $storageReal) !== 0) {
    http_response_code(403);
    exit;
}

$ext = strtolower(pathinfo($resolved, PATHINFO_EXTENSION));
$type = match ($ext) {
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
    'jpg', 'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'gif' => 'image/gif',
    default => 'application/octet-stream',
};

header('Content-Type: ' . $type);
header('Content-Length: ' . (string)filesize($resolved));
readfile($resolved);
exit;

