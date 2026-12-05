<?php
declare(strict_types=1);

// Optional local XAMPP settings template.
// Copy this file to config.local.php and replace every placeholder with local values.
// config.local.php is ignored by Git and is only loaded when no Wasmer DB variables are set.
//
// Wasmer deployments do not need this file. Configure all five runtime variables instead:
// DB_HOST, DB_PORT, DB_NAME, DB_USERNAME and DB_PASSWORD.
// The Wasmer connection uses DB_PORT, requires TLS, and does not verify the public CA chain.

return [
    'DB_HOST' => 'YOUR_LOCAL_DATABASE_HOST',
    'DB_USER' => 'YOUR_LOCAL_DATABASE_USERNAME',
    'DB_PASS' => 'YOUR_LOCAL_DATABASE_PASSWORD',
    'DB_NAME' => 'YOUR_LOCAL_DATABASE_NAME',
];
