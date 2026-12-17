<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
require_once __DIR__ . '/../includes/inventory.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
Database::getConnection();
guard_api();
$action = $_GET['action'] ?? '';
switch ($action) {
    case 'barcode_scan':
        $code = $_GET['barcode'] ?? $_POST['barcode'] ?? '';
        $stmt = Database::getConnection()->prepare("SELECT * FROM products WHERE barcode = ? OR sku = ? LIMIT 1");
        $stmt->execute([$code, $code]);
        $item = $stmt->fetch();
        if ($item) echo json_encode(['success' => true, 'item' => $item]);
        else echo json_encode(['success' => false, 'error' => 'Product not found']);
        break;
    case 'products':
        $items = Inventory::items(Database::getConnection(), ['limit' => 500]);
        echo json_encode(['success' => true, 'products' => $items]);
        break;
    default:
        echo json_encode(['success' => false, 'error' => 'Unknown action']);
}
