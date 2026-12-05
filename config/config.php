<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function database_configuration_error(): void
{
    http_response_code(500);
    exit('Database configuration error.');
}

function database_connection_error(): void
{
    http_response_code(500);
    exit('Database connection failed.');
}

$databaseEnvironmentNames = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USERNAME', 'DB_PASSWORD'];
$databaseEnvironment = [];
foreach ($databaseEnvironmentNames as $variable) {
    $value = getenv($variable);
    if ($value !== false) {
        $databaseEnvironment[$variable] = $value;
    }
}

if ($databaseEnvironment === []) {
    $localConfigPath = __DIR__ . '/config.local.php';
    if (!is_file($localConfigPath)) {
        database_configuration_error();
    }

    $localConfig = require $localConfigPath;
    $localSettingNames = ['DB_HOST', 'DB_USER', 'DB_PASS', 'DB_NAME'];
    if (!is_array($localConfig)) {
        database_configuration_error();
    }
    foreach ($localSettingNames as $settingName) {
        if (!array_key_exists($settingName, $localConfig) || !is_string($localConfig[$settingName])) {
            database_configuration_error();
        }
    }
    if (
        trim($localConfig['DB_HOST']) === ''
        || trim($localConfig['DB_USER']) === ''
        || trim($localConfig['DB_NAME']) === ''
    ) {
        database_configuration_error();
    }

    define('DB_HOST', $localConfig['DB_HOST']);
    define('DB_USER', $localConfig['DB_USER']);
    define('DB_PASS', $localConfig['DB_PASS']);
    define('DB_NAME', $localConfig['DB_NAME']);
    define('DB_PORT', null);
    define('DB_USE_TLS', false);
} elseif (count($databaseEnvironment) !== count($databaseEnvironmentNames)) {
    database_configuration_error();
} else {
    $databasePort = filter_var(
        $databaseEnvironment['DB_PORT'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 65535]]
    );
    if (
        trim($databaseEnvironment['DB_HOST']) === ''
        || $databasePort === false
        || trim($databaseEnvironment['DB_NAME']) === ''
        || trim($databaseEnvironment['DB_USERNAME']) === ''
        || trim($databaseEnvironment['DB_PASSWORD']) === ''
    ) {
        database_configuration_error();
    }

    define('DB_HOST', $databaseEnvironment['DB_HOST']);
    define('DB_USER', $databaseEnvironment['DB_USERNAME']);
    define('DB_PASS', $databaseEnvironment['DB_PASSWORD']);
    define('DB_NAME', $databaseEnvironment['DB_NAME']);
    define('DB_PORT', $databasePort);
    define('DB_USE_TLS', true);
}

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
            $connection = mysqli_init();
            if ($connection === false) {
                database_connection_error();
            }

            $flags = 0;
            if (DB_USE_TLS) {
                if (!defined('MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT')) {
                    database_configuration_error();
                }
                mysqli_ssl_set($connection, null, null, null, null, null);
                $flags = MYSQLI_CLIENT_SSL | MYSQLI_CLIENT_SSL_DONT_VERIFY_SERVER_CERT;
            }

            if (!@mysqli_real_connect($connection, DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT, null, $flags)) {
                database_connection_error();
            }
            if (DB_USE_TLS) {
                $tlsStatus = mysqli_query($connection, "SHOW SESSION STATUS LIKE 'Ssl_cipher'");
                $tlsDetails = mysqli_fetch_assoc($tlsStatus);
                mysqli_free_result($tlsStatus);
                if (!is_array($tlsDetails) || trim((string)($tlsDetails['Value'] ?? '')) === '') {
                    mysqli_close($connection);
                    database_connection_error();
                }
            }
            mysqli_set_charset($connection, 'utf8mb4');
        } catch (mysqli_sql_exception $exception) {
            database_connection_error();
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
