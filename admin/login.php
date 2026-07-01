<?php
require_once __DIR__ . '/../config.php';

if (current_admin()) {
    header('Location: index.php');
    exit;
}

render_header('Admin sign in');
?>
<section class="auth-shell narrow">
  <div class="auth-intro">
    <p class="eyebrow">Admin panel</p>
    <h1>DataVault admin</h1>
    <p>Sign in to manage monthly uploads, customers, subscriptions, and revenue reporting.</p>
  </div>

  <form class="panel" method="post" action="authenticate.php">
    <h2>Admin sign in</h2>
    <label>Email<input type="email" name="email" required autocomplete="email"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button type="submit">Sign in</button>
  </form>
</section>
<?php render_footer(); ?>
