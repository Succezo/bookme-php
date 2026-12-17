<?php
require_once __DIR__ . "/_init.php";
require_once __DIR__ . "/../includes/billing.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    if ($_POST['action'] === 'create') {
        $result = Billing::createInvoice($pdo, $_POST, $user['id']);
        $msg = 'Invoice ' . $result['invoice_number'] . ' created!';
        header("Location: /admin.php?view=billing"); exit;
    }
    if ($_POST['action'] === 'record_payment') {
        Billing::updatePayment($pdo, sanitize($_POST['invoice_id'] ?? ''), (float)($_POST['amount'] ?? 0), sanitize($_POST['method'] ?? ''));
        $msg = 'Payment recorded';
    }
}
$invoices = $pdo->query("SELECT * FROM invoices ORDER BY created_at DESC LIMIT 100")->fetchAll();
$pending = Billing::getPending($pdo);
$overdue = Billing::getOverdue($pdo);
$stats = Billing::billingStats($pdo);
$customers = $pdo->query("SELECT * FROM customers WHERE is_active = 1 ORDER BY name")->fetchAll();
$currentView = 'billing'; $pageTitle = 'Billing & Invoices';
include __DIR__ . '/../templates/layout.php';
?>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div><h1 class="text-2xl font-bold text-gray-800">Billing & Invoices</h1>
        <p class="text-sm text-gray-500"><?= $stats['total_invoices'] ?> total invoices</p></div>
        <button onclick="openInvoiceModal()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm hover:bg-brand-700"><i class="fas fa-plus mr-1"></i> New Invoice</button>
    </div>
    <?php if ($msg): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Pending</p><p class="text-2xl font-bold text-amber-600"><?= $stats['pending'] ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Overdue</p><p class="text-2xl font-bold text-red-600"><?= $stats['overdue'] ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Receivable</p><p class="text-2xl font-bold text-green-600"><?= CURRENCY ?><?= number_format($stats['total_receivable'], 0) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Collected (Month)</p><p class="text-2xl font-bold text-blue-600"><?= CURRENCY ?><?= number_format($stats['monthly_collected'], 0) ?></p></div>
    </div>
    <?php if ($overdue): ?>
    <div class="bg-red-50 border border-red-200 rounded-xl p-4">
        <h3 class="font-semibold text-red-800 mb-2"><i class="fas fa-exclamation-circle mr-1"></i> Overdue Invoices (<?= count($overdue) ?>)</h3>
        <div class="space-y-1">
        <?php foreach ($overdue as $inv): ?>
            <div class="flex justify-between text-sm"><span><?= htmlspecialchars($inv['invoice_number']) ?> - <?= htmlspecialchars($inv['customer_name']) ?></span><span class="font-bold text-red-700"><?= CURRENCY ?><?= number_format($inv['balance_amount'], 2) ?> (Due: <?= $inv['due_date'] ?>)</span></div>
        <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="text-left px-4 py-3 font-medium">Invoice #</th><th class="text-left px-4 py-3 font-medium">Customer</th><th class="text-right px-4 py-3 font-medium">Total</th><th class="text-right px-4 py-3 font-medium">Paid</th><th class="text-right px-4 py-3 font-medium">Balance</th><th class="text-center px-4 py-3 font-medium">Status</th><th class="text-left px-4 py-3 font-medium">Date</th><th class="text-center px-4 py-3 font-medium">Actions</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($invoices as $inv): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-mono font-medium text-brand-600"><?= htmlspecialchars($inv['invoice_number']) ?></td>
                        <td class="px-4 py-3"><?= htmlspecialchars($inv['customer_name']) ?></td>
                        <td class="px-4 py-3 text-right"><?= CURRENCY ?><?= number_format($inv['total_amount'], 2) ?></td>
                        <td class="px-4 py-3 text-right text-green-600"><?= CURRENCY ?><?= number_format($inv['paid_amount'], 2) ?></td>
                        <td class="px-4 py-3 text-right font-medium <?= $inv['balance_amount'] > 0 ? 'text-red-600' : 'text-green-600' ?>"><?= CURRENCY ?><?= number_format($inv['balance_amount'], 2) ?></td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-1 rounded-full text-xs font-medium <?= $inv['payment_status'] === 'paid' ? 'bg-green-100 text-green-700' : ($inv['payment_status'] === 'overdue' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') ?>">
                                <?= ucfirst($inv['payment_status']) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-500"><?= date('M d, Y', strtotime($inv['created_at'])) ?></td>
                        <td class="px-4 py-3 text-center">
                            <?php if ($inv['balance_amount'] > 0): ?>
                            <form method="post" class="inline">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="action" value="record_payment">
                                <input type="hidden" name="invoice_id" value="<?= htmlspecialchars($inv['id']) ?>">
                                <input type="hidden" name="amount" value="<?= $inv['balance_amount'] ?>">
                                <input type="hidden" name="method" value="cash">
                                <button type="submit" class="text-green-600 hover:bg-green-50 p-1.5 rounded-lg" title="Mark Paid"><i class="fas fa-check"></i></button>
                            </form>
                            <?php endif; ?>
                            <a href="/billing/view.php?id=<?= htmlspecialchars($inv['id']) ?>" target="_blank" class="text-blue-600 hover:bg-blue-50 p-1.5 rounded-lg inline-block"><i class="fas fa-eye"></i></a>
                            <a href="/billing/view.php?id=<?= htmlspecialchars($inv['id']) ?>&print=1" target="_blank" class="text-purple-600 hover:bg-purple-50 p-1.5 rounded-lg inline-block"><i class="fas fa-print"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<div id="invoiceModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl mx-4 max-h-[85vh] overflow-y-auto">
        <div class="bg-brand-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold text-lg">New Invoice</h3><button onclick="closeModal('invoiceModal')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <form method="post" class="p-5 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" value="create">
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Customer</label><select name="customer_id" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="">Walk-in Customer</option><?php foreach ($customers as $c): ?><option value="<?= htmlspecialchars($c['id']) ?>"><?= htmlspecialchars($c['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Due Date</label><input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><input type="text" name="items[0][description]" required class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="Item description"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Qty</label><input type="number" name="items[0][quantity]" value="1" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Unit Price</label><input type="number" step="0.01" name="items[0][unit_price]" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Tax Rate (%)</label><input type="number" step="0.01" name="items[0][tax_rate]" value="18" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Paid Amount</label><input type="number" step="0.01" name="paid_amount" value="0" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            </div>
            <div class="flex gap-3 pt-3">
                <button type="button" onclick="closeModal('invoiceModal')" class="flex-1 py-2.5 border rounded-xl text-gray-600 hover:bg-gray-50">Cancel</button>
                <button type="submit" class="flex-1 py-2.5 bg-brand-600 text-white rounded-xl font-medium hover:bg-brand-700">Create Invoice</button>
            </div>
        </form>
    </div>
</div>
<script>
function openInvoiceModal(){document.getElementById('invoiceModal').classList.remove('hidden')}
function closeModal(id){document.getElementById(id).classList.add('hidden')}
</script>
<?php include __DIR__ . '/../templates/layout_end.php'; ?>
