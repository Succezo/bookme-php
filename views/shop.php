<?php include __DIR__ . '/../templates/layout.php'; ob_start(); ?>
<?php
$tab = $_GET['tab'] ?? 'products';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$adminId = $user['id'];

// Fetch counts
$stats = $pdo->prepare("SELECT COUNT(*) as cnt FROM products WHERE admin_id=?")->execute([$adminId]);
$stats = $stats->fetch();
$productCount = (int)$stats['cnt'];

$stats = $pdo->prepare("SELECT COUNT(*) as cnt FROM orders WHERE admin_id=?")->execute([$adminId]);
$stats = $stats->fetch();
$orderCount = (int)$stats['cnt'];

$stats = $pdo->prepare("SELECT COUNT(*) as cnt FROM coupons WHERE admin_id=? AND is_active=1")->execute([$adminId]);
$stats = $stats->fetch();
$couponCount = (int)$stats['cnt'];

$stats = $pdo->prepare("SELECT SUM(total) as rev FROM orders WHERE admin_id=? AND payment_status='paid'")->execute([$adminId]);
$stats = $stats->fetch();
$totalRevenue = (float)($stats['rev'] ?? 0);

$stats = $pdo->prepare("SELECT COUNT(*) as cnt FROM orders WHERE admin_id=? AND status='pending'")->execute([$adminId]);
$stats = $stats->fetch();
$pendingOrders = (int)$stats['cnt'];
?>

