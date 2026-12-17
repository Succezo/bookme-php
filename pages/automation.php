<?php
$items = $pdo->prepare("SELECT * FROM automations WHERE admin_id = ? ORDER BY created_at DESC");
$items->execute([$user['id']]);
$autoList = $items->fetchAll();
?>
<div class="space-y-4">
    <div class="flex justify-between items-center"><h3 class="font-semibold text-gray-700">Automation Rules</h3>
        <button onclick="openModal()" class="btn btn-primary"><i class="fas fa-plus"></i> New Rule</button>
    </div>
    <p class="text-gray-500">Trigger WhatsApp/email messages automatically when bookings change status.</p>
    <div class="bg-white rounded-xl shadow-sm divide-y">
        <?php foreach($autoList as $a): ?>
        <div class="p-4 flex items-center justify-between">
            <div><div class="font-medium"><?= e($a['name']) ?></div><div class="text-sm text-gray-500">When <span class="font-mono"><?= e($a['trigger']) ?></span>, send <span class="font-mono"><?= e($a['action']) ?></span> via <?= e($a['message_template']) ?></div></div>
            <div class="flex gap-2"><span class="badge bg-<?= $a['is_active']?'green':'gray' ?>-100 text-<?= $a['is_active']?'green':'700' ?>-700"><?= $a['is_active']?'Active':'Inactive' ?></span>
            <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($a['id']) ?>"><button type="submit" class="text-red-600 text-sm"><i class="fas fa-trash"></i></button></form></div>
        </div>
        <?php endforeach; ?>
        <?php if (!$autoList): ?><div class="p-8 text-center text-gray-400">No automation rules</div><?php endif; ?>
    </div>
</div>
<div id="modal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center"><div class="bg-white rounded-xl p-6 w-full max-w-lg mx-4">
    <h3 class="text-lg font-bold mb-4">New Automation Rule</h3>
    <form id="modal-form" class="space-y-3">
        <div><label>Rule Name</label><input type="text" id="a-name" required class="w-full" placeholder="e.g. Welcome new bookings"></div>
        <div><label>Trigger Event</label><select id="a-trigger" class="w-full"><option value="booking.created">New Booking</option><option value="booking.confirmed">Booking Confirmed</option><option value="booking.cancelled">Booking Cancelled</option><option value="booking.reminder">24h Reminder</option><option value="contact.submitted">Contact Form Submitted</option></select></div>
        <div><label>Action</label><select id="a-action" class="w-full"><option value="send_whatsapp">Send WhatsApp</option><option value="send_email">Send Email</option></select></div>
        <div><label>Message Template</label><textarea id="a-template" rows="3" class="w-full" placeholder="Hi {{name}}, your booking for {{service}} on {{date}} is confirmed!"></textarea></div>
        <div class="flex gap-2 justify-end"><button type="button" onclick="document.getElementById('modal').classList.add('hidden')" class="btn" style="background:#e5e7eb">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
    </form>
</div></div>
<script>
function openModal() {document.getElementById('modal').classList.remove('hidden');document.getElementById('modal-form').reset();}
document.getElementById('modal-form').onsubmit=function(e){e.preventDefault();var data={name:document.getElementById('a-name').value,trigger:document.getElementById('a-trigger').value,action:document.getElementById('a-action').value,message_template:document.getElementById('a-template').value};fetch('/api/automations.php',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}).then(function(){location.reload();});}
</script>
