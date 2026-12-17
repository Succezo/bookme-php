<?php
require_once __DIR__ . "/../config/config.php";
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/inventory.php';
require_once __DIR__ . '/../includes/billing.php';
$user = requireAuth();
$pdo = Database::getConnection();
$msg = '';
$cart = $_SESSION['cart'] ?? [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    if ($_POST['action'] === 'add_to_cart') {
        $product = Inventory::item($pdo, $_POST['product_id']);
        if ($product && $product['stock_quantity'] > 0) {
            $qty = intval($_POST['quantity'] ?: 1);
            $existingQty = 0;
            foreach ($cart as $ci) { if ($ci['id'] === $product['id']) $existingQty = $ci['quantity']; }
            if ($existingQty + $qty <= $product['stock_quantity']) {
                $cart[] = ['id' => $product['id'], 'name' => $product['name'], 'price' => $product['selling_price'], 'cost' => $product['cost_price'], 'quantity' => $qty, 'tax_rate' => $product['tax_rate'], 'sku' => $product['sku']];
                $_SESSION['cart'] = $cart;
            }
        }
    }
    if ($_POST['action'] === 'remove_cart') {
        $_SESSION['cart'] = array_values(array_filter($cart, function($c) { return $c['id'] !== $_POST['id']; }));
        $cart = $_SESSION['cart'];
    }
    if ($_POST['action'] === 'checkout') {
        $items = [];
        foreach ($cart as $ci) {
            $subtotal = $ci['price'] * $ci['quantity'];
            $taxAmt = $subtotal * ($ci['tax_rate'] / 100);
            $items[] = ['id' => $ci['id'], 'description' => $ci['name'], 'sku' => $ci['sku'], 'quantity' => $ci['quantity'], 'unit_price' => $ci['price'], 'tax_rate' => $ci['tax_rate'], 'tax_amount' => $taxAmt, 'total' => $subtotal + $taxAmt];
        }
        $inv = Billing::createInvoice($pdo, ['items' => $items, 'payment_method' => $_POST['payment_method'], 'paid_amount' => $_POST['total_amount']], $user['id']);
        foreach ($cart as $ci) { Inventory::adjustStock($pdo, $ci['id'], -$ci['quantity'], 'sale', null, null, 'POS Sale', $user['id']); }
        $_SESSION['cart'] = [];
        $cart = [];
        header("Location: /billing/view.php?id=" . $inv['id']); exit;
    }
}
$allItems = Inventory::items($pdo, ['limit' => 200]);
$categories = Inventory::categories($pdo);
$cartTotal = array_reduce($cart, fn($sum, $i) => $sum + $i['price'] * $i['quantity'], 0);
$cartTax = array_reduce($cart, fn($sum, $i) => $sum + ($i['price'] * $i['quantity'] * $i['tax_rate'] / 100), 0);
$currentView = 'pos'; $pageTitle = 'Point of Sale';
include __DIR__ . '/../templates/layout.php';
?>
<style>.pos-grid{display:grid;grid-template-columns:1fr 380px;gap:1rem;height:calc(100vh - 140px)}@media(max-width:1024px){.pos-grid{grid-template-columns:1fr;height:auto}}.product-card{cursor:pointer;transition:all .2s}.product-card:hover{transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.1)}</style>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div><h1 class="text-2xl font-bold text-gray-800">Point of Sale</h1><p class="text-sm text-gray-500"><?= count($allItems) ?> products available</p></div>
        <div class="flex gap-2">
            <button onclick="clearCart()" class="border border-gray-200 text-gray-600 px-4 py-2 rounded-lg text-sm hover:bg-gray-50"><i class="fas fa-trash mr-1"></i> Clear</button>
        </div>
    </div>
    <?php if ($msg): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="pos-grid">
        <div class="space-y-4">
            <div class="bg-white rounded-xl p-3 border border-gray-100 flex gap-2">
                <input type="text" id="posSearch" placeholder="Search products, scan barcode..." class="flex-1 px-3 py-2 border border-gray-200 rounded-lg text-sm" oninput="filterPOS(this.value)">
                <input type="text" id="barcodeInput" class="hidden" onkeydown="if(event.key==='Enter'){handleBarcodeScan(this.value)}">
                <button onclick="document.getElementById('barcodeInput').classList.remove('hidden');document.getElementById('barcodeInput').focus()" class="bg-purple-600 text-white px-3 py-2 rounded-lg text-sm"><i class="fas fa-barcode"></i></button>
            </div>
            <div class="flex gap-2 overflow-x-auto pb-2" id="categoryTabs">
                <button onclick="filterByCategory('')" class="px-3 py-1.5 bg-brand-600 text-white rounded-full text-xs whitespace-nowrap">All</button>
                <?php foreach ($categories as $cat): ?><button onclick="filterByCategory('<?= htmlspecialchars($cat['id']) ?>')" class="px-3 py-1.5 bg-gray-100 text-gray-600 rounded-full text-xs whitespace-nowrap hover:bg-gray-200"><?= htmlspecialchars($cat['name']) ?></button><?php endforeach; ?>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3" id="productGrid">
                <?php foreach ($allItems as $item):
                    $outOfStock = $item['stock_quantity'] <= 0;
                    $imgs = json_decode($item['images'] ?? '[]', true);
                ?>
                <div class="product-card bg-white rounded-xl border border-gray-100 overflow-hidden <?= $outOfStock ? 'opacity-50' : '' ?>" data-name="<?= htmlspecialchars(strtolower($item['name'])) ?>" data-category="<?= htmlspecialchars($item['category_id'] ?? '') ?>" onclick="addToCart('<?= htmlspecialchars($item['id']) ?>')">
                    <div class="aspect-square bg-gray-50 flex items-center justify-center">
                        <?php if ($imgs && count($imgs) > 0): ?><img src="<?= htmlspecialchars($imgs[0]) ?>" class="w-full h-full object-cover"><?php else: ?><i class="fas fa-box text-4xl text-gray-300"></i><?php endif; ?>
                    </div>
                    <div class="p-2">
                        <p class="text-sm font-medium truncate"><?= htmlspecialchars($item['name']) ?></p>
                        <p class="text-xs text-gray-500"><?= $item['stock_quantity'] ?> in stock</p>
                        <p class="text-sm font-bold text-brand-600"><?= CURRENCY ?><?= number_format($item['selling_price'], 2) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 flex flex-col">
            <div class="p-4 border-b border-gray-100"><h3 class="font-semibold"><i class="fas fa-shopping-cart text-brand-600 mr-1"></i> Cart (<?= count($cart) ?>)</h3></div>
            <div class="flex-1 overflow-y-auto p-3 space-y-2" id="cartItems">
                <?php if (empty($cart)): ?><p class="text-sm text-gray-400 text-center py-8">Cart is empty</p><?php endif; ?>
                <?php foreach ($cart as $i => $item): ?>
                <div class="flex items-center gap-2 p-2 bg-gray-50 rounded-lg">
                    <div class="flex-1"><p class="text-sm font-medium"><?= htmlspecialchars($item['name']) ?></p><p class="text-xs text-gray-500"><?= CURRENCY ?><?= number_format($item['price'], 2) ?> x <?= $item['quantity'] ?></p></div>
                    <p class="text-sm font-medium"><?= CURRENCY ?><?= number_format($item['price'] * $item['quantity'], 2) ?></p>
                    <form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><input type="hidden" name="action" value="remove_cart"><input type="hidden" name="id" value="<?= htmlspecialchars($item['id']) ?>"><button type="submit" class="text-red-500 hover:bg-red-50 p-1 rounded"><i class="fas fa-times text-xs"></i></button></form>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="p-4 border-t border-gray-100 space-y-2">
                <div class="flex justify-between text-sm"><span class="text-gray-500">Subtotal</span><span><?= CURRENCY ?><?= number_format($cartTotal, 2) ?></span></div>
                <div class="flex justify-between text-sm"><span class="text-gray-500">Tax</span><span><?= CURRENCY ?><?= number_format($cartTax, 2) ?></span></div>
                <div class="flex justify-between text-lg font-bold border-t pt-2"><span>Total</span><span class="text-brand-600"><?= CURRENCY ?><?= number_format($cartTotal + $cartTax, 2) ?></span></div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="action" value="checkout">
                    <input type="hidden" name="total_amount" value="<?= $cartTotal + $cartTax ?>">
                    <select name="payment_method" class="w-full mb-2 px-3 py-2 border rounded-lg text-sm"><option value="cash">Cash</option><option value="upi">UPI</option><option value="card">Card</option></select>
                    <button type="submit" class="w-full bg-brand-600 text-white py-3 rounded-xl font-medium <?= empty($cart) ? 'opacity-50 cursor-not-allowed' : '' ?>" <?= empty($cart) ? 'disabled' : '' ?>>Checkout</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