<div class="max-w-7xl mx-auto">
  <!-- Stats -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-gray-200 p-4">
      <p class="text-xs text-gray-500 uppercase font-medium">Products</p>
      <p class="text-2xl font-bold text-gray-800 mt-1"><?= $productCount ?></p>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
      <p class="text-xs text-gray-500 uppercase font-medium">Total Orders</p>
      <p class="text-2xl font-bold text-gray-800 mt-1"><?= $orderCount ?></p>
      <?php if ($pendingOrders > 0): ?>
        <span class="text-xs text-orange-600"><?= $pendingOrders ?> pending</span>
      <?php endif; ?>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
      <p class="text-xs text-gray-500 uppercase font-medium">Revenue</p>
      <p class="text-2xl font-bold text-gray-800 mt-1">$<?= number_format($totalRevenue, 2) ?></p>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
      <p class="text-xs text-gray-500 uppercase font-medium">Coupons</p>
      <p class="text-2xl font-bold text-gray-800 mt-1"><?= $couponCount ?></p>
    </div>
  </div>

  <!-- Tabs -->
  <div class="bg-white rounded-xl border border-gray-200 shadow-sm">
    <div class="border-b border-gray-200 px-4">
      <nav class="flex gap-0 -mb-px overflow-x-auto">
  <?php $tabs = ['products'=>'Products','categories'=>'Categories','orders'=>'Orders','coupons'=>'Coupons','shipping'=>'Shipping','reviews'=>'Reviews','settings'=>'Settings'];
  foreach($tabs as $t=>$label): ?>
        <a href="?view=shop&tab=<?= $t ?>" class="px-4 py-3 text-sm font-medium whitespace-nowrap border-b-2 <?= $tab===$t ? 'border-brand-500 text-brand-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>"><?= $label ?></a>
  <?php endforeach; ?>
    </nav>
  </div>

  <div class="p-4">
    <?php if ($tab === 'products'): ?>
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-semibold text-gray-800">Products</h3>
        <button onclick="document.getElementById('product-modal').classList.remove('hidden')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-brand-700"><i class="fas fa-plus mr-1"></i>Add Product</button>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="border-b border-gray-200"><th class="text-left py-2 px-3">Product</th><th class="text-left py-2 px-3">SKU</th><th class="text-left py-2 px-3">Category</th><th class="text-right py-2 px-3">Price</th><th class="text-center py-2 px-3">Stock</th><th class="text-center py-2 px-3">Status</th><th class="text-center py-2 px-3">Actions</th></tr></thead>
          <tbody id="products-table">
            <tr><td colspan="7" class="py-8 text-center text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr>
          </tbody>
        </table>
      </div>

    <?php elseif ($tab === 'categories'): ?>
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-semibold text-gray-800">Categories</h3>
        <button onclick="document.getElementById('category-modal').classList.remove('hidden')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-brand-700"><i class="fas fa-plus mr-1"></i>Add Category</button>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="border-b border-gray-200"><th class="text-left py-2 px-3">Name</th><th class="text-left py-2 px-3">Slug</th><th class="text-center py-2 px-3">Products</th><th class="text-center py-2 px-3">Status</th><th class="text-center py-2 px-3">Actions</th></tr></thead>
          <tbody id="categories-table"><tr><td colspan="5" class="py-8 text-center text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr></tbody>
        </table>
      </div>

    <?php elseif ($tab === 'orders'): ?>
      <h3 class="font-semibold text-gray-800 mb-4">Orders</h3>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="border-b border-gray-200"><th class="text-left py-2 px-3">Order</th><th class="text-left py-2 px-3">Customer</th><th class="text-right py-2 px-3">Total</th><th class="text-center py-2 px-3">Status</th><th class="text-center py-2 px-3">Payment</th><th class="text-left py-2 px-3">Date</th><th class="text-center py-2 px-3">Actions</th></tr></thead>
          <tbody id="orders-table"><tr><td colspan="7" class="py-8 text-center text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr></tbody>
        </table>
      </div>

    <?php elseif ($tab === 'coupons'): ?>
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-semibold text-gray-800">Coupons</h3>
        <button onclick="document.getElementById('coupon-modal').classList.remove('hidden')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-brand-700"><i class="fas fa-plus mr-1"></i>Add Coupon</button>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="border-b border-gray-200"><th class="text-left py-2 px-3">Code</th><th class="text-left py-2 px-3">Type</th><th class="text-left py-2 px-3">Value</th><th class="text-center py-2 px-3">Usage</th><th class="text-center py-2 px-3">Status</th><th class="text-center py-2 px-3">Actions</th></tr></thead>
          <tbody id="coupons-table"><tr><td colspan="6" class="py-8 text-center text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr></tbody>
        </table>
      </div>

    <?php elseif ($tab === 'shipping'): ?>
      <div class="flex items-center justify-between mb-4">
        <h3 class="font-semibold text-gray-800">Shipping Zones</h3>
        <button onclick="document.getElementById('shipping-modal').classList.remove('hidden')" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-brand-700"><i class="fas fa-plus mr-1"></i>Add Zone</button>
      </div>
      <div id="shipping-table" class="space-y-3"><p class="text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</p></div>

    <?php elseif ($tab === 'reviews'): ?>
      <h3 class="font-semibold text-gray-800 mb-4">Product Reviews</h3>
      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="border-b border-gray-200"><th class="text-left py-2 px-3">Product</th><th class="text-left py-2 px-3">Customer</th><th class="text-center py-2 px-3">Rating</th><th class="text-left py-2 px-3">Review</th><th class="text-center py-2 px-3">Actions</th></tr></thead>
          <tbody id="reviews-table"><tr><td colspan="5" class="py-8 text-center text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Loading...</td></tr></tbody>
        </table>
      </div>

    <?php elseif ($tab === 'settings'): ?>
      <h3 class="font-semibold text-gray-800 mb-4">Shop Settings</h3>
      <div class="max-w-xl space-y-4">
        <div><label class="block text-sm font-medium text-gray-700">Currency</label><select id="shop-currency" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="USD">USD ($)</option><option value="EUR">EUR (EUR)</option><option value="GBP">GBP (GBP)</option><option value="INR">INR (INR)</option><option value="AUD">AUD (A$)</option><option value="CAD">CAD (C$)</option></select></div>
        <div><label class="block text-sm font-medium text-gray-700">Tax Rate (%)</label><input type="number" step="0.01" id="shop-tax-rate" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" placeholder="0.00"></div>
        <div><label class="block text-sm font-medium text-gray-700">Low Stock Threshold</label><input type="number" id="shop-low-stock" value="5" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div class="flex items-center gap-2"><input type="checkbox" id="shop-track-inventory" checked class="rounded"><label class="text-sm text-gray-700">Track Inventory</label></div>
        <div class="flex items-center gap-2"><input type="checkbox" id="shop-allow-backorder" class="rounded"><label class="text-sm text-gray-700">Allow Backorders</label></div>
        <button onclick="saveShopSettings()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-brand-700">Save Settings</button>
      </div>
    <?php endif; ?>
  </div>
