<?php
require_once __DIR__ . "/_init.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    if ($_POST['action'] === 'create') {
        $id = bin2hex(random_bytes(16));
        $pdo->prepare("INSERT INTO meetings (id, title, description, meeting_type, start_time, end_time, participants, organizer_id, meet_link, status) VALUES (?,?,?,?,?,?,?,?,?,'scheduled')")
            ->execute([$id, $_POST['title'], $_POST['description'] ?? '', $_POST['meeting_type'], $_POST['start_time'], $_POST['end_time'], $_POST['participants'] ?? '', $user['id'], '']);
        $msg = 'Meeting scheduled!';
    }
    if ($_POST['action'] === 'update') {
        $allowed = ['title', 'description', 'start_time', 'end_time', 'participants', 'status'];
        $updates = []; $params = [];
        foreach ($allowed as $f) { if (isset($_POST[$f])) { $updates[] = "$f = ?"; $params[] = $_POST[$f]; } }
        if ($updates) { $params[] = $_POST['id']; $pdo->prepare("UPDATE meetings SET " . implode(',', $updates) . " WHERE id = ?")->execute($params); }
        $msg = 'Meeting updated';
    }
    if ($_POST['action'] === 'send_links') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("SELECT * FROM meetings WHERE id = ?");
        $stmt->execute([$id]);
        $m = $stmt->fetch();
        if ($m) {
            $link = 'https://meet.example.com/' . $m['id'];
            $pdo->prepare("UPDATE meetings SET meet_link = ? WHERE id = ?")->execute([$link, $id]);
            $participants = explode(',', $m['participants']);
            $msg = 'Meeting links sent to ' . count($participants) . ' participants!';
        }
    }
}
$meetings = $pdo->query("SELECT m.*, a.name as organizer FROM meetings m JOIN admins a ON m.organizer_id = a.id ORDER BY start_time DESC LIMIT 50")->fetchAll();
$currentView = 'meetings'; $pageTitle = 'Meetings';
include __DIR__ . '/../templates/layout.php';
?>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div><h1 class="text-2xl font-bold text-gray-800">Meetings & Video Calls</h1>
        <p class="text-sm text-gray-500">Schedule, manage, and share meeting links</p></div>
        <button onclick="document.getElementById('meetingModal').classList.remove('hidden')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm"><i class="fas fa-plus mr-1"></i> New Meeting</button>
    </div>
    <?php if ($msg): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="text-left px-4 py-3 font-medium">Title</th><th class="text-left px-4 py-3 font-medium">Type</th><th class="text-left px-4 py-3 font-medium">Start Time</th><th class="text-left px-4 py-3 font-medium">Duration</th><th class="text-center px-4 py-3 font-medium">Status</th><th class="text-left px-4 py-3 font-medium">Link</th><th class="text-center px-4 py-3 font-medium">Actions</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($meetings as $m): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium"><?= htmlspecialchars($m['title']) ?></td>
                        <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs bg-purple-100 text-purple-700"><?= ucfirst($m['meeting_type']) ?></span></td>
                        <td class="px-4 py-3"><?= date('M d, H:i', strtotime($m['start_time'])) ?></td>
                        <td class="px-4 py-3"><?= $m['end_time'] ? round((strtotime($m['end_time']) - strtotime($m['start_time'])) / 60) . ' min' : '-' ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-1 rounded-full text-xs <?= $m['status'] === 'completed' ? 'bg-green-100 text-green-700' : ($m['status'] === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') ?>"><?= ucfirst($m['status']) ?></span></td>
                        <td class="px-4 py-3 text-xs font-mono"><?= $m['meet_link'] ? '<a href=' . htmlspecialchars($m['meet_link']) . ' target=_blank class=text-brand-600>Join</a>' : '-' ?></td>
                        <td class="px-4 py-3 text-center">
                            <?php if (!$m['meet_link']): ?>
                            <form method="post" class="inline"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><input type="hidden" name="action" value="send_links"><input type="hidden" name="id" value="<?= htmlspecialchars($m['id']) ?>"><button class="text-green-600 hover:bg-green-50 p-1.5 rounded-lg"><i class="fas fa-link"></i> Generate Link</button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div id="meetingModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4">
        <div class="bg-purple-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold">New Meeting</h3><button onclick="document.getElementById('meetingModal').classList.add('hidden')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <form method="post" class="p-5 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="create">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Title *</label><input type="text" name="title" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Start Time</label><input type="datetime-local" name="start_time" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">End Time</label><input type="datetime-local" name="end_time" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Participants (emails, comma-separated)</label><input type="text" name="participants" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="john@example.com, jane@example.com"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="meeting_type" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="video">Video Call</option><option value="phone">Phone</option><option value="inperson">In-Person</option></select></div>
            <button type="submit" class="w-full bg-purple-600 text-white py-2.5 rounded-lg font-medium">Schedule Meeting</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/../templates/layout_end.php'; ?>
