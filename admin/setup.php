<?php
require_once __DIR__ . '/../config.php';

$adminCount = (int) db()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
if ($adminCount > 0) {
    set_flash('Admin setup is already complete.');
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($name && filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($password) >= 12) {
        $stmt = db()->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        set_flash('Admin account created. Sign in to continue.');
        header('Location: login.php');
        exit;
    }

    set_flash('Use a valid name, email, and password with at least 12 characters.', 'error');
}

render_header('Create admin');
?>
<section class="auth-shell narrow">
  <div class="auth-intro">
    <p class="eyebrow">First admin setup</p>
    <h1>Create admin</h1>
    <p>This page is available only while the admin table is empty.</p>
  </div>

  <form class="panel" method="post">
    <h2>Admin account</h2>
    <label>Name<input type="text" name="name" required autocomplete="name"></label>
    <label>Email<input type="email" name="email" required autocomplete="email"></label>
    <label>Password<input type="password" name="password" required minlength="12" autocomplete="new-password"></label>
    <button type="submit">Create admin</button>
  </form>
</section>
<?php render_footer(); ?>
