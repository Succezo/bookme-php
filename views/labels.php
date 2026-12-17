<?php
require_once __DIR__ . "/_init.php";
$itemId = $_GET['item_id'] ?? '';
$item = null;
if ($itemId) { $item = Inventory::getItem($pdo, $itemId); }
$currentView = 'labels'; $pageTitle = 'Barcode Labels';
include __DIR__ . '/../templates/layout.php';
?>
<div class="space-y-4">
    <div><h1 class="text-2xl font-bold text-gray-800">Barcode Labels</h1>
    <p class="text-sm text-gray-500">Generate and print barcode/QR labels for products</p></div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl p-5 border border-gray-100">
            <h2 class="font-semibold mb-3">Label Settings</h2>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <form method="get" class="space-y-3">
                <input type="hidden" name="view" value="labels">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Size</label>
                    <select name="size" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="small">Small (200x120)</option><option value="medium" selected>Medium (300x180)</option><option value="large">Large (400x250)</option></select></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Format</label>
                    <select name="format" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="svg">SVG (Vector)</option><option value="png">PNG</option></select></div>
                <button type="submit" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm w-full">Generate Labels</button>
            </form>
        </div>
        <div class="bg-white rounded-xl p-5 border border-gray-100">
            <h2 class="font-semibold mb-3">Select Products</h2>
            <p class="text-sm text-gray-500 mb-3">Select items to generate labels:</p>
            <?php $allItems = Inventory::items($pdo, ['active' => 1, 'limit' => 50]); ?>
            <div class="max-h-64 overflow-y-auto space-y-1" id="labelItems">
                <?php foreach ($allItems as $it): ?>
                <label class="flex items-center gap-2 p-2 hover:bg-gray-50 rounded-lg cursor-pointer">
                    <input type="checkbox" value="<?= htmlspecialchars($it['id']) ?>" class="label-item-check rounded">
                    <span class="text-sm"><?= htmlspecialchars($it['name']) ?></span>
                    <span class="text-xs text-gray-400 ml-auto"><?= $it['sku'] ?></span>
                </label>
                <?php endforeach; ?>
            </div>
            <button onclick="generateSelectedLabels()" class="mt-3 w-full bg-purple-600 text-white py-2 rounded-lg text-sm hover:bg-purple-700">Generate Selected Labels</button>
        </div>
    </div>
    <div id="labelPreview" class="bg-white rounded-xl p-5 border border-gray-100 hidden">
        <h2 class="font-semibold mb-3">Label Preview</h2>
        <div id="labelGrid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4"></div>
    </div>
</div>
<script>
function generateSelectedLabels(){
    var checks=document.querySelectorAll('.label-item-check:checked');
    if(!checks.length){alert('Select at least one item');return}
    var ids=Array.from(checks).map(function(c){return c.value}).join(',');
    var size=document.querySelector('select[name=size]').value;
    fetch('/api/pos.php?action=labels',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'item_ids='+encodeURIComponent(ids)+'&size='+size}).then(function(r){return r.json()}).then(function(data){
        if(data.success){var grid=document.getElementById('labelGrid');grid.innerHTML=data.labels.map(function(lbl){return '<div class=\"border rounded-lg p-2 bg-white\"><img src=\"'+lbl+'\" class=\"w-full\"></div>'}).join('');document.getElementById('labelPreview').classList.remove('hidden')}
    })
}
</script>
<?php include __DIR__ . '/../templates/layout_end.php'; ?>