</div>
<!-- Product Modal -->
<div id="product-modal" class="hidden modal-overlay" onclick="if(event.target===this)this.classList.add('hidden')">
  <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto">
    <div class="p-6 border-b border-gray-200 flex items-center justify-between">
      <h3 class="text-lg font-bold" id="product-modal-title">Add Product</h3>
      <button onclick="document.getElementById('product-modal').classList.add('hidden')" class="text-gray-400 text-2xl">&times;</button>
    </div>
    <form id="product-form" class="p-6 space-y-4">
      <input type="hidden" id="prod-id">
      <div class="grid grid-cols-2 gap-4">
        <div class="col-span-2 md:col-span-1"><label class="block text-sm font-medium text-gray-700">Name *</label><input type="text" id="prod-name" required class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-700">SKU</label><input type="text" id="prod-sku" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-700">Price *</label><input type="number" step="0.01" id="prod-price" required class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-700">Compare Price</label><input type="number" step="0.01" id="prod-compare-price" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-700">Cost Price</label><input type="number" step="0.01" id="prod-cost-price" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-700">Category</label><select id="prod-category" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="">None</option></select></div>
        <div><label class="block text-sm font-medium text-gray-700">Stock</label><input type="number" id="prod-stock" value="0" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-700">Status</label><select id="prod-status" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="draft">Draft</option><option value="published">Published</option><option value="archived">Archived</option></select></div>
      </div>
      <div><label class="block text-sm font-medium text-gray-700">Description</label><textarea id="prod-description" rows="4" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></textarea></div>
      <div class="grid grid-cols-2 gap-4">
        <div class="flex items-center gap-2"><input type="checkbox" id="prod-featured" class="rounded"><label class="text-sm text-gray-700">Featured</label></div>
        <div class="flex items-center gap-2"><input type="checkbox" id="prod-digital" class="rounded"><label class="text-sm text-gray-700">Digital Product</label></div>
      </div>
      <div class="flex gap-3 pt-2">
        <button type="submit" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm hover:bg-brand-700">Save Product</button>
        <button type="button" onclick="document.getElementById('product-modal').classList.add('hidden')" class="border border-gray-300 px-4 py-2 rounded-lg text-sm">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Category Modal -->
<div id="category-modal" class="hidden modal-overlay" onclick="if(event.target===this)this.classList.add('hidden')">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6">
    <h3 class="text-lg font-bold mb-4" id="cat-modal-title">Add Category</h3>
    <form id="category-form" class="space-y-4">
      <input type="hidden" id="cat-id">
      <div><label class="block text-sm font-medium text-gray-700">Name *</label><input type="text" id="cat-name" required class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
      <div><label class="block text-sm font-medium text-gray-700">Description</label><textarea id="cat-description" rows="3" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></textarea></div>
      <div class="flex gap-3">
        <button type="submit" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm hover:bg-brand-700">Save</button>
        <button type="button" onclick="document.getElementById('category-modal').classList.add('hidden')" class="border border-gray-300 px-4 py-2 rounded-lg text-sm">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Coupon Modal -->
<div id="coupon-modal" class="hidden modal-overlay" onclick="if(event.target===this)this.classList.add('hidden')">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6">
    <h3 class="text-lg font-bold mb-4">Add Coupon</h3>
    <form id="coupon-form" class="space-y-4">
      <div><label class="block text-sm font-medium text-gray-700">Code *</label><input type="text" id="coupon-code" required class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm uppercase"></div>
      <div><label class="block text-sm font-medium text-gray-700">Type</label><select id="coupon-type" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="percentage">Percentage</option><option value="fixed_amount">Fixed Amount</option><option value="free_shipping">Free Shipping</option></select></div>
      <div><label class="block text-sm font-medium text-gray-700">Value *</label><input type="number" step="0.01" id="coupon-value" required class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-700">Starts At</label><input type="datetime-local" id="coupon-starts" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-700">Expires At</label><input type="datetime-local" id="coupon-expires" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-700">Usage Limit</label><input type="number" id="coupon-usage-limit" placeholder="Unlimited" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-700">Min Amount</label><input type="number" step="0.01" id="coupon-min-amount" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
      </div>
      <div class="flex gap-3">
        <button type="submit" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm hover:bg-brand-700">Create Coupon</button>
        <button type="button" onclick="document.getElementById('coupon-modal').classList.add('hidden')" class="border border-gray-300 px-4 py-2 rounded-lg text-sm">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Shipping Modal -->
