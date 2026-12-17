<?php
require_once __DIR__ . "/_init.php";
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-t');
$summary = POS::salesSummary($pdo, $from, $to);
$topItems = POS::topItems($pdo, $from, $to);
$hourly = POS::hourlySales($pdo, date('Y-m-d'));
$billingStats = Billing::billingStats($pdo);
$invStats = Inventory::stats($pdo);
$currentView = 'reports';
$pageTitle = 'Reports & Analytics';
include __DIR__ . '/../templates/layout.php';
?>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div><h1 class="text-2xl font-bold text-gray-800">Reports & Analytics</h1>
        <p class="text-sm text-gray-500">Sales, inventory, and billing insights</p></div>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <form method="get" class="flex gap-2 items-center">
            <input type="hidden" name="view" value="reports">
            <input type="date" name="from" value="<?= htmlspecialchars($from) ?>" class="px-3 py-2 border rounded-lg text-sm">
            <input type="date" name="to" value="<?= htmlspecialchars($to) ?>" class="px-3 py-2 border rounded-lg text-sm">
            <button class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm">Filter</button>
        </form>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Transactions</p><p class="text-2xl font-bold"><?= number_format($summary['total_transactions'] ?? 0) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Total Sales</p><p class="text-2xl font-bold text-green-600"><?= CURRENCY ?><?= number_format($summary['total_sales'] ?? 0, 0) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Avg Transaction</p><p class="text-2xl font-bold text-blue-600"><?= CURRENCY ?><?= number_format($summary['avg_transaction'] ?? 0, 0) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Cash Sales</p><p class="text-2xl font-bold text-amber-600"><?= CURRENCY ?><?= number_format($summary['cash_sales'] ?? 0, 0) ?></p></div>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">UPI Sales</p><p class="text-2xl font-bold text-purple-600"><?= CURRENCY ?><?= number_format($summary['upi_sales'] ?? 0, 0) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Card Sales</p><p class="text-2xl font-bold text-blue-600"><?= CURRENCY ?><?= number_format($summary['card_sales'] ?? 0, 0) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Total Tax</p><p class="text-2xl font-bold text-red-600"><?= CURRENCY ?><?= number_format($summary['total_tax'] ?? 0, 0) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Total Discount</p><p class="text-2xl font-bold text-orange-600"><?= CURRENCY ?><?= number_format($summary['total_discount'] ?? 0, 0) ?></p></div>
    </div>
    <div class="bg-white rounded-xl p-5 border border-gray-100">
        <h2 class="font-semibold text-gray-800 mb-3">Top Selling Items (<?= htmlspecialchars($from) ?> to <?= htmlspecialchars($to) ?>)</h2>
        <table class="w-full text-sm">
            <thead class="bg-gray-50"><tr><th class="text-left px-3 py-2 font-medium">Item</th><th class="text-right px-3 py-2 font-medium">Qty Sold</th><th class="text-right px-3 py-2 font-medium">Revenue</th><th class="text-right px-3 py-2 font-medium">Times Sold</th></tr></thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($topItems as $ti): ?>
                <tr><td class="px-3 py-2 font-medium"><?= htmlspecialchars($ti['name']) ?></td><td class="px-3 py-2 text-right"><?= number_format($ti['total_qty']) ?></td><td class="px-3 py-2 text-right font-bold text-green-600"><?= CURRENCY ?><?= number_format($ti['total_revenue'], 2) ?></td><td class="px-3 py-2 text-right text-gray-500"><?= $ti['times_sold'] ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl p-5 border border-gray-100">
            <h2 class="font-semibold text-gray-800 mb-3">Today's Hourly Sales</h2>
            <div class="space-y-1">
                <?php for ($h = 0; $h < 24; $h++):
                    $hr = array_filter($hourly, function($x) use ($h) { return (int)$x['hour'] === $h; });
                    $val = $hr ? array_values($hr)[0]['total'] : 0;
                    $tx = $hr ? array_values($hr)[0]['transactions'] : 0;
                    $max = max(array_column($hourly, 'total') ?: [1]);
                    $pct = $max > 0 ? ($val / $max) * 100 : 0;
                ?>
                <div class="flex items-center gap-2"><span class="text-xs text-gray-500 w-12"><?= str_pad($h,2,'0',STR_PAD_LEFT) ?>:00</span>
                <div class="flex-1 bg-gray-100 rounded-full h-5 relative"><div class="bg-brand-500 h-full rounded-full" style="width:<?= $pct ?>%"></div><span class="absolute left-2 top-1/2 -translate-y-1/2 text-xs"><?= CURRENCY ?><?= number_format($val, 0) ?> (<?= $tx ?>)</span></div></div>
                <?php endfor; ?>
            </div>
        </div>
        <div class="bg-white rounded-xl p-5 border border-gray-100">
            <h2 class="font-semibold text-gray-800 mb-3">Billing Status</h2>
            <div class="space-y-3">
                <div class="flex justify-between p-3 bg-blue-50 rounded-lg"><span class="text-blue-700">Pending</span><span class="font-bold"><?= $billingStats['pending'] ?> invoices</span></div>
                <div class="flex justify-between p-3 bg-red-50 rounded-lg"><span class="text-red-700">Overdue</span><span class="font-bold"><?= $billingStats['overdue'] ?> invoices</span></div>
                <div class="flex justify-between p-3 bg-amber-50 rounded-lg"><span class="text-amber-700">Receivable</span><span class="font-bold"><?= CURRENCY ?><?= number_format($billingStats['total_receivable'], 0) ?></span></div>
                <div class="flex justify-between p-3 bg-green-50 rounded-lg"><span class="text-green-700">Collected This Month</span><span class="font-bold"><?= CURRENCY ?><?= number_format($billingStats['monthly_collected'], 0) ?></span></div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../templates/layout_end.php'; ?>
