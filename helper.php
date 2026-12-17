<?php
/**
 * Quick Setup Helper
 * Run this if you need to verify or fix your installation
 */
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>BookMe Setup Helper</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-8">
<div class="max-w-4xl mx-auto">
    <h1 class="text-2xl font-bold mb-6">BookMe Setup Helper</h1>
    <?php
    $checks = [];

    // PHP Version
    $checks['PHP Version (8.0+)'] = ['status' => version_compare(PHP_VERSION, '8.0.0', '>='), 'value' => PHP_VERSION];

    // Extensions
    foreach (['PDO', 'pdo_mysql', 'mbstring', 'fileinfo', 'curl', 'json'] as $ext) {
        $checks["Extension: $ext"] = ['status' => extension_loaded($ext), 'value' => $ext];
    }

    // Directories
    $dirs = ['uploads/', 'install/'];
    foreach ($dirs as $dir) {
        $path = __DIR__ . '/' . $dir;
        $checks["Writable: $dir"] = ['status' => is_writable($path), 'value' => $path];
    }

    // .htaccess
    $checks['.htaccess exists'] = ['status' => file_exists(__DIR__ . '/.htaccess'), 'value' => '.htaccess'];

    // Config
    $checks['config.php exists'] = ['status' => file_exists(__DIR__ . '/config/config.php'), 'value' => 'config/config.php'];

    // Database
    if (file_exists(__DIR__ . '/config/config.php')) {
        require_once __DIR__ . '/config/config.php';
        if (defined('DB_HOST')) {
            try {
                $pdo = new PDO("mysql:host=" . DB_HOST, defined('DB_USER') ? DB_USER : 'root', defined('DB_PASS') ? DB_PASS : '');
                $checks['Database connection'] = ['status' => true, 'value' => 'Connected to ' . DB_HOST];
                if (defined('DB_NAME')) {
                    $exists = $pdo->query("SHOW DATABASES LIKE '" . DB_NAME . "'")->rowCount() > 0;
                    $checks["Database: " . DB_NAME] = ['status' => $exists, 'value' => DB_NAME];
                }
            } catch (Exception $e) {
                $checks['Database connection'] = ['status' => false, 'value' => $e->getMessage()];
            }
        }
    }
    ?>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <table class="w-full">
            <thead class="bg-gray-50">
                <tr><th class="text-left p-3">Check</th><th class="text-left p-3">Status</th><th class="text-left p-3">Value</th></tr>
            </thead>
            <tbody>
                <?php foreach ($checks as $name => $info): ?>
                <tr class="border-t">
                    <td class="p-3 font-medium"><?= $name ?></td>
                    <td class="p-3">
                        <?php if ($info['status']): ?>
                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs">✓ OK</span>
                        <?php else: ?>
                            <span class="px-2 py-1 bg-red-100 text-red-700 rounded text-xs">✗ FAIL</span>
                        <?php endif; ?>
                    </td>
                    <td class="p-3 text-sm text-gray-500"><?= e($info['value']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-6 flex gap-3">
        <a href="/install" class="bg-blue-600 text-white px-6 py-3 rounded-lg">Run Installer</a>
        <a href="/" class="bg-gray-600 text-white px-6 py-3 rounded-lg">Go to Site</a>
        <a href="/admin" class="bg-green-600 text-white px-6 py-3 rounded-lg">Go to Admin</a>
    </div>
    <div class="mt-6 p-4 bg-blue-50 rounded-lg">
        <h3 class="font-semibold mb-2">Quick Tips</h3>
        <ul class="text-sm space-y-1 text-gray-600">
            <li>• If database check fails, visit <code>/install</code> to set up the database</li>
            <li>• If directories aren't writable, run: <code>chmod 755 uploads/</code></li>
            <li>• After install, the .installed file will prevent re-running</li>
            <li>• Delete this helper.php file after setup is complete</li>
        </ul>
    </div>
</div>
</body>
</html>
