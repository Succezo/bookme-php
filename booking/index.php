<?php if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
?>
<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
Database::getConnection();
$settings = []; $res = Database::getConnection()->query("SELECT key_name, value FROM settings WHERE admin_id IS NULL OR admin_id = 'global'");
while ($r = $res->fetch()) $settings[$r['key_name']] = $r['value'];
$services = Database::getConnection()->query("SELECT * FROM services WHERE is_active = 1 ORDER BY name")->fetchAll();
$staff = Database::getConnection()->query("SELECT * FROM staff WHERE available = 1 ORDER BY name")->fetchAll();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // CSRF validation
        if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            http_response_code(403);
            echo json_encode(['error' => 'Invalid request token']);
            exit;
        }
    $id = bin2hex(random_bytes(16));
    $svcName = sanitize($_POST['service_name'] ?? 'General');
    $stfId = $_POST['staff_id'] ?: null;
    $stmt = Database::getConnection()->prepare("INSERT INTO bookings (id, customer_name, customer_email, customer_phone, service_name, staff_id, date, time, duration, status, notes) VALUES (?,?,?,?,?,?,?,?,?,'confirmed',?)");
    $stmt->execute([$id, sanitize($_POST['name'] ?? ''), filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL) ?: '', sanitize($_POST['phone'] ?? ''), $svcName, $stfId, sanitize($_POST['date'] ?? ''), sanitize($_POST['time'] ?? ''), (int)($_POST['duration'] ?? 60), sanitize($_POST['notes'] ?? '')]);
    $msg = 'Booking confirmed! We will send you a confirmation link shortly.';
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Book Appointment - <?= htmlspecialchars($settings['site_name'] ?? 'BookMe') ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script>tailwind.config={theme:{extend:{colors:{brand:{50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',500:'<?= htmlspecialchars($settings['theme_color'] ?? '#2563eb') ?>',600:'#2563eb',700:'#1d4ed8'}}}}}</script>
</head>
<body class="bg-gray-50 min-h-screen">
<?php if ($msg): ?>
<div class="fixed top-4 left-4 right-4 md:left-auto md:right-4 md:w-96 bg-green-600 text-white p-4 rounded-xl shadow-2xl z-50 flex items-start gap-3">
    <i class="fas fa-check-circle mt-0.5"></i>
    <div><p class="font-medium">Booking Confirmed!</p><p class="text-sm opacity-90"><?= htmlspecialchars($msg) ?></p></div>
    <button onclick="this.parentElement.remove()" class="ml-auto"><i class="fas fa-times"></i></button>
</div>
<?php endif; ?>
<div class="bg-white border-b border-gray-200">
    <nav class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-2"><div class="w-8 h-8 bg-brand-600 rounded-lg flex items-center justify-center"><i class="fas fa-bolt text-white text-sm"></i></div><span class="font-bold text-gray-800"><?= htmlspecialchars($settings['site_name'] ?? 'BookMe') ?></span></div>
        <a href="/" class="text-sm text-gray-600 hover:text-brand-600">Home</a>
    </nav>
</div>
<div class="max-w-6xl mx-auto px-6 py-8">
    <div class="text-center mb-8"><h1 class="text-3xl font-bold text-gray-800 mb-2">Book an Appointment</h1><p class="text-gray-500">Choose your service, date, and preferred time</p></div>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <div class="space-y-4">
            <div class="bg-white rounded-xl p-5 border border-gray-100">
                <h2 class="font-semibold mb-4"><i class="fas fa-concierge-bell text-brand-600 mr-1"></i> Select Service</h2>
                <div class="space-y-2" id="serviceList">
                    <?php foreach ($services as $s): ?>
                    <div class="p-3 border-2 border-gray-100 rounded-xl cursor-pointer hover:border-brand-300 transition service-card" data-duration="<?= $s['duration'] ?>" data-name="<?= htmlspecialchars($s['name']) ?>" data-price="<?= $s['price'] ?>" onclick="selectService(this)">
                        <div class="flex items-center gap-3"><div class="w-10 h-10 rounded-xl flex items-center justify-center text-white text-sm font-bold" style="background:<?= htmlspecialchars($s['color']) ?>"><?= substr($s['name'], 0, 2) ?></div><div><p class="font-medium"><?= htmlspecialchars($s['name']) ?></p><p class="text-sm text-gray-500"><?= $s['duration'] ?> min <?php if ($s['price'] > 0): ?> &middot; <?= CURRENCY ?><?= number_format($s['price'], 2) ?><?php endif; ?></p></div></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="space-y-4">
            <form method="post" id="bookingForm" class="bg-white rounded-xl p-5 border border-gray-100 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <h2 class="font-semibold"><i class="fas fa-user text-brand-600 mr-1"></i> Your Details</h2>
                <input type="hidden" name="service_name" id="serviceNameInput">
                <input type="hidden" name="staff_id" id="staffIdInput">
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-sm font-medium text-gray-700 mb-1">Name *</label><input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-1">Phone *</label><input type="tel" name="phone" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                </div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label><input type="email" name="email" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-sm font-medium text-gray-700 mb-1">Date *</label><input type="date" name="date" required class="w-full px-3 py-2 border rounded-lg text-sm" min="<?= date('Y-m-d') ?>"></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-1">Time *</label><input type="time" name="time" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                </div>
                <?php if ($staff): ?>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Preferred Staff</label><select name="staff_id" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="">Any Available</option><?php foreach ($staff as $s): ?><option value="<?= htmlspecialchars($s['id']) ?>"><?= htmlspecialchars($s['name']) ?> - <?= htmlspecialchars($s['role']) ?></option><?php endforeach; ?></select></div>
                <?php endif; ?>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea></div>
                <button type="submit" id="submitBtn" class="w-full bg-brand-600 text-white py-3 rounded-xl font-medium hover:bg-brand-700">Confirm Booking</button>
            </form>
            <?php if (!empty($settings['wa_token'])): ?>
            <div class="bg-green-50 border border-green-200 rounded-xl p-4 text-center">
                <p class="text-sm text-green-700 mb-2">Need help? Chat with us on WhatsApp</p>
                <a href="https://wa.me/<?= htmlspecialchars($settings['wa_phone_id'] ?? '') ?>" target="_blank" class="inline-flex items-center gap-2 bg-green-600 text-white px-4 py-2 rounded-xl text-sm font-medium"><i class="fab fa-whatsapp"></i> Chat on WhatsApp</a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script>
function selectService(el) {
    document.querySelectorAll('.service-card').forEach(function(c) { c.classList.remove('border-brand-500', 'bg-brand-50'); c.classList.add('border-gray-100'); });
    el.classList.remove('border-gray-100'); el.classList.add('border-brand-500', 'bg-brand-50');
    document.getElementById('serviceNameInput').value = el.dataset.name;
}
document.getElementById('bookingForm').addEventListener('submit', function(e) {
    if (!document.getElementById('serviceNameInput').value) { e.preventDefault(); alert('Please select a service'); }
});
</script>
</body></html>
