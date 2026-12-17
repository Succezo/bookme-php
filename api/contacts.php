<?php
/**
 * BookMe — Contact Form API
 * Receives contact submissions from the landing page.
 */

header('Content-Type: application/json; charset=utf-8');
cors();
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . "/../includes/security_guard.php";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/whatsapp.php';

$pdo = Database::getConnection();
guard_public_booking(); // replaced rate limit with HMAC signature guard

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { json_response(['success' => false, 'error' => 'Method not allowed'], 405); }

$input = get_json_input();
if (!$input || empty($input['name']) || empty($input['email'])) {
    json_response(['success' => false, 'error' => 'Missing required fields: name and email'], 400);
}

$email = filter_var(trim($input['email']), FILTER_VALIDATE_EMAIL);
if (!$email) json_response(['success' => false, 'error' => 'Invalid email address'], 400);

$name = htmlspecialchars(substr(trim($input['name']), 0, 100), ENT_QUOTES, 'UTF-8');
if (strlen(trim($input['name'])) < 2) json_response(['success' => false, 'error' => 'Name too short'], 400);

$phone = isset($input['phone']) ? preg_replace("/[^0-9+\- ]/", "", substr($input['phone'], 0, 30)) : '';
$message = isset($input['message']) ? htmlspecialchars(substr($input['message'], 0, 2000), ENT_QUOTES, 'UTF-8') : '';
$source = htmlspecialchars($input['source'] ?? 'contact_form', ENT_QUOTES, 'UTF-8');

// Resolve admin via page_id ONLY (client cannot set admin_id directly)
$adminId = null;
if (!empty($input['page_id'])) {
    $pageId = preg_replace("/[^a-zA-Z0-9_-]/", "", $input['page_id']);
    $stmt = $pdo->prepare("SELECT admin_id FROM pages WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$pageId]);
    $adminId = $stmt->fetchColumn();
}
if (!$adminId) json_response(['success' => false, 'error' => 'Invalid page'], 404);

$id = generate_token(16);
try {
    $stmt = $pdo->prepare("INSERT INTO contacts (id, admin_id, name, email, phone, source, pipeline_stage, notes) VALUES (?,?,?,?,?,?,'lead',?)");
    $stmt->execute([$id, $adminId, $name, $email, $phone, $source, $message]);

    // Send notification email
    $adminEmailStmt = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
    $adminEmailStmt->execute([$adminId]);
    $adminEmail = $adminEmailStmt->fetchColumn();

    if ($adminEmail) {
        send_email_with_admin($adminId, $adminEmail, 'New Contact Form Submission', 'contact_form', [
            'name' => $name, 'email' => $email, 'phone' => $phone, 'message' => $message
        ]);
    }

    // WhatsApp notification to admin
    $settings = get_admin_settings($adminId);
    if (!empty($settings['whatsapp_admin_phone'])) {
        $wa = new WhatsApp($settings);
        $wa->send($settings['whatsapp_admin_phone'], "New contact from $name ($email): " . substr($message, 0, 100));
    }

    // WhatsApp confirmation to visitor
    if ($phone) {
        $wa = new WhatsApp($settings);
        $wa->send($phone, "Hi $name, thanks for contacting us! We'll get back to you shortly.");
    }

    json_response(['success' => true, 'id' => $id]);
} catch (Exception $e) {
    error_log("Contact error: " . $e->getMessage());
    json_response(['success' => false, 'error' => 'Failed to save contact'], 500);
}
