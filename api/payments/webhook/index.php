<?php
/**
 * Unified payment webhook router
 * Handles: Razorpay, PhonePe, Paytm
 */
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../includes/security_guard.php';
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../includes/payments/index.php';

header('Content-Type: application/json');

$gateway = $_GET['gateway'] ?? '';
$body = file_get_contents('php://input');
$signature = $_SERVER['HTTP_X_RAZORPAY_SIGNATURE'] ?? $_SERVER['HTTP_X_VERIFY'] ?? $_SERVER['HTTP_X_SIGNATURE'] ?? '';

$pdo = Database::getConnection();
$pm = new PaymentManager($pdo, getCurrentUserId($pdo));

try {
    if (!$pm->verifyWebhook($gateway, $body, $signature)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Invalid signature']);
        exit;
    }

    $event = json_decode($body, true);
    $result = $pm->handleWebhookEvent($gateway, $event);

    http_response_code(200);
    echo json_encode(['success' => true, 'message' => 'Webhook processed']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
