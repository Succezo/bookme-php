<?php
$items = $pdo->prepare("SELECT * FROM webhooks WHERE admin_id = ? ORDER BY created_at DESC");
$items->execute([$user['id']]);
$wList = $items->fetchAll();
?>
<div class="space-y-4">
    <div class="flex justify-between items-center"><h3 class="font-semibold text-gray-700">Webhooks</h3>
        <button onclick="openModal()" class="btn btn-primary"><i class="fas fa-plus"></i> New Webhook</button>
    </div>
    <p class="text-gray-500">Send real-time notifications to external URLs when events happen.</p>
    <div class="bg-white rounded-xl shadow-sm divide-y">
        <?php foreach($wList as $w): ?>
        <div class="p-4 flex items-center justify-between">
            <div><div class="font-medium"><?= e($w['event_type']) ?></div><div class="text-sm text-gray-500 font-mono"><?= e($w['url']) ?></div></div>
            <div class="flex gap-2"><span class="badge bg-<?= $w['is_active']?'green':'gray' ?>-100"><?= $w['is_active']?'Active':'Off' ?></span>
            <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($w['id']) ?>"><button type="submit" class="text-red-600 text-sm"><i class="fas fa-trash"></i></button></form></div>
        </div>
        <?php endforeach; ?>
        <?php if (!$wList): ?><div class="p-8 text-center text-gray-400">No webhooks yet</div><?php endif; ?>
    </div>
</div>
<div id="modal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center"><div class="bg-white rounded-xl p-6 w-full max-w-lg mx-4">
    <h3 class="text-lg font-bold mb-4">New Webhook</h3>
    <form id="modal-form" class="space-y-3">
        <div><label>Event Type</label><select id="w-event" class="w-full"><option value="booking.created">Booking Created</option><option value="booking.confirmed">Booking Confirmed</option><option value="booking.cancelled">Booking Cancelled</option><option value="contact.submitted">Contact Submitted</option></select></div>
        <div><label>URL</label><input type="url" id="w-url" required class="w-full" placeholder="https://your-site.com/webhook"></div>
        <div class="flex gap-2 justify-end"><button type="button" onclick="document.getElementById('modal').classList.add('hidden')" class="btn" style="background:#e5e7eb">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
    </form>
</div></div>
<script>
function openModal() {document.getElementById('modal').classList.remove('hidden');document.getElementById('modal-form').reset();}
document.getElementById('modal-form').onsubmit=function(e){e.preventDefault();var data={event_type:document.getElementById('w-event').value,url:document.getElementById('w-url').value};fetch('/api/webhooks.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}).then(function(){location.reload();});}
</script>
