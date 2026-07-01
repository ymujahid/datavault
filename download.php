<?php
require_once __DIR__ . '/config.php';
$user = require_user();
$id = (int) ($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM uploaded_files WHERE id = ?');
$stmt->execute([$id]);
$file = $stmt->fetch();

if (!$file || !$file['storage_path'] || !user_has_file_access((int) $user['id'], $file)) {
    http_response_code(404);
    exit('File not found.');
}

$path = __DIR__ . '/' . $file['storage_path'];
if (!is_file($path)) {
    http_response_code(404);
    exit('File missing from storage.');
}

header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file['original_name'] ?: $file['display_name']) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
