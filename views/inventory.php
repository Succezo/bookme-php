<?php
require_once __DIR__ . "/_init.php";
require_once __DIR__ . "/../includes/inventory.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    if ($_POST['action'] === 'create_item') {
        $id = Inventory::create($pdo, $_POST);
        $msg = 'Item created successfully';
    }
    if ($_POST['action'] === 'update_item') {
        Inventory::update($pdo, $_POST['id'], $_POST);
        $msg = 'Item updated';
    }
    if ($_POST['action'] === 'delete_item') {
        Inventory::delete($pdo, $_POST['id']);
        $msg = 'Item deleted';
    }
    if ($_POST['action'] === 'stock_adjust') {
        Inventory::adjustStock($pdo, $_POST['item_id'], $_POST['quantity'], $_POST['type'], null, null, $_POST['notes'] ?? '', $user['id']);
        $msg = 'Stock adjusted';
    }
    if ($_POST['action'] === 'import_csv') {
        if (!empty($_FILES['csv_file']['tmp_name'])) {
            $handle = fopen($_FILES['csv_file']['tmp_name'], 'r');
            $imported = 0;
            $headers = fgetcsv($handle);
            while (($row = fgetcsv($handle)) !== false) {
                $data = array_combine($headers, $row);
                if ($data) { Inventory::create($pdo, $data); $imported++; }
            }
            fclose($handle);
            $msg = "Imported $imported items";
        }
    }
}

$items = Inventory::items($pdo, ['limit' => 100]);
$categories = Inventory::categories($pdo);
$suppliers = Inventory::suppliers($pdo);
$stats = Inventory::stats($pdo);
$currentView = 'inventory';
$pageTitle = 'Inventory Management';

