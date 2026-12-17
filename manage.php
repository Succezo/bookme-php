<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = Database::getConnection();
$token = $_GET['t'] ?? '';
$action = $_GET['action'] ?? 'view';

if (!$token) { http_response_code(400); echo "Invalid link"; exit; }

$stmt = $pdo->prepare("SELECT b.*, s.name as service_name, st.name as staff_name FROM bookings b LEFT JOIN services s ON b.service_id = s.id LEFT JOIN staff st ON b.staff_id = st.id WHERE b.manage_token = ? OR b.reschedule_token = ? LIMIT 1");
$stmt->execute([$token, $token]);
$booking = $stmt->fetch();

if (!$booking) { http_response_code(404); echo "Booking not found or link invalid"; exit; }

$siteName = get_setting('site_name', 'BookMe');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'cancel') {
        $pdo->prepare("UPDATE bookings SET status = 'cancelled', cancelled_at = NOW() WHERE id = ?")->execute([$booking['id']]);
        $msg = "Your booking has been cancelled.";
        $stmt = $pdo->prepare("SELECT b.*, s.name as service_name, st.name as staff_name FROM bookings b LEFT JOIN services s ON b.service_id = s.id LEFT JOIN staff st ON b.staff_id = st.id WHERE b.id = ?");
        $stmt->execute([$booking['id']]);
        $booking = $stmt->fetch();
    } elseif ($action === 'reschedule') {
        $newDate = sanitize($_POST['new_date'] ?? '');
        $newTime = sanitize($_POST['new_time'] ?? '');
        if ($newDate && $newTime) {
            $pdo->prepare("UPDATE bookings SET date = ?, time_slot = ?, reschedule_token = ? WHERE id = ?")
                ->execute([$newDate, $newTime, bin2hex(random_bytes(32)), $booking['id']]);
            $msg = "Your booking has been rescheduled.";
            $stmt = $pdo->prepare("SELECT b.*, s.name as service_name, st.name as staff_name FROM bookings b LEFT JOIN services s ON b.service_id = s.id LEFT JOIN staff st ON b.staff_id = st.id WHERE b.id = ?");
            $stmt->execute([$booking['id']]);
            $booking = $stmt->fetch();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Booking - <?= htmlspecialchars($siteName) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
<div class="max-w-md w-full bg-white rounded-xl shadow-lg p-8">
<div class="text-center mb-6">
<i class="fas fa-calendar-check text-blue-600 text-4xl"></i>
<h1 class="text-2xl font-bold mt-3 text-gray-900">Manage Your Booking</h1>
<p class="text-sm text-gray-500"><?= htmlspecialchars($siteName) ?></p>
</div>

<?php if ($msg): ?>
<div class="bg-green-50 border border-green-200 text-green-800 px-4 py-3 rounded-lg text-sm mb-4">
<i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($msg) ?>
</div>
<?php endif; ?>

<div class="border border-gray-200 rounded-lg p-4 mb-4">
<div class="grid grid-cols-2 gap-3 text-sm">
<div><span class="text-gray-500">Service:</span><br><strong><?= htmlspecialchars($booking['service_name'] ?? 'N/A') ?></strong></div>
<div><span class="text-gray-500">Staff:</span><br><strong><?= htmlspecialchars($booking['staff_name'] ?? 'Any') ?></strong></div>
<div><span class="text-gray-500">Date:</span><br><strong><?= date('F j, Y', strtotime($booking['date'])) ?></strong></div>
<div><span class="text-gray-500">Time:</span><br><strong><?= substr($booking['time_slot'], 0, 5) ?></strong></div>
<div><span class="text-gray-500">Status:</span><br>
<span class="inline-block px-2 py-1 rounded text-xs <?= $booking['status'] === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' ?>">
<?= htmlspecialchars($booking['status']) ?>
</span>
</div>
<div><span class="text-gray-500">Name:</span><br><strong><?= htmlspecialchars($booking['visitor_name']) ?></strong></div>
</div>
</div>

<?php if ($booking['status'] !== 'cancelled'): ?>
<div class="space-y-2">
<a href="?t=<?= htmlspecialchars($token) ?>&action=reschedule" class="block w-full bg-blue-600 text-white py-2 rounded-lg text-center font-medium hover:bg-blue-700 transition">
<i class="fas fa-calendar-alt mr-2"></i>Reschedule
</a>
<a href="?t=<?= htmlspecialchars($token) ?>" class="block w-full border border-gray-300 text-gray-700 py-2 rounded-lg text-center font-medium hover:bg-gray-50 transition">
<i class="fas fa-eye mr-2"></i>View Details
</a>
<form method="post" onsubmit="return confirm('Are you sure you want to cancel?')" class="pt-2 border-t border-gray-200 mt-2">
<input type="hidden" name="action" value="cancel">
<button type="submit" class="block w-full bg-red-50 text-red-600 py-2 rounded-lg text-center font-medium hover:bg-red-100 transition">
<i class="fas fa-times-circle mr-2"></i>Cancel Booking
</button>
</form>
</div>
<?php endif; ?>

<?php if ($action === 'reschedule' && $booking['status'] !== 'cancelled'): ?>
<div class="mt-6 p-4 bg-blue-50 rounded-lg">
<h3 class="font-semibold mb-3">Pick New Time</h3>
<form method="post" class="space-y-3">
<input type="hidden" name="action" value="reschedule">
<div>
<label class="block text-xs font-medium text-gray-700 mb-1">New Date</label>
<input type="date" name="new_date" required min="<?= date('Y-m-d') ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2">
</div>
<div>
<label class="block text-xs font-medium text-gray-700 mb-1">New Time</label>
<input type="time" name="new_time" required class="w-full border border-gray-300 rounded-lg px-3 py-2">
</div>
<button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg font-medium">Confirm Reschedule</button>
</form>
</div>
<?php endif; ?>

<div class="text-center text-xs text-gray-400 mt-6">
Powered by <?= htmlspecialchars($siteName) ?>
</div>
</div>
</body>
</html>
