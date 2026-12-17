<?php
/**
 * BookMe Cron Endpoint — runs scheduled tasks:
 *   - Appointment reminders (1hr + 24hr before)
 *   - Expired hold releases
 *   - Cleanup old logs
 * Call with: GET /cron.php?key=CRON_SECRET
 */

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/notifications.php';
$pdo = Database::getConnection();

$secret = $_GET['key'] ?? '';
$expected = get_setting('cron_secret', '');
if ($secret !== $expected) { http_response_code(403); echo json_encode(['error'=>'Forbidden']); exit; }

header('Content-Type: application/json');
$results = [];

// 1. Send appointment reminders (1hr before)
try {
  $stmt = $pdo->prepare("
    SELECT b.*, s.name as service_name, s.duration,
           c.name as customer_name, c.email as customer_email, c.phone as customer_phone,
           st.name as staff_name
    FROM bookings b
    LEFT JOIN services s ON b.service_id = s.id
    LEFT JOIN customers c ON b.customer_id = c.id
    LEFT JOIN staff st ON b.staff_id = st.id
    WHERE b.status = 'confirmed'
      AND b.date = DATE_ADD(NOW(), INTERVAL 1 DAY)
      AND b.time BETWEEN DATE_FORMAT(NOW(), '%H:%i') AND DATE_ADD(NOW(), INTERVAL 2 HOUR)
  ");
  $stmt->execute();
  $reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);
  $count = 0;
  foreach ($reminders as $r) {
    send_notification($pdo, $r['id'], 'reminder_1hr',
      "Reminder: {$r['service_name']} tomorrow at {$r['time']} with {$r['staff_name']}"
    );
    send_whatsapp_message($pdo, $r['customer_phone'] ?: null,
      "📅 Reminder: Your appointment for {$r['service_name']} is tomorrow at {$r['time']}. See you then!"
    );
    $count++;
  }
  $results['reminders_1hr'] = $count;
} catch (Exception $e) { $results['reminders_1hr'] = 'error: '.$e->getMessage(); }

// 2. Send 24hr reminders
try {
  $stmt = $pdo->prepare("
    SELECT b.*, s.name as service_name, st.name as staff_name,
           c.email as customer_email, c.phone as customer_phone
    FROM bookings b
    LEFT JOIN services s ON b.service_id = s.id
    LEFT JOIN staff st ON b.staff_id = st.id
    LEFT JOIN customers c ON b.customer_id = c.id
    WHERE b.status = 'confirmed'
      AND b.date = DATE_ADD(NOW(), INTERVAL 2 DAY)
  ");
  $stmt->execute();
  $count = 0;
  foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    send_notification($pdo, $r['id'], 'reminder_24hr',
      "Reminder: {$r['service_name']} on {$r['date']} at {$r['time']}"
    );
    $count++;
  }
  $results['reminders_24hr'] = $count;
} catch (Exception $e) { $results['reminders_24hr'] = 'error: '.$e->getMessage(); }

// 3. Mark past bookings as completed
try {
  $stmt = $pdo->prepare("
    UPDATE bookings SET status = 'completed'
    WHERE status = 'confirmed'
      AND CONCAT(date, ' ', time) < NOW()
      AND date <= CURDATE()
  ");
  $results['completed'] = $stmt->execute() ? $stmt->rowCount() : 0;
} catch (Exception $e) { $results['completed'] = 'error: '.$e->getMessage(); }

// 4. Cleanup old logs (>90 days)
try {
  $results['logs_cleaned'] = $pdo->exec("DELETE FROM activity_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)");
} catch (Exception $e) { $results['logs_cleaned'] = 'error: '.$e->getMessage(); }

// 5. Cleanup old chat messages (>30 days)
try {
  $results['chat_cleaned'] = $pdo->exec("DELETE FROM chat_messages WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
} catch (Exception $e) { $results['chat_cleaned'] = 'error: '.$e->getMessage(); }

// 6. Generate cron secret if not set
if (empty($expected)) {
  $cronSecret = bin2hex(random_bytes(16));
  $pdo->prepare("INSERT INTO settings (key_name, value) VALUES (?,?) ON DUPLICATE KEY UPDATE value = VALUES(value)")
    ->execute(['cron_secret', $cronSecret]);
  $results['cron_secret'] = $cronSecret;
}

echo json_encode(['success' => true, 'results' => $results, 'timestamp' => date('Y-m-d H:i:s')]);
