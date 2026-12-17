<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/landing.php';

$pdo = Database::getConnection();
$siteName = get_setting('site_name', 'BookMe');
$themeColor = get_setting('theme_color', '#3b82f6');
$sitePhone = get_setting('site_phone', '');
$siteEmail = get_setting('site_email', '');

// Slug route: /p/{slug}
$uri = trim(parse_url($_SERVER["REQUEST_URI"] ?? "/", PHP_URL_PATH), "/");
if (preg_match('#^p/([a-z0-9-]+)$#i', $uri, $m)) {
    $stmt = $pdo->prepare("SELECT * FROM landing_pages WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$m[1]]);
    $page = $stmt->fetch();
    if (!$page) { http_response_code(404); echo "<h1>Page not found</h1>"; exit; }
    Landing::recordView($pdo, $page['id']);
    $blocks = json_decode($page["blocks"] ?? "[]", true) ?: [];
    $heroTitle = $page['title'];
    $heroSubtitle = $page['description'] ?? '';
    $seoTitle = $page['seo_title'] ?? $page['title'];
    $seoDesc = $page['seo_description'] ?? $page['description'] ?? '';
    $ogImage = $page['og_image'] ?? '';
    $waPhone = get_setting('whatsapp_phone', '');
    $waMsg = get_setting('whatsapp_message', 'Hello! I want to book an appointment.');
    $services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order LIMIT 6")->fetchAll();
    $staffList = $pdo->query("SELECT * FROM staff WHERE is_active = 1 ORDER BY name")->fetchAll();
    include __DIR__ . '/public_landing.php';
    exit;
}

// Root URL - show default landing with dynamic blocks
$page = null;
$stmt = $pdo->prepare("SELECT * FROM landing_pages WHERE status = 'published' AND is_default = 1 LIMIT 1");
$stmt->execute();
$page = $stmt->fetch();
if (!$page) {
    $stmt = $pdo->prepare("SELECT * FROM landing_pages WHERE status = 'published' LIMIT 1");
    $stmt->execute();
    $page = $stmt->fetch();
}
$blocks = $page ? json_decode($page["blocks"] ?? "[]", true) : [];
$heroTitle = $page['title'] ?? $siteName;
$heroSubtitle = $page['description'] ?? 'Book appointments instantly';
$services = $pdo->query("SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order LIMIT 6")->fetchAll();
$staffList = $pdo->query("SELECT * FROM staff WHERE is_active = 1 ORDER BY name")->fetchAll();
$waPhone = get_setting('whatsapp_phone', '');
$waMsg = get_setting('whatsapp_message', 'Hello! I want to book an appointment.');

// If no custom blocks, render default template
if (empty($blocks)):
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($siteName) ?></title>
<meta name="description" content="<?= htmlspecialchars($heroSubtitle) ?>">
<meta name="theme-color" content="<?= htmlspecialchars($themeColor) ?>">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script>
tailwind.config = {
  theme: { extend: { colors: { primary: '<?= $themeColor ?>' } } }
}
</script>
<style>
.hero-gradient { background: linear-gradient(135deg, <?= $themeColor ?> 0%, <?= $themeColor ?>cc 100%); }
.chat-widget { transition: all 0.3s ease; }
.whatsapp-float { position: fixed; bottom: 20px; right: 20px; z-index: 9999; }
.calendar-grid { display: grid; grid-template-columns: repeat(7, 1fr); gap: 4px; }
.time-slot { padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 6px; text-align: center; cursor: pointer; font-size: 12px; }
.time-slot:hover { border-color: <?= $themeColor ?>; }
.time-slot.selected { background: <?= $themeColor ?>; color: white; border-color: <?= $themeColor ?>; }
</style>
</head>
<body class="min-h-screen bg-white">
<nav class="bg-white shadow-sm sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between h-16 items-center">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 bg-primary rounded-lg flex items-center justify-center"><i class="fas fa-calendar-check text-white text-sm"></i></div>
        <span class="font-bold text-gray-800"><?= htmlspecialchars($siteName) ?></span>
      </div>
      <div class="flex gap-3">
        <a href="/admin.php" class="text-sm text-gray-600 hover:text-primary">Admin</a>
        <a href="#book" class="bg-primary text-white px-4 py-2 rounded-lg text-sm font-medium hover:opacity-90 transition">Book Now</a>
      </div>
    </div>
  </div>
</nav>

<!-- Hero -->
<section class="hero-gradient text-white py-20 lg:py-32">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="max-w-3xl">
      <h1 class="text-4xl sm:text-5xl lg:text-6xl font-bold mb-6"><?= htmlspecialchars($heroTitle) ?></h1>
      <p class="text-xl sm:text-2xl mb-8 opacity-90"><?= htmlspecialchars($heroSubtitle) ?></p>
      <a href="#book" class="inline-block bg-white text-primary px-8 py-4 rounded-lg font-semibold text-lg hover:bg-gray-100 transition">
        <i class="fas fa-calendar-alt mr-2"></i>Book Appointment
      </a>
    </div>
  </div>
</section>

<!-- Services -->
<section class="py-16 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center mb-12">
      <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Our Services</h2>
      <p class="text-lg text-gray-600">Choose from our professional services</p>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6" id="services-grid">
      <?php foreach ($services as $s): ?>
      <div class="bg-white border border-gray-200 rounded-xl p-6 hover:shadow-lg transition" style="border-left: 4px solid <?= htmlspecialchars($s['color'] ?? $themeColor) ?>">
        <div class="flex items-start justify-between mb-4">
          <div class="w-12 h-12 rounded-lg flex items-center justify-center" style="background: <?= htmlspecialchars($s['color'] ?? $themeColor) ?>20">
            <i class="fas fa-star text-xl" style="color: <?= htmlspecialchars($s['color'] ?? $themeColor) ?>"></i>
          </div>
          <span class="text-2xl font-bold text-gray-900">$<?= number_format($s['price'] ?? 0) ?></span>
        </div>
        <h3 class="text-xl font-semibold text-gray-900 mb-2"><?= htmlspecialchars($s['name']) ?></h3>
        <p class="text-gray-600 mb-4"><?= htmlspecialchars($s['description'] ?? 'Professional service') ?></p>
        <div class="flex items-center gap-2 text-sm text-gray-500 mb-4"><i class="far fa-clock"></i><span><?= $s['duration'] ?? 60 ?> mins</span></div>
        <button onclick="selectService('<?= $s['id'] ?>')" class="block w-full text-center bg-primary text-white py-2 rounded-lg hover:opacity-90 transition">Book This Service</button>
      </div>
      <?php endforeach; ?>
      <?php if (empty($services)) echo '<div class="col-span-full text-center py-12 text-gray-400"><p>Services will appear here once configured in admin panel.</p></div>'; ?>
    </div>
  </div>
</section>

<!-- Booking -->
<section id="book" class="py-16 bg-gray-50">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl shadow-xl p-8 sm:p-12">
      <div class="text-center mb-10">
        <h2 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-4">Book an Appointment</h2>
        <p class="text-lg text-gray-600">Select your preferred time and we'll confirm</p>
      </div>
      <form id="booking-form" onsubmit="submitBooking(event)">
        <div class="mb-6">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Select Service *</label>
          <select name="service_id" id="service-select" onchange="renderCalendar()" class="w-full border border-gray-300 rounded-lg px-4 py-3" required>
            <option value="">Choose a service...</option>
            <?php foreach ($services as $s): ?>
            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?> - $<?= number_format($s['price']) ?> (<?= $s['duration'] ?> min)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-6">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Preferred Staff (Optional)</label>
          <select name="staff_id" class="w-full border border-gray-300 rounded-lg px-4 py-3">
            <option value="">Any available staff</option>
            <?php foreach ($staffList as $s): ?>
            <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-6">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Select Date *</label>
          <input type="date" name="date" id="date-input" onchange="renderCalendar()" class="w-full border border-gray-300 rounded-lg px-4 py-3" required min="<?= date('Y-m-d') ?>">
        </div>
        <div class="mb-6">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Available Times *</label>
          <div id="calendar-container"><p class="text-gray-400 text-sm">Select a service and date to see available times</p></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
          <div><label class="block text-sm font-semibold text-gray-700 mb-2">Your Name *</label><input type="text" name="visitor_name" required class="w-full border border-gray-300 rounded-lg px-4 py-3" placeholder="John Doe"></div>
          <div><label class="block text-sm font-semibold text-gray-700 mb-2">Phone Number</label><input type="tel" name="visitor_phone" class="w-full border border-gray-300 rounded-lg px-4 py-3" placeholder="+1234567890"></div>
        </div>
        <div class="mb-6">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Email Address *</label>
          <input type="email" name="visitor_email" required class="w-full border border-gray-300 rounded-lg px-4 py-3" placeholder="john@example.com">
        </div>
        <div class="mb-6">
          <label class="block text-sm font-semibold text-gray-700 mb-2">Notes (Optional)</label>
          <textarea name="notes" rows="3" class="w-full border border-gray-300 rounded-lg px-4 py-3" placeholder="Any special requests..."></textarea>
        </div>
        <input type="hidden" name="page_id" value="default">
        <input type="hidden" name="action" value="submit-booking">
        <button type="submit" class="w-full bg-primary text-white py-4 rounded-lg font-semibold text-lg hover:opacity-90 transition">
          <i class="fas fa-check-circle mr-2"></i>Confirm Booking
        </button>
      </form>
    </div>
  </div>
</section>

<!-- Contact -->
<section class="py-16 bg-white">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
      <div>
        <h2 class="text-3xl font-bold text-gray-900 mb-4">Get in Touch</h2>
        <p class="text-lg text-gray-600 mb-8">Have questions? We will respond quickly.</p>
        <div class="space-y-4">
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-primary/10 rounded-lg flex items-center justify-center"><i class="fas fa-phone text-primary"></i></div>
            <div><p class="font-semibold text-gray-900">Phone</p><p class="text-gray-600"><?= htmlspecialchars($sitePhone ?: '+1 (234) 567-890') ?></p></div>
          </div>
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center"><i class="fab fa-whatsapp text-green-600 text-xl"></i></div>
            <div><p class="font-semibold text-gray-900">WhatsApp</p><p class="text-gray-600">Chat with us instantly</p></div>
          </div>
          <div class="flex items-center gap-4">
            <div class="w-12 h-12 bg-primary/10 rounded-lg flex items-center justify-center"><i class="fas fa-envelope text-primary"></i></div>
            <div><p class="font-semibold text-gray-900">Email</p><p class="text-gray-600"><?= htmlspecialchars($siteEmail ?: 'hello@example.com') ?></p></div>
          </div>
        </div>
      </div>
      <div>
        <form id="contact-form" onsubmit="submitContact(event)" class="space-y-4">
          <input type="text" name="name" required placeholder="Your Name" class="w-full border border-gray-300 rounded-lg px-4 py-3">
          <input type="email" name="email" required placeholder="Your Email" class="w-full border border-gray-300 rounded-lg px-4 py-3">
          <input type="tel" name="phone" placeholder="Phone Number" class="w-full border border-gray-300 rounded-lg px-4 py-3">
          <textarea name="message" rows="4" placeholder="Your Message" class="w-full border border-gray-300 rounded-lg px-4 py-3"></textarea>
          <input type="hidden" name="page_id" value="default">
          <button type="submit" class="w-full bg-primary text-white py-3 rounded-lg font-semibold hover:opacity-90 transition">Send Message</button>
        </form>
      </div>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="bg-gray-900 text-white py-12">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
      <div>
        <h3 class="text-xl font-bold mb-4"><?= htmlspecialchars($siteName) ?></h3>
        <p class="text-gray-400">Professional services at your fingertips. Book online in seconds.</p>
      </div>
      <div>
        <h4 class="font-semibold mb-3">Quick Links</h4>
        <ul class="space-y-2 text-gray-400">
          <li><a href="#book" class="hover:text-white">Book Now</a></li>
          <li><a href="#contact" class="hover:text-white">Contact Us</a></li>
        </ul>
      </div>
      <div>
        <h4 class="font-semibold mb-3">Follow Us</h4>
        <div class="flex gap-3">
          <a href="#" class="w-10 h-10 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-primary transition"><i class="fab fa-facebook-f"></i></a>
          <a href="#" class="w-10 h-10 bg-gray-800 rounded-lg flex items-center justify-center hover:bg-primary transition"><i class="fab fa-instagram"></i></a>
          <?php if ($waPhone): ?>
          <a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$waPhone) ?>" class="w-10 h-10 bg-green-600 rounded-lg flex items-center justify-center hover:bg-green-700 transition"><i class="fab fa-whatsapp"></i></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
      <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?>. All rights reserved.</p>
    </div>
  </div>
