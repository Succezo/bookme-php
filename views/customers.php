<?php
require_once __DIR__ . "/_init.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    if ($_POST['action'] === 'create') {
        $id = bin2hex(random_bytes(16));
        $pdo->prepare("INSERT INTO customers (id, name, email, phone, address, city, state, country, postal_code, gstin, pan, credit_limit, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([$id, $_POST['name'], $_POST['email'] ?? '', $_POST['phone'] ?? '', $_POST['address'] ?? '', $_POST['city'] ?? '', $_POST['state'] ?? '', $_POST['country'] ?? 'India', $_POST['postal_code'] ?? '', $_POST['gstin'] ?? '', $_POST['pan'] ?? '', $_POST['credit_limit'] ?? 0, $_POST['notes'] ?? '']);
        $msg = 'Customer created';
    }
    if ($_POST['action'] === 'update') {
        $id = $_POST['id'];
        $pdo->prepare("UPDATE customers SET name=?, email=?, phone=?, address=?, city=?, state=?, gstin=?, pan=?, credit_limit=?, notes=? WHERE id=?")->execute([$_POST['name'], $_POST['email'], $_POST['phone'], $_POST['address'], $_POST['city'], $_POST['state'], $_POST['gstin'], $_POST['pan'], $_POST['credit_limit'], $_POST['notes'], $id]);
        $msg = 'Customer updated';
    }
    if ($_POST['action'] === 'delete') {
        $pdo->prepare("UPDATE customers SET is_active=0 WHERE id=?")->execute([$_POST['id']]);
        $msg = 'Customer deleted';
    }
}
$customers = $pdo->query("SELECT * FROM customers WHERE is_active=1 ORDER BY created_at DESC")->fetchAll();
$currentView = 'customers'; $pageTitle = 'Customers CRM';
include __DIR__ . '/../templates/layout.php';
?>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div><h1 class="text-2xl font-bold text-gray-800">Customers</h1><p class="text-sm text-gray-500"><?= count($customers) ?> total customers</p></div>
        <button onclick="openModal()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-brand-700"><i class="fas fa-plus mr-1"></i> Add Customer</button>
    </div>
    <?php if ($msg): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr><th class="text-left px-4 py-3 font-medium text-gray-500">Name</th><th class="text-left px-4 py-3 font-medium text-gray-500">Phone</th><th class="text-left px-4 py-3 font-medium text-gray-500">Email</th><th class="text-left px-4 py-3 font-medium text-gray-500">City</th><th class="text-left px-4 py-3 font-medium text-gray-500">GSTIN</th><th class="text-center px-4 py-3 font-medium text-gray-500">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($customers as $c): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-800"><?= htmlspecialchars($c['name']) ?></td>
                        <td class="px-4 py-3 text-gray-500"><?= htmlspecialchars($c['phone'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-gray-500"><?= htmlspecialchars($c['email'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-gray-500"><?= htmlspecialchars($c['city'] ?: '-') ?></td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-500"><?= htmlspecialchars($c['gstin'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-center">
                            <button onclick="editCustomer('<?= htmlspecialchars(addslashes(json_encode($c))) ?>')" class="text-blue-600 hover:bg-blue-50 p-1.5 rounded-lg"><i class="fas fa-edit"></i></button>
                            <form method="post" onsubmit="return confirm('Delete?')" class="inline"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= htmlspecialchars($c['id']) ?>"><button class="text-red-600 hover:bg-red-50 p-1.5 rounded-lg"><i class="fas fa-trash"></i></button></form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="customerModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 max-h-[85vh] overflow-y-auto">
        <div class="bg-brand-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold text-lg" id="custModalTitle">Add Customer</h3><button onclick="closeModal('customerModal')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <form method="post" id="custForm" class="p-5 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" id="custFormAction" value="create">
            <input type="hidden" name="id" id="custFormId">
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Name *</label><input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Phone</label><input type="text" name="phone" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label><input type="email" name="email" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Address</label><textarea name="address" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">City</label><input type="text" name="city" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">State</label><input type="text" name="state" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">GSTIN</label><input type="text" name="gstin" class="w-full px-3 py-2 border rounded-lg text-sm font-mono"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">PAN</label><input type="text" name="pan" class="w-full px-3 py-2 border rounded-lg text-sm font-mono"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Credit Limit</label><input type="number" step="0.01" name="credit_limit" value="0" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea></div>
            </div>
            <div class="flex gap-3 pt-3">
                <button type="button" onclick="closeModal('customerModal')" class="flex-1 py-2.5 border rounded-xl text-gray-600 hover:bg-gray-50">Cancel</button>
                <button type="submit" class="flex-1 py-2.5 bg-brand-600 text-white rounded-xl font-medium hover:bg-brand-700">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function openModal(){document.getElementById('custModalTitle').textContent='Add Customer';document.getElementById('custFormAction').value='create';document.getElementById('custForm').reset();document.getElementById('customerModal').classList.remove('hidden')}
function editCustomer(c){var obj=JSON.parse(c);document.getElementById('custModalTitle').textContent='Edit: '+obj.name;document.getElementById('custFormAction').value='update';document.getElementById('custFormId').value=obj.id;var f=document.getElementById('custForm');f.querySelectorAll('input[name=name]').forEach(function(el){el.value=obj.name});f.querySelectorAll('input[name=phone]').forEach(function(el){el.value=obj.phone||''});f.querySelectorAll('input[name=email]').forEach(function(el){el.value=obj.email||''});f.querySelectorAll('textarea[name=address]').forEach(function(el){el.value=obj.address||''});f.querySelectorAll('input[name=city]').forEach(function(el){el.value=obj.city||''});f.querySelectorAll('input[name=state]').forEach(function(el){el.value=obj.state||''});f.querySelectorAll('input[name=gstin]').forEach(function(el){el.value=obj.gstin||''});f.querySelectorAll('input[name=pan]').forEach(function(el){el.value=obj.pan||''});f.querySelectorAll('input[name=credit_limit]').forEach(function(el){el.value=obj.credit_limit||0});document.getElementById('customerModal').classList.remove('hidden')}
function closeModal(id){document.getElementById(id).classList.add('hidden')}
</script>
<?php include __DIR__ . '/../templates/layout_end.php'; ?>
