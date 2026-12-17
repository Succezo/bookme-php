<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/env.php';
cors();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;
$user = require_auth();
guard_api();

if ($user['role'] !== 'admin') json_response(['error' => 'Admin only'], 403);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    verify_csrf();
    $pdo = Database::getConnection();
    $name = trim($_POST['name'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $body = $_POST['body'] ?? '';
    if (!$name || !$subject || !$body) json_response(['error' => 'All fields required'], 400);

    $id = generate_token(16);
    $pdo->prepare("INSERT INTO campaigns (id, admin_id, name, subject, body, status, sent_count, open_count) VALUES (?,?,?,?,?,'sending',0,0)")->execute([$id, $user['id'], $name, $subject, $body]);

    // Send to contacts in background-ish
    $contacts = $pdo->prepare("SELECT name, email FROM contacts WHERE admin_id = ? AND deleted_at IS NULL AND email IS NOT NULL");
    $contacts->execute([$user['id']]);
    $count = 0;
    foreach ($contacts->fetchAll() as $c) {
        $html = render_email_template('campaign', ['name' => $c['name'], 'message' => $body], get_setting('site_name', 'BookMe'));
        if (send_email_with_admin($user['id'], $c['email'], $subject, '', ['message' => $html], $html)) $count++;
    }
    $pdo->prepare("UPDATE campaigns SET status='sent', sent_count=?, sent_at=NOW() WHERE id=?")->execute([$count, $id]);
    audit_log($user['id'], 'campaign.send', 'campaign', $id, ['count' => $count]);
    json_response(['success' => true, 'id' => $id, 'sent' => $count]);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare("SELECT * FROM campaigns WHERE admin_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$user['id']]);
    json_response(['data' => $stmt->fetchAll()]);
}

json_response(['error' => 'Method not allowed'], 405);
