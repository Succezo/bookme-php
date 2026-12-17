<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/landing.php';

$pdo = Database::getConnection();
$siteName = get_setting('site_name', 'BookMe');
$themeColor = get_setting('theme_color', '#3b82f6');
$pageSlug = sanitize($_GET['slug'] ?? '');
$stmt = $pdo->prepare("SELECT * FROM landing_pages WHERE slug = ? AND status = 'published' LIMIT 1");
$stmt->execute([$pageSlug]);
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($seoTitle) ?></title>
<meta name="description" content="<?= htmlspecialchars($seoDesc) ?>">
<meta name="theme-color" content="<?= htmlspecialchars($themeColor) ?>">
<?php if ($ogImage): ?>
<meta property="og:image" content="<?= htmlspecialchars($ogImage) ?>">
<meta property="og:title" content="<?= htmlspecialchars($seoTitle) ?>">
<meta property="og:description" content="<?= htmlspecialchars($seoDesc) ?>">
<?php endif; ?>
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
.time-slot.disabled { opacity: 0.4; cursor: not-allowed; }
</style>
</head>
<body class="min-h-screen bg-white">
<?php foreach ($blocks as $b): echo Landing::renderBlock($b); endforeach; ?>
<?php if ($waPhone): ?>
<div class="whatsapp-float">
  <a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$waPhone) ?>?text=<?= urlencode($waMsg) ?>" target="_blank" class="flex items-center gap-3 bg-green-500 text-white px-4 py-3 rounded-full shadow-lg hover:bg-green-600 transition">
    <i class="fab fa-whatsapp text-xl"></i>
    <span class="text-sm font-medium">Chat with us</span>
  </a>
</div>
<?php endif; ?>
<footer class="py-6 text-center text-sm text-gray-500 bg-gray-50 mt-8">
  <p><?= date("Y") ?> <?= htmlspecialchars($siteName) ?>. All rights reserved.</p>
</footer>
<script>
function submitBooking(e) {
  e.preventDefault();
  const fd = new FormData(e.target);
  fetch('/api/v2/api.php', {
    method: 'POST',
    headers: {'Content-Type': 'application/json'},
    body: JSON.stringify({endpoint:'bookings', action:'create', ...Object.fromEntries(fd)})
  })
  .then(r => r.json())
  .then(d => {
    if (d.success) { showToast('Booking confirmed!'); e.target.reset(); }
    else showToast(d.error || 'Error');
  });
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
