<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/security.php';

if (is_logged_in()) { header('Location: /admin.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $email = filter_var($email, FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (!$email || !$password) {
        $error = 'Please enter email and password.';
    } else {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, email, name, password, role, login_attempts, locked_until FROM admins WHERE email = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            $error = 'Invalid email or password.';
        } elseif (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            $error = "Account locked due to too many failed attempts. Try again in {$remaining} minutes.";
        } elseif (password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['logged_in_at'] = time();
            $pdo->prepare("UPDATE admins SET login_attempts = 0, locked_until = NULL, last_login_at = NOW() WHERE id = ?")->execute([$user['id']]);
            if (function_exists('audit_log')) audit_log($user['id'], 'login_success', 'admin', $user['id']);
            header('Location: /admin.php');
            exit;
        } else {
            // Increment failed login
            $newAttempts = ($user['login_attempts'] ?? 0) + 1;
            if ($newAttempts >= 5) {
                $lockUntil = date('Y-m-d H:i:s', time() + 900); // 15 min lockout
                $pdo->prepare("UPDATE admins SET login_attempts = ?, locked_until = ? WHERE id = ?")->execute([$newAttempts, $lockUntil, $user['id']]);
                $error = 'Account locked for 15 minutes due to too many failed attempts.';
            } else {
                $pdo->prepare("UPDATE admins SET login_attempts = ? WHERE id = ?")->execute([$newAttempts, $user['id']]);
                $remaining = 5 - $newAttempts;
                $error = "Invalid email or password. {$remaining} attempt(s) remaining before account lockout.";
            }
            if (function_exists('audit_log')) audit_log($user['id'] ?? 0, 'login_failed', 'admin', $user['id'] ?? null, ['email' => $email, 'attempts' => $newAttempts]);
        }
    }
}

$siteName = get_setting('site_name', 'BookMe');
$themeColor = get_setting('theme_color', '#3b82f6');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= htmlspecialchars($siteName) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: { extend: { colors: { primary: '<?= $themeColor ?>' } } }
        }
    </script>
</head>
<body class="min-h-screen flex items-center justify-center bg-gradient-to-br from-primary to-indigo-600 p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
        <div class="text-center mb-8">
            <div class="w-16 h-16 bg-primary/10 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-bolt text-primary text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($siteName) ?></h1>
            <p class="text-gray-500">Admin Login</p>
        </div>
        <?php if ($error): ?>
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6">
            <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>
        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <div class="relative">
                    <i class="fas fa-envelope absolute left-3 top-3 text-gray-400"></i>
                    <input type="email" name="email" required autofocus autocomplete="email" class="w-full border border-gray-300 rounded-lg pl-10 pr-4 py-3 focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="admin@example.com">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                <div class="relative">
                    <i class="fas fa-lock absolute left-3 top-3 text-gray-400"></i>
                    <input type="password" name="password" required autocomplete="current-password" class="w-full border border-gray-300 rounded-lg pl-10 pr-4 py-3 focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="Enter your password">
                </div>
            </div>
            <button type="submit" class="w-full bg-primary text-white py-3 rounded-lg font-semibold hover:opacity-90 transition">
                <i class="fas fa-sign-in-alt mr-2"></i>Sign In
            </button>
        </form>
        <p class="text-center mt-4 text-xs text-gray-400">Powered by <?= APP_NAME ?> v<?= APP_VERSION ?></p>
    </div>
</body>
</html>
