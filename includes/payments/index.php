<?php
/**
 * Payment Manager — unified interface for all Indian payment gateways
 * Supports: Razorpay, PhonePe, Paytm, UPI
 */
class PaymentManager
{
    private $pdo;
    private $adminId;
    private $gateways = [];

    public function __construct($pdo, $adminId)
    {
        $this->pdo = $pdo;
        $this->adminId = $adminId;
        $this->loadGateways();
    }

    private function loadGateways()
    {
        $settings = get_admin_settings($this->adminId);

        // Razorpay
        if (!empty($settings['razorpay_key_id']) && !empty($settings['razorpay_key_secret'])) {
            $this->gateways['razorpay'] = new RazorpayGateway(
                $settings['razorpay_key_id'],
                $settings['razorpay_key_secret'],
                $settings['razorpay_env'] === 'production'
                    ? 'https://api.razorpay.com/v1'
                    : 'https://api.razorpay.com/v1'
            );
        }

        // PhonePe
        if (!empty($settings['phonepe_client_id']) && !empty($settings['phonepe_client_secret'])) {
            $this->gateways['phonepe'] = new PhonePeGateway(
                $settings['phonepe_client_id'],
                $settings['phonepe_client_version'] ?? '1',
                $settings['phonepe_client_secret'],
                $settings['phonepe_env'] ?? 'sandbox'
            );
        }

        // Paytm
        if (!empty($settings['paytm_merchant_id']) && !empty($settings['paytm_merchant_key'])) {
            $this->gateways['paytm'] = new PaytmGateway(
                $settings['paytm_merchant_id'],
                $settings['paytm_merchant_key'],
                $settings['paytm_merchant_website'] ?? 'DEFAULT',
                $settings['paytm_env'] ?? 'sandbox'
            );
        }

        // UPI
        $upiId = get_setting('business_upi_id', '');
        $upiName = get_setting('business_name', '');
        if ($upiId && UpiGateway::validateUpiId($upiId)) {
            $this->gateways['upi'] = new UpiGateway($upiId, $upiName);
        }
    }

    public function getAvailableGateways()
    {
        return array_keys($this->gateways);
    }

    public function getGateway($name)
    {
        return $this->gateways[$name] ?? null;
    }

    public function createPaymentOrder($gateway, $amount, $invoiceId, $customer)
    {
        $gw = $this->gateways[$gateway] ?? null;
        if (!$gw) return ['success' => false, 'error' => 'Gateway not configured'];

        $result = ['success' => false, 'gateway' => $gateway];

        switch ($gateway) {
            case 'razorpay':
                $order = $gw->createOrder($amount, 'INR', $invoiceId, [
                    'invoice_id' => $invoiceId,
                    'customer' => $customer['name']
                ]);
                if (isset($order['id'])) {
                    $this->recordTransaction($invoiceId, $gateway, $order['id'], $amount);
                    $result = array_merge($result, [
                        'success' => true,
                        'order_id' => $order['id'],
                        'amount' => $amount,
                        'currency' => 'INR',
                        'key' => get_admin_settings($this->adminId)['razorpay_key_id'],
                        'name' => get_setting('business_name', 'Business'),
                        'description' => 'Invoice #' . $invoiceId
                    ]);
                }
                break;

            case 'phonepe':
                $link = $gw->createPaymentLink($amount, $customer['id'], $customer['phone'], $customer['name'], $invoiceId);
                if ($link['success']) {
                    $this->recordTransaction($invoiceId, $gateway, $link['transaction_id'], $amount);
                    $result = array_merge($result, $link);
                }
                break;

            case 'paytm':
                $txnId = 'TXN' . time() . rand(1000, 9999);
                $txn = $gw->initiateTransaction($txnId, $amount, $customer);
                if ($txn['success']) {
                    $this->recordTransaction($invoiceId, $gateway, $txnId, $amount);
                    $result = array_merge($result, [
                        'success' => true,
                        'transaction_id' => $txnId,
                        'txn_token' => $txn['txn_token'],
                        'mid' => get_admin_settings($this->adminId)['paytm_merchant_id'],
                        'amount' => $amount
                    ]);
                }
                break;

            case 'upi':
                $qr = $gw->generateQRCode($amount, 'Invoice #' . $invoiceId);
                $this->recordTransaction($invoiceId, $gateway, 'UPI-' . time(), $amount);
                $result = array_merge($result, $qr);
                break;
        }

        return $result;
    }

    public function verifyWebhook($gateway, $body, $signature)
    {
        $gw = $this->gateways[$gateway] ?? null;
        if (!$gw) return false;

        $settings = get_admin_settings($this->adminId);

        switch ($gateway) {
            case 'razorpay':
                return $gw->verifyWebhook($body, $signature, $settings['razorpay_webhook_secret'] ?? '');
            case 'phonepe':
                return $gw->verifyWebhook($body, $signature);
            default:
                return true;
        }
    }

