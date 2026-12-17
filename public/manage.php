<?php if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
?>
<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$pdo = Database::getConnection();
$token = $_GET['token'] ?? '';
$booking = $pdo->prepare("
    SELECT b.*, s.name as service_name, st.name as staff_name, st.phone as staff_phone,
           pg.title as page_title
    FROM bookings b
    LEFT JOIN services s ON b.service_id=s.id
    LEFT JOIN staff st ON b.staff_id=st.id
    LEFT JOIN landing_pages pg ON b.page_id=pg.id
    WHERE b.manage_token = ? AND b.status != 'cancelled'
");
$booking->execute([$token]);
$b = $booking->fetch();
if (!$b) { echo '<h1>Invalid or expired link</h1>'; exit; }
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manage Booking - <?= htmlspecialchars($settings['site_name'] ?? 'BookMe') ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script src="https://cdn.tailwindcss.com"></script>
<style>body{font-family:-apple-system,sans-serif;background:#f3f4f6}</style>
</head>
<body>
<div class="max-w-2xl mx-auto p-8">
    <div class="bg-white rounded-xl shadow-lg p-8">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-calendar-check text-blue-600 text-2xl"></i>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">Your Booking</h1>
            <p class="text-gray-500"><?= htmlspecialchars($b['page_title'] ?? 'BookMe') ?></p>
        </div>
        <div class="bg-gray-50 rounded-xl p-6 space-y-4 mb-6">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center"><i class="fas fa-calendar text-blue-600"></i></div>
                <div><p class="font-medium"><?= date('l, F d, Y', strtotime($b['date'])) ?></p><p class="text-sm text-gray-500"><?= date('h:i A', strtotime($b['time'])) ?> &middot; <?= $b['duration'] ?? 60 ?> mins</p></div>
            </div>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center"><i class="fas fa-list-check text-purple-600"></i></div>
                <div><p class="font-medium"><?= htmlspecialchars($b['service_name'] ?: 'General Service') ?></p></div>
            </div>
            <?php if ($b['staff_name']): ?>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center"><i class="fas fa-user text-green-600"></i></div>
                <div><p class="font-medium"><?= htmlspecialchars($b['staff_name']) ?></p><p class="text-sm text-gray-500">Provider</p></div>
            </div>
            <?php endif; ?>
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center"><i class="fas fa-hashtag text-yellow-600"></i></div>
                <div><p class="font-medium text-sm">Booking ID: <?= substr($b['id'], 0, 8) ?></p><p class="text-sm text-gray-500">Status: <span class="inline-block px-2 py-0.5 bg-green-100 text-green-700 rounded text-xs font-medium"><?= ucfirst($b['status'] ?? 'confirmed') ?></span></p></div>
            </div>
        </div>
        <?php if ($b['status'] !== 'cancelled'): ?>
        <div class="flex gap-3 mb-4">
            <button onclick="cancelBooking()" class="flex-1 bg-red-50 text-red-700 py-3 rounded-xl font-medium hover:bg-red-100 transition"><i class="fas fa-times mr-1"></i> Cancel Booking</button>
            <?php if ($b['staff_phone']): ?>
            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $b['staff_phone']) ?>?text=Hi%2C%20I%20need%20to%20reschedule%20my%20booking%20for%20<?= urlencode($b['service_name'] ?? 'service') ?>%20on%20<?= urlencode($b['date']) ?>%20at%20<?= urlencode($b['time']) ?>"
               target="_blank" class="flex-1 bg-green-50 text-green-700 py-3 rounded-xl font-medium hover:bg-green-100 transition text-center"><i class="fas fa-edit mr-1"></i> Request Reschedule</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 text-sm text-yellow-800">
            <i class="fas fa-info-circle mr-1"></i> You will receive reminders before your appointment. Keep this page open or bookmark it to manage your booking.
        </div>
    </div>
</div>
<script>
function cancelBooking() {
    if (!confirm('Are you sure you want to cancel this booking?')) return;
    fetch('/api/bookings.php?id=<?= $b['id'] ?>', {method:'DELETE', headers:{'X-CSRF-Token':'<?= csrf_token() ?>'}})
    .then(function(r){ return r.json(); }).then(function(d){
        if (d.success) { document.querySelector('button[onclick]').replaceWith('<div class="text-center text-red-600 font-medium">Booking cancelled</div>'); }
        else alert(d.error || 'Error cancelling');
    });
}
</script>
</body>
</html>
