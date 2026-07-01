<?php
require_once __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

$stmt = db()->prepare('SELECT id, password_hash FROM admins WHERE email = ?');
$stmt->execute([$email]);
$admin = $stmt->fetch();

if (!$admin || !password_verify($password, $admin['password_hash'])) {
    set_flash('Invalid admin email or password.', 'error');
    header('Location: login.php');
    exit;
}

$_SESSION['admin_id'] = (int) $admin['id'];
header('Location: index.php');
