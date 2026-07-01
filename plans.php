<?php
require_once __DIR__ . '/config.php';
$user = require_user();
$subscriptions = user_subscriptions((int) $user['id']);
$subscribedPlanIds = array_column($subscriptions, 'plan_id');

render_header('Plans');
?>
<section class="page-heading">
  <div>
    <!-- <p class="eyebrow">Subscriber home</p> -->
    <h1>All Plans: Choose a plan to get started</h1>
  </div>
  <a class="button-link" href="files.php">View files</a>
</section>

<section class="plans-grid">
  <?php foreach (plans() as $plan): ?>
    <?php $subscribed = in_array($plan['id'], $subscribedPlanIds, true); ?>
    <article class="plan-card <?= $subscribed ? 'is-subscribed' : '' ?>">
      <div>
        <h2><?= e($plan['name']) ?></h2>
        <p class="plan-meta"><?= e($plan['city']) ?> access for <?= e(implode(' + ', array_map(fn($type) => "Type {$type}", $plan['types']))) ?> monthly files.</p>
      </div>
      <div class="price"><strong><?= money($plan['price_cents']) ?></strong><span>/month</span></div>
      <?php if ($subscribed): ?>
        <span class="status-pill">Subscribed</span>
      <?php else: ?>
        <form method="post" action="checkout.php">
          <input type="hidden" name="plan_id" value="<?= e($plan['id']) ?>">
          <button type="submit">Subscribe</button>
        </form>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>
<?php render_footer(); ?>