<div id="shipping-modal" class="hidden modal-overlay" onclick="if(event.target===this)this.classList.add('hidden')">
  <div class="bg-white rounded-2xl max-w-lg w-full p-6">
    <h3 class="text-lg font-bold mb-4">Add Shipping Zone</h3>
    <form id="shipping-form" class="space-y-4">
      <div><label class="block text-sm font-medium text-gray-700">Zone Name *</label><input type="text" id="ship-name" required class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
      <div><label class="block text-sm font-medium text-gray-700">Method</label><select id="ship-method" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"><option value="flat_rate">Flat Rate</option><option value="free">Free Shipping</option><option value="local">Local Pickup</option><option value="calculated">Calculated</option></select></div>
      <div><label class="block text-sm font-medium text-gray-700">Cost ($)</label><input type="number" step="0.01" id="ship-cost" value="0" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
      <div><label class="block text-sm font-medium text-gray-700">Free Shipping Threshold</label><input type="number" step="0.01" id="ship-free-threshold" placeholder="None" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
      <div class="flex gap-3">
        <button type="submit" class="bg-brand-600 text-white px-6 py-2 rounded-lg text-sm hover:bg-brand-700">Create Zone</button>
        <button type="button" onclick="document.getElementById('shipping-modal').classList.add('hidden')" class="border border-gray-300 px-4 py-2 rounded-lg text-sm">Cancel</button>
      </div>
    </form>
  </div>
</div>

<!-- Order Detail Modal -->
<div id="order-modal" class="hidden modal-overlay" onclick="if(event.target===this)this.classList.add('hidden')">
  <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto p-6">
    <div class="flex justify-between items-center mb-4">
      <h3 class="text-lg font-bold">Order Details</h3>
      <button onclick="document.getElementById('order-modal').classList.add('hidden')" class="text-gray-400 text-2xl">&times;</button>
    </div>
    <div id="order-detail"></div>
  </div>
</div>
<script>
const SHOP_API = '/api/shop.php';
const CSRF = window.BOOKME_CSRF;
const CURRENT_TAB = '<?= $tab ?>';

async function shopCall(action, data = {}) {
    data.action = action;
    const res = await fetch(SHOP_API, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    return res.json();
}

async function shopGet(action, params = {}) {
    const url = new URL(SHOP_API, window.location.origin);
    url.searchParams.set('action', action);
    Object.entries(params).forEach(([k,v]) => v && url.searchParams.set(k, v));
    const res = await fetch(url);
    return res.json();
}

function esc(s) { return (s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]); }

function badge(status) {
    const m = {pending:'bg-yellow-100 text-yellow-700',confirmed:'bg-blue-100 text-blue-700',processing:'bg-indigo-100 text-indigo-700',shipped:'bg-purple-100 text-purple-700',delivered:'bg-green-100 text-green-700',cancelled:'bg-red-100 text-red-700',paid:'bg-green-100 text-green-700',refunded:'bg-gray-100 text-gray-700'};
    return `<span class="px-2 py-1 rounded-full text-xs font-medium ${m[status] || 'bg-gray-100 text-gray-700'}">${esc(status)}</span>`;
}

