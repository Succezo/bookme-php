<?php if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
?>
<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/landing.php';

$slug = $_GET['p'] ?? '';
if (!$slug) { http_response_code(404); echo "<h1>Page not found</h1>"; exit; }

$pdo = Database::getConnection();
$page = Landing::getBySlug($pdo, $slug);
if (!$page) { http_response_code(404); echo "<h1>Page not found</h1>"; exit; }

Landing::recordView($pdo, $page['id']);
$blocks = json_decode($page['blocks'] ?? '[]', true) ?: [];

$settings = get_admin_settings('global');
$siteName = $settings['site_name'] ?? 'BookMe';
$themeColor = $settings['theme_color'] ?? '#2563eb';
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($page['title']) ?> - <?= htmlspecialchars($siteName) ?></title>
<meta name="description" content="<?= htmlspecialchars($page['seo_description'] ?? $page['description'] ?? '') ?>">
<meta name="theme-color" content="<?= htmlspecialchars($themeColor) ?>">
<?php if ($page['og_image'] ?? ''): ?><meta property="og:image" content="<?= htmlspecialchars($page['og_image']) ?>"><?php endif; ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>body{font-family:-apple-system,sans-serif}</style>
</head><body class="bg-white">
<?php foreach ($blocks as $block): echo Landing::renderBlock($block); endforeach; ?>
<script>
// Submit booking forms on landing pages
document.querySelectorAll('form[data-type=booking]').forEach(function(f){
    f.addEventListener('submit', function(e){
        e.preventDefault();
        var data = new FormData(f);
        var json = {};
        data.forEach(function(v, k){ json[k] = v; });
        fetch('/api/bookings.php', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify(json)
        }).then(function(r){ return r.json(); }).then(function(d){
            var r = f.querySelector('.result');
            if (r) r.innerHTML = d.success ? '<div class="text-green-600"><i class="fas fa-check"></i> Booking confirmed!</div>' : '<div class="text-red-600">'+(d.error||'Error')+'</div>';
            if (d.success) f.reset();
        });
    });
});

// Submit contact forms
document.querySelectorAll('form[data-type=contact]').forEach(function(f){
    f.addEventListener('submit', function(e){
        e.preventDefault();
        var data = new FormData(f);
        var json = {};
        data.forEach(function(v, k){ json[k] = v; });
        fetch('/api/contacts.php', {
            method:'POST', headers:{'Content-Type':'application/json'},
            body: JSON.stringify(json)
        }).then(function(r){ return r.json(); }).then(function(d){
            var r = f.querySelector('.result');
            if (r) r.innerHTML = d.success ? '<div class="text-green-600">Sent!</div>' : '<div class="text-red-600">'+(d.error||'Error')+'</div>';
            if (d.success) f.reset();
        });
    });
});
</script>
</body></html>