var currentCategory = '';
function addToCart(id) { var f = document.createElement('form'); f.method = 'post'; f.action = ''; var inp = document.createElement('input'); inp.type = 'hidden'; inp.name = 'csrf_token'; inp.value = '<?= htmlspecialchars($csrfToken) ?>'; f.appendChild(inp); var a = document.createElement('input'); a.type = 'hidden'; a.name = 'action'; a.value = 'add_to_cart'; f.appendChild(a); var p = document.createElement('input'); p.type = 'hidden'; p.name = 'product_id'; p.value = id; f.appendChild(p); var q = document.createElement('input'); q.type = 'hidden'; q.name = 'quantity'; q.value = '1'; f.appendChild(q); document.body.appendChild(f); f.submit(); }
function clearCart() { var f = document.createElement('form'); f.method = 'post'; f.action = ''; var i = document.createElement('input'); i.type = 'hidden'; i.name = 'csrf_token'; i.value = '<?= htmlspecialchars($csrfToken) ?>'; f.appendChild(i); var a = document.createElement('input'); a.type = 'hidden'; a.name = 'action'; a.value = 'clear_cart'; f.appendChild(a); document.body.appendChild(f); f.submit(); }
function filterPOS(q) { document.querySelectorAll('.product-card').forEach(function(el) { var n = el.dataset.name || ''; el.style.display = n.includes(q.toLowerCase()) ? '' : 'none'; }); }
function filterByCategory(cat) { currentCategory = cat; document.querySelectorAll('#categoryTabs button').forEach(function(b, idx) { b.className = idx === 0 && cat === '' ? 'px-3 py-1.5 bg-brand-600 text-white rounded-full text-xs whitespace-nowrap' : 'px-3 py-1.5 bg-gray-100 text-gray-600 rounded-full text-xs whitespace-nowrap hover:bg-gray-200'; }); if (cat !== '') { document.querySelectorAll('.product-card').forEach(function(el) { el.style.display = el.dataset.category === cat ? '' : 'none'; }); } else { filterPOS(document.getElementById('posSearch').value); } }
function handleBarcodeScan(code) { if (!code || !code.trim()) return; fetch('/api/pos.php?action=barcode_scan&barcode=' + encodeURIComponent(code.trim())).then(function(r) { return r.json(); }).then(function(data) { if (data.success && data.item) { addToCart(data.item.id); } else { alert('Not found: ' + code); } }); }
</script>
<?php include __DIR__ . '/../templates/layout_end.php'; ?>
