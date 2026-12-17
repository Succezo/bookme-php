<?php
/**
 * BookMe — Security Guards
 * CSRF + auth gating for API endpoints.
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/functions.php';

// Make sure csrf_token() / verify_csrf() exist (functions.php defines both)
if (!function_exists('csrf_token')) {
    function csrf_token() {
        if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }
}
if (!function_exists('verify_csrf')) {
    function verify_csrf() {
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
        if (empty($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'OPTIONS') {
                if (function_exists('audit_log')) {
                    @audit_log(0, 'csrf_failed', null, null, [
                        'ip' => $_SERVER['REMOTE_ADDR'] ?? '?',
                        'path' => $_SERVER['REQUEST_URI'] ?? '?',
                        'method' => $_SERVER['REQUEST_METHOD'] ?? '?',
                    ]);
                }
                http_response_code(403);
                echo json_encode(['error' => 'CSRF token mismatch']);
                exit;
            }
        }
    }
}
if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token() {
        $session = $_SESSION['csrf'] ?? '';
        $headers = function_exists('getallheaders') ? @getallheaders() : [];
        $headerToken = '';
        foreach ($headers as $k => $v) {
            if (strcasecmp($k, 'X-CSRF-Token') === 0 || strcasecmp($k, 'X-CSRFToken') === 0) { $headerToken = $v; break; }
        }
        $bodyToken = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? $headerToken ?? '';
        if (!is_string($bodyToken) || !is_string($session) || $session === '' || !hash_equals($session, $bodyToken)) {
            if (function_exists('audit_log')) {
                @audit_log(0, 'csrf_failed', null, null, [
                    'ip' => $_SERVER['REMOTE_ADDR'] ?? '?',
                    'path' => $_SERVER['REQUEST_URI'] ?? '?',
                ]);
            }
            if (function_exists('json_response')) json_response(['error' => 'Invalid CSRF token'], 403);
            else { http_response_code(403); echo json_encode(['error' => 'Invalid CSRF token']); }
            exit;
        }
    }
}

/** Gate API requests — require auth + CSRF */
function guard_api() {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    // Idempotent methods don't need CSRF
    if (!in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) return;

    $loggedIn = !empty($_SESSION['user_id']);
    if ($loggedIn) {
        verify_csrf_token();
        return;
    }

    // API key fallback for headless requests
    $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if ($apiKey && preg_match('/^[a-f0-9]{32,128}$/i', $apiKey)) {
        try {
            $pdo = Database::getConnection();
            if (!$pdo) return;
            $row = $pdo->prepare("SELECT a.id FROM admins a INNER JOIN api_tokens t ON t.admin_id = a.id WHERE t.token = ? AND t.expires_at > NOW() LIMIT 1");
            $row->execute([$apiKey]);
            if ($row->fetch()) return;
        } catch (Exception $e) {}
    }
    if (function_exists('json_response')) json_response(['error' => 'Unauthorized'], 401);
    else { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); }
    exit;
}

/** Public booking/contact endpoint — CSRF + lightweight rate limit */
function guard_public_booking() {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'], true)) return;
    if (function_exists('check_rate_limit')) {
        check_rate_limit('public:' . ($_SERVER['REMOTE_ADDR'] ?? '?'), 30, 60);
    }
    verify_csrf_token();
}
