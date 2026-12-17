<?php
require_once __DIR__ . "/../../config/config.php";
require_once __DIR__ . '/../../includes/functions.php';
$user = requireAuth();
$pdo = Database::getConnection();
$session = POS::getSession($pdo, $user['id']);
$categories = Inventory::categories($pdo);
$lowStock = Inventory::getLowStock($pdo);
$taxRates = $pdo->query("SELECT * FROM tax_rates WHERE is_active = 1")->fetchAll();
if (!$taxRates) {
    $pdo->exec("INSERT INTO tax_rates (id, name, rate, is_default, is_active) VALUES ('" . bin2hex(random_bytes(16)) . "', 'GST 5%', 5.00, 0, 1), ('" . bin2hex(random_bytes(16)) . "', 'GST 12%', 12.00, 0, 1), ('" . bin2hex(random_bytes(16)) . "', 'GST 18%', 18.00, 0, 1), ('" . bin2hex(random_bytes(16)) . "', 'GST 28%', 28.00, 0, 1)");
    $taxRates = $pdo->query("SELECT * FROM tax_rates WHERE is_active = 1")->fetchAll();
}
$settings = [];
$res = $pdo->query("SELECT key_name, value FROM settings WHERE admin_id IS NULL OR admin_id = 'global'");
while ($r = $res->fetch()) $settings[$r['key_name']] = $r['value'];
$siteName = $settings['site_name'] ?? 'BookMe POS';
$items = Inventory::items($pdo, ['active' => 1, 'limit' => 100]);
$itemsJson = json_encode($items);
$categoriesJson = json_encode($categories);
$lowStockJson = json_encode($lowStock);
$taxRatesJson = json_encode($taxRates);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0,user-scalable=no">
<title><?= htmlspecialchars($siteName) ?> - POS</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script>tailwind.config={theme:{extend:{colors:{brand:{50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a'}}}}}</script>
<style>
body{overscroll-behavior:none}
.product-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:8px}
@media(min-width:1280px){.product-grid{grid-template-columns:repeat(auto-fill,minmax(160px,1fr))}}
.product-card{cursor:pointer;border-radius:12px;padding:10px;background:white;border:2px solid #f3f4f6;transition:all .15s}
.product-card:hover{border-color:#3b82f6;transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.1)}
.product-card:active{transform:scale(.97)}
.product-card.out-of-stock{opacity:.5;cursor:not-allowed}
.numpad-btn{font-size:1.2rem;padding:12px;border-radius:8px;background:#f9fafb;border:1px solid #e5e7eb;transition:all .1s}
.numpad-btn:active{background:#dbeafe;border-color:#3b82f6}
.category-pill{padding:6px 14px;border-radius:20px;font-size:.8rem;font-weight:500;white-space:nowrap;cursor:pointer;border:1px solid #e5e7eb;background:white;transition:all .15s}
.category-pill:hover,.category-pill.active{background:#2563eb;color:white;border-color:#2563eb}
.qty-btn{width:32px;height:32px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:bold;cursor:pointer;transition:all .1s}
.qty-btn:hover{background:#dbeafe}
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(4px)}
.receipt-line{border-bottom:1px dashed #e5e7eb;padding:4px 0}
.payment-method-btn{cursor:pointer;transition:all .15s}
.cart-item{animation:slideIn .2s ease}
@keyframes slideIn{from{transform:translateX(20px);opacity:0}to{transform:translateX(0);opacity:1}}
</style>
</head>
<body class="bg-gray-100 h-screen flex flex-col overflow-hidden">

<header class="bg-white border-b border-gray-200 px-4 py-2 flex items-center justify-between flex-shrink-0">
  <div class="flex items-center gap-3">
    <div class="w-8 h-8 bg-brand-600 rounded-lg flex items-center justify-center"><i class="fas fa-cash-register text-white text-sm"></i></div>
    <div><h1 class="font-bold text-gray-800 text-lg leading-tight"><?= htmlspecialchars($siteName) ?></h1><p class="text-xs text-gray-400">Session: <?= substr($session['id'],0,8) ?></p></div>
  </div>
  <div class="flex items-center gap-2">
    <span class="hidden sm:inline-flex items-center gap-1.5 text-xs text-gray-500 bg-gray-50 px-3 py-1.5 rounded-full"><i class="fas fa-clock"></i> <span id="clock"></span></span>
    <button onclick="showInventory()" class="text-gray-600 hover:text-brand-600 p-2 rounded-lg hover:bg-gray-50" title="Inventory"><i class="fas fa-boxes"></i></button>
    <button onclick="showCustomers()" class="text-gray-600 hover:text-brand-600 p-2 rounded-lg hover:bg-gray-50" title="Customers"><i class="fas fa-users"></i></button>
    <button onclick="showReports()" class="text-gray-600 hover:text-brand-600 p-2 rounded-lg hover:bg-gray-50" title="Reports"><i class="fas fa-chart-bar"></i></button>
    <button onclick="showScanner()" class="text-gray-600 hover:text-brand-600 p-2 rounded-lg hover:bg-gray-50" title="Scan"><i class="fas fa-barcode"></i></button>
    <a href="/login.php?logout=1" class="text-gray-400 hover:text-red-500 p-2 rounded-lg hover:bg-gray-50" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
  </div>
</header>

<div class="flex flex-1 overflow-hidden">
  <div class="flex-1 flex flex-col min-w-0">
    <div class="bg-white border-b border-gray-200 px-3 py-2 flex-shrink-0">
      <div class="flex gap-2 items-center">
        <div class="flex-1 relative">
          <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
          <input type="text" id="searchInput" placeholder="Search products..." class="w-full pl-9 pr-3 py-2 bg-gray-50 rounded-lg text-sm border border-gray-200 focus:border-brand-500 outline-none" oninput="searchProducts(this.value)">
        </div>
        <button onclick="showLabelPrint()" class="bg-gray-100 text-gray-700 px-3 py-2 rounded-lg hover:bg-gray-200 text-sm" title="Print Labels"><i class="fas fa-print"></i></button>
      </div>
      <div class="flex gap-2 mt-2 overflow-x-auto pb-1" id="categoryList">
        <button class="category-pill active" onclick="filterCategory('all')">All</button>
        <?php foreach ($categories as $cat): ?><button class="category-pill" onclick="filterCategory('<?= htmlspecialchars($cat['id']) ?>')"><?= htmlspecialchars($cat['name']) ?></button><?php endforeach; ?>
      </div>
      <?php if ($lowStock): ?>
      <div class="mt-2 bg-yellow-50 border border-yellow-200 rounded-lg px-3 py-2 flex items-center gap-2 text-sm text-yellow-700">
        <i class="fas fa-exclamation-triangle"></i><span><?= count($lowStock) ?> items low on stock</span>
      </div>
      <?php endif; ?>
    </div>
    <div class="flex-1 overflow-y-auto p-3">
      <div class="product-grid" id="productGrid">
        <?php foreach ($items as $item): $oos = $item['stock_quantity'] <= 0; ?>
        <div class="product-card <?= $oos ? 'out-of-stock' : '' ?>" onclick="addToCart('<?= htmlspecialchars($item['id']) ?>')">
          <div class="h-16 bg-gray-50 rounded-lg mb-2 flex items-center justify-center">
            <?php $imgs = json_decode($item['images'] ?? '[]', true); if ($imgs && count($imgs) > 0): ?><img src="<?= htmlspecialchars($imgs[0]) ?>" class="h-full w-full object-cover rounded-lg"><?php else: ?><i class="fas fa-box text-2xl text-gray-300"></i><?php endif; ?>
          </div>
          <p class="text-xs font-medium text-gray-800 truncate"><?= htmlspecialchars($item['name']) ?></p>
          <div class="flex items-end justify-between mt-1">
            <span class="text-sm font-bold text-brand-600"><?= CURRENCY ?><?= number_format($item['selling_price'],2) ?></span>
            <span class="text-[10px] text-gray-400"><?= $oos ? 'Out' : $item['stock_quantity'] . ' ' . htmlspecialchars($item['unit']) ?></span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="w-full sm:w-[380px] bg-white border-l border-gray-200 flex flex-col flex-shrink-0">
    <div class="px-4 py-3 border-b border-gray-100 flex items-center justify-between">
      <div><h2 class="font-semibold text-gray-800">Current Order</h2><p class="text-xs text-gray-400" id="cartCount">0 items</p></div>
      <div class="flex gap-1">
        <button onclick="holdOrder()" class="text-xs text-amber-600 hover:bg-amber-50 px-2 py-1 rounded"><i class="fas fa-pause"></i></button>
        <button onclick="clearCart()" class="text-xs text-red-600 hover:bg-red-50 px-2 py-1 rounded"><i class="fas fa-trash"></i></button>
      </div>
    </div>
    <div class="flex-1 overflow-y-auto p-3 space-y-2" id="cartItems">
      <div class="text-center text-gray-400 py-12"><i class="fas fa-shopping-cart text-4xl mb-3 text-gray-200"></i><p class="text-sm">Tap products to add</p></div>
    </div>
    <div class="px-3 py-2 border-t border-gray-100">
      <select id="customerSelect" class="w-full text-sm border border-gray-200 rounded-lg px-3 py-2" onchange="selectCustomer(this.value)"><option value="">Walk-in Customer</option></select>
    </div>
    <div class="px-4 py-3 border-t border-gray-100 bg-gray-50 space-y-1">
      <div class="flex justify-between text-sm"><span class="text-gray-500">Subtotal</span><span id="cartSubtotal" class="font-medium">0.00</span></div>
      <div class="flex justify-between text-sm"><span class="text-gray-500">Tax</span><span id="cartTax" class="font-medium">0.00</span></div>
      <div class="flex justify-between text-sm text-red-600"><span class="text-gray-500">Discount</span><span id="cartDiscount">0.00</span></div>
      <div class="flex justify-between text-lg font-bold border-t border-gray-200 pt-2"><span>Total</span><span id="cartTotal">0.00</span></div>
    </div>
    <div class="px-4 py-2 border-t border-gray-100 flex gap-2">
      <input type="number" id="discountValue" placeholder="Discount" class="flex-1 text-sm border border-gray-200 rounded-lg px-2 py-1.5" onchange="updateCartTotals()">
      <select id="discountType" class="text-sm border border-gray-200 rounded-lg px-2 py-1.5" onchange="updateCartTotals()"><option value="percent">%</option><option value="fixed">Fixed</option></select>
    </div>
    <div class="px-4 py-2 border-t border-gray-100 flex gap-2 items-center">
      <span class="text-xs text-gray-500">Tax:</span>
      <select id="taxRate" class="text-sm border border-gray-200 rounded-lg px-2 py-1.5 flex-1" onchange="updateCartTotals()">
        <?php foreach ($taxRates as $tr): ?><option value="<?= $tr['rate'] ?>" <?= $tr['is_default'] ? 'selected' : '' ?>><?= htmlspecialchars($tr['name']) ?></option><?php endforeach; ?>
        <option value="0">No Tax</option>
      </select>
    </div>
    <div class="p-4 border-t border-gray-200">
      <button onclick="showPaymentModal()" class="w-full bg-brand-600 hover:bg-brand-700 text-white py-3.5 rounded-xl font-bold text-lg transition shadow-lg"><i class="fas fa-credit-card mr-2"></i>Pay <span id="payButtonAmount">0.00</span></button>
      <button onclick="showNumpad()" class="w-full mt-2 bg-white border border-gray-200 text-gray-700 py-2 rounded-lg text-sm hover:bg-gray-50"><i class="fas fa-keyboard mr-1"></i> Enter Amount (F3)</button>
    </div>
  </div>
</div>

<div id="paymentModal" class="modal-overlay hidden">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4 max-h-[90vh] overflow-y-auto">
    <div class="bg-brand-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold text-lg"><i class="fas fa-credit-card mr-2"></i>Payment</h3><button onclick="closeModal('paymentModal')" class="text-white/80 hover:text-white text-xl"><i class="fas fa-times"></i></button></div>
    <div class="p-5">
      <div class="text-center mb-5"><p class="text-sm text-gray-500">Total Amount</p><p class="text-4xl font-bold text-gray-800" id="paymentTotal">0.00</p></div>
      <div class="flex gap-2 mb-4">
        <button onclick="setPaymentMethod('cash')" class="payment-method-btn flex-1 py-3 rounded-xl border-2 border-brand-500 bg-brand-50 text-center" data-method="cash"><i class="fas fa-money-bill-wave text-xl text-green-600"></i><p class="text-xs font-medium mt-1">Cash</p></button>
        <button onclick="setPaymentMethod('upi')" class="payment-method-btn flex-1 py-3 rounded-xl border-2 border-gray-200 text-center" data-method="upi"><i class="fas fa-mobile-alt text-xl text-purple-600"></i><p class="text-xs font-medium mt-1">UPI/QR</p></button>
        <button onclick="setPaymentMethod('card')" class="payment-method-btn flex-1 py-3 rounded-xl border-2 border-gray-200 text-center" data-method="card"><i class="fas fa-credit-card text-xl text-blue-600"></i><p class="text-xs font-medium mt-1">Card</p></button>
        <button onclick="setPaymentMethod('mixed')" class="payment-method-btn flex-1 py-3 rounded-xl border-2 border-gray-200 text-center" data-method="mixed"><i class="fas fa-layer-group text-xl text-amber-600"></i><p class="text-xs font-medium mt-1">Split</p></button>
      </div>
      <div id="cashInput">
        <label class="text-sm font-medium text-gray-700">Cash Received</label>
        <input type="number" id="cashReceived" class="w-full mt-1 px-4 py-3 text-xl border border-gray-200 rounded-xl text-center font-bold" oninput="calcChange()">
        <div class="mt-2 grid grid-cols-4 gap-2" id="quickCash"></div>
      </div>
      <div id="changeDisplay" class="mt-3 p-3 bg-green-50 rounded-xl hidden"><p class="text-sm text-green-700">Change Due</p><p class="text-2xl font-bold text-green-800" id="changeAmount">0.00</p></div>
      <div id="upiSection" class="hidden mt-4 text-center">
        <input type="text" id="upiId" placeholder="Enter UPI ID" class="w-full px-3 py-2 border rounded-lg text-sm" value="">
        <div id="qrCodeContainer" class="inline-block mt-3 p-3 bg-white border rounded-xl"></div>
      </div>
      <div id="splitSection" class="hidden mt-4">
        <p class="text-sm font-medium mb-2">Split Payment</p>
        <div class="space-y-2">
          <div class="flex gap-2"><input type="number" id="splitCash" placeholder="Cash" class="flex-1 px-3 py-2 border rounded-lg text-sm" oninput="updateSplit()"><span class="text-xs self-center text-gray-500">Cash</span></div>
          <div class="flex gap-2"><input type="number" id="splitCard" placeholder="Card" class="flex-1 px-3 py-2 border rounded-lg text-sm" oninput="updateSplit()"><span class="text-xs self-center text-gray-500">Card</span></div>
          <div class="flex gap-2"><input type="number" id="splitUpi" placeholder="UPI" class="flex-1 px-3 py-2 border rounded-lg text-sm" oninput="updateSplit()"><span class="text-xs self-center text-gray-500">UPI</span></div>
          <div class="flex justify-between text-sm font-medium"><span>Remaining:</span><span id="splitRemaining">0.00</span></div>
        </div>
      </div>
      <div class="mt-5 flex gap-3">
        <button onclick="closeModal('paymentModal')" class="flex-1 py-3 border border-gray-200 rounded-xl text-gray-600 font-medium hover:bg-gray-50">Cancel</button>
        <button onclick="completePayment()" class="flex-1 py-3 bg-green-600 text-white rounded-xl font-bold hover:bg-green-700">Complete Sale</button>
      </div>
    </div>
  </div>
</div>

<div id="numpadModal" class="modal-overlay hidden">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-xs mx-4">
    <div class="p-4 border-b flex justify-between items-center"><h3 class="font-bold">Enter Amount</h3><button onclick="closeModal('numpadModal')" class="text-gray-400"><i class="fas fa-times"></i></button></div>
    <div class="p-4">
      <input type="text" id="numpadDisplay" readonly class="w-full text-center text-3xl font-bold p-3 bg-gray-50 rounded-xl border border-gray-200 mb-3" value="0">
      <div class="grid grid-cols-3 gap-2">
        <button class="numpad-btn" onclick="numpadPress('7')">7</button><button class="numpad-btn" onclick="numpadPress('8')">8</button><button class="numpad-btn" onclick="numpadPress('9')">9</button>
        <button class="numpad-btn" onclick="numpadPress('4')">4</button><button class="numpad-btn" onclick="numpadPress('5')">5</button><button class="numpad-btn" onclick="numpadPress('6')">6</button>
        <button class="numpad-btn" onclick="numpadPress('1')">1</button><button class="numpad-btn" onclick="numpadPress('2')">2</button><button class="numpad-btn" onclick="numpadPress('3')">3</button>
        <button class="numpad-btn function" onclick="numpadClear()">C</button><button class="numpad-btn" onclick="numpadPress('0')">0</button><button class="numpad-btn function" onclick="numpadBack()">&#9003;</button>
        <button class="numpad-btn action col-span-3" onclick="numpadApply()">Set Amount</button>
      </div>
    </div>
  </div>
</div>

<div id="scannerModal" class="modal-overlay hidden">
  <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4">
    <div class="p-4 border-b flex justify-between items-center"><h3 class="font-bold"><i class="fas fa-barcode mr-2 text-brand-600"></i>Scan Barcode</h3><button onclick="closeModal('scannerModal')" class="text-gray-400"><i class="fas fa-times"></i></button></div>
    <div class="p-4">
      <input type="text" id="barcodeInput" placeholder="Scan or enter barcode/SKU..." class="w-full px-4 py-3 text-lg border-2 border-brand-200 rounded-xl text-center font-mono" onkeydown="if(event.key==='Enter'){lookupBarcode(this.value);this.value=''}">
      <button onclick="lookupBarcode(document.getElementById('barcodeInput').value)" class="w-full mt-3 bg-brand-600 text-white py-3 rounded-xl font-medium hover:bg-brand-700">Lookup Product</button>
      <p class="text-xs text-gray-400 mt-2 text-center">Use physical scanner or type manually</p>
    </div>
  </div>
</div>

<script>
var allItems = <?= $itemsJson ?>;
var allCategories = <?= $categoriesJson ?>;
var allTaxRates = <?= $taxRatesJson ?>;
var items = allItems;
var cart = [];
var currentCategory = 'all';
var selectedPayment = 'cash';
var selectedCustomer = '';
var numpadValue = '';

function updateClock(){var now=new Date();document.getElementById('clock').textContent=now.toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'})}
setInterval(updateClock,1000);updateClock();

function searchProducts(q){if(!q){items=allItems}else{items=allItems.filter(function(it){return it.name.toLowerCase().includes(q.toLowerCase())||it.sku.toLowerCase().includes(q.toLowerCase())||it.barcode&&it.barcode.includes(q)})}renderProducts(items)}
function filterCategory(catId){currentCategory=catId;document.querySelectorAll('.category-pill').forEach(function(b){b.classList.toggle('active',b.textContent.trim()===(catId==='all'?'All':''))});if(catId==='all'){items=allItems}else{items=allItems.filter(function(it){return it.category_id===catId})}renderProducts(items)}
function renderProducts(itemsData){var grid=document.getElementById('productGrid');if(!itemsData.length){grid.innerHTML='<div class="col-span-full text-center text-gray-400 py-12"><i class="fas fa-search text-3xl mb-2"></i><p>No products found</p></div>';return}grid.innerHTML=itemsData.map(function(item){var imgs=[];try{imgs=JSON.parse(item.images||'[]')}catch(e){}return '<div class="product-card '+(item.stock_quantity<=0?'out-of-stock':'')+'" onclick="addToCart(\''+item.id+'\')"><div class="h-16 bg-gray-50 rounded-lg mb-2 flex items-center justify-center">'+(imgs.length>0?'<img src="'+imgs[0]+'" class="h-full w-full object-cover rounded-lg">':'<i class="fas fa-box text-2xl text-gray-300"></i>')+'</div><p class="text-xs font-medium text-gray-800 truncate">'+esc(item.name)+'</p><div class="flex items-end justify-between mt-1"><span class="text-sm font-bold text-brand-600"><?=CURRENCY?>'+parseFloat(item.selling_price).toFixed(2)+'</span><span class="text-[10px] text-gray-400">'+(item.stock_quantity<=0?'<span class=\'text-red-500\'>Out</span>':item.stock_quantity+' '+item.unit)+'</span></div></div>'}).join('')}

function addToCart(itemId){var item=allItems.find(function(i){return i.id===itemId});if(!item)return;if(item.stock_quantity<=0){alert('Out of stock!');return}var existing=cart.find(function(c){return c.item_id===item.id});if(existing){if(existing.quantity>=item.stock_quantity){alert('Max stock reached!');return}existing.quantity++}else{cart.push({item_id:item.id,name:item.name,sku:item.sku||'',quantity:1,unit_price:parseFloat(item.selling_price),discount:0,discount_type:'percent',tax_rate:parseFloat(document.getElementById('taxRate').value)||0})}renderCart()}

function lookupBarcode(code){if(!code||!code.trim())return;var item=allItems.find(function(i){return i.barcode===code.trim()||i.sku===code.trim()});if(item){addToCart(item.id)}else{alert('Product not found: '+code)}closeModal('scannerModal')}

function renderCart(){var container=document.getElementById('cartItems');var countEl=document.getElementById('cartCount');var totalItems=cart.reduce(function(s,i){return s+i.quantity},0);countEl.textContent=totalItems+' item'+(totalItems!==1?'s':'');if(!cart.length){container.innerHTML='<div class="text-center text-gray-400 py-12"><i class="fas fa-shopping-cart text-4xl mb-3 text-gray-200"></i><p class="text-sm">Tap products to add to cart</p><p class="text-xs mt-1">or scan barcode (F4)</p></div>'}else{container.innerHTML=cart.map(function(item,i){return '<div class="cart-item bg-gray-50 rounded-xl p-3"><div class="flex justify-between items-start"><div class="flex-1 min-w-0"><p class="text-sm font-medium text-gray-800 truncate">'+esc(item.name)+'</p><p class="text-xs text-gray-400"><?=CURRENCY?>'+item.unit_price.toFixed(2)+' each</p></div><button onclick="removeCartItem('+i+')" class="text-gray-300 hover:text-red-500 ml-2"><i class="fas fa-times-circle"></i></button></div><div class="flex items-center justify-between mt-2"><div class="flex items-center gap-2"><button class="qty-btn bg-gray-200 text-gray-600" onclick="changeQty('+i+',-1)"><i class="fas fa-minus text-xs"></i></button><span class="w-8 text-center font-bold text-sm">'+item.quantity+'</span><button class="qty-btn bg-gray-200 text-gray-600" onclick="changeQty('+i+',1)"><i class="fas fa-plus text-xs"></i></button></div><span class="font-bold text-gray-800 text-sm"><?=CURRENCY?>'+(item.quantity*item.unit_price).toFixed(2)+'</span></div></div>'}).join('')}updateCartTotals()}

function changeQty(i,d){cart[i].quantity+=d;if(cart[i].quantity<=0)cart.splice(i,1);renderCart()}
function removeCartItem(i){cart.splice(i,1);renderCart()}
function clearCart(){if(cart.length&&confirm('Clear all items?')){cart=[];renderCart()}}
function selectCustomer(id){selectedCustomer=id||''}

function updateCartTotals(){var taxRate=parseFloat(document.getElementById('taxRate').value)||0;var discountVal=parseFloat(document.getElementById('discountValue').value)||0;var discountType=document.getElementById('discountType').value;var subtotal=0;cart.forEach(function(item){subtotal+=item.quantity*item.unit_price;item.tax_rate=taxRate});var discount=discountType==='percent'?subtotal*discountVal/100:discountVal;var tax=0;cart.forEach(function(item){tax+=item.quantity*item.unit_price*item.tax_rate/100});var total=Math.round(subtotal-discount+tax);var roundOff=total-(subtotal-discount+tax);document.getElementById('cartSubtotal').textContent=subtotal.toFixed(2);document.getElementById('cartTax').textContent=tax.toFixed(2);document.getElementById('cartDiscount').textContent=discount.toFixed(2);document.getElementById('cartTotal').textContent=(subtotal-discount+tax+roundOff).toFixed(2);document.getElementById('payButtonAmount').textContent=(subtotal-discount+tax+roundOff).toFixed(2)}

function showPaymentModal(){if(!cart.length){alert('Cart is empty!');return}updateCartTotals();document.getElementById('paymentTotal').textContent=document.getElementById('cartTotal').textContent;setPaymentMethod('cash');document.getElementById('paymentModal').classList.remove('hidden');var qc=document.getElementById('quickCash');qc.innerHTML=[100,200,500,1000,2000,5000].map(function(v){return '<button class=\"numpad-btn text-sm\" onclick=\"document.getElementById(\\\'cashReceived\\\').value='+v+';calcChange()\">'+v+'</button>'}).join('')}

function setPaymentMethod(method){selectedPayment=method;document.querySelectorAll('.payment-method-btn').forEach(function(b){var active=b.dataset.method===method;b.classList.toggle('border-brand-500',active);b.classList.toggle('bg-brand-50',active);b.classList.toggle('border-gray-200',!active)});document.getElementById('cashInput').classList.toggle('hidden',method==='upi');document.getElementById('changeDisplay').classList.add('hidden');document.getElementById('upiSection').classList.toggle('hidden',method!=='upi');document.getElementById('splitSection').classList.toggle('hidden',method!=='mixed');if(method==='upi')generateUPIQR()}

function calcChange(){var total=parseFloat(document.getElementById('paymentTotal').textContent);var cash=parseFloat(document.getElementById('cashReceived').value)||0;var change=Math.max(0,cash-total);document.getElementById('changeAmount').textContent=change.toFixed(2);document.getElementById('changeDisplay').classList.toggle('hidden',change===0&&cash===0)}

function updateSplit(){var total=parseFloat(document.getElementById('paymentTotal').textContent);var c=parseFloat(document.getElementById('splitCash').value)||0;var cd=parseFloat(document.getElementById('splitCard').value)||0;var u=parseFloat(document.getElementById('splitUpi').value)||0;document.getElementById('splitRemaining').textContent=Math.max(0,total-c-cd-u).toFixed(2)}

function generateUPIQR(){var upiId=document.getElementById('upiId').value||'';var total=document.getElementById('paymentTotal').textContent;document.getElementById('qrCodeContainer').innerHTML=upiId?'<div class=\"w-48 h-48 bg-gradient-to-br from-purple-100 to-blue-100 rounded-lg flex flex-col items-center justify-center\"><i class=\"fas fa-qrcode text-6xl text-purple-400 mb-2\"></i><p class=\"text-xs text-gray-500\">Scan with any UPI app</p><p class=\"text-lg font-bold\">'+total+'</p></div>':'<p class=\"text-sm text-gray-400\">Enter UPI ID above</p>'}

function completePayment(){if(!cart.length)return;var total=parseFloat(document.getElementById('cartTotal').textContent);var taxRate=parseFloat(document.getElementById('taxRate').value)||0;var discountVal=parseFloat(document.getElementById('discountValue').value)||0;var discountType=document.getElementById('discountType').value;var subtotal=0;cart.forEach(function(item){subtotal+=item.quantity*item.unit_price});var discountAmount=discountType==='percent'?subtotal*discountVal/100:discountVal;var taxAmount=0;cart.forEach(function(item){taxAmount+=item.quantity*item.unit_price*item.tax_rate/100});var totalAmount=Math.round(subtotal-discountAmount+taxAmount);var roundOff=totalAmount-(subtotal-discountAmount+taxAmount);var amountPaid=totalAmount;var changeAmount=0;var paymentDetails={methods:[]};if(selectedPayment==='cash'){amountPaid=parseFloat(document.getElementById('cashReceived').value)||totalAmount;changeAmount=Math.max(0,amountPaid-totalAmount);paymentDetails.methods=[{type:'cash',amount:amountPaid}]}else if(selectedPayment==='upi'){paymentDetails.methods=[{type:'upi',amount:totalAmount,upi_id:document.getElementById('upiId').value}]}else if(selectedPayment==='card'){paymentDetails.methods=[{type:'card',amount:totalAmount}]}else if(selectedPayment==='mixed'){var c=parseFloat(document.getElementById('splitCash').value)||0;var cd=parseFloat(document.getElementById('splitCard').value)||0;var u=parseFloat(document.getElementById('splitUpi').value)||0;amountPaid=c+cd+u;paymentDetails.methods=[{type:'cash',amount:c},{type:'card',amount:cd},{type:'upi',amount:u}]}var data={customer_id:selectedCustomer||null,customer_name:selectedCustomer?'Customer':'Walk-in Customer',items:cart.map(function(i){return{item_id:i.item_id,name:i.name,sku:i.sku,quantity:i.quantity,unit_price:i.unit_price,discount:i.discount||0,discount_type:i.discount_type||'percent',tax_rate:i.tax_rate,tax_amount:i.quantity*i.unit_price*i.tax_rate/100,total:i.quantity*i.unit_price*(1-(i.discount_type==='percent'?(i.discount||0)/100:0))}}),subtotal:subtotal,tax_amount:taxAmount,discount_amount:discountAmount,discount_type:discountType,discount_value:discountVal,round_off:roundOff,total_amount:totalAmount,amount_paid:amountPaid,change_amount:changeAmount,payment_method:selectedPayment,payment_details:paymentDetails};fetch('/api/pos.php?action=checkout',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(data)}).then(function(r){return r.json()}).then(function(result){if(result.success){showReceipt(result.transaction);cart=[];renderCart();closeModal('paymentModal')}else{alert('Error: '+(result.error||'Unknown'))}})}

function showReceipt(txn){var o=document.createElement('div');o.className='modal-overlay';o.style.zIndex='200';o.innerHTML='<div class=\"bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4 max-h-[85vh] overflow-y-auto\"><div class=\"p-4 border-b flex justify-between items-center\"><h3 class=\"font-bold\"><i class=\"fas fa-receipt mr-2 text-green-600\"></i>Receipt</h3><button onclick=\"this.closest(\\'.modal-overlay\\\').remove()\" class=\"text-gray-400\"><i class=\"fas fa-times\"></i></button></div><div class=\"p-5\"><div class=\"text-center mb-4\"><p class=\"font-bold text-lg\"><?= addslashes($siteName) ?></p><p class=\"text-sm text-gray-500\">'+new Date().toLocaleDateString('en-IN')+' '+new Date().toLocaleTimeString()+'</p><p class=\"text-sm font-mono\">'+(txn.invoice_number||txn.id)+'</p></div><div id=\"receiptItems\"></div><div class=\"mt-3 pt-3 border-t space-y-1 text-sm\"><div class=\"flex justify-between\"><span>Total</span><span class=\"font-bold\" id=\"receiptTotal\"></span></div><div class=\"flex justify-between text-green-600\"><span>Paid</span><span id=\"receiptPaid\"></span></div><div class=\"flex justify-between\"><span>Change</span><span id=\"receiptChange\"></span></div></div><div class=\"mt-4 space-y-2\"><button onclick=\"window.print()\" class=\"w-full bg-blue-600 text-white py-2.5 rounded-xl font-medium hover:bg-blue-700\"><i class=\"fas fa-print mr-2\"></i>Print Receipt</button><button onclick=\"shareReceipt()\" class=\"w-full bg-green-600 text-white py-2.5 rounded-xl font-medium hover:bg-green-700\"><i class=\"fas fa-share mr-2\"></i>Share</button></div></div></div>';document.body.appendChild(o);fetch('/api/pos.php?action=transaction&id='+txn.id).then(function(r){return r.json()}).then(function(data){if(data.success&&data.transaction){var t=data.transaction;document.getElementById('receiptItems').innerHTML=t.items.map(function(i){return '<div class=\"receipt-line flex justify-between text-sm\"><span>'+esc(i.name)+' x'+i.quantity+'</span><span><?=CURRENCY?>'+i.total.toFixed(2)+'</span></div>'}).join('');document.getElementById('receiptTotal').textContent=t.total_amount.toFixed(2);document.getElementById('receiptPaid').textContent=t.amount_paid.toFixed(2);document.getElementById('receiptChange').textContent=t.change_amount.toFixed(2)}})}

function showNumpad(){numpadValue='';document.getElementById('numpadDisplay').value='0';document.getElementById('numpadModal').classList.remove('hidden')}
function numpadPress(v){numpadValue+=v;document.getElementById('numpadDisplay').value=parseFloat(numpadValue||0).toFixed(2)}
function numpadClear(){numpadValue='';document.getElementById('numpadDisplay').value='0'}
function numpadBack(){numpadValue=numpadValue.slice(0,-1);document.getElementById('numpadDisplay').value=numpadValue?parseFloat(numpadValue).toFixed(2):'0'}
function numpadApply(){var val=parseFloat(document.getElementById('numpadDisplay').value)||0;document.getElementById('cashReceived').value=val;calcChange();closeModal('numpadModal')}
function showInventory(){window.open('/admin.php?view=inventory','_blank')}
function showCustomers(){window.open('/admin.php?view=customers','_blank')}
function showReports(){window.open('/admin.php?view=reports','_blank')}
function showLabelPrint(){window.open('/admin.php?view=labels','_blank')}
function showScanner(){document.getElementById('scannerModal').classList.remove('hidden');setTimeout(function(){document.getElementById('barcodeInput').focus()},100)}
function closeModal(id){document.getElementById(id).classList.add('hidden')}
function holdOrder(){alert('Order saved to holds (feature coming soon)')}
function shareReceipt(){if(navigator.share){navigator.share({title:'Receipt',url:window.location.href})}else{alert('Share feature available')}}
function esc(t){var d=document.createElement('div');d.textContent=t;return d.innerHTML}

// Load customers via API
fetch('/api/customers.php?action=list').then(function(r){return r.json()}).then(function(data){if(data.success&&data.customers){var sel=document.getElementById('customerSelect');data.customers.forEach(function(c){sel.innerHTML+='<option value=\"'+c.id+'\">'+esc(c.name)+(c.phone?' ('+c.phone+')':'')+'</option>'})}});

document.addEventListener('keydown',function(e){if(e.key==='F2'){e.preventDefault();showPaymentModal()}if(e.key==='F3'){e.preventDefault();showNumpad()}if(e.key==='F4'){e.preventDefault();showScanner()}});
</script>
</body>
</html>