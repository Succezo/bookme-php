<?php
$configFile = __DIR__ . '/config/env.php';
if (is_file($configFile) || is_file(__DIR__ . '/config/db.php') || is_file(__DIR__ . '/.installed')) {
    http_response_code(403);
    exit('Installation is locked.');
}
require_once __DIR__ . '/config/config.php';
$_SESSION['install_token'] ??= bin2hex(random_bytes(32));
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['install_token'], (string) ($_POST['token'] ?? ''))) {
        http_response_code(403);
        exit('Invalid installation session.');
    }
    $adminEmail = filter_var($_POST['admin_email'] ?? '', FILTER_VALIDATE_EMAIL);
    $adminPass = $_POST['admin_password'] ?? '';
    $env = [
        'DB_HOST' => trim($_POST['db_host'] ?? ''),
        'DB_PORT' => 3306,
        'DB_NAME' => trim($_POST['db_name'] ?? ''),
        'DB_USER' => trim($_POST['db_user'] ?? ''),
        'DB_PASS' => $_POST['db_pass'] ?? '',
        'APP_ENV' => 'production',
        'JWT_SECRET' => bin2hex(random_bytes(32)),
    ];
    if (!$adminEmail || strlen($adminPass) < 12 || !$env['DB_USER']
        || !preg_match('/^[a-zA-Z0-9_.-]+$/D', $env['DB_HOST'])
        || !preg_match('/^[a-zA-Z0-9_-]+$/D', $env['DB_NAME'])) {
        $error = 'Check the database details, email and administrator password.';
    } else {
        try {
            foreach ($env as $key => $value) define($key, $value);
            $pdo = Database::getConnection();
            if (!$pdo || $pdo->query('SHOW TABLES')->fetchColumn() !== false) {
                throw new RuntimeException('An empty database is required.');
            }
            require __DIR__ . '/install/schema.php';
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO admins (id, name, email, password, role) VALUES (?,?,?,?,?)')
                ->execute([bin2hex(random_bytes(16)), $adminEmail, $adminEmail, password_hash($adminPass, PASSWORD_DEFAULT), 'admin']);
            $defaults = [
                'site_name' => 'BookMe', 'theme_color' => '#3b82f6', 'currency' => '$',
                'timezone' => 'UTC', 'tax_rate' => '0',
                'smtp_host' => '', 'smtp_port' => '587', 'smtp_user' => '',
                'smtp_pass' => '', 'smtp_secure' => 'tls', 'from_email' => '',
                'from_name' => 'BookMe',
                'cron_secret' => bin2hex(random_bytes(16)),
            ];
            $stmt = $pdo->prepare("INSERT INTO settings (key_name, value) VALUES (?,?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
            foreach ($defaults as $k => $v) $stmt->execute([$k, $v]);
            $content = '<?php return ' . var_export($env, true) . ';';
            $file = fopen($configFile, 'xb');
            if (!$file || fwrite($file, $content) !== strlen($content) || !fclose($file)) {
                throw new RuntimeException('Configuration write failed.');
            }
            $pdo->commit();
            unset($_SESSION['install_token']);
            $success = 'Installation complete.';
        } catch (Throwable $failure) {
            if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
            $error = 'Installation failed. Check PHP extensions, configuration permissions and the empty database before retrying.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Install BookMe</title>
<style>body{font:16px system-ui;max-width:32rem;margin:3rem auto;padding:1rem}input,button{display:block;width:100%;padding:.65rem;margin:.4rem 0 1rem;box-sizing:border-box}button{background:#1944ac;color:white;border:0}</style></head>
<body><h1>Install BookMe</h1>
<?php if ($success): ?><p>Installation complete. <a href="/login.php">Sign in</a></p>
<?php else: ?>
<p>Use an empty database on port 3306.</p>
<p role="alert"><?= htmlspecialchars($error) ?></p>
            <form method="POST"><input type="hidden" name="token" value="<?= $_SESSION['install_token'] ?>">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Database Host</label><input name="db_host" value="localhost" required class="w-full border rounded-lg px-3 py-2"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Database Name</label><input name="db_name" required class="w-full border rounded-lg px-3 py-2"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Database User</label><input name="db_user" required class="w-full border rounded-lg px-3 py-2"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Database Password</label><input type="password" name="db_pass" class="w-full border rounded-lg px-3 py-2"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Admin Email</label><input type="email" name="admin_email" required class="w-full border rounded-lg px-3 py-2"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Admin Password (min 12 chars)</label><input type="password" name="admin_password" required minlength="12" class="w-full border rounded-lg px-3 py-2"></div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2.5 rounded-lg font-semibold">Complete Installation</button>
            </form>
<?php endif; ?>
</body></html>
