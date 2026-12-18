<?php
declare(strict_types=1);

/**
 * BookMe — Configuration (PHP 8.3+)
 * Single source of truth for all app settings.
 * Version: 2.0.0
 */

// Load environment overrides if available
if (file_exists(__DIR__ . '/env.php')) {
    foreach (require __DIR__ . '/env.php' as $k => $v) {
        if ($v !== null && !defined(strtoupper((string) $k))) {
            define(strtoupper((string) $k), $v);
        }
    }
}

// ─── Session Management (PHP 8.3 hardened) ───────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
           || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    $cookieParams = [
        'lifetime' => 0,          // Session cookie (browser session only)
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ];

    session_set_cookie_params($cookieParams);
    session_name('BOOKMESESSID');

    // PHP 8.3: strict_mode is now default but we enforce explicitly
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    session_start();

    // Regenerate session ID on every request (PHP 8.3: reduces fixation risk)
    if (isset($_SESSION['initiated']) && $_SESSION['initiated'] === true) {
        session_regenerate_id(true);
    }
    $_SESSION['initiated'] = true;
}

// ─── Application Constants (PHP 8.3 readonly pattern) ────────────────
final class AppConfig
{
    public const APP_NAME    = 'BookMe';
    public const APP_VERSION = '2.0.0';
    public const CURRENCY    = '$';

    public const ROOT_PATH  = __DIR__ . '/..';
    public const UPLOAD_PATH = self::ROOT_PATH . '/uploads';
    public const BACKUP_PATH = self::ROOT_PATH . '/backups';
    public const CACHE_PATH  = self::ROOT_PATH . '/cache';
    public const DATA_PATH   = self::ROOT_PATH . '/data';

    public const ALLOWED_IMAGE_TYPES = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
    public const ALLOWED_DOC_TYPES   = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt'];
    public const MAX_UPLOAD_SIZE     = 10 * 1024 * 1024; // 10MB
    public const MAX_IMAGE_SIZE      = 5 * 1024 * 1024;  // 5MB

    public const DEFAULT_TIMEZONE   = 'UTC';
    public const DEFAULT_LANGUAGE   = 'en';
    public const SUPPORTED_LANGUAGES = ['en', 'es', 'fr', 'de', 'pt', 'hi', 'ar'];

    public const RATE_LIMIT_WINDOW    = 60;  // seconds
    public const RATE_LIMIT_MAX_REQ   = 30;  // requests per window
    public const BOOKING_ADVANCE_HOURS = 2;   // min hours before booking

    public static function baseUrl(): string
    {
        $scheme = match (true) {
            (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') => 'https',
            (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') => 'https',
            default => 'http',
        };

        return $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }

    public static function isHttps(): bool
    {
        return str_starts_with(self::baseUrl(), 'https');
    }
}

foreach (['APP_NAME', 'APP_VERSION', 'ROOT_PATH', 'UPLOAD_PATH', 'CACHE_PATH', 'DATA_PATH', 'BACKUP_PATH'] as $key) {
    if (!defined($key)) define($key, constant(AppConfig::class . '::' . $key));
}

// Ensure dirs exist
foreach ([AppConfig::UPLOAD_PATH, AppConfig::BACKUP_PATH, AppConfig::CACHE_PATH, AppConfig::DATA_PATH] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, recursive: true);
    }
}

// ─── Error Reporting ─────────────────────────────────────────────────
$debugMode = file_exists(AppConfig::ROOT_PATH . '/.debug');

if ($debugMode) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', AppConfig::CACHE_PATH . '/php_errors.log');
}

// ─── Database Class (PHP 8.3 typed properties, constructor promotion) ─
final class Database
{
    private static ?PDO $instance = null;
    private static bool $connected = false;

    public static function getConnection(): ?PDO
    {
        if (self::$instance !== null && self::$connected) {
            return self::$instance;
        }

        if (!defined('DB_HOST')) {
            return null;
        }

        try {
            $port = defined('DB_PORT') ? DB_PORT : 3306;
            $dsn  = match (true) {
                str_contains((string) DB_HOST, ':') => 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
                default => 'mysql:host=' . DB_HOST . ';port=' . $port . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            };

            self::$instance = new PDO(
                dsn: $dsn,
                username: DB_USER,
                password: DB_PASS,
                options: [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_PERSISTENT         => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
                ]
            );

            self::$connected = true;
            return self::$instance;

        } catch (PDOException $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            self::$instance  = null;
            self::$connected = false;

            if (file_exists(AppConfig::ROOT_PATH . '/config/db.php')) {
                http_response_code(503);
                if (php_sapi_name() === 'cli') {
                    echo "Database connection error\n";
                } else {
                    echo '<h1>Service Temporarily Unavailable</h1>';
                }
            }
            return null;
        }
    }

    public static function disconnect(): void
    {
        self::$instance  = null;
        self::$connected = false;
    }
}

// ─── Security Headers (PHP 8.3 nonce support ready) ──────────────────
if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Embedder-Policy: require-corp');

    $cspDirectives = [
        'default-src'     => "'self'",
        'script-src'      => "'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdn.tailwindcss.com",
        'style-src'       => "'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com",
        'font-src'        => "'self' https://fonts.gstatic.com data:",
        'img-src'         => "'self' data: blob: https:",
        'connect-src'     => "'self'",
        'frame-src'       => 'https://meet.google.com https://*.zoom.us https://wa.me',
        'base-uri'        => "'self'",
        'form-action'     => "'self'",
        'upgrade-insecure-requests' => '',
    ];

    header('Content-Security-Policy: ' . implode('; ', array_map(
        static fn (string $directive, string $value) => "$directive $value",
        array_keys($cspDirectives),
        $cspDirectives
    )));
}
