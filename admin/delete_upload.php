<?php
require_once __DIR__ . '/../config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: uploads.php');
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$stmt = db()->prepare('SELECT storage_path FROM uploaded_files WHERE id = ?');
$stmt->execute([$id]);
$file = $stmt->fetch();

if ($file) {
    if ($file['storage_path']) {
        $path = realpath(__DIR__ . '/../' . $file['storage_path']);
        $uploadsRoot = realpath(__DIR__ . '/../storage/uploads');
        if ($path && $uploadsRoot && str_starts_with($path, $uploadsRoot) && is_file($path)) {
            unlink($path);
        }
    }
    $stmt = db()->prepare('DELETE FROM uploaded_files WHERE id = ?');
    $stmt->execute([$id]);
    set_flash('Uploaded file deleted.');
}

header('Location: uploads.php');
