<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/landing.php';

Database::getConnection();
$slug = $_GET['page'] ?? 'home';
$page = Landing::getBySlug(Database::getConnection(), $slug);
if (!$page) { http_response_code(404); $page = ['title' => 'Not Found', 'blocks' => '[]']; }
Landing::recordView(Database::getConnection(), $page['id'] ?? '');
$blocks = json_decode($page['blocks'] ?? '[]', true) ?: [];
$settings = []; $res = Database::getConnection()->query('SELECT key_name, value FROM settings WHERE admin_id IS NULL OR admin_id = \'global\'');
while ($r = $res->fetch()) $settings[$r['key_name']] = $r['value'];
$siteName = $settings['site_name'] ?? 'BookMe';
$themeColor = $settings['theme_color'] ?? '#2563eb';
?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($page['title']) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{colors:{brand:{500:'<?= $themeColor ?>',600:'#2563eb'}}}}}</script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head><body class="bg-white">
<?php foreach ($blocks as $block): echo Landing::renderBlock($block); endforeach; ?>
</body></html>
