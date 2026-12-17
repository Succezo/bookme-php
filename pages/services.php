<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    verify_csrf();
    $id = generate_token(16);
    $pdo->prepare("INSERT INTO services (id, admin_id, name, description, duration, price, is_active, sort_order) VALUES (?,?,?,?,?,?,?,?)")->execute([$id, $user['id'], sanitize($_POST['name'] ?? ''), sanitize($_POST['description'] ?? ''), (int)($_POST['duration'] ?? 30), (float)($_POST['price'] ?? 0), (int)($_POST['is_active'] ?? 1), (int)($_POST['sort_order'] ?? 0)]);
    audit_log($user['id'], 'service.create', 'service', $id);
    echo '<script>location.reload()</script>';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
    verify_csrf();
    $id = $_POST['id'];
    $set = []; $params = [];
    foreach (['name','description','duration','price','is_active','sort_order'] as $f) { if (isset($_POST[$f])) { $set[] = "$f=?"; $params[] = in_array($f, ['duration','price','is_active','sort_order']) ? (int)$_POST[$f] : sanitize($_POST[$f] ?? ''); } }
    if ($set) { $params[] = $id; $params[] = $user['id']; $pdo->prepare("UPDATE services SET " . implode(',', $set) . " WHERE id=? AND admin_id=?")->execute($params); }
    audit_log($user['id'], 'service.update', 'service', $id);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $id = $_POST['id'];
    $pdo->prepare("UPDATE services SET deleted_at=NOW() WHERE id=? AND admin_id=?")->execute([$id, $user['id']]);
    audit_log($user['id'], 'service.delete', 'service', $id);
}
$stmt = $pdo->prepare("SELECT * FROM services WHERE admin_id = ? AND deleted_at IS NULL ORDER BY sort_order, name");
$stmt->execute([$user['id']]);
$services = $stmt->fetchAll();
$totalRevenue = 0;
foreach ($services as $sv) { $totalRevenue += $sv['price']; }
?>
<div class="space-y-6">
  <div class="flex items-center justify-between">
    <div><h3 class="text-xl font-bold text-gray-800">Services</h3><p class="text-sm text-gray-500"><?= count($services) ?> active services</p></div>
    <button onclick="openModal('createServiceModal')" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-blue-700 transition"><i class="fas fa-plus mr-1"></i>Add Service</button>
  </div>
  <div class="bg-white rounded-xl shadow-sm overflow-x-auto">
    <table class="table">
      <thead><tr><th>Service</th><th>Duration</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($services as $sv): ?>
        <tr>
          <td><div class="font-medium text-gray-800"><?= e($sv['name']) ?></div><div class="text-xs text-gray-400"><?= substr(e($sv['description']), 0, 60) ?></div></td>
          <td><?= $sv['duration'] ?> min</td>
          <td class="font-medium">$<?= number_format($sv['price'], 2) ?></td>
          <td><span class="badge <?= $sv['is_active']?'bg-green-100 text-green-700':'bg-gray-100 text-gray-500' ?>"><?= $sv['is_active']?'Active':'Inactive' ?></span></td>
          <td class="flex gap-1">
            <button onclick="editService('<?= $sv['id'] ?>', '<?= e(addslashes($sv['name'])) ?>', '<?= e(addslashes($sv['description'])) ?>', <?= $sv['duration'] ?>, <?= $sv['price'] ?>, <?= $sv['is_active'] ?>, <?= $sv['sort_order'] ?>)" class="text-xs px-2 py-1 bg-blue-50 text-blue-600 rounded hover:bg-blue-100 transition"><i class="fas fa-edit"></i></button>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this service?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $sv['id'] ?>"><button type="submit" class="text-xs px-2 py-1 bg-red-50 text-red-600 rounded hover:bg-red-100 transition"><i class="fas fa-trash"></i></button><?= csrf_field() ?></form>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$services): ?><tr><td colspan="5" class="text-center text-gray-400 py-8">No services yet. Add your first service!</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Create/Edit Modal -->
<div id="serviceModal" class="modal-overlay hidden" onclick="if(event.target===this)closeModal('serviceModal')">
  <div class="bg-white rounded-xl p-6 w-full max-w-md mx-4">
    <h3 id="svcModalTitle" class="text-lg font-semibold mb-4">Add Service</h3>
    <form id="svcForm" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <input type="hidden" name="id" id="svcId">
      <div class="space-y-3">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Name</label><input type="text" name="name" id="svcName" class="w-full px-3 py-2 border rounded-lg text-sm" required></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Description</label><textarea name="description" id="svcDesc" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea></div>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="block text-sm font-medium text-gray-600 mb-1">Duration (min)</label><input type="number" name="duration" id="svcDuration" value="30" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
          <div><label class="block text-sm font-medium text-gray-600 mb-1">Price ($)</label><input type="number" name="price" id="svcPrice" step="0.01" value="0" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div><label class="block text-sm font-medium text-gray-600 mb-1">Sort Order</label><input type="number" name="sort_order" value="0" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
          <div class="flex items-center gap-2 pt-6"><input type="checkbox" name="is_active" checked class="w-4 h-4"><label class="text-sm text-gray-600">Active</label></div>
        </div>
      </div>
      <div class="flex gap-3 mt-6">
        <button type="submit" class="flex-1 bg-blue-600 text-white py-2 rounded-lg font-medium hover:bg-blue-700 transition">Save</button>
        <button type="button" onclick="closeModal('serviceModal')" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-lg hover:bg-gray-200 transition">Cancel</button>
      </div>
    </form>
  </div>
</div>
<script>
function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }
function editService(id, name, desc, duration, price, active, sort) {
  document.getElementById('svcModalTitle').textContent = 'Edit Service';
  document.getElementById('svcForm').action.value = 'edit';
  document.getElementById('svcForm').id.value = id;
  document.getElementById('svcName').value = name;
  document.getElementById('svcDesc').value = desc;
  document.getElementById('svcDuration').value = duration;
  document.getElementById('svcPrice').value = price;
  document.querySelector('input[name=sort_order]').value = sort;
  document.querySelector('input[name=is_active]').checked = active;
  openModal('serviceModal');
}
</script>
