<?php
$items = $pdo->prepare("SELECT * FROM campaigns WHERE admin_id = ? ORDER BY created_at DESC LIMIT 50");
$items->execute([$user['id']]);
$campaigns = $items->fetchAll();
?>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h3 class="text-xl font-bold text-gray-800">Email Campaigns</h3>
        <button onclick="openModal()" class="btn btn-primary"><i class="fas fa-plus"></i> New Campaign</button>
    </div>
    <p class="text-sm text-gray-500">Send bulk emails to all contacts or specific segments.</p>
    <div class="bg-white rounded-xl shadow-sm divide-y">
        <?php foreach($campaigns as $c): ?>
        <div class="p-4 flex items-center justify-between">
            <div>
                <div class="font-medium"><?= e($c['name']) ?></div>
                <div class="text-sm text-gray-500"><?= $c['sent_count'] ?> sent · <?= $c['open_count'] ?> opened · <?= date('M d, Y H:i', strtotime($c['created_at'])) ?></div>
            </div>
            <span class="badge bg-<?= $c['status']==='sent'?'green':'yellow' ?>-100 text-<?= $c['status']==='sent'?'green':'yellow' ?>-700"><?= ucfirst($c['status']) ?></span>
        </div>
        <?php endforeach; ?>
        <?php if (!$campaigns): ?><div class="p-8 text-center text-gray-400">No campaigns yet. Create your first campaign!</div><?php endif; ?>
    </div>
</div>
<div id="modal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl p-6 w-full max-w-lg mx-4">
        <h3 class="text-lg font-bold mb-4">New Campaign</h3>
        <form id="modal-form" class="space-y-3" onsubmit="return submitCampaign(event)">
            <div><label>Campaign Name</label><input type="text" id="c-name" required class="w-full" placeholder="Summer Sale"></div>
            <div><label>Subject</label><input type="text" id="c-subject" required class="w-full" placeholder="Great offers waiting!"></div>
            <div><label>Message</label><textarea id="c-msg" rows="5" required class="w-full" placeholder="Dear {{name}}, ..."></textarea></div>
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="document.getElementById('modal').classList.add('hidden')" class="btn" style="background:#e5e7eb">Cancel</button>
                <button type="submit" class="btn btn-primary">Send Campaign</button>
            </div>
        </form>
    </div>
</div>
<script>
function submitCampaign(e) {
    e.preventDefault();
    const formData = new FormData();
    formData.append('action', 'create');
    formData.append('name', document.getElementById('c-name').value);
    formData.append('subject', document.getElementById('c-subject').value);
    formData.append('body', document.getElementById('c-msg').value);
    fetch('/api/campaigns.php', { method: 'POST', headers: { 'X-CSRF-Token': CSRF_TOKEN }, body: formData })
    .then(r => r.json()).then(data => {
        document.getElementById('modal').classList.add('hidden');
        location.reload();
    });
    return false;
}
function openModal() { document.getElementById('modal').classList.remove('hidden'); }
</script>
