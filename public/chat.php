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
$sessionId = session_id();
$pageId = $_GET['page'] ?? '';
$visitorName = '';
$messages = [];
$csrfToken = csrfToken();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) { die('Invalid request'); }
    $name = sanitize($_POST['name'] ?? '');
    $msg = sanitize($_POST['message'] ?? '');
    if ($name && $msg) {
        $stmt = $pdo->prepare("INSERT INTO chat_messages (session_id, visitor_name, message, sender) VALUES (?, ?, ?, 'visitor')");
        $stmt->execute([$sessionId, $name, $msg]);
        if ($pageId) {
            $pdo->prepare("INSERT INTO chat_conversations (admin_id, visitor_name, message, sender, page_id) SELECT admin_id, ?, ?, 'visitor', ? FROM pages WHERE slug = ? LIMIT 1")
                ->execute([$name, $msg, $pageId, $pageId]);
        }
        $visitorName = $name;
    }
}
if ($pageId) {
    $stmt = $pdo->prepare("SELECT * FROM chat_conversations WHERE page_id = ? ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([$pageId]);
    $messages = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Chat - <?= htmlspecialchars(get_setting('site_name', 'BookMe')) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<style>body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif}</style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">
<div class="bg-white rounded-2xl shadow-xl w-full max-w-lg overflow-hidden">
  <div class="bg-brand-600 p-4 text-white">
    <h2 class="font-bold text-lg">Chat With Us</h2>
    <p class="text-sm text-blue-100">We typically reply within minutes</p>
  </div>
  <div id="messages" class="h-80 overflow-y-auto p-4 space-y-2">
    <?php if (empty($messages)): ?>
      <p class="text-gray-400 text-sm text-center py-8">Start a conversation by sending a message below.</p>
    <?php else: ?>
      <?php foreach ($messages as $m): ?>
      <div class="<?= $m['sender'] === 'visitor' ? 'text-right' : 'text-left' ?>">
        <div class="inline-block max-w-xs px-4 py-2 rounded-xl text-sm <?= $m['sender'] === 'visitor' ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-800' ?>">
          <p class="font-medium text-xs mb-1"><?= htmlspecialchars($m['sender'] === 'visitor' ? ($m['visitor_name'] ?? 'You') : 'Support') ?></p>
          <?= nl2br(htmlspecialchars($m['message'])) ?>
        </div>
        <p class="text-xs text-gray-400 mt-1"><?= date('H:i', strtotime($m['created_at'])) ?></p>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <form method="POST" class="p-4 border-t flex gap-2">
    <input type="hidden" name="csrf" value="<?= $csrfToken ?>">
    <input type="text" name="name" value="<?= htmlspecialchars($visitorName) ?>" placeholder="Your name" required class="px-3 py-2 border rounded-lg text-sm w-1/3">
    <input type="text" name="message" placeholder="Type your message..." required autofocus class="flex-1 px-3 py-2 border rounded-lg text-sm">
    <button type="submit" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-brand-700">Send</button>
  </form>
</div>
<script>
document.querySelector('input[name="message"]').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') this.form.submit();
});
</script>
</body>
</html>