    public function handleWebhookEvent($gateway, $event)
    {
        $this->pdo->beginTransaction();

        try {
            switch ($gateway) {
                case 'razorpay':
                    $this->handleRazorpayEvent($event);
                    break;
                case 'phonepe':
                    $this->handlePhonePeEvent($event);
                    break;
                case 'paytm':
                    $this->handlePaytmEvent($event);
                    break;
            }

            $this->pdo->commit();
            return ['success' => true];
        } catch (Exception $e) {
            $this->pdo->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    private function handleRazorpayEvent($event)
    {
        $entity = $event['payload']['payment']['entity'] ?? [];
        $orderId = $entity['order_id'] ?? '';
        $paymentId = $entity['id'] ?? '';
        $amount = ($entity['amount'] ?? 0) / 100;
        $status = $entity['status'] ?? '';

        $invoiceId = $orderId;

        if ($status === 'captured') {
            $this->markInvoicePaid($invoiceId, $amount, 'razorpay', $paymentId, [
                'razorpay_payment_id' => $paymentId,
                'razorpay_order_id' => $orderId,
                'razorpay_signature' => $entity['acquirer_data']['bank_transaction_id'] ?? ''
            ]);
        } elseif ($status === 'refunded') {
            $this->recordRefund($invoiceId, $amount, 'razorpay', $paymentId);
        }
    }

    private function handlePhonePeEvent($event)
    {
        $state = $event['response'] ?? '';
        $transactionId = $event['transactionId'] ?? '';
        $amount = ($event['amount'] ?? 0) / 100;

        if (stripos($state, 'COMPLETED') !== false) {
            // Find invoice by transaction reference
            $stmt = $this->pdo->prepare("SELECT invoice_id FROM payment_transactions WHERE gateway = 'phonepe' AND gateway_txn_id = ?");
            $stmt->execute([$transactionId]);
            $invoiceId = $stmt->fetchColumn();
            if ($invoiceId) {
                $this->markInvoicePaid($invoiceId, $amount, 'phonepe', $transactionId, [
                    'phonepe_txn_id' => $transactionId
                ]);
            }
        }
    }

    private function handlePaytmEvent($event)
    {
        $status = $event['STATUS'] ?? '';
        $orderId = $event['ORDERID'] ?? '';
        $txnId = $event['TXNID'] ?? '';
        $amount = ($event['TXNAMOUNT'] ?? 0);

        if ($status === 'TXN_SUCCESS') {
            $this->markInvoicePaid($orderId, $amount, 'paytm', $txnId, [
                'paytm_txn_id' => $txnId,
                'paytm_order_id' => $orderId,
                'paytm_bank_txn' => $event['BANKTXNID'] ?? ''
            ]);
        }
    }

    private function markInvoicePaid($invoiceId, $amount, $gateway, $txnId, $details = [])
    {
        // Update invoice
        $stmt = $this->pdo->prepare("UPDATE invoices SET payment_status='paid', paid_amount=total_amount, paid_at=NOW(), payment_method=? WHERE id=?");
        $stmt->execute([$gateway, $invoiceId]);

        // Record payment
        $payId = bin2hex(random_bytes(16));
        $stmt = $this->pdo->prepare("INSERT INTO payments (id, invoice_id, amount, payment_method, gateway_txn_id, gateway_response, created_by) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$payId, $invoiceId, $amount, $gateway, $txnId, json_encode($details), $this->adminId]);

        // Update transaction
        $stmt = $this->pdo->prepare("UPDATE payment_transactions SET status='completed', paid_at=NOW() WHERE invoice_id=? AND gateway=?");
        $stmt->execute([$invoiceId, $gateway]);

        // Generate receipt
        $this->generatePaymentReceipt($invoiceId, $payId);

        // Send notification
        $this->sendPaymentNotification($invoiceId, $amount, $gateway);
    }

    private function recordRefund($invoiceId, $amount, $gateway, $refundId)
    {
        $stmt = $this->pdo->prepare("INSERT INTO payment_refunds (id, invoice_id, amount, gateway, gateway_refund_id, status) VALUES (?,?,?,?,?,'completed')");
        $stmt->execute([bin2hex(random_bytes(16)), $invoiceId, $amount, $gateway, $refundId]);
    }

    private function recordTransaction($invoiceId, $gateway, $gatewayTxnId, $amount)
    {
        $stmt = $this->pdo->prepare("INSERT INTO payment_transactions (id, invoice_id, gateway, gateway_txn_id, amount, status, admin_id) VALUES (?,?,?,?,?,'pending',?)");
        $stmt->execute([bin2hex(random_bytes(16)), $invoiceId, $gateway, $gatewayTxnId, $amount, $this->adminId]);
    }

    private function generatePaymentReceipt($invoiceId, $paymentId)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM invoices WHERE id = ?");
        $stmt->execute([$invoiceId]);
        $invoice = $stmt->fetch();

        if ($invoice) {
            $pdfData = [
                'invoice_number' => $invoice['invoice_number'],
                'customer_name' => $invoice['customer_name'],
                'amount' => $invoice['total_amount'],
                'paid_at' => date('Y-m-d H:i:s'),
                'payment_id' => $paymentId,
                'business_name' => get_setting('business_name', ''),
                'business_address' => get_setting('business_address', ''),
                'business_gstin' => get_setting('business_gstin', ''),
                'business_phone' => get_setting('business_phone', '')
            ];

            $stmt = $this->pdo->prepare("UPDATE payments SET receipt_data = ? WHERE id = ?");
            $stmt->execute([json_encode($pdfData), $paymentId]);
        }
    }

    private function sendPaymentNotification($invoiceId, $amount, $gateway)
    {
        $stmt = $this->pdo->prepare("SELECT customer_phone, customer_email, customer_name FROM invoices WHERE id = ?");
        $stmt->execute([$invoiceId]);
        $inv = $stmt->fetch();

        if ($inv && $inv['customer_phone']) {
            $msg = "Payment received! ₹" . number_format($amount, 2) . " for invoice #" . $invoiceId . " via " . ucfirst($gateway);
            send_sms($inv['customer_phone'], $msg, $this->adminId);
        }

        if ($inv && $inv['customer_email']) {
            $subject = "Payment Confirmed - Invoice #" . $invoiceId;
            $body = "Dear " . $inv['customer_name'] . ",\n\n"
                . "We have received your payment of ₹" . number_format($amount, 2)
                . " for invoice #" . $invoiceId . ".\n\n"
                . "Thank you for your business!";
            send_email($inv['customer_email'], $subject, $body, $this->adminId);
        }
    }
}