async function loadProducts() {
    const data = await shopCall('list_products_admin');
    const tbody = document.getElementById('products-table');
    if (!data.products?.length) { tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-gray-400">No products yet. Click "Add Product" to create one.</td></tr>'; return; }
    tbody.innerHTML = data.products.map(p => `
        <tr class="border-b border-gray-100 hover:bg-gray-50">
          <td class="py-2 px-3 flex items-center gap-2">
            ${p.images?.[0] ? `<img src="${esc(p.images[0])}" class="w-10 h-10 rounded object-cover">` : '<div class="w-10 h-10 rounded bg-gray-200"></div>'}
            <div><div class="font-medium">${esc(p.name)}</div><div class="text-xs text-gray-500">${esc(p.category_name || 'No category')}</div></div>
          </td>
          <td class="py-2 px-3 text-gray-600">${esc(p.sku || '-')}</td>
          <td class="py-2 px-3 text-gray-600">${esc(p.category_name || '-')}</td>
          <td class="py-2 px-3 text-right">$${parseFloat(p.price).toFixed(2)}</td>
          <td class="py-2 px-3 text-center"><span class="${(p.stock||0) < 5 ? 'text-red-600' : ''}">${p.stock||0}</span></td>
          <td class="py-2 px-3 text-center">${badge(p.status)}</td>
          <td class="py-2 px-3 text-center">
            <button onclick="editProduct('${p.id}')" class="text-blue-600 hover:underline text-xs">Edit</button>
            <button onclick="deleteProduct('${p.id}')" class="text-red-600 hover:underline text-xs ml-2">Delete</button>
          </td>
        </tr>
    `).join('');
}

async function loadCategories() {
    const data = await shopCall('list_categories_admin');
    const tbody = document.getElementById('categories-table');
    if (!data.categories?.length) { tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-gray-400">No categories yet.</td></tr>'; return; }
    tbody.innerHTML = data.categories.map(c => `
        <tr class="border-b border-gray-100 hover:bg-gray-50">
          <td class="py-2 px-3 font-medium">${esc(c.name)}</td>
          <td class="py-2 px-3 text-gray-600">${esc(c.slug)}</td>
          <td class="py-2 px-3 text-center">${c.product_count}</td>
          <td class="py-2 px-3 text-center"><span class="px-2 py-1 rounded-full text-xs ${c.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'}">${c.is_active ? 'Active' : 'Inactive'}</span></td>
          <td class="py-2 px-3 text-center">
            <button onclick="editCategory('${c.id}', '${esc(c.name)}', \`${esc(c.description || '')}\`)" class="text-blue-600 hover:underline text-xs">Edit</button>
            <button onclick="deleteCategory('${c.id}')" class="text-red-600 hover:underline text-xs ml-2">Delete</button>
          </td>
        </tr>
    `).join('');
    populateCategoryDropdown(data.categories);
}

function populateCategoryDropdown(cats) {
    const sel = document.getElementById('prod-category');
    sel.innerHTML = '<option value="">None</option>' + cats.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
}

async function loadOrders() {
    const data = await shopCall('list_orders');
    const tbody = document.getElementById('orders-table');
    if (!data.orders?.length) { tbody.innerHTML = '<tr><td colspan="7" class="py-8 text-center text-gray-400">No orders yet.</td></tr>'; return; }
    tbody.innerHTML = data.orders.map(o => `
        <tr class="border-b border-gray-100 hover:bg-gray-50">
          <td class="py-2 px-3 font-mono text-xs">${esc(o.order_number)}</td>
          <td class="py-2 px-3"><div class="font-medium">${esc(o.customer_name)}</div><div class="text-xs text-gray-500">${esc(o.customer_email)}</div></td>
          <td class="py-2 px-3 text-right font-medium">${esc(o.formatted_total)}</td>
          <td class="py-2 px-3 text-center">${badge(o.status)}</td>
          <td class="py-2 px-3 text-center">${badge(o.payment_status)}</td>
          <td class="py-2 px-3 text-gray-500 text-xs">${esc(o.created_at)}</td>
          <td class="py-2 px-3 text-center"><button onclick="viewOrder('${o.id}')" class="text-blue-600 hover:underline text-xs">View</button></td>
        </tr>
    `).join('');
}

async function loadCoupons() {
    const data = await shopCall('list_coupons_admin');
    const tbody = document.getElementById('coupons-table');
    if (!data.coupons?.length) { tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-gray-400">No coupons yet.</td></tr>'; return; }
    tbody.innerHTML = data.coupons.map(c => `
        <tr class="border-b border-gray-100 hover:bg-gray-50">
          <td class="py-2 px-3 font-mono font-medium">${esc(c.code)}</td>
          <td class="py-2 px-3 text-gray-600">${esc(c.type)}</td>
          <td class="py-2 px-3">${esc(c.type === 'percentage' ? c.value + '%' : '$' + c.value)}</td>
          <td class="py-2 px-3 text-center">${c.used_count} / ${c.usage_limit || '∞'}</td>
          <td class="py-2 px-3 text-center"><span class="px-2 py-1 rounded-full text-xs ${c.is_active ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'}">${c.is_active ? 'Active' : 'Inactive'}</span></td>
          <td class="py-2 px-3 text-center"><button onclick="deleteCoupon('${c.id}')" class="text-red-600 hover:underline text-xs">Delete</button></td>
        </tr>
    `).join('');
}

async function loadShipping() {
    const data = await shopCall('list_shipping_zones');
    const div = document.getElementById('shipping-table');
    if (!data.zones?.length) { div.innerHTML = '<p class="text-gray-400">No shipping zones configured.</p>'; return; }
    div.innerHTML = data.zones.map(z => `
        <div class="bg-gray-50 rounded-lg p-4 flex items-center justify-between">
          <div><div class="font-medium">${esc(z.name)}</div><div class="text-sm text-gray-500">${esc(z.method)} - $${parseFloat(z.cost).toFixed(2)}</div></div>
          <button onclick="deleteShipping('${z.id}')" class="text-red-600 text-xs hover:underline">Delete</button>
        </div>
    `).join('');
}

async function loadReviews() {
    const data = await shopCall('list_reviews_admin');
    const tbody = document.getElementById('reviews-table');
    if (!data.reviews?.length) { tbody.innerHTML = '<tr><td colspan="5" class="py-8 text-center text-gray-400">No reviews yet.</td></tr>'; return; }
    tbody.innerHTML = data.reviews.map(r => `
        <tr class="border-b border-gray-100">
          <td class="py-2 px-3">${esc(r.product_name)}</td>
          <td class="py-2 px-3">${esc(r.customer_name)}</td>
          <td class="py-2 px-3 text-center">${'★'.repeat(r.rating)}${'☆'.repeat(5-r.rating)}</td>
          <td class="py-2 px-3 text-sm"><div class="font-medium">${esc(r.title)}</div><div class="text-gray-600">${esc(r.review)}</div></td>
          <td class="py-2 px-3 text-center">
            ${!r.is_approved ? `<button onclick="approveReview('${r.id}')" class="text-green-600 text-xs hover:underline">Approve</button><br>` : ''}
            <button onclick="deleteReview('${r.id}')" class="text-red-600 text-xs hover:underline">Delete</button>
          </td>
        </tr>
    `).join('');
}

document.getElementById('product-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('prod-id').value;
    const data = {
        id: id || undefined,
        name: document.getElementById('prod-name').value,
        sku: document.getElementById('prod-sku').value,
        price: parseFloat(document.getElementById('prod-price').value) || 0,
        compare_price: parseFloat(document.getElementById('prod-compare-price').value) || null,
        cost_price: parseFloat(document.getElementById('prod-cost-price').value) || null,
        category_id: document.getElementById('prod-category').value || null,
        stock: parseInt(document.getElementById('prod-stock').value) || 0,
        status: document.getElementById('prod-status').value,
        description: document.getElementById('prod-description').value,
        is_featured: document.getElementById('prod-featured').checked ? 1 : 0,
        is_digital: document.getElementById('prod-digital').checked ? 1 : 0
    };
    const res = await shopCall(id ? 'update_product' : 'create_product', data);
    if (res.id || res.updated) {
        document.getElementById('product-modal').classList.add('hidden');
        e.target.reset();
        document.getElementById('prod-id').value = '';
        loadProducts();
    } else alert('Error: ' + (res.error || 'Unknown'));
});

document.getElementById('category-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const id = document.getElementById('cat-id').value;
    const data = { id: id || undefined, name: document.getElementById('cat-name').value, description: document.getElementById('cat-description').value };
    const res = await shopCall(id ? 'update_category' : 'create_category', data);
    if (res.id || res.updated) { document.getElementById('category-modal').classList.add('hidden'); e.target.reset(); document.getElementById('cat-id').value = ''; loadCategories(); }
    else alert('Error: ' + (res.error || 'Unknown'));
});

document.getElementById('coupon-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = { code: document.getElementById('coupon-code').value, type: document.getElementById('coupon-type').value, value: parseFloat(document.getElementById('coupon-value').value), starts_at: document.getElementById('coupon-starts').value, expires_at: document.getElementById('coupon-expires').value, usage_limit: parseInt(document.getElementById('coupon-usage-limit').value) || null, min_amount: parseFloat(document.getElementById('coupon-min-amount').value) || null };
    const res = await shopCall('create_coupon', data);
    if (res.id) { document.getElementById('coupon-modal').classList.add('hidden'); e.target.reset(); loadCoupons(); }
    else alert('Error: ' + (res.error || 'Unknown'));
});

