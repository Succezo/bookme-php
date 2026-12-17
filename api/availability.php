<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
$pdo = Database::getConnection();
header('Content-Type: application/json; charset=utf-8');

$date = $_GET['date'] ?? date('Y-m-d');
$serviceId = $_GET['service_id'] ?? '';
$staffId = $_GET['staff_id'] ?? '';

if (!$serviceId) json_response(['error' => 'service_id required'], 400);

$serviceId = preg_replace("/[^a-zA-Z0-9_-]/", "", $serviceId);
$staffId = !empty($staffId) ? preg_replace("/[^a-zA-Z0-9_-]/", "", $staffId) : '';

$svc = $pdo->prepare("SELECT duration, admin_id FROM services WHERE id = ? AND active = 1 AND deleted_at IS NULL");
$svc->execute([$serviceId]);
$s = $svc->fetch();
if (!$s) json_response(['error' => 'Service not found'], 404);

$adminId = $s['admin_id'];
$duration = (int)$s['duration'];

$st = $pdo->prepare("SELECT key_name, value FROM settings WHERE admin_id = ?");
$st->execute([$adminId]);
$setArr = [];
foreach ($st->fetchAll() as $r) $setArr[$r['key_name']] = $r['value'];

$hours = $setArr['business_hours'] ?? '09:00-17:00';
$parts = explode('-', $hours);
$start = $parts[0] ?? '09:00';
$end = $parts[1] ?? '17:00';

$slots = [];
$interval = 30;
try {
    $dt = new DateTime($date . ' ' . $start);
    $endDt = new DateTime($date . ' ' . $end);

    while ($dt < $endDt) {
        $slot = $dt->format('H:i');
        $params = [$adminId, $date, $slot, $serviceId];
        $checkSql = "SELECT id FROM bookings WHERE admin_id = ? AND date = ? AND time_slot = ? AND service_id = ? AND status NOT IN ('cancelled','no_show') AND deleted_at IS NULL";
        if ($staffId) { $checkSql .= " AND staff_id = ?"; $params[] = $staffId; }
        $exists = $pdo->prepare($checkSql);
        $exists->execute($params);
        if (!$exists->fetchColumn()) {
            $slots[] = $slot;
        }
        $dt->modify("+{$interval} minutes");
    }
} catch (Exception $e) {
    json_response(['error' => 'Invalid date'], 400);
}

json_response(['slots' => $slots]);
