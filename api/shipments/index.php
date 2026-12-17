<?php
/**
 * Shipments API — handles all Indian courier integrations
 * Endpoints: create, track, cancel, serviceability, webhooks
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/shipments/index.php';

header('Content-Type: application/json');

$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);

$isWebhook = false;
$webhookCourier = '';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#/api/shipments/webhook/(\w+)#', $path, $m)) {
    $webhookCourier = $m[1];
    $isWebhook = true;
}

if (!$isWebhook) {
    guard_api();
}

$sm = new ShipmentManager($pdo, $adminId);
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'couriers':
            echo json_encode([
                'success' => true,
                'couriers' => $sm->getAvailableCouriers()
            ]);
            break;

        case 'create':
            requireCsrfToken();
            $courier = sanitize($_POST['courier'] ?? '');
            $invoiceId = sanitize($_POST['invoice_id'] ?? '');

            $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = ?");
            $stmt->execute([$invoiceId]);
            $invoice = $stmt->fetch();
            if (!$invoice) throw new Exception('Invoice not found');

            $stmt = $pdo->prepare("SELECT phone, address, city, state, country, postal_code, gstin FROM customers WHERE id = ?");
            $stmt->execute([$invoice['customer_id']]);
            $customer = $stmt->fetch();

            $orderData = [
                'order_id' => $invoice['invoice_number'],
                'invoice_id' => $invoiceId,
                'customer_id' => $invoice['customer_id'],
                'customer_name' => $invoice['customer_name'],
                'phone' => $customer['phone'] ?? $invoice['customer_phone'],
                'address' => $customer['address'] ?? $invoice['customer_address'],
                'city' => $customer['city'] ?? '',
                'state' => $customer['state'] ?? '',
                'country' => $customer['country'] ?? 'India',
                'pincode' => $customer['postal_code'] ?? '',
                'gstin' => $customer['gstin'] ?? '',
                'email' => $invoice['customer_email'] ?? '',
                'subtotal' => $invoice['total_amount'],
                'declared_value' => $invoice['total_amount'],
                'items' => json_decode($invoice['items'] ?? '[]', true),
                'weight' => $_POST['weight'] ?? 0.5,
                'length' => $_POST['length'] ?? 10,
                'breadth' => $_POST['breadth'] ?? 10,
                'height' => $_POST['height'] ?? 10,
                'cod_amount' => $_POST['cod_amount'] ?? 0,
                'pickup_name' => get_setting('business_name', 'Warehouse'),
                'pickup_address' => get_setting('business_address', ''),
                'pickup_city' => get_setting('business_city', ''),
                'pickup_pincode' => get_setting('business_pincode', ''),
                'pickup_state' => get_setting('business_state', ''),
                'pickup_phone' => get_setting('business_phone', ''),
                'pickup_email' => get_setting('business_email', ''),
                'product_type' => sanitize($_POST['product_type'] ?? 'Parcel')
            ];

            $result = $sm->createShipment($courier, $orderData);
            echo json_encode($result);
            break;

        case 'track':
            $courier = sanitize($_GET['courier'] ?? '');
            $trackingId = sanitize($_GET['tracking_id'] ?? '');

            $result = $sm->getTracking($courier, $trackingId);
            echo json_encode($result);
            break;

        case 'serviceability':
            $origin = sanitize($_GET['origin'] ?? '');
            $destination = sanitize($_GET['destination'] ?? '');
            $results = $sm->checkServiceability($origin, $destination);
            echo json_encode(['success' => true, 'couriers' => $results]);
            break;

        case 'list':
            $status = sanitize($_GET['status'] ?? '');
            $sql = "SELECT s.*, i.invoice_number, i.customer_name FROM shipments s LEFT JOIN invoices i ON s.invoice_id = i.id WHERE s.admin_id = ?";
            $params = [$adminId];
            if ($status) { $sql .= " AND s.status = ?"; $params[] = $status; }
            $sql .= " ORDER BY s.created_at DESC LIMIT 100";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['success' => true, 'shipments' => $stmt->fetchAll()]);
            break;

        case 'cancel':
            requireCsrfToken();
            $courier = sanitize($_POST['courier'] ?? '');
            $trackingId = sanitize($_POST['tracking_id'] ?? '');
            $result = $sm->cancelShipment($courier, $trackingId);
            echo json_encode($result);
            break;

        case 'courier_rates':
            // Compare rates across couriers
            $pincode = sanitize($_GET['pincode'] ?? '');
            $weight = (float)($_GET['weight'] ?? 0.5);
            $cod = (float)($_GET['cod'] ?? 0);

            $rates = $sm->checkServiceability(
                get_setting('business_pincode', '400001'),
                $pincode
            );

            // Add estimated rates (approximate market rates)
            $rateMap = [
                'delhivery' => ['rate' => max(35, $weight * 50), 'cod_charges' => $cod > 0 ? max(20, $cod * 0.02) : 0],
                'shiprocket' => ['rate' => max(40, $weight * 55), 'cod_charges' => $cod > 0 ? max(25, $cod * 0.025) : 0],
                'bluedart' => ['rate' => max(55, $weight * 70), 'cod_charges' => $cod > 0 ? max(20, $cod * 0.015) : 0],
                'indiapost' => ['rate' => max(20, $weight * 25), 'cod_charges' => $cod > 0 ? max(15, $cod * 0.01) : 0]
            ];

            foreach ($rates as &$r) {
                $name = $r['courier'];
                if (isset($rateMap[$name])) {
                    $r['estimated_rate'] = $rateMap[$name]['rate'];
                    $r['cod_charges'] = $rateMap[$name]['cod_charges'];
                    $r['total'] = $rateMap[$name]['rate'] + $rateMap[$name]['cod_charges'];
                }
            }

            echo json_encode(['success' => true, 'rates' => $rates]);
            break;

        default:
            echo json_encode([
                'success' => true,
                'endpoints' => [
                    'couriers', 'create', 'track', 'serviceability',
                    'list', 'cancel', 'courier_rates', 'webhook/{courier}'
                ]
            ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
