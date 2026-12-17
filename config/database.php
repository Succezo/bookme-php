<?php
// Legacy database config - loads from env.php if available
$env = [];
if (file_exists(__DIR__ . '/env.php')) {
    $env = require __DIR__ . '/env.php';
}

if (!defined('DB_HOST')) define('DB_HOST', $env['DB_HOST'] ?? 'localhost');
if (!defined('DB_NAME')) define('DB_NAME', $env['DB_NAME'] ?? 'bookme');
if (!defined('DB_USER')) define('DB_USER', $env['DB_USER'] ?? 'root');
if (!defined('DB_PASS')) define('DB_PASS', $env['DB_PASS'] ?? '');
if (!defined('DB_PORT')) define('DB_PORT', $env['DB_PORT'] ?? 3306);
if (!defined('BCRYPT_COST')) define('BCRYPT_COST', $env['BCRYPT_COST'] ?? 12);
