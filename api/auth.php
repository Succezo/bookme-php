<?php
/**
 * BookMe Auth API
 * Login, logout, password reset, password change, register.
 * Requires: guard_api() from security_guard.php for non-login actions.
 */

require_once __DIR__ . '/../includes/security_guard.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

switch ($action) {
    case 'login':
        if ($method !== 'POST') json_response(['error' => 'POST required'], 405);
        $ip = get_client_ip();
        if (function_exists('check_rate_limit')) {
            check_rate_limit('login_' . $ip, 10, 300); // 10 attempts per 5 min
        }
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $email = filter_var($email, FILTER_VALIDATE_EMAIL);
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);
        if (!$email || !$password) json_response(['error' => 'Email and password required'], 400);

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, email, name, password, role, login_attempts, locked_until FROM admins WHERE email = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            // Generic message — don't leak which is wrong
            if (function_exists('audit_log')) audit_log(0, 'login_failed', null, null, ['email' => $email, 'ip' => $ip]);
            json_response(['error' => 'Invalid email or password'], 401);
        }
        if (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
            $remaining = ceil((strtotime($user['locked_until']) - time()) / 60);
            if (function_exists('audit_log')) audit_log($user['id'], 'login_locked', 'admin', $user['id']);
            json_response(['error' => "Account locked. Try again in {$remaining} minutes."], 423);
        }
        if (!password_verify($password, $user['password'])) {
            $newAttempts = (int)($user['login_attempts'] ?? 0) + 1;
            if ($newAttempts >= 5) {
                $pdo->prepare("UPDATE admins SET login_attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?")
                    ->execute([$newAttempts, $user['id']]);
                if (function_exists('audit_log')) audit_log($user['id'], 'login_locked_auto', 'admin', $user['id']);
                json_response(['error' => 'Account locked for 15 minutes due to too many failed attempts.'], 423);
            } else {
                $pdo->prepare("UPDATE admins SET login_attempts = ? WHERE id = ?")->execute([$newAttempts, $user['id']]);
                $remaining = 5 - $newAttempts;
                if (function_exists('audit_log')) audit_log($user['id'], 'login_failed', 'admin', $user['id'], ['attempts' => $newAttempts]);
                json_response(['error' => "Invalid email or password. {$remaining} attempt(s) remaining."], 401);
            }
        }
        // Rehash if needed (e.g. bcrypt cost upgrade)
        if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
            $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?")->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_role'] = $user['role'];
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $_SESSION['logged_in_at'] = time();
        $_SESSION['ip'] = $ip;
        $pdo->prepare("UPDATE admins SET login_attempts = 0, locked_until = NULL, last_login_at = NOW(), last_login_ip = ? WHERE id = ?")
            ->execute([$ip, $user['id']]);
        if (function_exists('audit_log')) audit_log($user['id'], 'login_success', 'admin', $user['id']);

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare("INSERT INTO api_tokens (id, admin_id, token, name, expires_at) VALUES (?,?,?,?,DATE_ADD(NOW(), INTERVAL 30 DAY))")
                ->execute([bin2hex(random_bytes(16)), $user['id'], $token, 'remember-me']);
            setcookie('remember_token', $token, time() + 86400 * 30, '/', '', !empty($_SERVER['HTTPS']), true);
        }
        json_response(['success' => true, 'redirect' => '/admin.php']);
        break;

    case 'logout':
        $userId = $_SESSION['user_id'] ?? 0;
        if (function_exists('audit_log')) audit_log($userId, 'logout', 'admin', $userId);
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        if (!empty($_COOKIE['remember_token'])) {
            $pdo = Database::getConnection();
            $pdo->prepare("DELETE FROM api_tokens WHERE token = ? AND name = 'remember-me'")->execute([$_COOKIE['remember_token']]);
            setcookie('remember_token', '', time() - 3600, '/');
        }
        session_destroy();
        json_response(['success' => true, 'redirect' => '/login.php']);
        break;

    case 'forgot':
        if ($method !== 'POST') json_response(['error' => 'POST required'], 405);
        if (function_exists('check_rate_limit')) check_rate_limit('forgot_' . get_client_ip(), 3, 3600);
        $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        if (!$email) json_response(['error' => 'Valid email required'], 400);

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id, name, email FROM admins WHERE email = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare("UPDATE admins SET reset_token = ?, reset_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?")
                ->execute([$token, $user['id']]);
            $resetLink = ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http') . '://'
                       . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/reset.php?token=' . $token;
            send_email($email, "Reset Your Password",
                "<p>Hi " . htmlspecialchars($user['name']) . ",</p>" .
                "<p>Click below to reset your password (valid for 1 hour):</p>" .
                "<p><a href='" . htmlspecialchars($resetLink) . "' style='background:#2563eb;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;'>Reset Password</a></p>" .
                "<p>If you didn't request this, ignore this email.</p>");
            if (function_exists('audit_log')) audit_log($user['id'], 'password_reset_requested', 'admin', $user['id']);
        }
        // Generic message — don't reveal if email exists
        json_response(['success' => true, 'message' => 'If that email is registered, a reset link has been sent.']);
        break;

    case 'reset':
        if ($method !== 'POST') json_response(['error' => 'POST required'], 405);
        $token = preg_replace('/[^a-f0-9]/i', '', $_POST['token'] ?? '');
        $newPw = $_POST['password'] ?? '';
        if (strlen($token) !== 64 || !$newPw) json_response(['error' => 'Invalid token or password'], 400);

        if (function_exists('validate_password_strength')) {
            $check = validate_password_strength($newPw);
            if (!$check['valid']) json_response(['error' => 'Password too weak. ' . implode('. ', $check['issues'])], 400);
        } else {
            if (strlen($newPw) < 8) json_response(['error' => 'Password too short (min 8 chars)'], 400);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id FROM admins WHERE reset_token = ? AND reset_expires_at > NOW() AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        if (!$row) json_response(['error' => 'Invalid or expired reset link'], 400);

        $pdo->prepare("UPDATE admins SET password = ?, reset_token = NULL, reset_expires_at = NULL, login_attempts = 0, locked_until = NULL WHERE id = ?")
            ->execute([password_hash($newPw, PASSWORD_DEFAULT), $row['id']]);
        if (function_exists('audit_log')) audit_log($row['id'], 'password_reset_completed', 'admin', $row['id']);
        json_response(['success' => true, 'message' => 'Password reset successfully']);
        break;

    case 'change_password':
        guard_api();
        $curPw = $_POST['current_password'] ?? '';
        $newPw = $_POST['new_password'] ?? '';
        if (!$curPw || !$newPw) json_response(['error' => 'Current and new password required'], 400);
        if (function_exists('validate_password_strength')) {
            $check = validate_password_strength($newPw);
            if (!$check['valid']) json_response(['error' => 'New password too weak. ' . implode('. ', $check['issues'])], 400);
        } else {
            if (strlen($newPw) < 8) json_response(['error' => 'New password too short'], 400);
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($curPw, $row['password'])) {
            json_response(['error' => 'Current password is incorrect'], 401);
        }
        $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?")
            ->execute([password_hash($newPw, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        if (function_exists('audit_log')) audit_log($_SESSION['user_id'], 'password_changed', 'admin', $_SESSION['user_id']);
        json_response(['success' => true, 'message' => 'Password changed']);
        break;

    default:
        json_response(['error' => 'Unknown action'], 400);
}
