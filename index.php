<?php
require_once __DIR__ . '/config.php';

if (current_user()) {
    header('Location: plans.php');
    exit;
}

$mode = $_GET['mode'] ?? 'signin';
if (!in_array($mode, ['signin', 'create', 'forgot'], true)) {
    $mode = 'signin';
}

$pageTitle = match ($mode) {
    'create' => 'Create account',
    'forgot' => 'Forgot password',
    default => 'Sign in',
};

render_header($pageTitle);
?>
<section class="auth-shell auth-hero">
  <div class="auth-intro">
    <p class="eyebrow">Secure monthly data access</p>
    <h1>Data access, governed by subscription.</h1>
    <p>DataVault keeps monthly city files organized, gated, and ready for subscribers the moment access is active.</p>
  </div>

  <div class="auth-card-wrap">
    <?php if ($mode === 'signin'): ?>
    <form class="panel auth-card" method="post" action="login.php">
      <h2>Sign in</h2>
      <label>Email<input type="email" name="email" required autocomplete="email"></label>
      <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
      <button type="submit">Sign in</button>
      <div class="auth-links">
        <a class="button-link secondary" href="index.php?mode=create">Create an account</a>
        <a class="text-link" href="index.php?mode=forgot">Forgot password?</a>
      </div>
    </form>
    <?php elseif ($mode === 'create'): ?>

    <form class="panel auth-card" method="post" action="register.php">
      <h2>Create account</h2>
      <label>Name<input type="text" name="name" required autocomplete="name"></label>
      <label>Email<input type="email" name="email" required autocomplete="email"></label>
      <label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
      <button type="submit">Create account</button>
      <div class="auth-links">
        <a class="button-link secondary" href="index.php">Back to sign in</a>
        <a class="text-link" href="index.php?mode=forgot">Forgot password?</a>
      </div>
    </form>
    <?php else: ?>

    <form class="panel auth-card" method="post" action="forgot.php">
      <h2>Forgot password</h2>
      <label>Email<input type="email" name="email" required autocomplete="email"></label>
      <button type="submit">Send reset link</button>
      <p class="hint">This creates a reset token in the database. Connect your mail provider before production use.</p>
      <div class="auth-links">
        <a class="button-link secondary" href="index.php">Back to sign in</a>
        <a class="text-link" href="index.php?mode=create">Create an account</a>
      </div>
    </form>
    <?php endif; ?>
  </div>
</section>
<?php render_footer(); ?>