document.getElementById('shipping-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const data = { name: document.getElementById('ship-name').value, method: document.getElementById('ship-method').value, cost: parseFloat(document.getElementById('ship-cost').value) || 0, free_shipping_threshold: parseFloat(document.getElementById('ship-free-threshold').value) || null };
    const res = await shopCall('create_shipping_zone', data);
    if (res.id) { document.getElementById('shipping-modal').classList.add('hidden'); e.target.reset(); loadShipping(); }
    else alert('Error: ' + (res.error || 'Unknown'));
});

async function editProduct(id) {
    const res = await shopCall('list_products_admin');
    const p = res.products.find(x => x.id === id);
    if (!p) return;
    document.getElementById('prod-id').value = p.id;
    document.getElementById('prod-name').value = p.name;
    document.getElementById('prod-sku').value = p.sku || '';
    document.getElementById('prod-price').value = p.price;
    document.getElementById('prod-compare-price').value = p.compare_price || '';
    document.getElementById('prod-cost-price').value = p.cost_price || '';
    document.getElementById('prod-category').value = p.category_id || '';
    document.getElementById('prod-stock').value = p.stock || 0;
    document.getElementById('prod-status').value = p.status || 'draft';
    document.getElementById('prod-description').value = p.description || '';
    document.getElementById('prod-featured').checked = p.is_featured == 1;
    document.getElementById('prod-digital').checked = p.is_digital == 1;
    document.getElementById('product-modal-title').textContent = 'Edit Product';
    document.getElementById('product-modal').classList.remove('hidden');
}