</footer>

<!-- Chat Widget -->
<?php if ($waPhone): ?>
<div class="whatsapp-float">
  <a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$waPhone) ?>?text=<?= urlencode($waMsg) ?>" target="_blank" class="flex items-center gap-3 bg-green-500 text-white px-4 py-3 rounded-full shadow-lg hover:bg-green-600 transition">
    <i class="fab fa-whatsapp text-xl"></i>
    <span class="text-sm font-medium">Chat with us</span>
  </a>
</div>
<?php endif; ?>

<!-- Chat Widget -->
<div id="chat-widget" class="fixed bottom-6 right-6 z-50">
  <button onclick="showChat()" class="w-16 h-16 bg-green-500 rounded-full shadow-lg flex items-center justify-center text-white text-2xl hover:scale-110 transition">
    <i class="fas fa-comment-dots"></i>
  </button>
  <div id="chat-box" class="hidden bg-white rounded-lg shadow-xl mt-2 w-80 overflow-hidden">
    <div class="bg-green-500 text-white p-4 flex justify-between items-center">
      <div><p class="font-semibold">Chat with us</p><p class="text-sm opacity-90">We typically reply in minutes</p></div>
      <button onclick="showChat()" class="text-white"><i class="fas fa-times"></i></button>
    </div>
    <div class="p-4">
      <?php if ($waPhone): ?>
      <a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$waPhone) ?>?text=Hi%20there!" target="_blank" class="block bg-green-50 text-green-700 p-3 rounded-lg text-center hover:bg-green-100 transition">
        <i class="fab fa-whatsapp mr-2"></i>Start WhatsApp Chat
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Modal -->
<div id="modal-overlay" class="fixed inset-0 z-50 bg-black bg-opacity-50 hidden items-center justify-center p-4">
  <div class="bg-white rounded-lg p-8 max-w-md w-full">
    <h3 id="modal-title" class="text-2xl font-bold mb-4"></h3>
    <div id="modal-body"></div>
  </div>
