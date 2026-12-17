<?php
declare(strict_types=1);
if (session_status() === PHP_SESSION_NONE) { trigger_error("Session not started", E_USER_WARNING); }

function app_url(string $path = ""): string { $scheme = match (true) { (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") => "https", (!empty($_SERVER["HTTP_X_FORWARDED_PROTO"]) && $_SERVER["HTTP_X_FORWARDED_PROTO"] === "https") => "https", default => "http", }; return $scheme . "://" . ($_SERVER["HTTP_HOST"] ?? "localhost") . "/" . ltrim($path, "/"); }

function asset(string $path): string { if (preg_match("~^(https?://|data:)~i", $path)) return $path; return app_url($path); }

function json_response(array|string $data, int $code = 200): never { http_response_code($code); header("Content-Type: application/json; charset=utf-8"); echo is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

function sanitize(?string $value): string { return htmlspecialchars(trim((string) $value), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8"); }

function generate_token(int $length = 32): string { return bin2hex(random_bytes((int) ceil($length / 2))); }

function now(): string { return date("Y-m-d H:i:s"); }
function today(): string { return date("Y-m-d"); }
function is_logged_in(): bool { return !empty($_SESSION["user_id"]); }


function e($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function get_setting(string $key, $default = '') {
    $pdo = Database::getConnection();
    if (!$pdo) return $default;
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = ?");
    $stmt->execute([$key]);
    $value = $stmt->fetchColumn();
    return $value === false || $value === null ? $default : $value;
}