async function editCategory(id, name, desc) {
    document.getElementById('cat-id').value = id;
    document.getElementById('cat-name').value = name;
    document.getElementById('cat-description').value = desc;
    document.getElementById('cat-modal-title').textContent = 'Edit Category';
    document.getElementById('category-modal').classList.remove('hidden');
}

async function deleteProduct(id) { if (confirm('Delete this product?')) { await shopCall('delete_product', {id}); loadProducts(); } }
async function deleteCategory(id) { if (confirm('Delete this category?')) { await shopCall('delete_category', {id}); loadCategories(); } }
async function deleteCoupon(id) { if (confirm('Delete this coupon?')) { await shopCall('delete_coupon', {id}); loadCoupons(); } }
async function deleteShipping(id) { if (confirm('Delete this shipping zone?')) { await shopCall('delete_shipping_zone', {id}); loadShipping(); } }
async function approveReview(id) { await shopCall('approve_review', {id}); loadReviews(); }
async function deleteReview(id) { if (confirm('Delete this review?')) { await shopCall('delete_review', {id}); loadReviews(); } }

async function viewOrder(id) {
    const res = await shopCall('get_order', {id});
    if (!res.order) return alert('Order not found');
    const o = res.order;
    document.getElementById('order-detail').innerHTML = `
        <div class="grid grid-cols-2 gap-4 mb-4">
          <div><p class="text-xs text-gray-500">Order Number</p><p class="font-mono">${esc(o.order_number)}</p></div>
          <div><p class="text-xs text-gray-500">Date</p><p>${esc(o.created_at)}</p></div>
          <div><p class="text-xs text-gray-500">Customer</p><p>${esc(o.customer_name)}</p><p class="text-sm text-gray-600">${esc(o.customer_email)}</p></div>
          <div><p class="text-xs text-gray-500">Phone</p><p>${esc(o.customer_phone)}</p></div>
          <div><p class="text-xs text-gray-500">Status</p><p>${badge(o.status)}</p></div>
          <div><p class="text-xs text-gray-500">Payment</p><p>${badge(o.payment_status)}</p></div>
        </div>
        <div class="border-t pt-4">
          <h4 class="font-semibold mb-2">Items</h4>
          ${o.items.map(i => `<div class="flex justify-between border-b pb-2 mb-2"><span>${esc(i.name)} ×${i.quantity}</span><span>$${parseFloat(i.line_total).toFixed(2)}</span></div>`).join('')}
        </div>
        <div class="border-t pt-4 space-y-1 text-sm">
          <div class="flex justify-between"><span>Subtotal</span><span>$${parseFloat(o.subtotal).toFixed(2)}</span></div>
          ${o.discount_amount > 0 ? `<div class="flex justify-between text-green-600"><span>Discount</span><span>-$${parseFloat(o.discount_amount).toFixed(2)}</span></div>` : ''}
          <div class="flex justify-between"><span>Tax</span><span>$${parseFloat(o.tax).toFixed(2)}</span></div>
          <div class="flex justify-between"><span>Shipping</span><span>$${parseFloat(o.shipping_cost).toFixed(2)}</span></div>
          <div class="flex justify-between font-bold text-base pt-2 border-t mt-2"><span>Total</span><span>${esc(o.formatted_total)}</span></div>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-2">
          <select id="update-order-status" class="border rounded px-2 py-1 text-sm"><option value="pending" ${o.status==='pending'?'selected':''}>Pending</option><option value="confirmed" ${o.status==='confirmed'?'selected':''}>Confirmed</option><option value="processing" ${o.status==='processing'?'selected':''}>Processing</option><option value="shipped" ${o.status==='shipped'?'selected':''}>Shipped</option><option value="delivered" ${o.status==='delivered'?'selected':''}>Delivered</option><option value="cancelled" ${o.status==='cancelled'?'selected':''}>Cancelled</option></select>
          <button onclick="updateOrderStatus('${o.id}')" class="bg-brand-600 text-white px-4 py-1 rounded text-sm">Update Status</button>
        </div>
    `;
    document.getElementById('order-modal').classList.remove('hidden');
}

