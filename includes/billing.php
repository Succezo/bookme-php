<?php require_once __DIR__ . "/../includes/notifications/index.php";
<?php
class Billing {
    public static function createInvoice($pdo, $data, $userId) {
        $id = bin2hex(random_bytes(16));
        $invoiceNumber = self::generateNumber($pdo);
        $items = [];
        $subtotal = 0; $taxAmount = 0;
        if (!empty($data['items']) && is_array($data['items'])) {
            foreach ($data['items'] as $item) {
                if (empty($item['description']) || empty($item['unit_price'])) continue;
                $qty = floatval($item['quantity'] ?? 1);
                $price = floatval($item['unit_price']);
                $taxRate = floatval($item['tax_rate'] ?? 0);
                $lineSubtotal = $qty * $price;
                $lineTax = $lineSubtotal * ($taxRate / 100);
                $items[] = [
                    'id' => $item['id'] ?? null,
                    'description' => $item['description'],
                    'sku' => $item['sku'] ?? '',
                    'quantity' => $qty,
                    'unit_price' => $price,
                    'tax_rate' => $taxRate,
                    'tax_amount' => round($lineTax, 2),
                    'total' => round($lineSubtotal + $lineTax, 2)
                ];
                $subtotal += $lineSubtotal;
                $taxAmount += $lineTax;
            }
        }
        $discount = floatval($data['discount_amount'] ?? 0);
        $total = max(0, $subtotal + $taxAmount - $discount);
        $paid = floatval($data['paid_amount'] ?? 0);
        $balance = $total - $paid;
        $status = $balance <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'pending');
        $customer = ['name' => $data['customer_name'] ?? 'Walk-in', 'phone' => '', 'address' => '', 'gstin' => ''];
        if (!empty($data['customer_id'])) {
            $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = ?");
            $stmt->execute([$data['customer_id']]);
            $c = $stmt->fetch();
            if ($c) {
                $customer = ['name' => $c['name'], 'phone' => $c['phone'] ?? '', 'address' => $c['address'] ?? '', 'gstin' => $c['gstin'] ?? ''];
            }
        }
        $paymentMethod = $data['payment_method'] ?? 'cash';
        $pdo->prepare("INSERT INTO invoices (id, invoice_number, customer_id, customer_name, customer_phone, customer_address, customer_gstin, items, subtotal, tax_amount, discount_amount, total_amount, paid_amount, balance_amount, payment_status, payment_method, due_date, terms_conditions, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([
                $id, $invoiceNumber, $data['customer_id'] ?? null, $customer['name'], $customer['phone'], $customer['address'], $customer['gstin'],
                json_encode($items), round($subtotal, 2), round($taxAmount, 2), round($discount, 2), round($total, 2), round($paid, 2), round($balance, 2),
                $status, $paymentMethod, $data['due_date'] ?? null, $data['terms_conditions'] ?? null, $userId
            ]);
        if ($paid > 0) { self::updatePayment($pdo, $id, $paid, $paymentMethod); }
        return ['id' => $id, 'invoice_number' => $invoiceNumber, 'total' => $total];
    }
    public static function generateNumber($pdo) {
        $prefix = 'INV-' . date('Ymd');
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE invoice_number LIKE ?");
        $stmt->execute([$prefix . '%']);
        $count = $stmt->fetchColumn();
        return $prefix . '-' . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
    }
    public static function getInvoice($pdo, $id) {
        $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
        $stmt->execute([$id]);
        $inv = $stmt->fetch();
        if ($inv) {
            $inv['items'] = json_decode($inv['items'] ?? '[]', true) ?: [];
            $inv['balance_amount'] = $inv['total_amount'] - $inv['paid_amount'];
        }
        return $inv;
    }
    public static function getInvoiceByNumber($pdo, $num) {
        $stmt = $pdo->prepare("SELECT * FROM invoices WHERE invoice_number = ?");
        $stmt->execute([$num]);
        $inv = $stmt->fetch();
        if ($inv) {
            $inv['items'] = json_decode($inv['items'] ?? '[]', true) ?: [];
            $inv['balance_amount'] = $inv['total_amount'] - $inv['paid_amount'];
        }
        return $inv;
    }
    public static function updatePayment($pdo, $invoiceId, $amount, $method = 'cash') {
        $inv = self::getInvoice($pdo, $invoiceId);
        if (!$inv) return false;
        $newPaid = $inv['paid_amount'] + $amount;
        $newBalance = max(0, $inv['total_amount'] - $newPaid);
        $status = $newBalance <= 0 ? 'paid' : 'partial';
        $pdo->prepare("UPDATE invoices SET paid_amount = ?, balance_amount = ?, payment_status = ?, paid_at = ? WHERE id = ?")
            ->execute([$newPaid, $newBalance, $status, $newBalance <= 0 ? date('Y-m-d H:i:s') : null, $invoiceId]);
        $pdo->prepare("INSERT INTO payments (id, invoice_id, amount, method) VALUES (?,?,?,?)")
            ->execute([bin2hex(random_bytes(16)), $invoiceId, $amount, $method]);
        return true;
    }
    public static function getPending($pdo) {
        return $pdo->query("SELECT * FROM invoices WHERE payment_status IN ('pending','partial') ORDER BY created_at DESC LIMIT 50")->fetchAll();
    }
    public static function getOverdue($pdo) {
        return $pdo->query("SELECT * FROM invoices WHERE payment_status IN ('pending','partial') AND due_date < CURDATE() ORDER BY due_date LIMIT 50")->fetchAll();
    }
    public static function billingStats($pdo) {
        $stats = [];
        $stats['total_invoices'] = $pdo->query("SELECT COUNT(*) FROM invoices")->fetchColumn();
        $stats['pending'] = $pdo->query("SELECT COUNT(*) FROM invoices WHERE payment_status = 'pending'")->fetchColumn();
        $stats['overdue'] = $pdo->query("SELECT COUNT(*) FROM invoices WHERE payment_status IN ('pending','partial') AND due_date < CURDATE()")->fetchColumn();
        $stats['total_receivable'] = $pdo->query("SELECT COALESCE(SUM(balance_amount),0) FROM invoices WHERE payment_status IN ('pending','partial')")->fetchColumn();
        $stats['monthly_collected'] = $pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM invoices WHERE payment_status = 'paid' AND MONTH(paid_at) = MONTH(CURDATE()) AND YEAR(paid_at) = YEAR(CURDATE())")->fetchColumn();
        return $stats;
    }
}
