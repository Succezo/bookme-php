<?php
/**
 * BookMe Installer — Step 1: Config + Schema
 * Writes config/db.php safely using var_export (prevents PHP injection).
 */

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';
$version = '1.0.0';
$nextStep = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 1) {
        $configFile = __DIR__ . '/config/db.php';
        $dbData = [
            'host' => $_POST['db_host'] ?? 'localhost',
            'port' => (int)($_POST['db_port'] ?? 3306),
            'name' => $_POST['db_name'] ?? '',
            'user' => $_POST['db_user'] ?? '',
            'pass' => $_POST['db_pass'] ?? '',
        ];
        $content = "<?php return " . var_export($dbData, true) . ";\n";
        if (file_put_contents($configFile, $content)) {
            $nextStep = true;
            $step = 2;
            $success = "Database config saved. Testing connection...";
        } else {
            $error = "Could not write config file. Check permissions on config/ directory.";
        }
    }
    if ($step === 2 || $nextStep) {
        require_once __DIR__ . '/config/config.php';
        $db = require __DIR__ . '/config/db.php';
        $pdo = new PDO('mysql:host=' . $db['host'] . ';port=' . $db['port'], $db['user'], $db['pass']);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . $db['name'] . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `" . $db['name'] . "`");
        $schema = @file_get_contents(__DIR__ . '/install/schema.sql');
        if (!$schema) $schema = @file_get_contents(__DIR__ . '/schema.sql');
        if ($schema) {
            $pdo->exec($schema);
            $success = "Database tables created!";
            $step = 3;
        } else {
            $error = "Schema file not found.";
        }
    }
    if ($step === 3) {
        $adminEmail = filter_var($_POST['admin_email'] ?? '', FILTER_VALIDATE_EMAIL);
        $adminPass = $_POST['admin_password'] ?? '';
        if (!$adminEmail || strlen($adminPass) < 8) {
            $error = 'Valid email and 8+ character password required.';
        } else {
            require_once __DIR__ . '/config/config.php';
            $db = require __DIR__ . '/config/db.php';
            $pdo = new PDO('mysql:host=' . $db['host'] . ';port=' . $db['port'] . ';dbname=' . $db['name'], $db['user'], $db['pass']);
            $adminId = bin2hex(random_bytes(16));
            $hashedPass = password_hash($adminPass, PASSWORD_DEFAULT);
            $apiToken = bin2hex(random_bytes(16));
            $pdo->prepare("INSERT INTO admins (id, name, email, password, role, api_token) VALUES (?,?,?,?,?,?)")
                ->execute([$adminId, $adminEmail, $adminEmail, $hashedPass, 'admin', $apiToken]);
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
            file_put_contents(__DIR__ . '/.installed', 'installed=' . date('Y-m-d H:i:s'));
            $success = "Installation complete! <a href='/login.php'>Login here</a> with $adminEmail.";
            $step = 4;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install — <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen py-8">
    <div class="max-w-lg mx-auto">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <h1 class="text-2xl font-bold mb-1 text-center"><?= APP_NAME ?> Installer</h1>
            <p class="text-gray-500 text-sm text-center mb-6">v<?= APP_VERSION ?> — Step <?= $step ?> of 4</p>
            <?php if ($error): ?><div class="bg-red-50 text-red-700 p-3 rounded-lg mb-4 text-sm"><?= htmlspecialchars($error) ?></div><?php endif; ?>
            <?php if ($success): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg mb-4 text-sm"><?= $success ?></div><?php endif; ?>
            <?php if ($step === 1): ?>
            <form method="POST" class="space-y-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Database Host</label><input name="db_host" value="localhost" required class="w-full border rounded-lg px-3 py-2"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Database Name</label><input name="db_name" required class="w-full border rounded-lg px-3 py-2"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Database User</label><input name="db_user" required class="w-full border rounded-lg px-3 py-2"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Database Password</label><input type="password" name="db_pass" class="w-full border rounded-lg px-3 py-2"></div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2.5 rounded-lg font-semibold">Continue →</button>
            </form>
            <?php elseif ($step === 2 || $nextStep): ?>
            <p class="text-center">Installing database tables...</p>
            <script>setTimeout(function(){location.reload()},3000)</script>
            <?php elseif ($step === 3): ?>
            <form method="POST" class="space-y-4">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Admin Email</label><input type="email" name="admin_email" required class="w-full border rounded-lg px-3 py-2"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Admin Password (min 8 chars)</label><input type="password" name="admin_password" required minlength="8" class="w-full border rounded-lg px-3 py-2"></div>
                <button type="submit" class="w-full bg-blue-600 text-white py-2.5 rounded-lg font-semibold">Complete Installation</button>
            </form>
            <?php elseif ($step === 4): ?>
            <p class="text-center text-green-600 font-semibold"><i class="fas fa-check-circle mr-1"></i> Done!</p>
            <p class="text-center mt-2"><a href="/login.php" class="text-blue-600 hover:underline">Go to Login →</a></p>
            <?php endif; ?>
            <p class="text-center text-xs text-gray-400 mt-6">Delete this file after installation.</p>
        </div>
    </div>
</body>
</html>
