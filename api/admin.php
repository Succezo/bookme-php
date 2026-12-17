<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
$pdo = Database::getConnection();
$user = require_auth();
guard_api();
header('Content-Type: application/json');

// Ensure admin only
if ($user['role'] !== 'admin') json_response(['error' => 'Admin only'], 403);

$data = get_json_input();

// Services CRUD
if (($_SERVER['REQUEST_METHOD'] === 'GET') && (($_GET['resource'] ?? '') === 'services')) {
    $page = max(1, (int)($_GET['page'] ?? 1));
    $per = min(50, (int)($_GET['per_page'] ?? 20));
    $r = paginate('services', $page, $per, "admin_id = ? AND deleted_at IS NULL", [$user['id']]);
    json_response($r);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($data['resource'] ?? '') === 'services') {
    verify_csrf();
    $id = generate_token(16);
    $pdo->prepare("INSERT INTO services (id, admin_id, name, description, duration, price, is_active, sort_order) VALUES (?,?,?,?,?,?,?,?)")->execute([
        $id, $user['id'], $data['name'], $data['description'] ?? '', $data['duration'] ?? 30, $data['price'] ?? 0, $data['is_active'] ?? 1, $data['sort_order'] ?? 0
    ]);
    audit_log($user['id'], 'service.create', 'service', $id);
    json_response(['id' => $id]);
}
if ($_SERVER['REQUEST_METHOD'] === 'PUT' && preg_match('#/services/([^/]+)$#', $_SERVER['PATH_INFO'] ?? '', $m)) {
    verify_csrf();
    $id = $m[1];
    $set = []; $params = [];
    foreach (['name','description','duration','price','is_active','sort_order'] as $f) { if (isset($data[$f])) { $set[] = "$f=?"; $params[] = $data[$f]; } }
    if ($set) { $params[] = $id; $params[] = $user['id']; $pdo->prepare("UPDATE services SET " . implode(',', $set) . " WHERE id=? AND admin_id=?")->execute($params); }
    json_response(['message' => 'Updated']);
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && preg_match('#/services/([^/]+)$#', $_SERVER['PATH_INFO'] ?? '', $m)) {
    verify_csrf();
    $id = $m[1];
    $pdo->prepare("UPDATE services SET deleted_at=NOW() WHERE id=? AND admin_id=?")->execute([$id, $user['id']]);
    audit_log($user['id'], 'service.delete', 'service', $id);
    json_response(['message' => 'Deleted']);
}

