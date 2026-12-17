<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/landing.php';
$meetingId = sanitize($_GET["m"] ?? "");
$pdo = Database::getConnection();
$meeting = null;
if ($meetingId) {
    $stmt = $pdo->prepare("SELECT * FROM meetings WHERE id = ?");
    $stmt->execute([$meetingId]);
    $meeting = $stmt->fetch();
}
if (!$meeting) {
    http_response_code(404);
    echo '<h1>Meeting not found</h1>';
    exit;
}
$link = $meeting["meeting_url"] ?? "";
$title = ucfirst($meeting["meet_type"] ?? "Meeting");
$status = $meeting["status"] ?? "scheduled";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?=htmlspecialchars($title)?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<style>
body{font-family:'Inter',sans-serif}
.pulse{animation:pulse 2s infinite}
@keyframes pulse{0%,100%{opacity:1}50%{opacity:.5}}
</style>
</head>
<body class="bg-gray-50 min-h-screen flex items-center justify-center">
<div class="bg-white rounded-2xl shadow-xl p-8 max-w-md w-full mx-4 text-center">
<div class="w-16 h-16 rounded-full flex items-center justify-center text-3xl mx-auto mb-4 <?= $status === 'active' ? 'bg-green-100' : 'bg-blue-100' ?>">
<?= $status === 'active' ? '🔴' : '📅' ?>
</div>
<h1 class="text-2xl font-bold mb-2"><?=htmlspecialchars($title)?></h1>
<p class="text-gray-500 mb-1">Status: <span class="font-medium text-gray-700"><?=htmlspecialchars($status)?></span></p>
<?php if ($meeting["scheduled_at"]): ?>
<p class="text-sm text-gray-500 mb-6">Scheduled: <?=date("l, F j, Y \a\t g:i A", strtotime($meeting["scheduled_at"]))?></p>
<?php endif; ?>

<?php if ($status === 'scheduled'): ?>
<div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
<p class="text-sm text-yellow-800">This meeting hasn't started yet. You'll be able to join when the admin starts it.</p>
</div>
<div class="mb-4">
<p class="text-sm text-gray-500 mb-2">Duration: <?=$meeting["duration_minutes"] ?? 60?> minutes</p>
<p class="text-sm text-gray-500">Participants: Admin + Customer</p>
</div>
<?php else: ?>
<div class="bg-green-50 border border-green-200 rounded-lg p-4 mb-6">
<p class="text-sm text-green-800">This meeting is now active! Click below to join.</p>
</div>
<?php endif; ?>

<a href="<?=htmlspecialchars($link)?>" target="_blank" class="inline-block w-full py-3 text-white font-semibold rounded-lg mb-4 <?= $status === 'active' ? 'bg-green-600 hover:bg-green-700' : 'bg-blue-600 hover:bg-blue-700' ?>">
<?= $status === 'active' ? 'Join Meeting' : 'Meeting Link' ?>
</a>
<a href="<?=htmlspecialchars($link)?>" target="_blank" class="block text-blue-600 hover:underline text-sm mb-4"><?=htmlspecialchars($link)?></a>
<button onclick="window.close()" class="text-gray-400 text-sm">Close window</button>
</div>
</body>
</html>
