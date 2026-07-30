<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$ebookId = (int)($_GET['ebook'] ?? 0);
if ($ebookId <= 0) {
    http_response_code(404);
    exit;
}

$stmt = $pdo->prepare("SELECT cover_path FROM ebooks WHERE id = ? LIMIT 1");
$stmt->execute([$ebookId]);
$row = $stmt->fetch();
if (!$row) {
    http_response_code(404);
    exit;
}

$path = (string)($row['cover_path'] ?? '');
if ($path === '') {
    http_response_code(404);
    exit;
}

$resolved = $path;
if (!is_file($resolved)) {
    // Support relative storage paths on hosting (recommended)
    $candidate = BASE_PATH . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
    $resolved = $candidate;
}

// Final check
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
    'jpg', 'jpeg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'gif' => 'image/gif',
    default => 'application/octet-stream',
};

header('Content-Type: ' . $type);
header('Content-Length: ' . (string)filesize($resolved));
readfile($resolved);
exit;

