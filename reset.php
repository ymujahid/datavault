<?php
require_once __DIR__ . '/config.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$tokenHash = hash('sha256', $token);

$stmt = db()->prepare(
    'SELECT pr.id, pr.user_id, u.email
     FROM password_resets pr
     INNER JOIN users u ON u.id = pr.user_id
     WHERE pr.token = ? AND pr.expires_at > NOW()
     ORDER BY pr.created_at DESC
     LIMIT 1'
);
$stmt->execute([$tokenHash]);
$reset = $stmt->fetch();

if (!$reset) {
    set_flash('Password reset link is invalid or expired.', 'error');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (strlen($password) < 8) {
        set_flash('Password must be at least 8 characters.', 'error');
        header('Location: reset.php?token=' . urlencode($token));
        exit;
    }

    $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
    $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $reset['user_id']]);

    $stmt = db()->prepare('DELETE FROM password_resets WHERE user_id = ?');
    $stmt->execute([$reset['user_id']]);

    set_flash('Password updated. Sign in with your new password.');
    header('Location: index.php');
    exit;
}

render_header('Reset password');
?>
<section class="auth-shell narrow">
  <div class="auth-intro">
    <p class="eyebrow">Account recovery</p>
    <h1>Reset password</h1>
    <p>Enter a new password for <?= e($reset['email']) ?>.</p>
  </div>

  <form class="panel" method="post">
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <label>New password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <button type="submit">Update password</button>
  </form>
</section>
<?php render_footer(); ?>
