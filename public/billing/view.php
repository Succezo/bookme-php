<?php
require_once __DIR__ . "/../../config/config.php";
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/billing.php';
require_once __DIR__ . '/../../includes/barcode.php';
$pdo = Database::getConnection();
$id = $_GET['id'] ?? '';
$invoice = null;
if ($id) { $invoice = Billing::getInvoice($pdo, $id); }
if (!$invoice) {
    $num = $_GET['invoice_number'] ?? '';
    if ($num) { $invoice = Billing::getInvoiceByNumber($pdo, $num); }
}
if (!$invoice) { http_response_code(404); echo "<h1>Invoice not found</h1>"; exit; }
$settings = []; $res = $pdo->query("SELECT key_name, value FROM settings WHERE admin_id IS NULL OR admin_id = 'global'");
while ($r = $res->fetch()) $settings[$r['key_name']] = $r['value'];
$siteName = $settings['site_name'] ?? 'BookMe';
$qrB64 = preg_replace('#^data:image/svg\+xml;base64,#', '', $invoice['qr_code_data'] ?? '');
$printMode = isset($_GET['print']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Invoice <?= htmlspecialchars($invoice['invoice_number']) ?> - <?= htmlspecialchars($siteName) ?></title>
<?php if (!$printMode): ?>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>body{font-family:'Courier New',monospace}.thermal{max-width:320px;margin:0 auto}</style>
</head>
<body class="bg-gray-100 py-8">
<div class="max-w-4xl mx-auto p-4">
<?php else: ?>
<style>body{font-family:'Courier New',monospace}.thermal{max-width:320px;margin:0 auto}</style>
</head>
<body>
<?php endif; ?>
<div class="bg-white shadow-lg <?= $printMode ? '' : 'rounded-xl overflow-hidden' ?> thermal">
    <div class="p-6">
        <div class="text-center mb-6 pb-4 border-b-2 border-dashed border-gray-300">
            <h1 class="text-2xl font-bold text-gray-800"><?= htmlspecialchars($siteName) ?></h1>
            <p class="text-sm text-gray-500">INVOICE</p>
            <p class="font-mono text-lg font-bold text-brand-600"><?= htmlspecialchars($invoice['invoice_number']) ?></p>
            <p class="text-xs text-gray-500">Date: <?= date('d/m/Y', strtotime($invoice['created_at'])) ?></p>
        </div>
        <div class="mb-4 pb-4 border-b border-gray-100">
            <h3 class="text-sm font-bold text-gray-700 mb-1">Bill To:</h3>
            <p class="font-medium"><?= htmlspecialchars($invoice['customer_name']) ?></p>
            <?php if ($invoice['customer_address'] ?? ''): ?><p class="text-sm text-gray-600"><?= nl2br(htmlspecialchars($invoice['customer_address'])) ?></p><?php endif; ?>
            <?php if ($invoice['customer_phone'] ?? ''): ?><p class="text-sm text-gray-600">Phone: <?= htmlspecialchars($invoice['customer_phone']) ?></p><?php endif; ?>
            <?php if ($invoice['gstin'] ?? ''): ?><p class="text-sm text-gray-600">GSTIN: <?= htmlspecialchars($invoice['gstin']) ?></p><?php endif; ?>
        </div>
        <div class="mb-4">
            <table class="w-full text-sm">
                <thead><tr class="border-b border-gray-200"><th class="text-left py-2">Item</th><th class="text-right py-2">Qty</th><th class="text-right py-2">Rate</th><th class="text-right py-2">Amt</th></tr></thead>
                <tbody>
                    <?php foreach ($invoice['items'] as $item): ?>
                    <tr class="border-b border-gray-100">
                        <td class="py-2"><?= htmlspecialchars($item['description']) ?></td>
                        <td class="text-right py-2"><?= $item['quantity'] ?></td>
                        <td class="text-right py-2"><?= CURRENCY ?><?= number_format($item['unit_price'], 2) ?></td>
                        <td class="text-right py-2 font-medium"><?= CURRENCY ?><?= number_format($item['total'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="border-t-2 border-gray-300 pt-3 space-y-1 text-sm">
            <div class="flex justify-between"><span>Subtotal</span><span><?= CURRENCY ?><?= number_format($invoice['subtotal'], 2) ?></span></div>
            <?php if ($invoice['tax_amount'] > 0): ?><div class="flex justify-between"><span>Tax</span><span><?= CURRENCY ?><?= number_format($invoice['tax_amount'], 2) ?></span></div><?php endif; ?>
            <?php if ($invoice['discount_amount'] > 0): ?><div class="flex justify-between text-red-600"><span>Discount</span><span>- <?= CURRENCY ?><?= number_format($invoice['discount_amount'], 2) ?></span></div><?php endif; ?>
            <?php if ($invoice['round_off'] != 0): ?><div class="flex justify-between"><span>Round Off</span><span><?= CURRENCY ?><?= number_format($invoice['round_off'], 2) ?></span></div><?php endif; ?>
            <div class="flex justify-between text-lg font-bold border-t-2 border-gray-300 pt-2"><span>TOTAL</span><span><?= CURRENCY ?><?= number_format($invoice['total_amount'], 2) ?></span></div>
            <div class="flex justify-between text-green-600 font-bold"><span>Paid</span><span><?= CURRENCY ?><?= number_format($invoice['paid_amount'], 2) ?></span></div>
            <?php if ($invoice['balance_amount'] > 0): ?><div class="flex justify-between text-red-600 font-bold"><span>Balance</span><span><?= CURRENCY ?><?= number_format($invoice['balance_amount'], 2) ?></span></div><?php endif; ?>
        </div>
        <?php if ($qrB64): ?>
        <div class="mt-4 text-center">
            <img src="data:image/svg+xml;base64,<?= htmlspecialchars($qrB64) ?>" class="mx-auto" style="width:120px;height:120px">
            <p class="text-xs text-gray-500 mt-1">Scan to pay</p>
        </div>
        <?php endif; ?>
        <div class="mt-4 text-center text-xs text-gray-400">
            <p>Thank you for your business!</p>
            <?php if ($invoice['terms_conditions']): ?><p class="mt-1"><?= nl2br(htmlspecialchars($invoice['terms_conditions'])) ?></p><?php endif; ?>
        </div>
        <?php if (!$printMode): ?>
        <div class="mt-4 pt-4 border-t border-dashed border-gray-300 flex gap-2">
            <button onclick="window.print()" class="flex-1 bg-blue-600 text-white py-2 rounded-lg text-sm hover:bg-blue-700"><i class="fas fa-print mr-1"></i> Print</button>
            <button onclick="navigator.share?navigator.share({title:'Invoice',url:location.href}):alert('Shareable link: '+location.href)" class="flex-1 bg-green-600 text-white py-2 rounded-lg text-sm hover:bg-green-700"><i class="fas fa-share mr-1"></i> Share</button>
        </div>
        <?php endif; ?>
    </div>
</div>
</body></html>