</div>

<script>
function selectService(id) {
  document.getElementById('service-select').value = id;
  document.getElementById('book').scrollIntoView({behavior:'smooth'});
}
function selectServiceFromCard(id, name) {
  selectService(id);
}

function renderCalendar() {
  const svcId = document.getElementById('service-select').value;
  const date = document.getElementById('date-input').value;
  const container = document.getElementById('calendar-container');
  if (!svcId || !date) { container.innerHTML = '<p class="text-gray-400 text-sm">Select a service and date to see available times</p>'; return; }
  container.innerHTML = '<p class="text-gray-400 text-sm"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</p>';
  fetch('/api/v2/api.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({endpoint:'availability', action:'get_slots', service_id: svcId, date: date})
  }).then(r => r.json()).then(d => {
    if (!d.slots || !d.slots.length) { container.innerHTML = '<p class="text-red-500 text-sm">No available slots</p>'; return; }
    container.innerHTML = '<div class="calendar-grid">' + d.slots.map(s =>
      '<button class="time-slot" data-slot="' + s.time + '" onclick="pickSlot(this, '' + s.time + '')">' + s.time + '</button>'
    ).join('') + '</div>';
    const input = document.createElement('input'); input.type = 'hidden'; input.name = 'time_slot'; input.id = 'selected-slot';
    container.appendChild(input);
  });
}
function pickSlot(el, time) {
  document.querySelectorAll('.time-slot').forEach(b => b.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('selected-slot').value = time;
}

function submitBooking(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fetch('/api/v2/api.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({endpoint:'bookings', action:'create', ...Object.fromEntries(fd)})
  }).then(r => r.json()).then(d => {
    if (d.success) { showToast('Booking confirmed! A confirmation has been sent.'); e.target.reset(); }
    else showToast(d.error || 'Something went wrong');
  });
}