async function updateOrderStatus(id) {
    const status = document.getElementById('update-order-status').value;
    await shopCall('update_order', {id, status});
    document.getElementById('order-modal').classList.add('hidden');
    loadOrders();
}

function saveShopSettings() {
    const data = {
        currency: document.getElementById('shop-currency').value,
        tax_rate: parseFloat(document.getElementById('shop-tax-rate').value) || 0,
        low_stock_threshold: parseInt(document.getElementById('shop-low-stock').value) || 5,
        track_inventory: document.getElementById('shop-track-inventory').checked ? 1 : 0,
        allow_backorder: document.getElementById('shop-allow-backorder').checked ? 1 : 0
    };
    localStorage.setItem('shop-settings', JSON.stringify(data));
    alert('Settings saved!');
}

// Load current tab data
(async () => {
    if (CURRENT_TAB === 'products') loadProducts();
    else if (CURRENT_TAB === 'categories') loadCategories();
    else if (CURRENT_TAB === 'orders') loadOrders();
    else if (CURRENT_TAB === 'coupons') loadCoupons();
    else if (CURRENT_TAB === 'shipping') loadShipping();
    else if (CURRENT_TAB === 'reviews') loadReviews();
    else if (CURRENT_TAB === 'settings') {
        const saved = localStorage.getItem('shop-settings');
        if (saved) { try { const s = JSON.parse(saved); document.getElementById('shop-currency').value = s.currency || 'USD'; document.getElementById('shop-tax-rate').value = s.tax_rate || ''; document.getElementById('shop-low-stock').value = s.low_stock_threshold || 5; document.getElementById('shop-track-inventory').checked = s.track_inventory !== 0; document.getElementById('shop-allow-backorder').checked = !!s.allow_backorder; } catch(e){} }
    }
})();
</script>
<?php
$content = ob_get_clean();
$pageTitle = 'Shop';
$currentView = 'shop';
$css = '<link rel="stylesheet" href="/assets/shop.css">';
include __DIR__ . '/../templates/layout.php';
