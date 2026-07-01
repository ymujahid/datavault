<?php
require_once __DIR__ . '/../config.php';
require_admin();

$customers = db()->query(
    "SELECT
        u.id,
        u.name,
        u.email,
        COALESCE(SUM(CASE WHEN s.status = 'active' THEN s.price_cents ELSE 0 END), 0) AS monthly_revenue,
        GROUP_CONCAT(CASE WHEN s.status = 'active' THEN CONCAT(s.city, ' ', REPLACE(s.data_types, ',', '+')) END SEPARATOR '; ') AS subscriptions
     FROM users u
     LEFT JOIN subscriptions s ON s.user_id = u.id
     GROUP BY u.id, u.name, u.email
     ORDER BY u.created_at DESC"
)->fetchAll();

$totalMonthly = array_sum(array_map(fn($customer) => (int) $customer['monthly_revenue'], $customers));

render_header('Admin dashboard');
?>
<section class="page-heading">
  <div>
    <p class="eyebrow">Admin dashboard</p>
    <h1>Customers and revenue</h1>
  </div>
  <a class="button-link" href="uploads.php">Manage uploads</a>
</section>

<section class="metrics-grid">
  <div class="metric">
    <span>Monthly recurring revenue</span>
    <strong><?= money($totalMonthly) ?></strong>
  </div>
  <div class="metric">
    <span>Quarterly run rate</span>
    <strong><?= money($totalMonthly * 3) ?></strong>
  </div>
  <div class="metric">
    <span>Annual run rate</span>
    <strong><?= money($totalMonthly * 12) ?></strong>
  </div>
</section>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Customer</th>
        <th>Subscriptions</th>
        <th>Monthly</th>
        <th>Quarter</th>
        <th>Year</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($customers as $customer): ?>
        <?php $monthly = (int) $customer['monthly_revenue']; ?>
        <tr>
          <td>
            <strong><?= e($customer['name']) ?></strong>
            <span class="muted-block"><?= e($customer['email']) ?></span>
          </td>
          <td><?= e($customer['subscriptions'] ?: 'No active subscriptions') ?></td>
          <td><?= money($monthly) ?></td>
          <td><?= money($monthly * 3) ?></td>
          <td><?= money($monthly * 12) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$customers): ?>
        <tr><td colspan="5">No registered users yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php render_footer(); ?>
