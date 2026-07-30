<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$token = (string)($_GET['token'] ?? '');
$sub = $token !== '' ? subscription_find_by_token($pdo, $token) : null;
if (!$sub || !subscription_has_access($sub)) {
    http_response_code(403);
    echo 'Not authorized';
    exit;
}

$ebookStmt = $pdo->prepare('SELECT file_path, title FROM ebooks WHERE id = ? LIMIT 1');
$ebookStmt->execute([(int)$sub['ebook_id']]);
$ebook = $ebookStmt->fetch();
if (!$ebook || empty($ebook['file_path'])) {
    http_response_code(404);
    echo 'File not found';
    exit;
}

$rel = (string)$ebook['file_path'];
$full = BASE_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($rel, '/\\'));
if (!is_file($full)) {
    http_response_code(404);
    echo 'File missing';
    exit;
}

$real = realpath($full) ?: $full;
$storageReal = realpath(STORAGE_DIR) ?: STORAGE_DIR;
if (strpos($real, $storageReal) !== 0) {
    http_response_code(403);
    echo 'Not authorized';
    exit;
}

$filename = basename($full);
$mime = mime_content_type($full) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
header('Content-Length: ' . (string)filesize($full));
readfile($full);
exit;