function submitContact(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fetch('/api/v2/api.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({endpoint:'leads', action:'create', ...Object.fromEntries(fd)})
  }).then(r => r.json()).then(d => {
    if (d.success) { showToast('Message sent! We will get back to you.'); e.target.reset(); }
    else showToast(d.error || 'Something went wrong');
  });
}

function showChat() {
  const box = document.getElementById('chat-box');
  if (box) box.classList.toggle('hidden');
}

function showToast(msg) {
  const t = document.createElement('div');
  t.className = 'fixed top-4 right-4 bg-gray-800 text-white px-4 py-2 rounded shadow text-sm z-50';
  t.textContent = msg;
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 3000);
}
</script>
</body>
</html>
<?php else: ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($heroTitle) ?></title>
<meta name="description" content="<?= htmlspecialchars($heroSubtitle) ?>">
<meta name="theme-color" content="<?= htmlspecialchars($themeColor) ?>">
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script>
tailwind.config = {
  theme: { extend: { colors: { primary: '<?= $themeColor ?>' } } }
}
</script>
<style>
.hero-gradient { background: linear-gradient(135deg, <?= $themeColor ?> 0%, <?= $themeColor ?>cc 100%); }
.whatsapp-float { position: fixed; bottom: 20px; right: 20px; z-index: 9999; }
</style>
</head>
<body class="min-h-screen bg-white">
<nav class="bg-white shadow-sm sticky top-0 z-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between h-16 items-center">
      <div class="flex items-center gap-2">
        <div class="w-8 h-8 bg-primary rounded-lg flex items-center justify-center"><i class="fas fa-calendar-check text-white text-sm"></i></div>
        <span class="font-bold text-gray-800"><?= htmlspecialchars($siteName) ?></span>
      </div>
      <a href="/admin.php" class="text-sm text-gray-600 hover:text-primary">Admin</a>
    </div>
  </div>
</nav>
<?php foreach ($blocks as $b): echo Landing::renderBlock($b); endforeach; ?>
<?php if ($waPhone): ?>
<div class="whatsapp-float">
  <a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$waPhone) ?>?text=<?= urlencode($waMsg) ?>" target="_blank" class="flex items-center gap-3 bg-green-500 text-white px-4 py-3 rounded-full shadow-lg hover:bg-green-600 transition">
    <i class="fab fa-whatsapp text-xl"></i>
    <span class="text-sm font-medium">Chat</span>
  </a>
</div>
<?php endif; ?>
<footer class="py-6 text-center text-sm text-gray-500 bg-gray-50 mt-8">
  <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?></p>
</footer>
</body>
</html>
<?php endif; ?>
