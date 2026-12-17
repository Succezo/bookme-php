<?php
require_once __DIR__ . "/../_init.php";
$sm = new ShipmentManager($pdo, $user['id']);
$availableCouriers = $sm->getAvailableCouriers();
$currentView = 'shipments';
$pageTitle = 'Shipments & Tracking';
include __DIR__ . '/../../templates/layout.php';
?>
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Shipments</h1>
            <p class="text-sm text-gray-500">Manage shipments across all couriers</p>
        </div>
        <button onclick="openCreateShipment()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-brand-700">
            <i class="fas fa-plus mr-1"></i> New Shipment
        </button>
    </div>

    <!-- Courier Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <?php
        $allCouriers = [
            'delhivery' => ['name' => 'Delhivery', 'icon' => 'fa-truck', 'color' => 'orange', 'desc' => 'Pan-India, fast delivery'],
            'shiprocket' => ['name' => 'Shiprocket', 'icon' => 'fa-rocket', 'color' => 'purple', 'desc' => 'Multi-courier aggregator'],
            'bluedart' => ['name' => 'Blue Dart', 'icon' => 'fa-shipping-fast', 'color' => 'red', 'desc' => 'Express, same-day options'],
            'indiapost' => ['name' => 'India Post', 'icon' => 'fa-envelope', 'color' => 'blue', 'desc' => 'Affordable, nationwide']
        ];
        foreach ($allCouriers as $key => $cr):
            $isActive = in_array($key, $availableCouriers);
        ?>
        <div class="bg-white rounded-xl border border-gray-100 p-4">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-10 h-10 rounded-lg bg-<?= $cr['color'] ?>-100 text-<?= $cr['color'] ?>-600 flex items-center justify-center">
                    <i class="fas <?= $cr['icon'] ?>"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-sm"><?= $cr['name'] ?></h3>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-<?= $isActive ? 'green' : 'gray' ?>-100 text-<?= $isActive ? 'green' : 'gray' ?>-700">
                        <?= $isActive ? 'Active' : 'Not Configured' ?>
                    </span>
                </div>
            </div>
            <p class="text-xs text-gray-500"><?= $cr['desc'] ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Status Filter -->
    <div class="bg-white rounded-xl border border-gray-100 p-4">
        <div class="flex flex-wrap gap-2">
            <?php
            $statuses = ['all' => 'All', 'pending' => 'Pending', 'picked' => 'Picked', 'in_transit' => 'In Transit', 'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'];
            foreach ($statuses as $val => $label):
                $isActive = ($_GET['status'] ?? 'all') === $val;
            ?>
            <a href="/admin.php?view=shipments&status=<?= $val ?>" class="px-3 py-1.5 rounded-full text-sm <?= $isActive ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Shipments Table -->
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">AWB / Tracking</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Invoice</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Customer</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Courier</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Est. Delivery</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php
                    $statusFilter = $_GET['status'] ?? '';
                    $sql = "SELECT s.*, i.invoice_number, i.customer_name FROM shipments s LEFT JOIN invoices i ON s.invoice_id = i.id WHERE s.admin_id = ?";
                    $params = [$user['id']];
                    if ($statusFilter && $statusFilter !== 'all') { $sql .= " AND s.status = ?"; $params[] = $statusFilter; }
                    $sql .= " ORDER BY s.created_at DESC LIMIT 50";
                    $stmt = $pdo->prepare($sql); $stmt->execute($params);
                    $shipments = $stmt->fetchAll();
                    foreach ($shipments as $s):
                        $statusColors = ['pending' => 'gray', 'picked' => 'blue', 'in_transit' => 'yellow', 'out_for_delivery' => 'orange', 'delivered' => 'green', 'cancelled' => 'red', 'returned' => 'purple', 'failed' => 'red'];
                        $sc = $statusColors[$s['status']] ?? 'gray';
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3">
                            <span class="font-mono text-xs"><?= e($s['awb_number'] ?: $s['tracking_id']) ?></span>
                            <?php if ($s['tracking_url']): ?>
                                <a href="<?= e($s['tracking_url']) ?>" target="_blank" class="ml-2 text-brand-600 hover:underline"><i class="fas fa-external-link-alt text-xs"></i></a>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3">#<?= e($s['invoice_number'] ?? 'N/A') ?></td>
                        <td class="px-4 py-3"><?= e($s['customer_name']) ?></td>
                        <td class="px-4 py-3 capitalize"><?= e($s['courier']) ?></td>
                        <td class="px-4 py-3">
                            <span class="px-2 py-1 rounded-full text-xs bg-<?= $sc ?>-100 text-<?= $sc ?>-700 capitalize">
                                <?= str_replace('_', ' ', $s['status']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500"><?= $s['estimated_delivery'] ? date('d M', strtotime($s['estimated_delivery'])) : '-' ?></td>
                        <td class="px-4 py-3">
                            <div class="flex gap-2">
                                <button onclick="trackShipment('<?= e($s['courier']) ?>', '<?= e($s['tracking_id']) ?>')" class="text-brand-600 hover:text-brand-800 text-xs"><i class="fas fa-map-marker-alt"></i></button>
                                <button onclick="printLabel('<?= e($s['id']) ?>')" class="text-gray-500 hover:text-gray-700 text-xs"><i class="fas fa-print"></i></button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; if (empty($shipments)) echo '<tr><td colspan="7" class="p-8 text-center text-gray-400">No shipments yet</td></tr>'; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Shipment Modal -->
<div id="createShipmentModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b flex items-center justify-between">
            <h2 class="text-lg font-bold">Create Shipment</h2>
            <button onclick="closeModal('createShipmentModal')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <div class="p-6">
            <form id="createShipmentForm" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Invoice</label>
                    <select name="invoice_id" id="shipInvoice" required class="w-full px-3 py-2 border rounded-lg text-sm">
                        <option value="">Select Invoice</option>
                        <?php
                        $invs = $pdo->query("SELECT id, invoice_number, customer_name FROM invoices ORDER BY created_at DESC LIMIT 50")->fetchAll();
                        foreach ($invs as $inv):
                        ?>
                        <option value="<?= e($inv['id']) ?>" data-customer="<?= e($inv['customer_name']) ?>">#<?= e($inv['invoice_number']) ?> — <?= e($inv['customer_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Courier</label>
                        <select name="courier" id="shipCourier" required class="w-full px-3 py-2 border rounded-lg text-sm">
                            <?php foreach ($allCouriers as $ck => $cv):
                                if (in_array($ck, $availableCouriers)): ?>
                            <option value="<?= $ck ?>"><?= $cv['name'] ?></option>
                            <?php endif; endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Weight (kg)</label>
                        <input type="number" step="0.1" name="weight" value="0.5" class="w-full px-3 py-2 border rounded-lg text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <div><label class="block text-sm font-medium text-gray-700 mb-1">Length (cm)</label><input type="number" name="length" value="20" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-1">Breadth (cm)</label><input type="number" name="breadth" value="15" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                    <div><label class="block text-sm font-medium text-gray-700 mb-1">Height (cm)</label><input type="number" name="height" value="10" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Product Type</label>
                    <select name="product_type" class="w-full px-3 py-2 border rounded-lg text-sm">
                        <option value="Parcel">Parcel</option>
                        <option value="Documents">Documents</option>
                        <option value="Sample">Sample</option>
                        <option value="Gift">Gift</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Declared Value (₹)</label>
                        <input type="number" step="0.01" name="declared_value" value="0" class="w-full px-3 py-2 border rounded-lg text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">COD Amount (₹)</label>
                        <input type="number" step="0.01" name="cod_amount" value="0" class="w-full px-3 py-2 border rounded-lg text-sm">
                    </div>
                </div>
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                <button type="submit" class="w-full bg-brand-600 text-white py-2.5 rounded-lg font-medium hover:bg-brand-700">Create Shipment</button>
            </form>
        </div>
    </div>
</div>

<!-- Tracking Modal -->
<div id="trackingModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg">
        <div class="p-6 border-b flex items-center justify-between">
            <h2 class="text-lg font-bold">Shipment Tracking</h2>
            <button onclick="closeModal('trackingModal')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <div id="trackingContent" class="p-6">
            <div class="text-center text-gray-400 py-8">Loading tracking data...</div>
        </div>
    </div>
</div>

<script>
function openCreateShipment() { document.getElementById('createShipmentModal').classList.remove('hidden'); }

document.getElementById('createShipmentForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    fd.append('action', 'create');
    fetch('/api/shipments', {
        method: 'POST',
        headers: {'X-CSRF-Token': '<?= e($_SESSION['csrf_token'] ?? '') ?>'},
        body: fd
    }).then(r => r.json()).then(data => {
        if (data.success) {
            alert('Shipment created! AWB: ' + (data.awb_number || data.tracking_id));
            location.reload();
        } else {
            alert('Error: ' + (data.error || 'Unknown'));
        }
    });
});

