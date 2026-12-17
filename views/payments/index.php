<?php
require_once __DIR__ . "/../_init.php";
$pm = new PaymentManager($pdo, $user['id']);
$available = $pm->getAvailableGateways();
$currentView = 'payments';
$pageTitle = 'Payments & Gateways';
include __DIR__ . '/../../templates/layout.php';
?>
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Payments</h1>
            <p class="text-sm text-gray-500">Manage payment gateways &amp; transactions</p>
        </div>
        <button onclick="openPaymentSettings()" class="bg-gray-800 text-white px-4 py-2 rounded-lg text-sm hover:bg-gray-900">
            <i class="fas fa-cog mr-1"></i> Gateway Settings
        </button>
    </div>

    <!-- Gateway Status Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <?php
        $allGateways = [
            'razorpay' => ['name' => 'Razorpay', 'icon' => 'fa-bolt', 'color' => 'purple', 'desc' => 'Cards, UPI, Wallets, NetBanking'],
            'phonepe' => ['name' => 'PhonePe', 'icon' => 'fa-mobile-alt', 'color' => 'blue', 'desc' => 'UPI &amp; Wallet payments'],
            'paytm' => ['name' => 'Paytm', 'icon' => 'fa-wallet', 'color' => 'cyan', 'desc' => 'UPI, Wallet, Cards'],
            'upi' => ['name' => 'UPI QR', 'icon' => 'fa-qrcode', 'color' => 'green', 'desc' => 'Any UPI app (GPay, PhonePe, etc)']
        ];
        foreach ($allGateways as $key => $gw):
            $isActive = in_array($key, $available);
            $statusColor = $isActive ? 'green' : 'gray';
        ?>
        <div class="bg-white rounded-xl border border-gray-100 p-4">
            <div class="flex items-center gap-3 mb-2">
                <div class="w-10 h-10 rounded-lg bg-<?= $gw['color'] ?>-100 text-<?= $gw['color'] ?>-600 flex items-center justify-center">
                    <i class="fas <?= $gw['icon'] ?>"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-sm"><?= $gw['name'] ?></h3>
                    <span class="text-xs px-2 py-0.5 rounded-full bg-<?= $statusColor ?>-100 text-<?= $statusColor ?>-700">
                        <?= $isActive ? 'Active' : 'Not Configured' ?>
                    </span>
                </div>
            </div>
            <p class="text-xs text-gray-500"><?= $gw['desc'] ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Payment Methods -->
    <div class="bg-white rounded-xl border border-gray-100 p-6">
        <h2 class="font-semibold text-gray-800 mb-4">Accepted Payment Methods</h2>
        <div class="flex flex-wrap gap-3">
            <span class="px-3 py-1.5 bg-blue-50 text-blue-700 rounded-full text-sm"><i class="fas fa-credit-card mr-1"></i> Credit/Debit Cards</span>
            <span class="px-3 py-1.5 bg-green-50 text-green-700 rounded-full text-sm"><i class="fas fa-mobile-alt mr-1"></i> UPI</span>
            <span class="px-3 py-1.5 bg-purple-50 text-purple-700 rounded-full text-sm"><i class="fas fa-wallet mr-1"></i> Wallets</span>
            <span class="px-3 py-1.5 bg-orange-50 text-orange-700 rounded-full text-sm"><i class="fas fa-university mr-1"></i> Net Banking</span>
            <span class="px-3 py-1.5 bg-teal-50 text-teal-700 rounded-full text-sm"><i class="fas fa-money-check mr-1"></i> EMI</span>
            <span class="px-3 py-1.5 bg-red-50 text-red-700 rounded-full text-sm"><i class="fas fa-money-bill-wave mr-1"></i> Cash</span>
            <span class="px-3 py-1.5 bg-indigo-50 text-indigo-700 rounded-full text-sm"><i class="fas fa-qrcode mr-1"></i> UPI QR</span>
        </div>
    </div>

    <!-- Transaction Stats -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-gray-100 p-4">
            <p class="text-sm text-gray-500">Today</p>
            <p class="text-xl font-bold text-gray-800 mt-1">₹<?= number_format($todayTotal ?? 0, 2) ?></p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 p-4">
            <p class="text-sm text-gray-500">This Week</p>
            <p class="text-xl font-bold text-gray-800 mt-1">₹<?= number_format($weekTotal ?? 0, 2) ?></p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 p-4">
            <p class="text-sm text-gray-500">This Month</p>
            <p class="text-xl font-bold text-gray-800 mt-1">₹<?= number_format($monthTotal ?? 0, 2) ?></p>
        </div>
        <div class="bg-white rounded-xl border border-gray-100 p-4">
            <p class="text-sm text-gray-500">Pending</p>
            <p class="text-xl font-bold text-orange-600 mt-1">₹<?= number_format($pendingTotal ?? 0, 2) ?></p>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <div class="p-4 border-b flex items-center justify-between">
            <h2 class="font-semibold text-gray-800">Recent Transactions</h2>
            <input type="text" id="txnSearch" placeholder="Search transactions..." class="text-sm border rounded-lg px-3 py-1.5">
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Transaction ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Invoice</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Gateway</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Amount</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Status</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100" id="txnTableBody">
                    <?php
                    $stmt = $pdo->prepare("SELECT pt.*, i.invoice_number FROM payment_transactions pt LEFT JOIN invoices i ON pt.invoice_id = i.id WHERE pt.admin_id = ? ORDER BY pt.created_at DESC LIMIT 50");
                    $stmt->execute([$user['id']]);
                    $txns = $stmt->fetchAll();
                    foreach ($txns as $txn):
                        $statusColors = ['pending' => 'yellow', 'completed' => 'green', 'failed' => 'red', 'processing' => 'blue', 'refunded' => 'purple'];
                        $sc = $statusColors[$txn['status']] ?? 'gray';
                    ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-mono text-xs"><?= e($txn['gateway_txn_id'] ?: $txn['id']) ?></td>
                        <td class="px-4 py-3">#<?= e($txn['invoice_number'] ?? 'N/A') ?></td>
                        <td class="px-4 py-3 capitalize"><?= e($txn['gateway']) ?></td>
                        <td class="px-4 py-3 font-medium">₹<?= number_format($txn['amount'], 2) ?></td>
                        <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs bg-<?= $sc ?>-100 text-<?= $sc ?>-700 capitalize"><?= $txn['status'] ?></span></td>
                        <td class="px-4 py-3 text-gray-500"><?= date('d M Y H:i', strtotime($txn['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; if (empty($txns)) echo '<tr><td colspan="6" class="p-8 text-center text-gray-400">No transactions yet</td></tr>'; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Payment Settings Modal -->
<div id="paymentSettingsModal" class="fixed inset-0 bg-black/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl w-full max-w-3xl max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b flex items-center justify-between">
            <h2 class="text-lg font-bold">Payment Gateway Settings</h2>
            <button onclick="closeModal('paymentSettingsModal')" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times"></i></button>
        </div>
        <div class="p-6">
            <form id="paymentSettingsForm" class="space-y-6">
                <!-- Razorpay -->
                <div class="border rounded-xl p-4">
                    <h3 class="font-semibold mb-3"><i class="fas fa-bolt text-purple-500 mr-2"></i>Razorpay</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Key ID</label><input type="text" name="razorpay_key_id" value="<?= e($settings['razorpay_key_id'] ?? '') ?>" placeholder="rzp_live_..." class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Key Secret</label><input type="password" name="razorpay_key_secret" value="<?= e($settings['razorpay_key_secret'] ?? '') ?>" placeholder="••••••••" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Webhook Secret</label><input type="text" name="razorpay_webhook_secret" value="<?= e($settings['razorpay_webhook_secret'] ?? '') ?>" placeholder="••••••••" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Environment</label><select name="razorpay_env" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="sandbox">Sandbox</option><option value="production">Production</option></select></div>
                    </div>
                </div>

                <!-- PhonePe -->
                <div class="border rounded-xl p-4">
                    <h3 class="font-semibold mb-3"><i class="fas fa-mobile-alt text-blue-500 mr-2"></i>PhonePe</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Client ID</label><input type="text" name="phonepe_client_id" value="<?= e($settings['phonepe_client_id'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Client Secret</label><input type="password" name="phonepe_client_secret" value="<?= e($settings['phonepe_client_secret'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Client Version</label><input type="text" name="phonepe_client_version" value="<?= e($settings['phonepe_client_version'] ?? '1') ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Environment</label><select name="phonepe_env" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="sandbox">Sandbox</option><option value="production">Production</option></select></div>
                    </div>
                </div>

                <!-- Paytm -->
                <div class="border rounded-xl p-4">
                    <h3 class="font-semibold mb-3"><i class="fas fa-wallet text-cyan-500 mr-2"></i>Paytm</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Merchant ID</label><input type="text" name="paytm_merchant_id" value="<?= e($settings['paytm_merchant_id'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Merchant Key</label><input type="password" name="paytm_merchant_key" value="<?= e($settings['paytm_merchant_key'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Website</label><input type="text" name="paytm_merchant_website" value="<?= e($settings['paytm_merchant_website'] ?? 'DEFAULT') ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Environment</label><select name="paytm_env" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="sandbox">Sandbox</option><option value="production">Production</option></select></div>
                    </div>
                </div>

                <!-- UPI -->
                <div class="border rounded-xl p-4">
                    <h3 class="font-semibold mb-3"><i class="fas fa-qrcode text-green-500 mr-2"></i>UPI (QR / Deep Link)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Business UPI ID</label><input type="text" name="business_upi_id" value="<?= e($settings['business_upi_id'] ?? '') ?>" placeholder="business@ybl" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">Business Name (on UPI)</label><input type="text" name="business_name" value="<?= e($settings['business_name'] ?? '') ?>" placeholder="My Business Pvt Ltd" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                    </div>
                    <p class="text-xs text-gray-500 mt-2">Supports Google Pay, PhonePe, Paytm, BHIM — any UPI app via QR or deep link.</p>
                </div>

                <!-- Business Info (GSTIN/PAN) -->
                <div class="border rounded-xl p-4">
                    <h3 class="font-semibold mb-3"><i class="fas fa-building text-gray-500 mr-2"></i>Business Details (for Invoices)</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">GSTIN</label><input type="text" name="business_gstin" value="<?= e($settings['business_gstin'] ?? '') ?>" placeholder="22AAAAA0000A1Z5" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                        <div><label class="block text-xs font-medium text-gray-600 mb-1">PAN</label><input type="text" name="business_pan" value="<?= e($settings['business_pan'] ?? '') ?>" placeholder="AAAAA0000A" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                    </div>
                </div>

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                <button type="submit" class="w-full bg-brand-600 text-white py-2.5 rounded-lg font-medium hover:bg-brand-700">Save Payment Settings</button>
            </form>
        </div>
    </div>
</div>

<script>
function openPaymentSettings() {
    document.getElementById('paymentSettingsModal').classList.remove('hidden');
}

document.getElementById('paymentSettingsForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('/api/settings/update', {
        method: 'POST',
        headers: {'X-CSRF-Token': '<?= e($_SESSION['csrf_token'] ?? '') ?>'},
        body: formData
    }).then(r => r.json()).then(data => {
        if (data.success) { alert('Settings saved!'); location.reload(); }
    });
});
</script>

