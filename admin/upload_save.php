<?php
require_once __DIR__ . '/../config.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: uploads.php');
    exit;
}

$city = $_POST['city'] ?? '';
$type = $_POST['data_type'] ?? '';
$month = $_POST['file_month'] ?? '';
$displayName = trim($_POST['display_name'] ?? '');
$fileUrl = trim($_POST['file_url'] ?? '');
$storagePath = null;
$originalName = null;

if (!in_array($city, ['City 1', 'City 2', 'City 3'], true) || !in_array($type, ['A', 'B'], true) || !preg_match('/^\d{4}-\d{2}$/', $month) || !$displayName) {
    set_flash('Enter a valid city, data type, month, and display name.', 'error');
    header('Location: uploads.php');
    exit;
}

if (!empty($_FILES['attachment']['name']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../storage/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $originalName = basename($_FILES['attachment']['name']);
    $extension = pathinfo($originalName, PATHINFO_EXTENSION);
    $filename = slug($city) . '-' . strtolower($type) . '-' . $month . '-' . bin2hex(random_bytes(4));
    if ($extension) {
        $filename .= '.' . strtolower($extension);
    }
    $targetPath = $uploadDir . '/' . $filename;
    move_uploaded_file($_FILES['attachment']['tmp_name'], $targetPath);
    $storagePath = 'storage/uploads/' . $filename;
}

if (!$storagePath && !$fileUrl) {
    set_flash('Provide a file URL or attach a local file.', 'error');
    header('Location: uploads.php');
    exit;
}

$stmt = db()->prepare('SELECT storage_path FROM uploaded_files WHERE city = ? AND data_type = ? AND file_month = ?');
$stmt->execute([$city, $type, $month]);
$existingFile = $stmt->fetch();

$stmt = db()->prepare(
    "INSERT INTO uploaded_files (city, data_type, file_month, display_name, file_url, storage_path, original_name)
     VALUES (?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
       display_name = VALUES(display_name),
       file_url = VALUES(file_url),
       storage_path = VALUES(storage_path),
       original_name = VALUES(original_name)"
);
$stmt->execute([$city, $type, $month, $displayName, $fileUrl ?: null, $storagePath, $originalName]);

if ($existingFile && $existingFile['storage_path'] && $existingFile['storage_path'] !== $storagePath) {
    $oldPath = realpath(__DIR__ . '/../' . $existingFile['storage_path']);
    $uploadsRoot = realpath(__DIR__ . '/../storage/uploads');
    if ($oldPath && $uploadsRoot && str_starts_with($oldPath, $uploadsRoot) && is_file($oldPath)) {
        unlink($oldPath);
    }
}

set_flash('Monthly file saved.');
header('Location: uploads.php');
