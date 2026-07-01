<?php
require_once __DIR__ . '/../config.php';
require_admin();

$files = db()->query('SELECT * FROM uploaded_files ORDER BY file_month DESC, city, data_type')->fetchAll();
$cities = ['City 1', 'City 2', 'City 3'];

render_header('Uploads');
?>
<section class="page-heading">
  <div>
    <p class="eyebrow">Admin uploads</p>
    <h1>Monthly files</h1>
  </div>
  <a class="button-link secondary" href="index.php">Customer revenue</a>
</section>

<form class="upload-form" method="post" action="upload_save.php" enctype="multipart/form-data">
  <label>
    City
    <select name="city" required>
      <?php foreach ($cities as $city): ?>
        <option value="<?= e($city) ?>"><?= e($city) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>
    Data type
    <select name="data_type" required>
      <option value="A">Type A</option>
      <option value="B">Type B</option>
    </select>
  </label>
  <label>
    Month
    <input type="month" name="file_month" required value="<?= e(date('Y-m')) ?>">
  </label>
  <label>
    Display name
    <input type="text" name="display_name" required placeholder="City 1 Type A - July 2026.csv">
  </label>
  <label class="wide">
    File URL
    <input type="url" name="file_url" placeholder="https://example.com/files/city-1-type-a-2026-07.csv">
  </label>
  <label class="wide">
    Local file attachment
    <input type="file" name="attachment">
  </label>
  <button type="submit">Save file</button>
</form>

<div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Month</th>
        <th>City</th>
        <th>Type</th>
        <th>File</th>
        <th>Source</th>
        <th></th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($files as $file): ?>
        <tr>
          <td><?= e(date('F Y', strtotime($file['file_month'] . '-01'))) ?></td>
          <td><?= e($file['city']) ?></td>
          <td>Type <?= e($file['data_type']) ?></td>
          <td><?= e($file['display_name']) ?></td>
          <td><?= $file['storage_path'] ? 'Local attachment' : 'URL' ?></td>
          <td>
            <form method="post" action="delete_upload.php" onsubmit="return confirm('Delete this uploaded file?');">
              <input type="hidden" name="id" value="<?= (int) $file['id'] ?>">
              <button class="danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$files): ?>
        <tr><td colspan="6">No uploaded files yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php render_footer(); ?>
