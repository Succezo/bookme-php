<?php
class POS {
    
    // Get or create current session for user
    public static function getSession($pdo, $userId) {
        $stmt = $pdo->prepare("SELECT * FROM pos_sessions WHERE user_id = ? AND status = 'open' ORDER BY opened_at DESC LIMIT 1");
        $stmt->execute([$userId]);
        $session = $stmt->fetch();
        
        if (!$session) {
            $id = bin2hex(random_bytes(16));
            $stmt = $pdo->prepare("INSERT INTO pos_sessions (id, user_id) VALUES (?,?)");
            $stmt->execute([$id, $userId]);
            return ['id' => $id, 'user_id' => $userId, 'status' => 'open', 'opened_at' => date('Y-m-d H:i:s')];
        }
        
        return $session;
    }
    
    // Close session
    public static function closeSession($pdo, $sessionId, $closingCash, $notes) {
        $stmt = $pdo->prepare("UPDATE pos_sessions SET status = 'closed', closing_cash = ?, closed_at = NOW(), notes = ? WHERE id = ?");
        return $stmt->execute([$closingCash, $notes, $sessionId]);
    }
    
    // Generate invoice number
    public static function generateInvoiceNumber($pdo) {
        $prefix = 'INV';
        $date = date('ymd');
        
        // Check current sequence
        $stmt = $pdo->prepare("SELECT invoice_number FROM pos_transactions WHERE invoice_number LIKE ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$prefix . $date . '%']);
        $last = $stmt->fetchColumn();
        
        if ($last) {
            $seq = (int)substr($last, -4) + 1;
        } else {
            $seq = 1;
        }
        
        return $prefix . $date . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
    
    // Create transaction (sale)
    public static function createTransaction($pdo, $sessionId, $data, $userId) {
        $pdo->beginTransaction();
        
        try {
            $invoiceNumber = self::generateInvoiceNumber($pdo);
            $txnId = bin2hex(random_bytes(16));
            
            // Create transaction
            $stmt = $pdo->prepare("INSERT INTO pos_transactions 
                (id, session_id, invoice_number, customer_id, customer_name, customer_phone, customer_email,
                 subtotal, tax_amount, discount_amount, discount_type, discount_value, round_off, total_amount,
                 payment_method, payment_details, amount_paid, change_amount, qr_code_data, status, notes, created_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'completed',?,NOW())");
            
            $paymentDetails = json_encode($data['payment_details'] ?? []);
            $qrData = BarcodeQR::paymentQR($invoiceNumber, $data['total_amount'], $data['payment_details']['methods'] ?? ['upi']);
            
            $stmt->execute([
                $txnId, $sessionId, $invoiceNumber,
                $data['customer_id'] ?? null,
                $data['customer_name'] ?? 'Walk-in Customer',
                $data['customer_phone'] ?? null,
                $data['customer_email'] ?? null,
                $data['subtotal'], $data['tax_amount'],
                $data['discount_amount'] ?? 0, $data['discount_type'] ?? 'percent', $data['discount_value'] ?? 0,
                $data['round_off'] ?? 0, $data['total_amount'],
                $data['payment_method'] ?? 'cash',
                $paymentDetails,
                $data['amount_paid'] ?? $data['total_amount'],
                $data['change_amount'] ?? 0,
                $qrData,
                $data['notes'] ?? ''
            ]);
            
            // Create transaction items & update stock
            foreach ($data['items'] as $item) {
                $itemId = bin2hex(random_bytes(16));
                $stmt = $pdo->prepare("INSERT INTO pos_transaction_items 
                    (id, transaction_id, item_id, name, sku, quantity, unit_price, discount, discount_type, tax_rate, tax_amount, total)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([
                    $itemId, $txnId,
                    $item['item_id'] ?? null,
                    $item['name'],
                    $item['sku'] ?? '',
                    $item['quantity'],
                    $item['unit_price'],
                    $item['discount'] ?? 0,
                    $item['discount_type'] ?? 'percent',
                    $item['tax_rate'] ?? 0,
                    $item['tax_amount'] ?? 0,
                    $item['total']
                ]);
                
                // Reduce stock
                if (!empty($item['item_id'])) {
                    Inventory::adjustStock($pdo, $item['item_id'], $item['quantity'], 'sale', $txnId, 'transaction', '', $userId);
                }
            }
            
            // Create invoice
            $invoiceId = bin2hex(random_bytes(16));
            $stmt = $pdo->prepare("INSERT INTO invoices 
                (id, invoice_number, transaction_id, customer_id, customer_name, customer_phone, customer_email,
                 billing_address, shipping_address, subtotal, tax_amount, discount_amount, round_off,
                 total_amount, paid_amount, balance_amount, payment_method, payment_status,
                 payment_qr_data, due_date, notes, terms_conditions, qr_code_data, created_by, created_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())");
            
            $paymentStatus = ($data['amount_paid'] >= $data['total_amount']) ? 'paid' : 'partial';
            $qrData = BarcodeQR::invoiceQR($invoiceNumber, $data['total_amount'], '/billing/view.php?id=' . $invoiceId);
            
            $stmt->execute([
                $invoiceId, $invoiceNumber, $txnId,
                $data['customer_id'] ?? null,
                $data['customer_name'] ?? 'Walk-in Customer',
                $data['customer_phone'] ?? null,
                $data['customer_email'] ?? null,
                $data['billing_address'] ?? '',
                $data['shipping_address'] ?? '',
                $data['subtotal'], $data['tax_amount'],
                $data['discount_amount'] ?? 0, $data['round_off'] ?? 0,
                $data['total_amount'],
                $data['amount_paid'] ?? $data['total_amount'],
                $data['total_amount'] - ($data['amount_paid'] ?? $data['total_amount']),
                $data['payment_method'] ?? 'cash',
                $paymentStatus,
                $qrData,
                date('Y-m-d', strtotime('+7 days')),
                $data['notes'] ?? '',
                'Thank you for your business!',
                $qrData,
                $userId
            ]);
            
            // Update session totals
            $stmt = $pdo->prepare("UPDATE pos_sessions SET total_sales = total_sales + ?, total_transactions = total_transactions + 1, total_orders = total_orders + ? WHERE id = ?");
            $itemCount = array_sum(array_column($data['items'], 'quantity'));
            $stmt->execute([$data['total_amount'], $itemCount, $sessionId]);
            
            $pdo->commit();
            
            return ['id' => $txnId, 'invoice_id' => $invoiceId, 'invoice_number' => $invoiceNumber];
            
        } catch (Exception $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
    
    // Get transaction details
    public static function getTransaction($pdo, $id) {
        $stmt = $pdo->prepare("SELECT t.*, s.opening_cash, u.name as user_name FROM pos_transactions t LEFT JOIN pos_sessions s ON t.session_id = s.id LEFT JOIN admins u ON s.user_id = u.id WHERE t.id = ?");
        $stmt->execute([$id]);
        $txn = $stmt->fetch();
        
        if ($txn) {
            $stmt = $pdo->prepare("SELECT * FROM pos_transaction_items WHERE transaction_id = ?");
            $stmt->execute([$id]);
            $txn['items'] = $stmt->fetchAll();
            
            // Also get invoice
            $stmt = $pdo->prepare("SELECT * FROM invoices WHERE transaction_id = ?");
            $stmt->execute([$id]);
            $txn['invoice'] = $stmt->fetch();
        }
        
        return $txn;
    }
    
    // Sales reports
    public static function getSales($pdo, $filters = []) {
        $sql = "SELECT t.*, s.user_id, u.name as cashier_name,
                       COUNT(DISTINCT ti.id) as item_count
                FROM pos_transactions t
                LEFT JOIN pos_sessions s ON t.session_id = s.id
                LEFT JOIN admins u ON s.user_id = u.id
                LEFT JOIN pos_transaction_items ti ON ti.transaction_id = t.id
                WHERE t.status = 'completed'";
        $params = [];
        
        if (!empty($filters['from_date'])) {
            $sql .= " AND DATE(t.created_at) >= ?";
            $params[] = $filters['from_date'];
        }
        if (!empty($filters['to_date'])) {
            $sql .= " AND DATE(t.created_at) <= ?";
            $params[] = $filters['to_date'];
        }
        if (!empty($filters['payment_method'])) {
            $sql .= " AND t.payment_method = ?";
            $params[] = $filters['payment_method'];
        }
        if (!empty($filters['user_id'])) {
            $sql .= " AND s.user_id = ?";
            $params[] = $filters['user_id'];
        }
        
        $sql .= " GROUP BY t.id ORDER BY t.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    // Sales summary
    public static function salesSummary($pdo, $fromDate, $toDate) {
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(*) as total_transactions,
                SUM(total_amount) as total_sales,
                AVG(total_amount) as avg_transaction,
                SUM(CASE WHEN payment_method = 'cash' THEN total_amount ELSE 0 END) as cash_sales,
                SUM(CASE WHEN payment_method = 'card' THEN total_amount ELSE 0 END) as card_sales,
                SUM(CASE WHEN payment_method = 'upi' THEN total_amount ELSE 0 END) as upi_sales,
                SUM(CASE WHEN payment_method = 'mixed' THEN total_amount ELSE 0 END) as mixed_sales,
                SUM(tax_amount) as total_tax,
                SUM(discount_amount) as total_discount
            FROM pos_transactions 
            WHERE status = 'completed' AND DATE(created_at) BETWEEN ? AND ?
        ");
        $stmt->execute([$fromDate, $toDate]);
        return $stmt->fetch();
    }
    
    // Top selling items
    public static function topItems($pdo, $fromDate, $toDate, $limit = 10) {
        $stmt = $pdo->prepare("
            SELECT ti.name, ti.sku, SUM(ti.quantity) as total_qty, SUM(ti.total) as total_revenue,
                   COUNT(DISTINCT ti.transaction_id) as times_sold
            FROM pos_transaction_items ti
            JOIN pos_transactions t ON t.id = ti.transaction_id
            WHERE t.status = 'completed' AND DATE(t.created_at) BETWEEN ? AND ?
            GROUP BY ti.item_id
            ORDER BY total_qty DESC
            LIMIT ?
        ");
        $stmt->execute([$fromDate, $toDate, $limit]);
        return $stmt->fetchAll();
    }
    
    // Hourly sales
    public static function hourlySales($pdo, $date) {
        $stmt = $pdo->prepare("
            SELECT HOUR(created_at) as hour, SUM(total_amount) as total, COUNT(*) as transactions
            FROM pos_transactions
            WHERE status = 'completed' AND DATE(created_at) = ?
            GROUP BY HOUR(created_at)
            ORDER BY hour
        ");
        $stmt->execute([$date]);
        return $stmt->fetchAll();
    }
    
    // Refund
    public static function refund($pdo, $transactionId, $amount, $reason, $userId) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("UPDATE pos_transactions SET status = 'refunded' WHERE id = ? AND status = 'completed'");
            $stmt->execute([$transactionId]);
            
            // Restore stock
            $stmt = $pdo->prepare("SELECT item_id, quantity FROM pos_transaction_items WHERE transaction_id = ?");
            $stmt->execute([$transactionId]);
            $items = $stmt->fetchAll();
            
            foreach ($items as $item) {
                if ($item['item_id']) {
                    Inventory::adjustStock($pdo, $item['item_id'], $item['quantity'], 'return', $transactionId, 'refund', $reason, $userId);
                }
            }
            
            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            return false;
        }
    }
    
    // Void transaction
    public static function void($pdo, $transactionId, $reason, $userId) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("UPDATE pos_transactions SET status = 'voided', notes = CONCAT(COALESCE(notes, ''), '\nVOIDED: ', ?) WHERE id = ? AND status = 'completed'");
            $stmt->execute([$reason, $transactionId]);
            
            $stmt = $pdo->prepare("SELECT item_id, quantity FROM pos_transaction_items WHERE transaction_id = ?");
            $stmt->execute([$transactionId]);
            $items = $stmt->fetchAll();
            
            foreach ($items as $item) {
                if ($item['item_id']) {
                    Inventory::adjustStock($pdo, $item['item_id'], $item['quantity'], 'return', $transactionId, 'void', $reason, $userId);
                }
            }
            
            $pdo->commit();
            return true;
        } catch (Exception $e) {
            $pdo->rollBack();
            return false;
        }
    }
}