function trackShipment(courier, trackingId) {
    const modal = document.getElementById('trackingModal');
    modal.classList.remove('hidden');
    document.getElementById('trackingContent').innerHTML = '<div class="text-center text-gray-400 py-8"><i class="fas fa-spinner fa-spin text-2xl"></i><p class="mt-2">Tracking shipment...</p></div>';

    fetch('/api/shipments?action=track&courier=' + encodeURIComponent(courier) + '&tracking_id=' + encodeURIComponent(trackingId))
        .then(r => r.json()).then(data => {
            let html = '';
            if (data.events && data.events.length) {
                html = '<div class="space-y-3">';
                foreach_event: foreach (let ev of data.events) {
                    html += '<div class="flex gap-3 pb-3 border-b last:border-0">' +
                        '<div class="w-2 h-2 rounded-full bg-brand-500 mt-2 shrink-0"></div>' +
                        '<div><p class="text-sm font-medium">' + (ev.status || ev.description || 'Update') + '</p>' +
                        '<p class="text-xs text-gray-500">' + (ev.location || '') + ' — ' + (ev.datetime || '') + '</p></div></div>';
                }
                html += '</div>';
            } else if (data.status) {
                html = '<div class="text-center py-4"><p class="text-lg font-medium">' + data.status + '</p>' +
                    '<a href="' + (data.tracking_url || '#') + '" target="_blank" class="text-brand-600 text-sm hover:underline">Track on courier site →</a></div>';
            } else {
                html = '<div class="text-center text-gray-400 py-4">No tracking data available</div>';
            }
            document.getElementById('trackingContent').innerHTML = html;
        });
}

function printLabel(id) {
    window.open('/api/shipments?action=print_label&id=' + id, '_blank');
}
</script>

