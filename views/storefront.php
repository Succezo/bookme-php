<?php require_once __DIR__ . "/../.admin-headers.php"; ?><?php
$pageTitle = 'Store';
$adminId = $_GET['admin_id'] ?? '';
$search = trim($_GET['search'] ?? '');
$categorySlug = $_GET['category'] ?? '';
$viewType = $_GET['view'] ?? 'shop'; // shop, cart, checkout, product

// Product ID for single product view
$productId = $_GET['product_id'] ?? '';
$productSlug = $_GET['slug'] ?? '';

$shopSettings = [
    'currency' => 'USD',
    'tax_rate' => 0,
];

// Load settings
$s = Database::getConnection()->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('shop_currency','shop_tax_rate')");
$s->execute();
foreach ($s->fetchAll() as $row) {
    if ($row['setting_key'] === 'shop_currency') $shopSettings['currency'] = $row['setting_value'];
    if ($row['setting_key'] === 'shop_tax_rate') $shopSettings['tax_rate'] = (float)$row['setting_value'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script>tailwind.config={theme:{extend:{colors:{brand:{50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a'}}}}}</script>
<style>
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif}
.product-card{transition:all .2s}
.product-card:hover{transform:translateY(-4px);box-shadow:0 12px 24px rgba(0,0,0,.08)}
.qty-btn{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:1px solid #d1d5db;background:#fff;cursor:pointer}
.qty-btn:hover{background:#f3f4f6}
.toast{position:fixed;bottom:20px;right:20px;background:#10b981;color:#fff;padding:12px 24px;border-radius:8px;font-size:14px;z-index:200;opacity:0;transition:opacity .3s;pointer-events:none}
.toast.show{opacity:1}
.cart-badge{position:absolute;top:-6px;right:-6px;background:#ef4444;color:#fff;border-radius:50%;width:18px;height:18px;font-size:10px;display:flex;align-items:center;justify-content:center;font-weight:bold}
.star{color:#fbbf24}
.star-empty{color:#d1d5db}
</style>
</head>
<body class="bg-gray-50 min-h-screen">
<?php if ($viewType === 'cart' || $viewType === 'checkout'): ?>
<nav class="bg-white border-b border-gray-200 sticky top-0 z-50">
  <div class="container flex items-center justify-between h-14">
    <a href="?admin_id=<?= urlencode($adminId) ?>" class="text-lg font-bold text-brand-600"><i class="fas fa-store mr-2"></i>Store</a>
    <div class="flex gap-6 items-center text-sm">
      <a href="?admin_id=<?= urlencode($adminId) ?>&view=shop" class="text-gray-600 hover:text-brand-600">Shop</a>
      <a href="?admin_id=<?= urlencode($adminId) ?>&view=cart" class="text-gray-600 hover:text-brand-600 relative"><i class="fas fa-shopping-cart mr-1"></i>Cart <span id="cart-count" class="cart-badge hidden">0</span></a>
    </div>
  </div>
</nav>
<?php else: ?>
<nav class="bg-white border-b border-gray-200 sticky top-0 z-50">
  <div class="container flex items-center justify-between h-14">
    <a href="?admin_id=<?= urlencode($adminId) ?>&view=shop" class="text-lg font-bold text-brand-600"><i class="fas fa-store mr-2"></i>Store</a>
    <div class="flex gap-6 items-center">
      <div class="relative"><input type="text" id="search-input" placeholder="Search products..." class="border border-gray-200 rounded-full px-4 py-1.5 text-sm w-48 focus:w-64 transition-all outline-none focus:border-brand-400"></div>
      <a href="?admin_id=<?= urlencode($adminId) ?>&view=cart" class="text-gray-600 hover:text-brand-600 relative text-sm"><i class="fas fa-shopping-cart mr-1"></i>Cart <span id="cart-count" class="cart-badge hidden">0</span></a>
    </div>
  </div>
</nav>
<?php endif; ?>

<main>
<?php if ($viewType === 'shop'): ?>
  <div id="category-filters" class="bg-white border-b border-gray-200">
    <div class="container py-3 flex flex-wrap gap-2" id="cat-filters"></div>
  </div>
  <div class="container py-8">
    <div id="products-container" class="grid gap-6 md:grid-cols-2 lg:grid-cols-4" data-admin-id="<?= htmlspecialchars($adminId) ?>"></div>
  </div>
<?php elseif ($viewType === 'cart'): ?>
  <div class="container py-8 max-w-4xl">
    <h2 class="text-2xl font-bold mb-6">Shopping Cart</h2>
    <div id="cart-content"><div class="text-center py-12 text-gray-400"><i class="fas fa-spinner fa-spin mr-2"></i>Loading cart...</div></div>
  </div>
<?php elseif ($viewType === 'checkout'): ?>
  <div class="container py-8 max-w-4xl">
    <h2 class="text-2xl font-bold mb-6">Checkout</h2>
    <div id="checkout-content"></div>
  </div>
<?php endif; ?>
</main>

<div id="toast" class="toast"></div>

<script>
window.BOOKME_CSRF = '<?= $csrfToken ?? csrf_token() ?>';
const API = '/api/shop.php';
const ADMIN_ID = '<?= addslashes($adminId) ?>';

function csrf() { return window.BOOKME_CSRF; }

async function apiCall(action, data = {}) {
    data.action = action;
    const res = await fetch(API, {
        method: 'POST',
        credentials: 'include',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify(data)
    });
    return res.json();
}

async function apiGet(action, params = {}) {
    const url = new URL(API, window.location.origin);
    url.searchParams.set('action', action);
    Object.entries(params).forEach(([k,v]) => v && url.searchParams.set(k, v));
    const res = await fetch(url, {credentials:'include'});
    return res.json();
}

function esc(s) { return (s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c]); }
function fmtPrice(p) { return '$' + parseFloat(p).toFixed(2); }

function showToast(msg, bg='#10b981') {
    const t = document.getElementById('toast');
    t.textContent = msg; t.style.background = bg; t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2500);
}

function stars(n) { return Array.from({length:5},(_,i) => i < n ? '<i class="fas fa-star star text-xs"></i>' : '<i class="fas fa-star star-empty text-xs"></i>').join(''); }

function productCard(p) {
    const img = (p.images && p.images[0]) ? `<img src="${esc(p.images[0])}" class="w-full h-48 object-cover rounded-t-xl">` : '<div class="w-full h-48 bg-gray-200 rounded-t-xl flex items-center justify-center"><i class="fas fa-image text-gray-400 text-3xl"></i></div>';
    const discount = p.compare_price ? `<span class="bg-red-100 text-red-600 px-2 py-1 rounded text-xs font-medium">-${p.discount_percent}%</span>` : '';
    const featured = p.is_featured ? '<span class="bg-amber-100 text-amber-700 px-2 py-1 rounded text-xs font-medium"><i class="fas fa-fire mr-1"></i>Featured</span>' : '';
    const reviewHtml = p.review_count > 0 ? `<div class="text-xs text-gray-500 mt-1">${stars(p.avg_rating || 0)} ${p.avg_rating} (${p.review_count})</div>` : '';
    return `
    <div class="product-card bg-white rounded-xl border border-gray-200 overflow-hidden flex flex-col">
      <a href="?admin_id=${ADMIN_ID}&view=shop&slug=${esc(p.slug)}">${img}</a>
      <div class="p-4 flex flex-col flex-1">
        <div class="flex gap-2 mb-1">${discount}${featured}</div>
        <a href="?admin_id=${ADMIN_ID}&view=shop&slug=${esc(p.slug)}" class="font-medium text-sm line-clamp-2 hover:text-brand-600">${esc(p.name)}</a>
        ${reviewHtml}
        <div class="mt-auto pt-3 flex items-center justify-between">
          <div>
            <span class="font-bold text-lg">${fmtPrice(p.price)}</span>
            ${p.compare_price ? `<span class="text-sm text-gray-400 line-through ml-1">${fmtPrice(p.compare_price)}</span>` : ''}
          </div>
          <button onclick="addToCart(${p.id})" class="bg-brand-600 text-white w-10 h-10 rounded-full hover:bg-brand-700 flex items-center justify-center" title="Add to Cart"><i class="fas fa-plus text-sm"></i></button>
        </div>
      </div>
    </div>`;
}

async function loadProducts(categorySlug='') {
    const container = document.getElementById('products-container');
    if (!container) return;
    const data = await apiGet('list_products', { admin_id: ADMIN_ID, category: categorySlug, limit: 24 });
    if (!data.products?.length) { container.innerHTML = '<div class="col-span-full text-center text-gray-400 py-12">No products found.</div>'; return; }
    container.innerHTML = data.products.map(productCard).join('');
}

async function loadCategories() {
    const container = document.getElementById('cat-filters');
    if (!container) return;
    const data = await apiGet('list_categories', { admin_id: ADMIN_ID });
    if (!data.categories?.length) { container.innerHTML = '<span class="text-gray-400 text-sm">No categories</span>'; return; }
    container.innerHTML = `<button onclick="loadProducts('')" class="cat-btn px-4 py-1.5 rounded-full text-sm bg-brand-600 text-white hover:bg-brand-700" data-cat="">All</button>` + data.categories.map(c => `<button onclick="loadProducts('${esc(c.slug)}')" class="cat-btn px-4 py-1.5 rounded-full text-sm bg-gray-100 text-gray-700 hover:bg-gray-200" data-cat="${esc(c.slug)}">${esc(c.name)} (${c.product_count})</button>`).join('');
}

async function addToCart(productId, variantId=null, qty=1) {
    const res = await apiCall('add_to_cart', { product_id: productId, variant_id: variantId, quantity: qty });
    if (res.added || res.added === undefined) { showToast('Added to cart!'); updateCartCount(); }
    else showToast(res.error || 'Error adding to cart', '#ef4444');
}

async function updateCartCount() {
    const res = await apiCall('list_cart');
    const count = res.item_count || 0;
    const badge = document.getElementById('cart-count');
    if (count > 0) { badge.textContent = count; badge.classList.remove('hidden'); }
    else badge.classList.add('hidden');
}

async function loadCart() {
    const container = document.getElementById('cart-content');
    const res = await apiCall('list_cart');
    if (!res.items?.length) {
        container.innerHTML = '<div class="text-center py-12"><i class="fas fa-shopping-cart text-gray-300 text-6xl mb-4"></i><p class="text-gray-500 mb-4">Your cart is empty</p><a href="?admin_id=' + ADMIN_ID + '&view=shop" class="text-brand-600 font-medium">Continue Shopping</a></div>';
        return;
    }
    container.innerHTML = `
      <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
        ${res.items.map(item => {
            const img = (item.images && item.images[0]) ? `<img src="${esc(item.images[0])}" class="w-20 h-20 rounded-lg object-cover">` : '<div class="w-20 h-20 rounded bg-gray-200 flex items-center justify-center"><i class="fas fa-image text-gray-400"></i></div>';
            return `<div class="flex items-center gap-4 p-4 border-b border-gray-100">
              <a href="?admin_id=${ADMIN_ID}&view=shop&product_id=${item.product_id}">${img}</a>
              <div class="flex-1"><a href="?admin_id=${ADMIN_ID}&view=shop&product_id=${item.product_id}" class="font-medium hover:text-brand-600">${esc(item.name)}</a>${item.variant_name ? '<div class="text-sm text-gray-500">' + esc(item.variant_name) + '</div>' : ''}<div class="font-medium mt-1">${fmtPrice(item.variant_price ?? item.price)}</div></div>
              <div class="flex items-center gap-2">
                <button onclick="changeQty(${item.id}, ${item.quantity - 1})" class="qty-btn">-</button>
                <span class="w-8 text-center text-sm">${item.quantity}</span>
                <button onclick="changeQty(${item.id}, ${item.quantity + 1})" class="qty-btn">+</button>
              </div>
              <div class="text-right w-24 font-medium">${fmtPrice(item.line_total)}</div>
              <button onclick="removeFromCart(${item.id})" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></button>
            </div>`;
        }).join('')}
        <div class="p-4 bg-gray-50 flex items-center justify-between">
          <div><a href="?admin_id=${ADMIN_ID}&view=shop" class="text-brand-600 text-sm"><i class="fas fa-arrow-left mr-1"></i>Continue Shopping</a></div>
          <div class="text-right"><div class="text-sm text-gray-500">Subtotal</div><div class="text-xl font-bold">${fmtPrice(res.subtotal)}</div></div>
        </div>
        <div class="p-4"><button onclick="proceedCheckout()" class="w-full bg-brand-600 text-white py-3 rounded-xl font-medium hover:bg-brand-700">Proceed to Checkout</button></div>
      </div>`;
}

async function changeQty(cartId, newQty) {
    if (newQty <= 0) { await removeFromCart(cartId); return; }
    const res = await apiCall('update_cart', {id: cartId, quantity: newQty});
    if (res.updated) { loadCart(); updateCartCount(); }
    else showToast(res.error || 'Error', '#ef4444');
}

async function removeFromCart(id) {
    const res = await apiCall('remove_from_cart', {id});
    if (res.removed) { loadCart(); updateCartCount(); }
}

function proceedCheckout() {
    window.location.href = `?admin_id=${ADMIN_ID}&view=checkout`;
}

async function loadCheckout() {
    const container = document.getElementById('checkout-content');
    const cartRes = await apiCall('list_cart');
    if (!cartRes.items?.length) { container.innerHTML = '<p class="text-center py-12 text-gray-500">Cart is empty. <a href="?admin_id=' + ADMIN_ID + '&view=shop" class="text-brand-600">Shop now</a></p>'; return; }
    container.innerHTML = `
      <div class="grid md:grid-cols-3 gap-6">
        <div class="md:col-span-2">
          <div class="bg-white rounded-xl border border-gray-200 p-6 mb-4">
            <h3 class="font-semibold mb-4">Contact Information</h3>
            <div class="space-y-3">
              <div><label class="block text-sm font-medium text-gray-700">Full Name *</label><input type="text" id="ch-name" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
              <div><label class="block text-sm font-medium text-gray-700">Email *</label><input type="email" id="ch-email" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm" required></div>
              <div><label class="block text-sm font-medium text-gray-700">Phone</label><input type="tel" id="ch-phone" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
            </div>
          </div>
          <div class="bg-white rounded-xl border border-gray-200 p-6 mb-4">
            <h3 class="font-semibold mb-4">Shipping Address</h3>
            <div class="space-y-3">
              <div><label class="block text-sm font-medium text-gray-700">Address</label><input type="text" id="ch-address" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
              <div class="grid grid-cols-3 gap-3">
                <div><label class="block text-sm font-medium text-gray-700">City</label><input type="text" id="ch-city" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700">State</label><input type="text" id="ch-state" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700">Zip</label><input type="text" id="ch-zip" class="mt-1 w-full border border-gray-300 rounded-lg px-3 py-2 text-sm"></div>
              </div>
            </div>
          </div>
          <div class="bg-white rounded-xl border border-gray-200 p-6">
            <h3 class="font-semibold mb-4">Payment Method</h3>
            <select id="ch-payment" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm">
              <option value="cash">Cash on Delivery</option>
              <option value="bank_transfer">Bank Transfer</option>
              <option value="paypal">PayPal</option>
              <option value="stripe">Stripe</option>
            </select>
          </div>
        </div>
        <div>
          <div class="bg-white rounded-xl border border-gray-200 p-6 sticky top-20">
            <h3 class="font-semibold mb-4">Order Summary</h3>
            ${cartRes.items.map(i => `<div class="flex justify-between text-sm py-2 border-b"><span>${esc(i.name)} ×${i.quantity}</span><span>${fmtPrice(i.line_total)}</span></div>`).join('')}
            <div class="space-y-2 mt-4 pt-4 border-t">
              <div class="flex justify-between text-sm"><span>Subtotal</span><span>${fmtPrice(cartRes.subtotal)}</span></div>
              <div class="flex justify-between text-sm"><span>Shipping</span><span>Calculated at checkout</span></div>
              <div class="flex justify-between font-bold text-lg pt-2 border-t"><span>Total</span><span>${fmtPrice(cartRes.subtotal)}</span></div>
            </div>
            <button onclick="placeOrder()" class="w-full bg-brand-600 text-white py-3 rounded-xl font-medium hover:bg-brand-700 mt-4">Place Order</button>
          </div>
        </div>
      </div>`;
}

async function placeOrder() {
    const data = {
        customer_name: document.getElementById('ch-name').value,
        customer_email: document.getElementById('ch-email').value,
        customer_phone: document.getElementById('ch-phone').value,
        shipping_address: { address: document.getElementById('ch-address').value, city: document.getElementById('ch-city').value, state: document.getElementById('ch-state').value, zip: document.getElementById('ch-zip').value },
        payment_method: document.getElementById('ch-payment').value,
        tax_rate: <?= $shopSettings['tax_rate'] ?>
    };
    if (!data.customer_name || !data.customer_email) { showToast('Please fill in name and email', '#ef4444'); return; }
    const res = await apiCall('create_order', data);
    if (res.order_id) {
        showToast('Order placed! ' + res.order_number, '#10b981');
        setTimeout(() => { window.location.href = `?admin_id=${ADMIN_ID}&view=shop`; }, 2000);
    } else showToast(res.error || 'Error placing order', '#ef4444');
}

// Single product view
async function loadProductPage(slugOrId) {
    const container = document.getElementById('products-container');
    const data = await apiGet('get_product', {slug: slugOrId});
    if (!data.product) { container.innerHTML = '<p class="col-span-full text-center text-gray-500">Product not found.</p>'; return; }
    const p = data.product;
    const mainImg = (p.images && p.images[0]) ? p.images[0] : '';
    const reviewHtml = p.review_count > 0 ? `
        <div class="flex items-center gap-3">
          <div>${stars(p.avg_rating || 0)} <span class="text-gray-500">${p.avg_rating} (${p.review_count} reviews)</span></div>
          <button onclick="alert('Review feature coming soon')" class="text-brand-600 text-sm underline">Write a review</button>
        </div>
        <div class="mt-4 space-y-2">${p.reviews.slice(0,5).map(r => `<div class="border-b pb-2"><div class="font-medium text-sm">${esc(r.customer_name)} ${stars(r.rating)} ${esc(r.title)}</div><div class="text-sm text-gray-600">${esc(r.review)}</div></div>`).join('')}</div>
    ` : '<p class="text-gray-400 text-sm">No reviews yet.</p>';
    container.innerHTML = `
      <div class="col-span-full">
        <a href="?admin_id=${ADMIN_ID}&view=shop" class="text-gray-500 text-sm hover:text-brand-600 mb-4 inline-block"><i class="fas fa-arrow-left mr-1"></i>Back to Shop</a>
        <div class="bg-white rounded-xl border border-gray-200 p-6 grid md:grid-cols-2 gap-8">
          <div>${mainImg ? `<img src="${esc(mainImg)}" class="w-full rounded-xl">` : '<div class="w-full aspect-square bg-gray-200 rounded-xl flex items-center justify-center"><i class="fas fa-image text-gray-400 text-6xl"></i></div>'}</div>
          <div>
            <h1 class="text-2xl font-bold mb-2">${esc(p.name)}</h1>
            ${p.avg_rating ? '<div class="mb-2">' + stars(p.avg_rating) + ' <span class="text-gray-500">' + p.avg_rating + ' (' + p.review_count + ')</span></div>' : ''}
            <div class="text-3xl font-bold text-brand-600 mb-4">${fmtPrice(p.price)}${p.compare_price ? ' <span class="text-lg text-gray-400 line-through">' + fmtPrice(p.compare_price) + '</span>' : ''}</div>
            <p class="text-gray-600 mb-6 whitespace-pre-line">${esc(p.description)}</p>
            ${p.features ? '<h4 class="font-semibold mb-2">Features</h4><ul class="list-disc pl-5 mb-4">' + JSON.parse(p.features).map(f => '<li>' + esc(f) + '</li>').join('') + '</ul>' : ''}
            <div class="flex items-center gap-3">
              <button onclick="addToCart(${p.id})" class="bg-brand-600 text-white px-8 py-3 rounded-xl font-medium hover:bg-brand-700">Add to Cart</button>
              <span class="text-sm text-gray-500">${p.stock > 0 ? p.stock + ' in stock' : 'Out of stock'}</span>
            </div>
          </div>
        </div>
        <div class="mt-8 bg-white rounded-xl border border-gray-200 p-6">
          <h3 class="font-semibold mb-3">Customer Reviews</h3>
          ${reviewHtml}
        </div>
      </div>`;
}

// Router
async function router() {
    const params = new URLSearchParams(window.location.search);
    const viewType = params.get('view') || 'shop';
    const slug = params.get('slug');
    const productId = params.get('product_id');

    await loadCategories();

    if (productId) {
        loadProductPage(productId);
    } else if (slug) {
        loadProductPage(slug);
    } else if (viewType === 'cart') {
        await loadCart();
    } else if (viewType === 'checkout') {
        await loadCheckout();
    } else {
        await loadProducts();
    }
    updateCartCount();
}

// Search
document.addEventListener('DOMContentLoaded', () => {
    const si = document.getElementById('search-input');
    if (si) {
        let timer;
        si.addEventListener('input', (e) => {
            clearTimeout(timer);
            timer = setTimeout(async () => {
                const q = e.target.value.trim();
                if (q.length >= 2) {
                    const data = await apiGet('search', {q, admin_id: ADMIN_ID});
                    const container = document.getElementById('products-container');
                    if (data.results?.length) { container.innerHTML = data.results.map(productCard).join(''); }
                    else { container.innerHTML = '<div class="col-span-full text-center text-gray-400 py-12">No results for "' + esc(q) + '"</div>'; }
                }
            }, 300);
        });
    }
    router();
});
</script>
</body>
</html>
</script>
</body>
</html>
