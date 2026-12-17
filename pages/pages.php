<?php
$pages = $pdo->prepare("SELECT id, title, slug, is_published, views, updated_at FROM pages WHERE admin_id = ? AND deleted_at IS NULL ORDER BY updated_at DESC");
$pages->execute([$user['id']]);
$pageList = $pages->fetchAll();
?>
<div class="space-y-4">
    <div class="flex justify-between items-center">
        <h3 class="font-semibold text-gray-700">My Pages</h3>
        <a href="/admin.php?view=page-editor" class="btn btn-primary"><i class="fas fa-plus"></i> New Page</a>
    </div>
    <div class="bg-white rounded-xl shadow-sm divide-y">
        <?php foreach($pageList as $p): ?>
        <div class="p-4 flex items-center justify-between">
            <div>
                <div class="font-medium"><?= e($p['title']) ?></div>
                <div class="text-sm text-gray-500">/p/<?= e($p['slug']) ?> · <?= (int)$p['views'] ?> views · <?= date('M d', strtotime($p['updated_at'])) ?></div>
            </div>
            <div class="flex gap-2 items-center">
                <span class="px-2 py-1 rounded-full text-xs font-medium <?= $p['is_published'] ? 'bg-green-100 text-green-700' : 'bg-yellow-100 text-yellow-700' ?>"><?= $p['is_published'] ? 'Published' : 'Draft' ?></span>
                <?php if ($p['is_published']): ?>
                    <a href="/p/<?= urlencode($p['slug']) ?>" target="_blank" class="btn btn-sm" style="background:#dcfce7;color:#166534;"><i class="fas fa-eye"></i></a>
                <?php endif; ?>
                <a href="/admin.php?view=page-editor&id=<?= e($p['id']) ?>" class="btn btn-sm" style="background:#dbeafe;color:#1e40af;"><i class="fas fa-edit"></i></a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if (!$pageList): ?>
            <div class="p-12 text-center text-gray-400"><i class="fas fa-file-alt text-4xl mb-3"></i><p>No pages yet. Create your first landing page!</p></div>
        <?php endif; ?>
    </div>
</div>
