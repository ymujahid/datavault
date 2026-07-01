<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$email = strtolower(trim($_POST['email'] ?? ''));
$stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user) {
    $token = bin2hex(random_bytes(32));
    $stmt = db()->prepare('INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))');
    $stmt->execute([$user['id'], hash('sha256', $token)]);
    set_flash('Password reset link: reset.php?token=' . $token);
    header('Location: index.php');
    exit;
}

set_flash('If the email exists, a password reset token has been created.');
header('Location: index.php');
