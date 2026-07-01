<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$name = trim($_POST['name'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if (!$name || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    set_flash('Enter a valid name, email, and password with at least 8 characters.', 'error');
    header('Location: index.php');
    exit;
}

try {
    $stmt = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
    $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    $_SESSION['user_id'] = (int) db()->lastInsertId();
    header('Location: plans.php');
} catch (PDOException $exception) {
    set_flash('That email is already registered.', 'error');
    header('Location: index.php');
}
