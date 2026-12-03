<?php
declare(strict_types=1);

// Copy this file to config.php and replace all four placeholders below
// with the database connection details for your local environment.
define('DB_HOST', 'YOUR_DATABASE_HOST');
define('DB_USER', 'YOUR_DATABASE_USERNAME');
define('DB_PASS', 'YOUR_DATABASE_PASSWORD');
define('DB_NAME', 'YOUR_DATABASE_NAME');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$isAdminPath = strpos($scriptPath, '/admin/') !== false;
$projectPath = $isAdminPath ? dirname(dirname($scriptPath)) : dirname($scriptPath);
define('BASE_URL', rtrim($projectPath, '/'));

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function db(): mysqli
{
    static $connection = null;
    if ($connection === null) {
        try {
            $connection = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            $connection->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $exception) {
            http_response_code(500);
            exit('Database connection failed. Check config/config.php and import database/hoodhaven_new.sql.');
        }
    }
    return $connection;
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $provided = $_POST['csrf_token'] ?? '';
    if (!is_string($provided) || !hash_equals(csrf_token(), $provided)) {
        http_response_code(400);
        exit('The form expired or could not be verified. Please go back and try again.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function get_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function require_customer(string $returnTo = 'account.php'): void
{
    if (empty($_SESSION['user_id'])) {
        $_SESSION['after_login'] = $returnTo;
        flash('Please sign in to continue.', 'error');
        redirect('login.php');
    }
}

function require_admin(): void
{
    if (empty($_SESSION['admin_id'])) {
        flash('Administrator sign-in is required.', 'error');
        redirect('admin/login.php');
    }
}

function money($amount): string
{
    return '৳' . number_format((float)$amount, 2);
}

function normalize_mobile(string $mobile): ?string
{
    $mobile = preg_replace('/[\s().-]+/', '', trim($mobile));
    if (!is_string($mobile)) {
        return null;
    }

    if (preg_match('/^01[3-9][0-9]{8}$/', $mobile)) {
        return $mobile;
    }
    if (preg_match('/^8801[3-9][0-9]{8}$/', $mobile)) {
        return '0' . substr($mobile, 3);
    }
    if (preg_match('/^\+8801[3-9][0-9]{8}$/', $mobile)) {
        return '0' . substr($mobile, 4);
    }
    return null;
}

function canonical_mobile(string $mobile): string
{
    return '+88' . $mobile;
}

function category_display_name(string $slug): ?string
{
    $labels = [
        'mens-hoodies' => "Men's Hoodies",
        'mens-children-hoodies' => "Boys' Hoodies",
        'girls-hoodies' => "Women's Hoodies",
        'girls-children-hoodies' => "Girls' Hoodies",
    ];

    return $labels[$slug] ?? null;
}

function setting(string $key, string $default = ''): string
{
    $statement = db()->prepare('SELECT setting_value FROM website_settings WHERE setting_key = ? LIMIT 1');
    $statement->bind_param('s', $key);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();
    return $row ? (string)$row['setting_value'] : $default;
}

function product_image(array $product, ?string $color = null): string
{
    if (!empty($product['image'])) {
        return (string)$product['image'];
    }

    if ($color === null) {
        $colors = explode(',', (string)($product['colors'] ?? 'Charcoal'));
        $color = trim((string)($colors[0] ?? 'Charcoal'));
    }

    return url('hoodie-placeholder.php?color=' . rawurlencode(trim($color)));
}

function page_title(string $title): string
{
    return e($title) . ' | HoodHaven';
}
