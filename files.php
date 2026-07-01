<?php
require_once __DIR__ . '/config.php';
$user = require_user();
$subscriptions = user_subscriptions((int) $user['id']);

$stmt = db()->prepare(
    "SELECT DISTINCT f.* FROM uploaded_files f
     INNER JOIN subscriptions s
       ON s.user_id = ?
      AND s.status = 'active'
      AND s.city = f.city
      AND FIND_IN_SET(f.data_type, s.data_types)
      AND s.start_month <= f.file_month
     ORDER BY f.file_month DESC, f.city, f.data_type"
);
$stmt->execute([(int) $user['id']]);
$files = $stmt->fetchAll();

render_header('Files');
?>
<section class="page-heading">
  <div>
    <p class="eyebrow">Subscriber files</p>
    <h1>Available files</h1>
  </div>
  <a class="button-link secondary" href="plans.php">Manage plans</a>
</section>

<?php if (!$subscriptions): ?>
  <div class="notice error">Subscribe to a plan before files can appear here.</div>
<?php endif; ?>

<section class="files-grid">
  <?php foreach ($files as $file): ?>
    <article class="file-card">
      <div>
        <h2><?= e($file['display_name']) ?></h2>
        <p class="file-meta"><?= e($file['city']) ?> / Type <?= e($file['data_type']) ?> / <?= e(date('F Y', strtotime($file['file_month'] . '-01'))) ?></p>
      </div>
      <?php if ($file['storage_path']): ?>
        <a class="download-link" href="download.php?id=<?= (int) $file['id'] ?>">Download file</a>
      <?php else: ?>
        <a class="download-link" href="<?= e($file['file_url']) ?>" target="_blank" rel="noreferrer">Open file URL</a>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
  <?php if (!$files): ?>
    <div class="empty-state">No files are available for your active subscriptions yet.</div>
  <?php endif; ?>
</section>
<?php render_footer(); ?>
