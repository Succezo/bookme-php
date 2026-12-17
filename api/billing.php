<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
require_once __DIR__ . '/../includes/billing.php';
require_once __DIR__ . '/../includes/barcode.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }
guard_api();

$pdo = Database::getConnection();
$userId = getCurrentUserId($pdo);
if (!$userId && $_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(401); echo json_encode(['error' => 'Unauthorized']); exit; }

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'invoices':
            $status = $_GET['status'] ?? '';
            $sql = "SELECT * FROM invoices";
            $params = [];
            if ($status) { $sql .= " WHERE payment_status = ?"; $params[] = $status; }
            $sql .= " ORDER BY created_at DESC LIMIT 100";
            $stmt = $pdo->prepare($sql); $stmt->execute($params);
            echo json_encode(['success' => true, 'invoices' => $stmt->fetchAll()]);
            break;
        case 'invoice':
            $id = $_GET['id'] ?? '';
            $inv = Billing::getInvoice($pdo, $id);
            echo json_encode(['success' => true, 'invoice' => $inv]);
            break;
        case 'invoice_create':
            requireCsrfToken();
            $result = Billing::createInvoice($pdo, $_POST, $userId);
            echo json_encode(['success' => true, 'invoice' => $result]);
            break;
        case 'invoice_update':
            requireCsrfToken();
            $id = $_POST['id'];
            $allowed = ['customer_id','customer_name','customer_phone','customer_email','billing_address','shipping_address','notes','terms_conditions','due_date'];
            $updates = []; $params = [];
            foreach ($allowed as $f) { if (isset($_POST[$f])) { $updates[] = "$f = ?"; $params[] = $_POST[$f]; } }
            if ($updates) { $params[] = $id; $pdo->prepare("UPDATE invoices SET " . implode(',', $updates) . " WHERE id = ?")->execute($params); }
            echo json_encode(['success' => true]);
            break;
        case 'payment':
            requireCsrfToken();
            Billing::updatePayment($pdo, $_POST['invoice_id'], $_POST['amount'], $_POST['method']);
            echo json_encode(['success' => true]);
            break;
        case 'stats':
            echo json_encode(['success' => true, 'stats' => Billing::billingStats($pdo)]);
            break;
        case 'pending':
            echo json_encode(['success' => true, 'invoices' => Billing::getPending($pdo)]);
            break;
        case 'overdue':
            echo json_encode(['success' => true, 'invoices' => Billing::getOverdue($pdo)]);
            break;
        case 'tax_rates':
            $stmt = $pdo->prepare("SELECT * FROM tax_rates ORDER BY rate"); $stmt->execute(); echo json_encode(['success' => true, 'rates' => $stmt->fetchAll()]);
            break;
        case 'tax_create':
            requireCsrfToken();
            $id = bin2hex(random_bytes(16));
            $pdo->prepare("INSERT INTO tax_rates (id, name, rate, is_active) VALUES (?,?,?,?)")->execute([$id, sanitize($_POST['name'] ?? ''), (float)($_POST['rate'] ?? 0), 1]);
            echo json_encode(['success' => true, 'id' => $id]);
            break;
        default:
            echo json_encode(['success' => true, 'endpoints' => ['invoices','invoice','invoice_create','payment','stats','pending','overdue','tax_rates']]);
    }
} catch (Exception $e) { http_response_code(500); echo json_encode(['success' => false, 'error' => $e->getMessage()]); }
