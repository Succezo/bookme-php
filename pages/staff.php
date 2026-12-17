<?php
$editId = $_GET['id'] ?? '';
$saved = '';
$items = $pdo->prepare("SELECT * FROM staff WHERE admin_id = ? AND deleted_at IS NULL ORDER BY name");
$items->execute([$user['id']]);
$staffData = $items->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = sanitize($_POST['action'] ?? '') ?? '';
    if ($action === 'create') {
        $id = generate_token(16);
        $pdo->prepare("INSERT INTO staff (id, admin_id, name, email, phone, role, color) VALUES (?,?,?,?,?,?,?)")->execute([
            $id, $user['id'], sanitize($_POST['name'] ?? ''), sanitize($_POST['email'] ?? '') ?? '', sanitize($_POST['phone'] ?? '') ?? '', sanitize($_POST['role'] ?? '') ?? 'Staff', sanitize($_POST['color'] ?? '') ?? '#3b82f6'
        ]);
        $saved = 'Staff member added!';
    } elseif ($action === 'edit') {
        $id = sanitize($_POST['id'] ?? '');
        $pdo->prepare("UPDATE staff SET name=?, email=?, phone=?, role=?, color=? WHERE id=? AND admin_id=?")->execute([
            sanitize($_POST['name'] ?? ''), sanitize($_POST['email'] ?? '') ?? '', sanitize($_POST['phone'] ?? '') ?? '', sanitize($_POST['role'] ?? '') ?? 'Staff', sanitize($_POST['color'] ?? '') ?? '#3b82f6', $id, $user['id']
        ]);
        $saved = 'Staff member updated!';
    } elseif ($action === 'delete') {
        $id = sanitize($_POST['id'] ?? '');
        $pdo->prepare("UPDATE staff SET deleted_at=NOW() WHERE id=? AND admin_id=?")->execute([$id, $user['id']]);
        $saved = 'Staff member deleted!';
    }
}
?>
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <h3 class="text-xl font-bold text-gray-800">Staff Members</h3>
        <button onclick="openModal()" class="btn btn-primary"><i class="fas fa-plus"></i> Add Staff</button>
    </div>
    <?php if ($saved): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><i class="fas fa-check-circle mr-1"></i><?= e($saved) ?></div><?php endif; ?>

    <div class="bg-white rounded-xl shadow-sm divide-y">
        <?php foreach($staffData as $s): ?>
        <div class="p-4 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full flex items-center justify-center text-white font-bold text-lg" style="background:<?= e($s['color']) ?>"><?= strtoupper(substr($s['name'],0,1)) ?></div>
                <div>
                    <div class="font-medium"><?= e($s['name']) ?></div>
                    <div class="text-sm text-gray-500"><?= e($s['role'] ?? 'Staff') ?> · <?= e($s['email'] ?? 'No email') ?></div>
                    <?php if ($s['phone'] ?? ''): ?><div class="text-xs text-gray-400"><i class="fas fa-phone"></i> <?= e($s['phone']) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="flex gap-2">
                <button onclick="openModal(<?= e(json_encode($s)) ?>)" class="btn btn-sm" style="background:#dbeafe;color:#2563eb"><i class="fas fa-edit"></i></button>
                <a href="/admin.php?view=staff&id=<?= e($s['id']) ?>#schedules" class="btn btn-sm" style="background:#dcfce7;color:#166534"><i class="fas fa-calendar"></i></a>
                <form method="post" onsubmit="return confirm('Delete this staff member?')">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= e($s['id']) ?>">
                    <button type="submit" class="btn btn-sm" style="background:#fee2e2;color:#dc2626"><i class="fas fa-trash"></i></button>
                </form>
            </div>
        </div>
        <?php if ($editId === $s['id'] || ($editId === '' && count($staffData) > 0)): ?>
        <?php $scheds = $pdo->prepare("SELECT * FROM staff_schedules WHERE staff_id = ? ORDER BY FIELD(day_of_week,1,2,3,4,5,6,0)");
        $scheds->execute([$s['id']]);
        $staffScheds = $scheds->fetchAll(); ?>
        <div class="p-4 bg-gray-50">
            <h4 class="font-medium text-gray-700 mb-2">Weekly Schedule for <?= e($s['name']) ?></h4>
            <?php if (empty($staffScheds)): ?><p class="text-sm text-gray-400 mb-2">No schedule set.</p><?php endif; ?>
            <div class="flex flex-wrap gap-2">
                <?php foreach($staffScheds as $sc):
                    $days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
                ?>
                <span class="px-3 py-1 bg-white border rounded-full text-xs"><?= $days[$sc['day_of_week']] ?> · <?= $sc['start_time'] ?>–<?= $sc['end_time'] ?></span>
                <?php endforeach; ?>
            </div>
            <form method="post" class="mt-3 flex flex-wrap gap-2 items-end">
                <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                <input type="hidden" name="action" value="add_schedule">
                <input type="hidden" name="staff_id" value="<?= e($s['id']) ?>">
                <select name="day_of_week" class="px-3 py-2 border rounded text-sm">
                    <?php foreach($days as $i => $d): ?><option value="<?= $i ?>"><?= $d ?></option><?php endforeach; ?>
                </select>
                <input type="time" name="start_time" value="09:00" class="px-3 py-2 border rounded text-sm">
                <input type="time" name="end_time" value="17:00" class="px-3 py-2 border rounded text-sm">
                <button type="submit" class="btn btn-sm btn-primary">Add</button>
            </form>
        </div>
        <?php endif; ?>
        <?php endforeach; ?>
        <?php if (!$staffData): ?><div class="p-8 text-center text-gray-400">No staff members yet</div><?php endif; ?>
    </div>
</div>

<div id="modal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-xl p-6 w-full max-w-lg mx-4">
        <h3 class="text-lg font-bold mb-4">Staff Member</h3>
        <form id="modal-form" class="space-y-3">
            <input type="hidden" id="edit-id" name="id">
            <input type="hidden" name="action" value="create">
            <div><label>Name</label><input type="text" id="st-name" name="name" class="w-full" required></div>
            <div><label>Email</label><input type="email" id="st-email" name="email" class="w-full"></div>
            <div><label>Phone</label><input type="text" id="st-phone" name="phone" class="w-full"></div>
            <div><label>Role</label><input type="text" id="st-role" name="role" class="w-full" value="Staff"></div>
            <div><label>Color</label><input type="color" id="st-color" name="color" class="w-full h-10" value="#3b82f6"></div>
            <div class="flex gap-2 justify-end">
                <button type="button" onclick="document.getElementById('modal').classList.add('hidden')" class="btn" style="background:#e5e7eb">Cancel</button>
                <button type="submit" class="btn btn-primary">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function openModal(data) {
    document.getElementById('modal').classList.remove('hidden');
    if (data) {
        document.querySelector('#modal-form input[name="action"]').value = 'edit';
        document.getElementById('edit-id').value = data.id;
        document.getElementById('st-name').value = data.name || '';
        document.getElementById('st-email').value = data.email || '';
        document.getElementById('st-phone').value = data.phone || '';
        document.getElementById('st-role').value = data.role || 'Staff';
        document.getElementById('st-color').value = data.color || '#3b82f6';
    } else {
        document.querySelector('#modal-form input[name="action"]').value = 'create';
        document.getElementById('edit-id').value = '';
        ['st-name','st-email','st-phone','st-role'].forEach(id => document.getElementById(id).value = '');
        document.getElementById('st-color').value = '#3b82f6';
    }
}
</script>
