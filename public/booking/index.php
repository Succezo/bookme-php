<?php
require_once __DIR__ . "/../../config/config.php";
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/landing.php';
Database::getConnection();
$msg = '';
$services = Database::getConnection()->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name")->fetchAll();
$settings = []; $res = Database::getConnection()->query("SELECT key_name, value FROM settings WHERE admin_id IS NULL OR admin_id = 'global'");
while ($r = $res->fetch()) $settings[$r['key_name']] = $r['value'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = bin2hex(random_bytes(16));
    Database::getConnection()->prepare("INSERT INTO bookings (id, customer_name, customer_email, customer_phone, service_name, date, time, duration, status, notes) VALUES (?,?,?,?,?,?,?,?,'confirmed',?)")
        ->execute([$id, $_POST['name'], $_POST['email'], $_POST['phone'], $_POST['service_name'] ?? 'General', $_POST['date'], $_POST['time'], $_POST['duration'] ?? 60, $_POST['notes'] ?? '']);
    $msg = 'Booking confirmed!';
}
?><!DOCTYPE html><html><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Book</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{colors:{brand:{500:'<?= htmlspecialchars($settings['theme_color'] ?? '#2563eb') ?>',600:'#2563eb'}}}}}</script>
<style>body{font-family:-apple-system,sans-serif}</style>
</head><body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
<?php if ($msg): ?><div class="fixed top-4 right-4 bg-green-600 text-white px-4 py-3 rounded-xl shadow-2xl z-50"><i class="fas fa-check-circle mr-2"></i>Booking confirmed!</div><?php endif; ?>
<div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
    <div class="text-center mb-6"><h2 class="text-xl font-bold">Book Appointment</h2><p class="text-sm text-gray-500">Select service and time</p></div>
    <form method="post" class="space-y-3">
        <div><label class="block text-sm font-medium mb-1">Name</label><input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block text-sm font-medium mb-1">Phone</label><input type="tel" name="phone" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium mb-1">Email</label><input type="email" name="email" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        </div>
        <div><label class="block text-sm font-medium mb-1">Service</label><select name="service_name" class="w-full px-3 py-2 border rounded-lg text-sm"><?php foreach ($services as $s): ?><option value="<?= htmlspecialchars($s['name']) ?>"><?= htmlspecialchars($s['name']) ?> (<?= $s['duration'] ?>min)</option><?php endforeach; ?></select></div>
        <div class="grid grid-cols-2 gap-3">
            <div><label class="block text-sm font-medium mb-1">Date</label><input type="date" name="date" required min="<?= date('Y-m-d') ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium mb-1">Time</label><input type="time" name="time" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        </div>
        <div><label class="block text-sm font-medium mb-1">Notes</label><textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea></div>
        <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-xl font-medium">Confirm Booking</button>
    </form>
</div>
</body></html>
