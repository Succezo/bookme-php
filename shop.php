<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';
$adminId = $_GET['admin_id'] ?? ($_SESSION['admin_id'] ?? '');
$viewType = $_GET['view'] ?? 'shop';
$slug = $_GET['slug'] ?? '';
$productId = $_GET['product_id'] ?? '';
include __DIR__ . '/views/storefront.php';