// Staff CRUD
if (($_SERVER['REQUEST_METHOD'] === 'GET') && (($_GET['resource'] ?? '') === 'staff')) {
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE admin_id = ? AND deleted_at IS NULL ORDER BY sort_order, name");
    $stmt->execute([$user['id']]); json_response(['data' => $stmt->fetchAll()]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($data['resource'] ?? '') === 'staff') {
    verify_csrf();
    $id = generate_token(16);
    $pdo->prepare("INSERT INTO staff (id, admin_id, name, email, phone, color, bio, is_active, sort_order) VALUES (?,?,?,?,?,?,?,?,?)")->execute([
        $id, $user['id'], $data['name'], $data['email'] ?? '', $data['phone'] ?? '', $data['color'] ?? '#2563eb', $data['bio'] ?? '', $data['is_active'] ?? 1, $data['sort_order'] ?? 0
    ]);
    json_response(['id' => $id]);
}
if ($_SERVER['REQUEST_METHOD'] === 'PUT' && preg_match('#/staff/([^/]+)$#', $_SERVER['PATH_INFO'] ?? '', $m)) {
    verify_csrf();
    $id = $m[1];
    $set = []; $params = [];
    foreach (['name','email','phone','color','bio','is_active','sort_order'] as $f) { if (isset($data[$f])) { $set[] = "$f=?"; $params[] = $data[$f]; } }
    if ($set) { $params[] = $id; $params[] = $user['id']; $pdo->prepare("UPDATE staff SET " . implode(',', $set) . " WHERE id=? AND admin_id=?")->execute($params); }
    json_response(['message' => 'Updated']);
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && preg_match('#/staff/([^/]+)$#', $_SERVER['PATH_INFO'] ?? '', $m)) {
    verify_csrf();
    $id = $m[1];
    $pdo->prepare("UPDATE staff SET deleted_at=NOW() WHERE id=? AND admin_id=?")->execute([$id, $user['id']]);
    json_response(['message' => 'Deleted']);
}

// Pages CRUD
if (($_SERVER['REQUEST_METHOD'] === 'GET') && (($_GET['resource'] ?? '') === 'pages')) {
    $stmt = $pdo->prepare("SELECT * FROM pages WHERE admin_id = ? AND deleted_at IS NULL ORDER BY created_at DESC");
    $stmt->execute([$user['id']]); json_response(['data' => $stmt->fetchAll()]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($data['resource'] ?? '') === 'pages') {
    verify_csrf();
    $id = generate_token(16);
    $slug = ensure_unique_slug($pdo, slugify($data['title'] ?? 'page-' . $id), $user['id']);
    $pdo->prepare("INSERT INTO pages (id, admin_id, title, slug, content, status, is_published) VALUES (?,?,?,?,?,?,?)")->execute([
        $id, $user['id'], $data['title'], $slug, $data['content'] ?? '', $data['status'] ?? 'draft', $data['is_published'] ?? 0
    ]);
    json_response(['id' => $id, 'slug' => $slug]);
}
if ($_SERVER['REQUEST_METHOD'] === 'PUT' && preg_match('#/pages/([^/]+)$#', $_SERVER['PATH_INFO'] ?? '', $m)) {
    verify_csrf();
    $id = $m[1];
    $set = []; $params = [];
    foreach (['title','content','status','is_published'] as $f) { if (isset($data[$f])) { $set[] = "$f=?"; $params[] = $data[$f]; } }
    if ($set) { $params[] = $id; $params[] = $user['id']; $pdo->prepare("UPDATE pages SET " . implode(',', $set) . " WHERE id=? AND admin_id=?")->execute($params); }
    json_response(['message' => 'Updated']);
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && preg_match('#/pages/([^/]+)$#', $_SERVER['PATH_INFO'] ?? '', $m)) {
    verify_csrf();
    $id = $m[1];
    $pdo->prepare("UPDATE pages SET deleted_at=NOW() WHERE id=? AND admin_id=?")->execute([$id, $user['id']]);
    json_response(['message' => 'Deleted']);
}

// Dashboard stats
if (($_SERVER['REQUEST_METHOD'] === 'GET') && (($_GET['resource'] ?? '') === 'dashboard')) {
    $period = $_GET['period'] ?? 'week';
    $since = match($period) { 'day' => '1 DAY', 'week' => '7 DAY', 'month' => '30 DAY', 'year' => '365 DAY' };
    $stats = [];
    $stats['bookings_total'] = (int)$pdo->prepare("SELECT COUNT(*) FROM bookings WHERE admin_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL {$since})")->execute([$user['id']]) ? 0 : 0;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE admin_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL {$since})");
    $stmt->execute([$user['id']]);
    $stats['bookings_total'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE admin_id = ? AND status = 'pending' AND created_at >= DATE_SUB(NOW(), INTERVAL {$since})");
    $stmt->execute([$user['id']]);
    $stats['bookings_pending'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE admin_id = ? AND status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL {$since})");
    $stmt->execute([$user['id']]);
    $stats['bookings_completed'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM pages WHERE admin_id = ? AND is_published = 1");
    $stmt->execute([$user['id']]);
    $stats['pages_published'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM contacts WHERE admin_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL {$since})");
    $stmt->execute([$user['id']]);
    $stats['contacts'] = (int)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM chats WHERE admin_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL {$since})");
    $stmt->execute([$user['id']]);
    $stats['chats'] = (int)$stmt->fetchColumn();

    // Chart data
    $chart = [];
    for ($i = 6; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $c = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE admin_id = ? AND date = ?");
        $c->execute([$user['id'], $d]);
        $chart[] = ['date' => $d, 'count' => (int)$c->fetchColumn()];
    }
    $stats['chart'] = $chart;
    json_response($stats);
}

json_response(['error' => 'Not found'], 404);
