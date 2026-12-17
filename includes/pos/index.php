<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../functions.php';
require_once __DIR__ . '/../inventory.php';
Database::getConnection();
$items = Inventory::items(Database::getConnection(), ['limit' => 500]);
echo json_encode(['success' => true, 'products' => $items]);
