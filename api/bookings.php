<?php
/**
 * BookMe — Bookings API
 * Handles creation, slot calculation, status updates, and reminders.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../includes/mailer.php';
require_once __DIR__ . '/../includes/whatsapp.php';

header('Content-Type: application/json; charset=utf-8');
cors();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$pdo = Database::getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// GET - fetch available time slots
if ($method === 'GET') {
    $serviceId = $_GET['service_id'] ?? '';
    $date = $_GET['date'] ?? '';
    $staffId = $_GET['staff_id'] ?? '';

    if (!$serviceId || !$date) json_response(['slots' => []]);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) json_response(['slots' => []]);

    $serviceId = preg_replace("/[^a-zA-Z0-9_-]/", "", $serviceId);
    $staffId = $staffId ? preg_replace("/[^a-zA-Z0-9_-]/", "", $staffId) : '';

    $stmt = $pdo->prepare("SELECT id, duration, admin_id FROM services WHERE id = ? AND active = 1 AND deleted_at IS NULL");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
    if (!$service) json_response(['slots' => []]);

    $adminId = $service['admin_id'];
    $duration = (int)$service['duration'];
    $slotDuration = $duration > 0 ? $duration : 30;

    $stmt = $pdo->prepare("SELECT key_name, value FROM settings WHERE admin_id = ? AND key_name IN ('slotDuration','advanceNotice','maxBookingDays','business_hours','timezone')");
    $stmt->execute([$adminId]);
    $settings = [];
    foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $v) $settings[$k] = $v;

    if (!empty($settings['slotDuration'])) $slotDuration = (int)$settings['slotDuration'];
    $advanceNotice = !empty($settings['advanceNotice']) ? (int)$settings['advanceNotice'] : 0;
    $timezone = $settings['timezone'] ?? 'UTC';

    if (!empty($settings['business_hours'])) {
        $hours = explode('-', $settings['business_hours']);
        $startHour = isset($hours[0]) ? (int)str_replace(':', '', $hours[0]) : 900;
        $endHour = isset($hours[1]) ? (int)str_replace(':', '', $hours[1]) : 1700;
    } else { $startHour = 900; $endHour = 1700; }

    $today = date('Y-m-d');
    if ($date < $today) json_response(['slots' => []]);

    $maxDays = !empty($settings['maxBookingDays']) ? (int)$settings['maxBookingDays'] : 30;
    $maxDate = date('Y-m-d', strtotime("+$maxDays days"));
    if ($date > $maxDate) json_response(['slots' => []]);

    // Booked slots
    $sql = "SELECT time_slot FROM bookings WHERE admin_id = ? AND date = ? AND status NOT IN ('cancelled','no_show') AND deleted_at IS NULL";
    $params = [$adminId, $date];
    if ($staffId) { $sql .= " AND staff_id = ?"; $params[] = $staffId; }
    $bs = $pdo->prepare($sql);
    $bs->execute($params);
    $bookedSlots = array_flip($bs->fetchAll(PDO::FETCH_COLUMN));

    $slots = [];
    $interval = 15;

    for ($h = floor($startHour / 100); $h <= floor($endHour / 100); $h++) {
        for ($m = 0; $m < 60; $m += $interval) {
            $slotHour = $h;
            $slotMin = $m;

            if ($date === $today) {
                try {
                    $now = new DateTime('now', new DateTimeZone($timezone));
                    $slotTime = new DateTime($date . ' ' . sprintf('%02d:%02d', $h, $m), new DateTimeZone($timezone));
                    $minTime = clone $now;
                    $minTime->add(new DateInterval('PT' . $advanceNotice . 'H'));
                    if ($slotTime < $minTime) continue;
                } catch (Exception $e) { continue; }
            }

            if ($slotHour * 100 + $slotMin < $startHour || $slotHour * 100 + $slotMin >= $endHour) continue;

            $endSlotMin = $slotMin + $slotDuration;
            $endSlotHour = $slotHour + floor($endSlotMin / 60);
            $endSlotMin = $endSlotMin % 60;
            if ($endSlotHour * 100 + $endSlotMin > $endHour) continue;

            $slotStr = sprintf('%02d:%02d', $slotHour, $slotMin);
            if (isset($bookedSlots[$slotStr])) continue;
            $slots[] = $slotStr;
        }
    }

    json_response(['slots' => $slots, 'duration' => $slotDuration]);
}

// POST - create booking
if ($method === 'POST' && empty($action)) {
    check_rate_limit("booking:" . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 10, 60);

    $input = get_json_input();
    if (!$input || empty($input['service_id']) || empty($input['date']) || empty($input['time_slot']) || empty($input['name']) || empty($input['email'])) {
        json_response(['success' => false, 'error' => 'Missing required fields'], 400);
    }

    $email = filter_var($input['email'], FILTER_VALIDATE_EMAIL);
    if (!$email) json_response(['success' => false, 'error' => 'Invalid email'], 400);

    $serviceId = preg_replace("/[^a-zA-Z0-9_-]/", "", $input['service_id']);
    $pageId = !empty($input['page_id']) ? preg_replace("/[^a-zA-Z0-9_-]/", "", $input['page_id']) : null;
    $staffId = !empty($input['staff_id']) ? preg_replace("/[^a-zA-Z0-9_-]/", "", $input['staff_id']) : null;
    $name = htmlspecialchars(substr(trim($input['name']), 0, 100), ENT_QUOTES, 'UTF-8');
    $phone = isset($input['phone']) ? preg_replace("/[^0-9+\- ]/", "", substr($input['phone'], 0, 30)) : '';
    $notes = isset($input['notes']) ? htmlspecialchars(substr($input['notes'], 0, 1000), ENT_QUOTES, 'UTF-8') : '';
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $input['date']) ? $input['date'] : '';
    $timeSlot = preg_match('/^\d{2}:\d{2}$/', $input['time_slot']) ? $input['time_slot'] : '';
    if (!$date || !$timeSlot) json_response(['success' => false, 'error' => 'Invalid date or time'], 400);

    $stmt = $pdo->prepare("SELECT id, admin_id FROM services WHERE id = ? AND active = 1 AND deleted_at IS NULL");
    $stmt->execute([$serviceId]);
    $service = $stmt->fetch();
    if (!$service) json_response(['success' => false, 'error' => 'Service not found'], 404);

    $adminId = $service['admin_id'];

    // Check slot availability
    $checkSql = "SELECT id FROM bookings WHERE admin_id = ? AND date = ? AND time_slot = ? AND status NOT IN ('cancelled','no_show') AND deleted_at IS NULL";
    $checkParams = [$adminId, $date, $timeSlot];
    if ($staffId) { $checkSql .= " AND staff_id = ?"; $checkParams[] = $staffId; }
    $stmt = $pdo->prepare($checkSql);
    $stmt->execute($checkParams);
    if ($stmt->fetchColumn()) json_response(['success' => false, 'error' => 'This slot is no longer available'], 409);

    $bookingId = generate_token(16);
    $manageToken = bin2hex(random_bytes(20));

    try {
        $stmt = $pdo->prepare("INSERT INTO bookings (id, admin_id, page_id, service_id, staff_id, visitor_name, visitor_email, visitor_phone, date, time_slot, notes, status, manage_token) VALUES (?,?,?,?,?,?,?,?,?,?,?,'pending',?)");
        $stmt->execute([$bookingId, $adminId, $pageId, $serviceId, $staffId, $name, $email, $phone, $date, $timeSlot, $notes, $manageToken]);

        $stmt = $pdo->prepare("SELECT name FROM services WHERE id = ?");
        $stmt->execute([$serviceId]);
        $serviceName = $stmt->fetchColumn() ?: '';

        // Add or update contact
        $stmt = $pdo->prepare("INSERT INTO contacts (id, admin_id, name, email, phone, source, pipeline_stage) VALUES (?,?,?,?,?,'website','lead') ON DUPLICATE KEY UPDATE name=VALUES(name), phone=VALUES(phone), updated_at=NOW()");
        $stmt->execute([generate_token(16), $adminId, $name, $email, $phone]);

        $manageUrl = (Env::hostname()) . '/manage/' . $manageToken;
        $subject = 'Booking Pending - ' . ($serviceName ?: 'Appointment');

        send_email_with_admin($adminId, $email, $subject, 'booking_confirmed', [
            'name' => $name, 'service' => $serviceName, 'date' => $date, 'time' => $timeSlot, 'link' => $manageUrl
        ]);

        if ($phone) {
            $wa = new WhatsApp(get_admin_settings($adminId));
            $wa->send($phone, "Hi $name! Your booking for $serviceName on $date at $timeSlot is pending. We'll confirm shortly. Manage: $manageUrl");
        }

        // Get admin email for notification
        $adminEmailStmt = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
        $adminEmailStmt->execute([$adminId]);
        $adminEmail = $adminEmailStmt->fetchColumn();
        if ($adminEmail) {
            send_email_with_admin($adminId, $adminEmail, 'New Booking Received', 'contact_form', [
                'name' => $name, 'email' => $email, 'message' => "New booking for $serviceName on $date at $timeSlot",
            ]);
        }

        $reminderStmt = $pdo->prepare("SELECT value FROM settings WHERE admin_id = ? AND key_name = 'reminder_hours_before'");
        $reminderStmt->execute([$adminId]);
        $reminderHrs = (int)($reminderStmt->fetchColumn() ?: 24);
        $reminderTime = date('Y-m-d H:i:s', strtotime($date . ' ' . $timeSlot . " -$reminderHrs hours"));

        if ($reminderTime > date('Y-m-d H:i:s')) {
            $rs = $pdo->prepare("INSERT INTO booking_reminders (id, booking_id, admin_id, type, send_at, channel) VALUES (?,?,?,?,?,?)");
            $rs->execute([generate_token(16), $bookingId, $adminId, 'reminder', $reminderTime, 'both']);
        }

        $approvalStmt = $pdo->prepare("SELECT value FROM settings WHERE admin_id = ? AND key_name = 'requireApproval'");
        $approvalStmt->execute([$adminId]);
        if (empty($approvalStmt->fetchColumn())) {
            $pdo->prepare("UPDATE bookings SET status = 'confirmed', confirmed_at = NOW() WHERE id = ?")->execute([$bookingId]);
            send_email_with_admin($adminId, $email, 'Booking Confirmed - ' . ($serviceName ?: 'Appointment'), 'booking_confirmed', [
                'name' => $name, 'service' => $serviceName, 'date' => $date, 'time' => $timeSlot, 'link' => $manageUrl
            ]);
        }

        json_response(['success' => true, 'booking_id' => $bookingId, 'manage_token' => $manageToken]);

    } catch (Exception $e) {
        error_log("Booking error: " . $e->getMessage());
        json_response(['success' => false, 'error' => 'Booking failed'], 500);
    }
}

// PATCH - update booking status (AUTH REQUIRED)
if ($method === 'PATCH') {
    $user = require_auth();
guard_api();

    $input = get_json_input();
    if (empty($input['id']) || empty($input['status'])) json_response(['success' => false, 'error' => 'id and status required'], 400);

    $bookingId = preg_replace("/[^a-zA-Z0-9_-]/", "", $input['id']);
    $allowed = ['confirmed', 'completed', 'cancelled', 'no_show', 'pending'];
    if (!in_array($input['status'], $allowed)) json_response(['success' => false, 'error' => 'Invalid status'], 400);

    // Verify ownership
    $own = $pdo->prepare("SELECT id, admin_id FROM bookings WHERE id = ?");
    $own->execute([$bookingId]);
    $booking = $own->fetch();
    if (!$booking) json_response(['success' => false, 'error' => 'Not found'], 404);
    if ($booking['admin_id'] !== $user['id']) json_response(['success' => false, 'error' => 'Forbidden'], 403);

    $setTimeField = '';
    switch ($input['status']) {
        case 'confirmed': $setTimeField = 'confirmed_at = NOW()'; break;
        case 'completed': $setTimeField = 'completed_at = NOW()'; break;
        case 'cancelled': $setTimeField = 'cancelled_at = NOW()'; break;
    }

    $sql = "UPDATE bookings SET status = ?" . ($setTimeField ? ", " . $setTimeField : "") . " WHERE id = ? AND admin_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$input['status'], $bookingId, $user['id']]);

    json_response(['success' => true]);
}

json_response(['success' => false, 'error' => 'Method not allowed'], 405);
