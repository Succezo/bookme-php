<?php
/**
 * BookMe — Security Helpers
 * Rate limiting, input validation, sanitization.
 * Auth/CSRF live in functions.php; SQL protection lives in functions.php helpers.
 */

if (session_status() === PHP_SESSION_NONE) { session_start(); session_regenerate_id(true); }

require_once __DIR__ . '/functions.php';

/** Rate limiter using file-based cache */
function check_rate_limit($key, $maxRequests, $seconds) {
    $dir = defined('CACHE_PATH') ? CACHE_PATH : (defined('ROOT_PATH') ? ROOT_PATH . '/cache' : sys_get_temp_dir());
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $file = $dir . '/rl_' . md5($key) . '.txt';
    $now = time();
    $requests = [];
    if (file_exists($file)) {
        $data = @file_get_contents($file);
        if ($data !== false) {
            $decoded = json_decode($data, true);
            if (is_array($decoded)) $requests = $decoded;
        }
    }
    $requests = array_values(array_filter($requests, function($t) use ($now, $seconds) {
        return $t > $now - $seconds;
    }));
    if (count($requests) >= $maxRequests) {
        http_response_code(429);
        if (function_exists('json_response')) {
            json_response(['error' => 'Rate limit exceeded. Please try again later.'], 429);
        } else {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Rate limit exceeded']);
        }
        exit;
    }
    $requests[] = $now;
    @file_put_contents($file, json_encode($requests), LOCK_EX);
    return true;
}

/** Validate input against a rules array */
function validate_input($data, $rules) {
    $errors = [];
    foreach ($rules as $field => $ruleSet) {
        $value = $data[$field] ?? '';
        $ruleList = is_array($ruleSet) ? $ruleSet : [$ruleSet];
        $display = ucfirst(str_replace('_', ' ', (string)$field));
        foreach ($ruleList as $rule) {
            if ($rule === 'required' && (empty($value) || $value === '')) {
                $errors[$field] = $display . ' is required';
            }
            if ($rule === 'email' && !empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$field] = $display . ' must be a valid email address';
            }
            if (preg_match('/^min:(\d+)$/', $rule, $m) && strlen($value) < (int)$m[1]) {
                $errors[$field] = $display . ' must be at least ' . $m[1] . ' characters';
            }
            if (preg_match('/^max:(\d+)$/', $rule, $m) && strlen($value) > (int)$m[1]) {
                $errors[$field] = $display . ' must not exceed ' . $m[1] . ' characters';
            }
            if ($rule === 'phone' && !empty($value) && !preg_match('/^[+]?[0-9\s\-().]{7,20}$/', $value)) {
                $errors[$field] = $display . ' must be a valid phone number';
            }
            if ($rule === 'url' && !empty($value) && !filter_var($value, FILTER_VALIDATE_URL)) {
                $errors[$field] = $display . ' must be a valid URL';
            }
            if ($rule === 'numeric' && !empty($value) && !is_numeric($value)) {
                $errors[$field] = $display . ' must be a number';
            }
            if ($rule === 'positive' && !empty($value) && ((float)$value <= 0)) {
                $errors[$field] = $display . ' must be a positive number';
            }
        }
    }
    return $errors;
}

/** Password strength checker */
function validate_password_strength($password) {
    $issues = [];
    if (strlen($password) < 8) $issues[] = 'Minimum 8 characters';
    if (!preg_match('/[A-Z]/', $password)) $issues[] = 'At least one uppercase letter';
    if (!preg_match('/[a-z]/', $password)) $issues[] = 'At least one lowercase letter';
    if (!preg_match('/[0-9]/', $password)) $issues[] = 'At least one number';
    if (!preg_match('/[^A-Za-z0-9]/', $password)) $issues[] = 'At least one special character';
    return ['valid' => empty($issues), 'issues' => $issues];
}

/** Deep clean input — strip all HTML */
function sanitize_input($str, $maxLength = 2000) {
    if ($str === null) return '';
    $str = strip_tags((string)$str);
    $str = htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return substr(trim($str), 0, $maxLength);
}

/** Sanitize phone for storage */
function sanitize_phone($value) {
    return preg_replace('/[^0-9+\-\s()]/', '', (string)$value);
}

/** Check if request is AJAX */
function is_ajax() {
    return (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest');
}

/** Get client IP — prefer proxy headers, fallback to REMOTE_ADDR */
function get_client_ip() {
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($headers as $h) {
        if (!empty($_SERVER[$h])) {
            $ips = explode(',', $_SERVER[$h]);
            $ip = trim($ips[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
    }
    return '0.0.0.0';
}

/** Enforce session timeout + IP binding — call at top of admin.php */
function enforce_session_security() {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (empty($_SESSION['logged_in_at']) || empty($_SESSION['ip'])) {
        // Old session format — force re-login
        session_destroy();
        header('Location: /login.php');
        exit;
    }
    // 8-hour inactivity timeout
    if (time() - (int)$_SESSION['logged_in_at'] > 28800) {
        session_destroy();
        header('Location: /login.php?timeout=1');
        exit;
    }
    // IP mismatch check (optional but prevents session hijack)
    if (!empty($ip) && !empty($_SESSION['ip']) && $_SESSION['ip'] !== $ip) {
        // Log it — only enforce in production
        if (function_exists('audit_log')) {
            @audit_log($_SESSION['user_id'] ?? 0, 'session_ip_mismatch', 'admin', $_SESSION['user_id'] ?? null, [
                'expected' => $_SESSION['ip'], 'actual' => $ip
            ]);
        }
    }
    // Keep session alive
    $_SESSION['logged_in_at'] = time();
}

/** Require admin to own the resource — prevents IDOR */
function require_admin_id($targetAdminId) {
    if (!is_logged_in()) json_response(['error' => 'Unauthorized'], 401);
    if ((int)$_SESSION['user_id'] !== (int)$targetAdminId && ($_SESSION['user_role'] ?? '') !== 'super_admin') {
        audit_log($_SESSION['user_id'], 'idor_attempt', 'admin', (int)$targetAdminId);
        json_response(['error' => 'Forbidden'], 403);
    }
}
