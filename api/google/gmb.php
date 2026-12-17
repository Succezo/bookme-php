<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/security_guard.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/google/google_my_business.php';

header('Content-Type: application/json');
$pdo = Database::getConnection();
$adminId = getCurrentUserId($pdo);
$action = $_POST['action'] ?? $_GET['action'] ?? '';

$settings = get_admin_settings($adminId);
$token = $settings['gmb_access_token'] ?? '';

if (!$token && $action !== 'list') { echo json_encode(['success' => false, 'error' => 'GMB not connected']); exit; }

$gmb = new GoogleMyBusiness($token, $settings['gmb_account'] ?? '', $settings['gmb_location'] ?? '');

switch ($action) {
    case 'connect':
        $stmt = $pdo->prepare("INSERT INTO settings (id, admin_id, `key`, value, group_key, created_at) VALUES (?,?,?,?,?,NOW()) ON DUPLICATE KEY UPDATE value=VALUES(value)");
        $stmt->execute([bin2hex(random_bytes(8)), $adminId, 'gmb_access_token', $_POST['token'] ?? '', 'google']);
        echo json_encode(['success' => true]);
        break;

    case 'reply':
        $reviewId = $_POST['review_id'] ?? '';
        $text = $_POST['text'] ?? '';
        $stmt = $pdo->prepare("SELECT location_name FROM gmb_reviews WHERE id=? AND admin_id=?");
        $stmt->execute([$reviewId, $adminId]);
        $review = $stmt->fetch();
        if ($review) {
            $gmb->replyToReview($review['location_name'], $reviewId, $text);
            $pdo->prepare("UPDATE gmb_reviews SET reply=?, replied_at=NOW() WHERE id=?")->execute([$text, $reviewId]);
        }
        echo json_encode(['success' => true]);
        break;

    case 'sync':
        $stmt = $pdo->prepare("SELECT location_name FROM gmb_settings WHERE admin_id=? LIMIT 1");
        $stmt->execute([$adminId]);
        $loc = $stmt->fetch();
        $locName = $loc['location_name'] ?? ($settings['gmb_location'] ?? '');
        if ($locName) {
            $result = $gmb->syncReviewsToDB($pdo, $adminId, $locName);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'error' => 'No location set']);
        }
        break;

    case 'list':
        $stmt = $pdo->prepare("SELECT * FROM gmb_reviews WHERE admin_id=? ORDER BY review_time DESC LIMIT 20");
        $stmt->execute([$adminId]);
        echo json_encode(['success' => true, 'reviews' => $stmt->fetchAll()]);
        break;

    default:
        echo json_encode(['success' => false, 'error' => 'Invalid action']);
}
