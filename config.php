<?php
declare(strict_types=1);

session_start();

const APP_NAME = 'DataVault';

load_env(__DIR__ . '/.env');

define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_NAME', env('DB_NAME', 'datavault'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));
define('STRIPE_SECRET_KEY', env('STRIPE_SECRET_KEY', ''));
define('STRIPE_WEBHOOK_SECRET', env('STRIPE_WEBHOOK_SECRET', ''));
define('BASE_URL', rtrim(env('BASE_URL', 'http://localhost/datavault'), '/'));

function load_env(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $value = trim($value, "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
        }
    }
}

function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value === false ? $default : $value;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}

function plans(): array
{
    $plans = [];
    foreach (['City 1', 'City 2', 'City 3'] as $city) {
        $slug = slug($city);
        $plans[] = ['id' => "{$slug}-a", 'city' => $city, 'types' => ['A'], 'name' => "{$city} Type A Data", 'price_cents' => 12000];
        $plans[] = ['id' => "{$slug}-b", 'city' => $city, 'types' => ['B'], 'name' => "{$city} Type B Data", 'price_cents' => 12000];
        $plans[] = ['id' => "{$slug}-ab", 'city' => $city, 'types' => ['A', 'B'], 'name' => "{$city} Type A + Type B Data", 'price_cents' => 20000];
    }
    return $plans;
}

function find_plan(string $planId): ?array
{
    foreach (plans() as $plan) {
        if ($plan['id'] === $planId) {
            return $plan;
        }
    }
    return null;
}

function slug(string $value): string
{
    $value = strtolower($value);
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?? '';
    return trim($value, '-');
}

function money(int $cents): string
{
    return '$' . number_format($cents / 100, 0);
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function require_user(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: index.php');
        exit;
    }
    return $user;
}

function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, name, email FROM admins WHERE id = ?');
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch() ?: null;
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        header('Location: login.php');
        exit;
    }
    return $admin;
}

function set_flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function plan_type_string(array $types): string
{
    return implode(',', $types);
}

function parse_plan_types(string $types): array
{
    return array_values(array_filter(explode(',', $types)));
}

function user_subscriptions(int $userId): array
{
    $stmt = db()->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function user_has_file_access(int $userId, array $file): bool
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM subscriptions
         WHERE user_id = ?
           AND status = 'active'
           AND city = ?
           AND FIND_IN_SET(?, data_types)
           AND start_month <= ?"
    );
    $stmt->execute([$userId, $file['city'], $file['data_type'], $file['file_month']]);
    return (int) $stmt->fetchColumn() > 0;
}

function render_header(string $title): void
{
    $user = current_user();
    $admin = current_admin();
    $inAdmin = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
    $assetPrefix = $inAdmin ? '../' : '';
    $home = $user ? $assetPrefix . 'plans.php' : $assetPrefix . 'index.php';
    if ($admin && $inAdmin) {
        $home = 'index.php';
    }
    $flash = flash();
    ?>
    <!doctype html>
    <html lang="en">
      <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | <?= APP_NAME ?></title>
        <link rel="icon" href="<?= $assetPrefix ?>logo.png">
        <link rel="stylesheet" href="<?= $assetPrefix ?>styles.css">
      </head>
      <body>
        <header class="topbar">
          <a class="brand" href="<?= e($home) ?>" aria-label="<?= APP_NAME ?> home">
            <img src="<?= $assetPrefix ?>logo.png" alt="" class="brand-logo">
            <span><?= APP_NAME ?></span>
          </a>
          <nav class="nav">
            <?php if ($user): ?>
              <a href="<?= $assetPrefix ?>plans.php">Plans</a>
              <a href="<?= $assetPrefix ?>files.php">Files</a>
              <a href="<?= $assetPrefix ?>logout.php">Sign out</a>
            <?php elseif ($admin): ?>
              <a href="index.php">Admin</a>
              <a href="uploads.php">Uploads</a>
              <a href="logout.php">Sign out</a>
            <?php else: ?>
              <a href="<?= $inAdmin ? '../index.php' : 'index.php' ?>">Sign in</a>
              <a href="<?= $inAdmin ? 'login.php' : 'admin/login.php' ?>">Admin</a>
            <?php endif; ?>
          </nav>
        </header>
        <main>
          <?php if ($flash): ?>
            <div class="notice <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
          <?php endif; ?>
    <?php
}

function render_footer(): void
{
    ?>
        </main>
      </body>
    </html>
    <?php
}
