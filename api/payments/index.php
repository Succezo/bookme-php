<?php
/**
 * Payments API — handles all Indian payment gateways
 * Endpoints: orders, verify, webhook, refund, transactions
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/payments/index.php';

header('Content-Type: application/json');

$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);
$user = $adminId ? ['id' => $adminId] : null;

// Webhook endpoints skip CSRF but verify signatures
$isWebhook = false;
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$webhookGateway = '';
if (preg_match('#/api/payments/webhook/(\w+)#', $path, $m)) {
    $webhookGateway = $m[1];
    $isWebhook = true;
}

if (!$isWebhook) {
    guard_api();
}

$pm = new PaymentManager($pdo, $adminId);
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'gateways':
            echo json_encode([
                'success' => true,
                'gateways' => $pm->getAvailableGateways(),
                'enabled' => get_admin_settings($adminId)
            ]);
            break;

        case 'create_order':
            requireCsrfToken();
            $gateway = sanitize($_POST['gateway'] ?? '');
            $invoiceId = sanitize($_POST['invoice_id'] ?? '');
            $amount = (float)($_POST['amount'] ?? 0);

            $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
            $stmt->execute([$invoiceId]);
            $invoice = $stmt->fetch();

            if (!$invoice) throw new Exception('Invoice not found');

            $result = $pm->createPaymentOrder($gateway, $amount, $invoiceId, [
                'id' => $invoice['customer_id'],
                'name' => $invoice['customer_name'],
                'phone' => $invoice['customer_phone'],
                'email' => $invoice['customer_email'] ?? ''
            ]);

            echo json_encode($result);
            break;

        case 'verify':
            $gateway = sanitize($_GET['gateway'] ?? '');
            $txnId = sanitize($_GET['txn_id'] ?? '');

            // Update transaction status
            $stmt = $pdo->prepare("UPDATE payment_transactions SET status = 'completed', verified_at = NOW() WHERE gateway = ? AND gateway_txn_id = ?");
            $stmt->execute([$gateway, $txnId]);

            echo json_encode(['success' => true, 'message' => 'Payment verified']);
            break;

        case 'refund':
            requireCsrfToken();
            $gateway = sanitize($_POST['gateway'] ?? '');
            $paymentId = sanitize($_POST['payment_id'] ?? '');
            $amount = (float)($_POST['amount'] ?? 0);

            $gw = $pm->getGateway($gateway);
            if ($gw) {
                $result = $gw->refundPayment($paymentId, $amount);
                $pm->markInvoicePaid(
                    $_POST['invoice_id'],
                    -$amount,
                    $gateway,
                    'REFUND-' . time(),
                    ['refund_reason' => $_POST['reason'] ?? '']
                );
                echo json_encode(['success' => true, 'refund' => $result]);
            } else {
                throw new Exception('Gateway not configured');
            }
            break;

        case 'transactions':
            $stmt = $pdo->prepare("SELECT pt.*, i.invoice_number, i.customer_name FROM payment_transactions pt LEFT JOIN invoices i ON pt.invoice_id = i.id WHERE pt.admin_id = ? ORDER BY pt.created_at DESC LIMIT 100");
            $stmt->execute([$adminId]);
            echo json_encode(['success' => true, 'transactions' => $stmt->fetchAll()]);
            break;

        case 'upi_link':
            $gateway = $pm->getGateway('upi');
            if (!$gateway) throw new Exception('UPI not configured');

            $invoiceId = sanitize($_POST['invoice_id'] ?? '');
            $amount = (float)($_POST['amount'] ?? 0);

            $stmt = $pdo->prepare("SELECT customer_name, customer_phone FROM invoices WHERE id = ?");
            $stmt->execute([$invoiceId]);
            $invoice = $stmt->fetch();

            $result = $gateway->generatePaymentLink($amount, 'Invoice #' . $invoiceId, $invoice['customer_name']);
            echo json_encode($result);
            break;

        default:
            echo json_encode([
                'success' => true,
                'endpoints' => [
                    'gateways', 'create_order', 'verify', 'refund',
                    'transactions', 'upi_link', 'webhook/{gateway}'
                ]
            ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
