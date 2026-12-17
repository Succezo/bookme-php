<?php
/**
 * BookMe — No-Code Installer (standalone, shared hosting friendly)
 *
 * Place this file in your web root and open it in a browser.
 * It will detect your web root and configure everything automatically.
 *
 * USAGE:
 *   1. Upload all files to your web root
 *   2. Create a MySQL database + user (via cPanel/Plesk)
 *   3. Open yoursite.com/bookme_install.php
 *   4. Fill in DB credentials and create your admin account
 *   5. DELETE this file after installation
 */

$step = $_GET['step'] ?? 'welcome';
$msg = '';
$error = '';
$version = '2.0.0';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 'db') {
        $host = trim($_POST['db_host']);
        $port = trim($_POST['db_port'] ?? '3306');
        $name = trim($_POST['db_name']);
        $user = trim($_POST['db_user']);
        $pass = $_POST['db_pass'];

        try {
            $pdo = new PDO("mysql:host=$host;port=$port", $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $stmt = $pdo->query("SELECT VERSION() as v");
            $mysqlVer = $stmt->fetch()['v'];

            // Create DB if not exists
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$name`");

            // Write config
            $cfgDir = __DIR__ . '/config';
            if (!is_dir($cfgDir)) @mkdir($cfgDir, 0755, true);
            $dbCfg = "<?php\nreturn [\n  'host' => '" . addslashes($host) . "',\n  'port' => '" . addslashes($port) . "',\n  'name' => '" . addslashes($name) . "',\n  'user' => '" . addslashes($user) . "',\n  'pass' => '" . addslashes($pass) . "',\n];\n";
            file_put_contents($cfgDir . '/db.php', $dbCfg);
            
            // Legacy config.php for backward compatibility
            $legacyCfg = "<?php
// Auto-generated config
define('DB_HOST', '" . addslashes($host) . "');
define('DB_NAME', '" . addslashes($name) . "');
define('DB_USER', '" . addslashes($user) . "');
define('DB_PASS', '" . addslashes($pass) . "');
define('DB_PORT', '" . addslashes($port) . "');
define('APP_NAME', '" . addslashes($_POST['site_name'] ?? 'BookMe') . "');
";
            @file_put_contents($cfgDir . '/config.php', $legacyCfg);

            // Write env file
            $envCfg = "<?php\nreturn [\n  'APP_ENV' => 'production',\n  'APP_DEBUG' => 'false',\n  'APP_URL' => '" . htmlspecialchars(get_site_url(), ENT_QUOTES) . "',\n  'APP_NAME' => '" . htmlspecialchars($_POST['site_name'] ?? 'BookMe', ENT_QUOTES) . "',\n];\n";
            file_put_contents(__DIR__ . '/includes/env.php', $envCfg);

            // Check for schema
            $schemaFile = __DIR__ . '/database/schema_enhanced.sql';
            if (!file_exists($schemaFile)) {
                // Fall back to basic schema
                $schemaFile = __DIR__ . '/database/schema.sql';
            }

            if (file_exists($schemaFile)) {
                $sql = file_get_contents($schemaFile);
                $pdo->exec($sql);
            }
            
            // Apply missing tables update
            $missingFile = __DIR__ . '/database/missing_tables.sql';
            if (file_exists($missingFile)) {
                $sql = @file_get_contents($missingFile);
                if ($sql) {
                    $pdo->exec($sql);
                }
            }

            $step = 'admin';
            $msg = "Database connected and tables created. Create your admin account:";

        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage() . ". Check credentials.";
        }
    }

    if ($step === 'admin') {
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $name = trim($_POST['name'] ?? 'Admin');
        $siteName = trim($_POST['site_name'] ?? 'BookMe');

        if (!$email || strlen($password) < 8) {
            $error = 'Valid email and 8+ character password required.';
        } else {
            require_once __DIR__ . '/config/config.php';
            require_once __DIR__ . '/includes/functions.php';
            $pdo = Database::getConnection();
            $check = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                $error = 'Admin with that email already exists.';
            } else {
                $id = bin2hex(random_bytes(16));
                $pdo->prepare("INSERT INTO admins (id, email, password, name, role) VALUES (?,?,?,?,'admin')")->execute([$id, $email, hash_password($password), $name]);

                // Update site name
                $pdo->prepare("INSERT INTO settings (admin_id, key_name, value) VALUES (?, 'site_name', ?) ON DUPLICATE KEY UPDATE value = VALUES(value)")->execute([$id, $siteName]);

                file_put_contents(__DIR__ . '/.installed', date('c'));
                $step = 'done';
            }
        }
    }
}

function get_site_url() {
    $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $proto . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>BookMe Installer v<?= htmlspecialchars($version) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
.step-line { display: flex; align-items: center; justify-content: center; gap: 8px; margin-bottom: 24px; }
.step-dot { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px; }
.step-dot.active { background: #2563eb; color: #fff; }
.step-dot.done { background: #10b981; color: #fff; }
.step-dot.pending { background: #e5e7eb; color: #9ca3af; }
.step-line-line { flex: 1; height: 2px; background: #e5e7eb; max-width: 60px; }
.step-line-line.done { background: #10b981; }
</style>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-500 to-indigo-600 py-8 px-4">
<div class="max-w-2xl mx-auto">
  <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
    <div class="bg-blue-600 p-6 text-center">
      <i class="fas fa-calendar-check text-4xl text-white mb-2"></i>
      <h1 class="text-2xl font-bold text-white">BookMe Installer</h1>
      <p class="text-blue-100 text-sm">Version <?= htmlspecialchars($version) ?></p>
    </div>
    <div class="step-line p-4">
      <?php $s1 = $step === 'welcome' ? 'active' : 'done'; $s2 = $step === 'db' || $step === 'admin' || $step === 'done' ? 'active' : ($step === 'welcome' ? 'pending' : 'done'); $s3 = $step === 'done' ? 'done' : 'pending'; ?>
      <div class="step-dot <?= $s1 ?>">1</div><div class="step-line-line <?= $s1 === 'done' ? 'done' : '' ?>"></div>
      <div class="step-dot <?= $s2 ?>">2</div><div class="step-line-line <?= $s2 === 'done' ? 'done' : '' ?>"></div>
      <div class="step-dot <?= $s3 ?>">3</div>
    </div>
    <div class="p-8">

      <?php if ($error): ?><div class="bg-red-50 text-red-700 p-4 rounded-lg mb-6"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>
      <?php if ($msg): ?><div class="bg-green-50 text-green-700 p-4 rounded-lg mb-6"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>

      <?php if ($step === 'welcome'): ?>
        <h2 class="text-xl font-bold mb-4">Welcome to BookMe</h2>
        <p class="text-gray-600 mb-6">This installer will set up your landing page platform in 2 minutes. You'll need your MySQL database credentials.</p>
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
          <h3 class="font-semibold text-blue-900 mb-2"><i class="fas fa-shield-alt"></i> Prerequisites</h3>
          <ul class="text-sm text-blue-800 space-y-1">
            <li>✓ PHP 8.0 or higher with PDO MySQL extension</li>
            <li>✓ MySQL 5.7+ or MariaDB 10.2+</li>
            <li>✓ mod_rewrite enabled (Apache) or equivalent</li>
            <li>✓ A MySQL database and user (create via cPanel)</li>
          </ul>
        </div>
        <form method="post" class="space-y-4">
          <input type="hidden" name="site_name" value="BookMe">
          <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Site Name</label><input type="text" name="site_name" value="BookMe" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="Your Brand Name"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Business Email</label><input type="email" name="contact_email" value="" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="hello@yoursite.com"></div>
          </div>
          <button type="submit" class="w-full bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition">Start Setup →</button>
        </form>

      <?php elseif ($step === 'db'): ?>
        <h2 class="text-xl font-bold mb-4">Database Setup</h2>
        <p class="text-gray-600 mb-6">Enter your MySQL credentials. Create the database in cPanel before proceeding.</p>
        <form method="post" class="space-y-4">
          <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Host</label><input type="text" name="db_host" value="localhost" class="w-full px-3 py-2 border rounded-lg text-sm" required></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Port</label><input type="text" name="db_port" value="3306" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Database Name</label><input type="text" name="db_name" class="w-full px-3 py-2 border rounded-lg text-sm" required placeholder="bookme_db"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Username</label><input type="text" name="db_user" class="w-full px-3 py-2 border rounded-lg text-sm" required></div>
          </div>
          <div><label class="block text-sm font-medium text-gray-700 mb-1">Password</label><input type="password" name="db_pass" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
          <div class="flex gap-3">
            <a href="?step=welcome" class="px-6 py-3 border rounded-lg text-gray-600 hover:bg-gray-50 transition">← Back</a>
            <button type="submit" class="flex-1 bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition">Connect & Create Tables →</button>
          </div>
        </form>

      <?php elseif ($step === 'admin'): ?>
        <h2 class="text-xl font-bold mb-4">Create Admin Account</h2>
        <p class="text-gray-600 mb-6">This will be your login for the admin panel.</p>
        <form method="post" class="space-y-4">
          <div><label class="block text-sm font-medium text-gray-700 mb-1">Your Name</label><input type="text" name="name" class="w-full px-3 py-2 border rounded-lg text-sm" required placeholder="John Doe"></div>
          <div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label><input type="email" name="email" class="w-full px-3 py-2 border rounded-lg text-sm" required placeholder="you@example.com"></div>
          <div><label class="block text-sm font-medium text-gray-700 mb-1">Password (min 8 chars)</label><input type="password" name="password" class="w-full px-3 py-2 border rounded-lg text-sm" required minlength="8"></div>
          <div><label class="block text-sm font-medium text-gray-700 mb-1">Site Name</label><input type="text" name="site_name" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="Your Brand"></div>
          <div class="flex gap-3">
            <a href="?step=db" class="px-6 py-3 border rounded-lg text-gray-600 hover:bg-gray-50 transition">← Back</a>
            <button type="submit" class="flex-1 bg-blue-600 text-white py-3 rounded-lg font-semibold hover:bg-blue-700 transition">Create Account →</button>
          </div>
        </form>

      <?php elseif ($step === 'done'): ?>
        <div class="text-center py-6">
          <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4"><i class="fas fa-check text-4xl text-green-600"></i></div>
          <h2 class="text-2xl font-bold mb-2">Installation Complete!</h2>
          <p class="text-gray-600 mb-6">Your BookMe platform is ready. Login to your admin panel to start building.</p>
          <a href="/login.php" class="inline-block bg-blue-600 text-white px-8 py-3 rounded-lg font-semibold hover:bg-blue-700 transition mb-3">Go to Admin Panel →</a>
          <br><a href="/public/?p=home" class="text-blue-600 hover:underline text-sm">View your landing page →</a>
          <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-left">
            <p class="text-sm text-yellow-800 font-semibold mb-2"><i class="fas fa-exclamation-triangle"></i> Important:</p>
            <ul class="text-sm text-yellow-800 space-y-1">
              <li>1. DELETE this file (bookme_install.php) for security</li>
              <li>2. Set up cron: <code class="bg-yellow-100 px-1 rounded">*/5 * * * * php /path/to/bookme-php/cron.php</code></li>
              <li>3. Configure WhatsApp in Admin → Integrations</li>
            </ul>
          </div>
        </div>
      <?php endif; ?>

      <div class="mt-6 pt-4 border-t text-center text-xs text-gray-400">
        BookMe v<?= htmlspecialchars($version) ?> · <a href="https://github.com" class="hover:text-gray-600">Documentation</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>
