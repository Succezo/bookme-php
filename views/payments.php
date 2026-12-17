<?php
require_once __DIR__ . "/_init.php";
$pdo = Database::getConnection();
$currentView = 'payments'; $pageTitle = 'Payments';
$csrfToken = csrf_token();
include __DIR__ . '/../templates/layout.php';
?>
<div class="bg-white rounded-xl border p-5">
  <h3 class="font-semibold mb-3"><i class="fas fa-credit-card mr-2 text-brand-600"></i>Payments & Transactions</h3>
  <p class="text-gray-500 text-sm mb-4">Manage payment gateways, view transactions, and configure payout settings.</p>
  <div class="grid grid-cols-3 gap-4">
    <div class="border rounded-lg p-4 text-center"><div class="text-2xl font-bold text-brand-600" id="count-">—</div><div class="text-xs text-gray-500 mt-1">Total Transactions</div></div>
    <div class="border rounded-lg p-4 text-center"><div class="text-2xl font-bold text-green-600">$0</div><div class="text-xs text-gray-500 mt-1">Revenue</div></div>
    <div class="border rounded-lg p-4 text-center"><div class="text-2xl font-bold text-orange-600">$0</div><div class="text-xs text-gray-500 mt-1">Pending</div></div>
  </div>
  <div class="mt-4 border rounded-lg overflow-hidden"><table class="w-full text-sm"><thead class="bg-gray-50"><tr><th class="text-left px-4 py-2">Transaction</th><th class="text-left px-4 py-2">Amount</th><th class="text-left px-4 py-2">Status</th></tr></thead><tbody><tr><td class="px-4 py-3 text-gray-400" colspan="3">No transactions yet. Configure payment gateways in Settings.</td></tr></tbody></table></div>
</div>
