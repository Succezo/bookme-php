<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/security_guard.php';
$pdo = Database::getConnection();
$user = require_auth();
guard_api();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $stmt = $pdo->prepare("SELECT * FROM media WHERE admin_id = ? ORDER BY uploaded_at DESC LIMIT 100");
    $stmt->execute([$user['id']]); json_response(['data'=>$stmt->fetchAll()]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['file'])) json_response(['error'=>'No file'], 400);
    $result = upload_file($_FILES['file'], ['jpg','jpeg','png','gif','svg','webp','pdf','mp4','mp3'], 10485760);
    if (!$result['success']) json_response(['error'=>$result['error']], 400);
    $id = generate_token(16);
    $pdo->prepare("INSERT INTO media (id, admin_id, filename, filepath, type, size) VALUES (?,?,?,?,?,?)")->execute([$id,$user['id'],$result['filename'],$result['path'],$result['type'],$result['size']]);
    json_response(['id'=>$id, 'url'=>$result['path']]);
}
