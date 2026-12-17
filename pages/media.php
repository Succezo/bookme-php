<?php
$media = $pdo->prepare("SELECT * FROM media WHERE admin_id = ? ORDER BY uploaded_at DESC LIMIT 50");
$media->execute([$user['id']]);
$mediaItems = $media->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_FILES['file']['name']) {
    $result = upload_file($_FILES['file'], ['jpg','jpeg','png','gif','svg','webp','pdf','mp4','mp3'], 10485760);
    if ($result['success']) {
        $pdo->prepare("INSERT INTO media (id, admin_id, filename, filepath, type, size) VALUES (?,?,?,?,?,?)")->execute([generate_token(16), $user['id'], $result['filename'], $result['path'], $result['type'], $result['size']]);
        redirect('/admin?page=media&msg=uploaded');
    }
}
if ($_GET['msg'] ?? '') { $flashMsg = 'File uploaded!'; }
?>
<div class="space-y-4">
    <div class="flex justify-between items-center"><h3 class="font-semibold text-gray-700">Media Library</h3>
        <form method="post" enctype="multipart/form-data" class="flex gap-2"><input type="file" name="file" accept="image/*,video/*,.pdf" class="text-sm"><button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Upload</button></form>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-4">
        <?php foreach($mediaItems as $m): ?>
        <div class="bg-white rounded-lg shadow-sm p-2">
            <div class="aspect-square bg-gray-100 rounded-lg overflow-hidden flex items-center justify-center">
                <?php if(strpos($m['type'],'image') !== false): ?>
                <img src="/<?= e($m['filepath']) ?>" class="w-full h-full object-cover">
                <?php else: ?>
                <i class="fas fa-file text-2xl text-gray-400"></i>
                <?php endif; ?>
            </div>
            <div class="text-xs text-gray-500 mt-1 truncate"><?= e($m['filename']) ?></div>
        </div>
        <?php endforeach; ?>
        <?php if (!$mediaItems): ?><div class="col-span-full p-8 text-center text-gray-400">No media files yet. Upload your first file!</div><?php endif; ?>
    </div>
</div>
