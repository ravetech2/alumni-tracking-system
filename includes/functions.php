<?php
if (session_status() === PHP_SESSION_NONE)
    session_start();
require_once __DIR__ . '/../config/config.php';
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function redirect(string $path): never
{
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}
function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}
function require_admin(): void
{
    if (!is_admin())
        redirect('auth/login.php');
}
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}
function show_flash(): void
{
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        echo '<div class="alert ' . e($f['type']) . '">' . e($f['message']) . '</div>';
        unset($_SESSION['flash']);
    }
}
function csrf_token(): string
{
    if (empty($_SESSION['csrf']))
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Invalid request token. Please go back and try again.');
    }
}
function upload_jpeg(string $field, ?string $old = ''): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE)
        return $old ?: null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK)
        throw new RuntimeException('Image upload failed.');
    if ($f['size'] > MAX_IMAGE_SIZE)
        throw new RuntimeException('Image must be 5 MB or smaller.');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || $info['mime'] !== 'image/jpeg')
        throw new RuntimeException('Only JPEG (.jpg/.jpeg) photos are allowed.');
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg'], true))
        throw new RuntimeException('Please upload a JPG/JPEG file.');
    $name = bin2hex(random_bytes(12)) . '.jpg';
    if (!is_dir(UPLOAD_DIR))
        mkdir(UPLOAD_DIR, 0755, true);
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $name))
        throw new RuntimeException('Could not save uploaded photo.');
    if ($old && is_file(UPLOAD_DIR . basename($old)))
        @unlink(UPLOAD_DIR . basename($old));
    return $name;
}
function admin_header(string $title): void
{ ?>
    <!doctype html>
    <html lang="en">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
        <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    </head>

    <body>
        <header class="topbar"><a class="brand" href="<?= BASE_URL ?>/admin/dashboard.php"><?= e(APP_NAME) ?></a>
            <nav><a href="<?= BASE_URL ?>/admin/dashboard.php">Dashboard</a><a
                    href="<?= BASE_URL ?>/admin/alumni.php">Alumni</a><a
                    href="<?= BASE_URL ?>/admin/alumni-approvals.php">Approvals</a><a
                    href="<?= BASE_URL ?>/admin/testimonials.php">Testimonials</a><a
                    href="<?= BASE_URL ?>/admin/reports.php">Reports</a><a href="<?= BASE_URL ?>/auth/logout.php">Logout</a>
            </nav>
        </header>
        <main class="container"><?php show_flash(); ?>
            <h1><?= e($title) ?></h1><?php }
function admin_footer(): void
{ ?>
        </main>
        <footer class="footer">Pangasinan State University – Asingan Campus · Alumni Tracking System</footer>
        <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
    </body>

    </html><?php }

function require_alumni(): void
{
    if (empty($_SESSION['alumni_id']))
        redirect('auth/alumni-login.php');
}
function alumni_header(string $title): void
{ ?>
    <!doctype html>
    <html lang="en">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
        <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    </head>

    <body>
        <header class="topbar"><a class="brand" href="<?= BASE_URL ?>/user/dashboard.php"><?= e(APP_NAME) ?></a>
            <nav><a href="<?= BASE_URL ?>/user/dashboard.php">My dashboard</a><a href="<?= BASE_URL ?>/user/profile.php">My
                    profile</a><a href="<?= BASE_URL ?>/auth/logout.php">Logout</a></nav>
        </header>
        <main class="container"><?php show_flash(); ?>
            <h1><?= e($title) ?></h1><?php }
function alumni_footer(): void
{ ?>
        </main>
        <footer class="footer">Pangasinan State University – Asingan Campus · Alumni Portal</footer>
        <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
    </body>

    </html>
<?php }
