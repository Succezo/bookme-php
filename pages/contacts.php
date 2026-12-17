<?php
$stmt = $pdo->prepare("SELECT * FROM contacts WHERE admin_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 100");
$stmt->execute([$user['id']]);
$contacts = $stmt->fetchAll();
$total = count($contacts);
$emails = array_filter(array_column($contacts, 'email'));
?>
<div class="space-y-4">
    <div class="flex gap-3 items-center">
        <h3 class="font-semibold text-gray-700">Contacts (<?= $total ?>)</h3>
        <a href="/api/contacts.php?export=1" class="btn btn-sm ml-auto" style="background:#dbeafe;color:#2563eb"><i class="fas fa-download"></i> Export CSV</a>
        <input type="text" id="search" placeholder="Search..." class="px-3 py-2 border rounded-lg text-sm" oninput="filterContacts()">
    </div>
    <div class="bg-white rounded-xl shadow-sm overflow-x-auto">
        <table class="table" id="contacts-table">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Message</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach($contacts as $c): ?>
                <tr>
                    <td class="font-medium"><?= e($c['name']) ?></td>
                    <td><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email'] ?? '-') ?></a></td>
                    <td><?= e($c['phone'] ?? '-') ?></td>
                    <td class="max-w-xs truncate"><?= e($c['message'] ?? '-') ?></td>
                    <td><?= date('M d, Y H:i', strtotime($c['created_at'])) ?></td>
                    <td><form method="post" onsubmit="return confirm('Delete?')" class="inline"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button type="submit" class="text-red-600 text-sm"><i class="fas fa-trash"></i></button></form></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$contacts): ?><tr><td colspan="6" class="text-center text-gray-400 py-8">No contacts yet</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
function filterContacts() {
    var q = document.getElementById('search').value.toLowerCase();
    document.querySelectorAll('#contacts-table tbody tr').forEach(function(row) {
        var text = row.textContent.toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
}
</script>