include __DIR__ . '/../templates/layout.php';
?>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div><h1 class="text-2xl font-bold text-gray-800">Inventory Management</h1>
        <p class="text-sm text-gray-500">Products, stock, suppliers</p></div>
        <div class="flex gap-2">
            <button onclick="document.getElementById('importModal').classList.remove('hidden')" class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm"><i class="fas fa-upload mr-1"></i> Import</button>
            <button onclick="openItemModal()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm"><i class="fas fa-plus mr-1"></i> Add Item</button>
        </div>
    </div>
    <?php if ($msg): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Total Items</p><p class="text-2xl font-bold text-gray-800"><?= $stats['total_items'] ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Stock Value</p><p class="text-2xl font-bold text-green-600"><?= CURRENCY ?><?= number_format($stats['total_value'], 0) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Low Stock</p><p class="text-2xl font-bold text-amber-600"><?= $stats['low_stock'] ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Categories</p><p class="text-2xl font-bold text-brand-600"><?= $stats['categories'] ?></p></div>
    </div>
    <div class="bg-white rounded-xl p-4 border border-gray-100 flex gap-3 flex-wrap items-center">
        <input type="text" id="searchInput" placeholder="Search name, SKU, barcode..." class="flex-1 min-w-[200px] px-3 py-2 border border-gray-200 rounded-lg text-sm" oninput="filterItems()">
        <select id="categoryFilter" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" onchange="filterItems()">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?><option value="<?= htmlspecialchars($cat['id']) ?>"><?= htmlspecialchars($cat['name']) ?></option><?php endforeach; ?>
        </select>
        <select id="stockFilter" class="px-3 py-2 border border-gray-200 rounded-lg text-sm" onchange="filterItems()">
            <option value="">All Stock</option><option value="low">Low Stock</option><option value="out">Out of Stock</option>
        </select>
        <button onclick="document.getElementById('barcodeScannerModal').classList.remove('hidden')" class="bg-purple-600 text-white px-3 py-2 rounded-lg text-sm"><i class="fas fa-barcode mr-1"></i> Scan</button>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="text-left px-4 py-3 font-medium">Item</th><th class="text-left px-4 py-3 font-medium">SKU</th><th class="text-left px-4 py-3 font-medium">Category</th><th class="text-right px-4 py-3 font-medium">Price</th><th class="text-center px-4 py-3 font-medium">Stock</th><th class="text-center px-4 py-3 font-medium">Status</th><th class="text-center px-4 py-3 font-medium">Actions</th></tr></thead>
                <tbody class="divide-y divide-gray-100" id="itemsTableBody">
                    <?php foreach ($items as $item): ?>
                    <tr class="hover:bg-gray-50" data-category="<?= htmlspecialchars($item['category_id'] ?? '') ?>" data-stock="<?= $item['stock_quantity'] <= 0 ? 'out' : ($item['stock_quantity'] <= $item['reorder_level'] ? 'low' : 'normal') ?>" data-name="<?= htmlspecialchars(strtolower($item['name'])) ?>" data-sku="<?= htmlspecialchars(strtolower($item['sku'] ?? '')) ?>" data-barcode="<?= htmlspecialchars(strtolower($item['barcode'] ?? '')) ?>">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center flex-shrink-0"><?php $imgs = json_decode($item['images'] ?? '[]', true); if ($imgs && count($imgs) > 0): ?><img src="<?= htmlspecialchars($imgs[0]) ?>" class="w-full h-full object-cover rounded-lg"><?php else: ?><i class="fas fa-box text-gray-400 text-xs"></i><?php endif; ?></div>
                                <span class="font-medium text-gray-800"><?= htmlspecialchars($item['name']) ?></span>
                            </div>
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-500"><?= htmlspecialchars($item['sku'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-gray-500"><?= htmlspecialchars($item['category_name'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-right font-medium"><?= CURRENCY ?><?= number_format($item['selling_price'], 2) ?></td>
                        <td class="px-4 py-3 text-center"><span class="inline-flex px-2 py-1 rounded-full text-xs font-medium <?= $item['stock_quantity'] <= 0 ? 'bg-red-100 text-red-700' : ($item['stock_quantity'] <= $item['reorder_level'] ? 'bg-amber-100 text-amber-700' : 'bg-green-100 text-green-700') ?>"><?= $item['stock_quantity'] ?></span></td>
                        <td class="px-4 py-3 text-center"><?php if ($item['stock_quantity'] <= 0): ?><span class="text-red-500 text-xs">Out</span><?php elseif ($item['stock_quantity'] <= $item['reorder_level']): ?><span class="text-amber-500 text-xs">Low</span><?php else: ?><span class="text-green-500 text-xs">OK</span><?php endif; ?></td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <button onclick="editItem('<?= htmlspecialchars(addslashes(json_encode($item))) ?>')" class="text-blue-600 hover:bg-blue-50 p-1.5 rounded-lg"><i class="fas fa-edit"></i></button>
                                <button onclick="adjustStock('<?= htmlspecialchars($item['id']) ?>', '<?= htmlspecialchars(addslashes($item['name'])) ?>')" class="text-green-600 hover:bg-green-50 p-1.5 rounded-lg"><i class="fas fa-boxes"></i></button>
                                <button onclick="printLabel('<?= htmlspecialchars($item['id']) ?>')" class="text-purple-600 hover:bg-purple-50 p-1.5 rounded-lg"><i class="fas fa-barcode"></i></button>
                                <form method="post" onsubmit="return confirm('Delete?')" class="inline"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><input type="hidden" name="action" value="delete_item"><input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>"><button class="text-red-600 hover:bg-red-50 p-1.5 rounded-lg"><i class="fas fa-trash"></i></button></form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div id="itemModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 max-h-[85vh] overflow-y-auto">
        <div class="bg-brand-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold text-lg" id="itemModalTitle">Add Item</h3><button onclick="closeModal('itemModal')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <form method="post" id="itemForm" class="p-5 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" id="itemFormAction" value="create_item">
            <input type="hidden" name="id" id="itemFormId">
            <div class="grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Name *</label><input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">SKU</label><input type="text" name="sku" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Barcode</label><input type="text" name="barcode" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Category</label><select name="category_id" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="">None</option><?php foreach ($categories as $cat): ?><option value="<?= htmlspecialchars($cat['id']) ?>"><?= htmlspecialchars($cat['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Supplier</label><select name="supplier_id" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="">None</option><?php foreach ($suppliers as $s): ?><option value="<?= htmlspecialchars($s['id']) ?>"><?= htmlspecialchars($s['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Cost Price</label><input type="number" step="0.01" name="cost_price" value="0" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Selling Price *</label><input type="number" step="0.01" name="selling_price" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Stock</label><input type="number" name="stock_quantity" value="0" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Unit</label><input type="text" name="unit" value="pcs" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Tax (%)</label><input type="number" step="0.01" name="tax_rate" value="0" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Discount (%)</label><input type="number" step="0.01" name="discount_percent" value="0" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            </div>
            <div class="flex gap-3 pt-3">
                <button type="button" onclick="closeModal('itemModal')" class="flex-1 py-2.5 border rounded-xl text-gray-600 hover:bg-gray-50">Cancel</button>
                <button type="submit" class="flex-1 py-2.5 bg-brand-600 text-white rounded-xl font-medium">Save</button>
            </div>
        </form>
    </div>
</div>
<div id="stockModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4">
        <div class="bg-green-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold"><i class="fas fa-boxes mr-2"></i>Adjust Stock</h3><button onclick="closeModal('stockModal')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <form method="post" class="p-5 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="stock_adjust">
            <input type="hidden" name="item_id" id="stockItemId">
            <p class="text-sm text-gray-600">Item: <strong id="stockItemName"></strong></p>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Type</label><select name="type" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="purchase">Purchase</option><option value="sale">Sale</option><option value="adjustment">Manual</option><option value="return">Return</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Quantity</label><input type="number" name="quantity" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><input type="text" name="notes" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeModal('stockModal')" class="flex-1 py-2.5 border rounded-xl text-gray-600 hover:bg-gray-50">Cancel</button>
                <button type="submit" class="flex-1 py-2.5 bg-green-600 text-white rounded-xl font-medium">Update Stock</button>
            </div>
        </form>
    </div>
</div>
<div id="importModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4">
        <div class="bg-green-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold">Import CSV</h3><button onclick="closeModal('importModal')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <form method="post" enctype="multipart/form-data" class="p-5 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="import_csv">
            <p class="text-sm text-gray-600">CSV: name, sku, cost_price, selling_price, stock_quantity, unit, description</p>
            <input type="file" name="csv_file" accept=".csv" required class="w-full px-3 py-2 border rounded-lg text-sm">
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeModal('importModal')" class="flex-1 py-2.5 border rounded-xl text-gray-600 hover:bg-gray-50">Cancel</button>
                <button type="submit" class="flex-1 py-2.5 bg-green-600 text-white rounded-xl font-medium">Import</button>
            </div>
        </form>
    </div>
</div>
<div id="barcodeScannerModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4">
        <div class="bg-purple-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold"><i class="fas fa-barcode mr-2"></i>Scan</h3><button onclick="closeModal('barcodeScannerModal')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <div class="p-5 space-y-3">
            <input type="text" id="barcodeScanInput" placeholder="Scan or enter barcode/SKU..." class="w-full px-4 py-3 text-lg border-2 border-purple-200 rounded-xl text-center font-mono" onkeydown="if(event.key==='Enter'){scanBarcode(this.value)}">
            <button onclick="scanBarcode(document.getElementById('barcodeScanInput').value)" class="w-full bg-purple-600 text-white py-3 rounded-xl font-medium">Search</button>
            <div id="scanResult" class="hidden"></div>
        </div>
    </div>
</div>
<script>
function filterItems(){var q=document.getElementById('searchInput').value.toLowerCase();var cat=document.getElementById('categoryFilter').value;var stock=document.getElementById('stockFilter').value;var rows=document.querySelectorAll('#itemsTableBody tr');rows.forEach(function(row){var name=row.dataset.name||'';var sku=row.dataset.sku||'';var barcode=row.dataset.barcode||'';var catId=row.dataset.category||'';var stk=row.dataset.stock||'';var match=true;if(q&&!name.includes(q)&&!sku.includes(q)&&!barcode.includes(q))match=false;if(cat&&catId!==cat)match=false;if(stock==='low'&&stk!=='low')match=false;if(stock==='out'&&stk!=='out')match=false;row.style.display=match?'':'none'})}
function openItemModal(){document.getElementById('itemModalTitle').textContent='Add Item';document.getElementById('itemFormAction').value='create_item';document.getElementById('itemForm').reset();document.getElementById('itemModal').classList.remove('hidden')}
function editItem(itemStr){var obj;try{obj=JSON.parse(itemStr)}catch(e){obj=JSON.parse(itemStr.replace(/&quot;/g,'"').replace(/&lt;/g,'<').replace(/&gt;/g,'>'))}document.getElementById('itemModalTitle').textContent='Edit: '+obj.name;document.getElementById('itemFormAction').value='update_item';var f=document.getElementById('itemForm');f.querySelectorAll('input[name=name]').forEach(function(el){el.value=obj.name});f.querySelectorAll('input[name=sku]').forEach(function(el){el.value=obj.sku||''});f.querySelectorAll('input[name=barcode]').forEach(function(el){el.value=obj.barcode||''});f.querySelectorAll('input[name=selling_price]').forEach(function(el){el.value=obj.selling_price});f.querySelectorAll('input[name=cost_price]').forEach(function(el){el.value=obj.cost_price});f.querySelectorAll('input[name=stock_quantity]').forEach(function(el){el.value=obj.stock_quantity});var idField=f.querySelector('input[name=id]');if(!idField){var inp=document.createElement('input');inp.type='hidden';inp.name='id';inp.value=obj.id;f.appendChild(inp)}else{idField.value=obj.id}document.getElementById('itemModal').classList.remove('hidden')}
function adjustStock(itemId,itemName){document.getElementById('stockItemId').value=itemId;document.getElementById('stockItemName').textContent=itemName;document.getElementById('stockModal').classList.remove('hidden')}
function printLabel(itemId){window.open('/admin.php?view=labels&item_id='+itemId,'_blank')}
function scanBarcode(code){if(!code||!code.trim())return;fetch('/api/pos.php?action=barcode_scan&barcode='+encodeURIComponent(code.trim())).then(function(r){return r.json()}).then(function(data){var div=document.getElementById('scanResult');div.classList.remove('hidden');if(data.success&&data.item){div.innerHTML='<div class=\"bg-green-50 border border-green-200 rounded-lg p-3\"><p class=\"font-medium text-green-800\">'+data.item.name+'</p><p class=\"text-sm text-green-600\">Stock: '+data.item.stock_quantity+'</p></div>'}else{div.innerHTML='<div class=\"bg-red-50 border border-red-200 rounded-lg p-3 text-red-700\">Not found: '+code+'</div>'}})}
function closeModal(id){document.getElementById(id).classList.add('hidden')}
</script>
<?php include __DIR__ . '/../templates/layout_end.php'; ?>
