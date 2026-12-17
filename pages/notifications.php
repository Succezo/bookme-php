<?php
$notifs = $pdo->prepare("SELECT * FROM notifications WHERE admin_id = ? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$user['id']]);
$unread = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE admin_id = ? AND is_read = 0");
$unread->execute([$user['id']]);
$uc = $unread->fetchColumn();
?>
<div class="space-y-4">
    <div class="flex justify-between items-center">
        <h3 class="font-semibold text-gray-700">Notifications (<?= $uc ?> unread)</h3>
        <form method="post" action="/api/notifications.php"><input type="hidden" name="csrf_token" value="<?= csrf_token() ?>"><input type="hidden" name="action" value="mark_all_read"><button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-check-double"></i> Mark all read</button></form>
    </div>
    <div class="bg-white rounded-xl shadow-sm divide-y">
        <?php $icons = ['booking'=>'calendar','chat'=>'comments','form'=>'envelope','contact'=>'user']; ?>
        <?php while($n = $notifs->fetch()): ?>
        <div class="p-4 flex items-start gap-3 <?= !$n['is_read'] ? 'bg-blue-50' : '' ?>">
            <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 <?= $n['is_read'] ? 'bg-gray-100 text-gray-500' : 'bg-blue-100 text-blue-600' ?>">
                <i class="fas fa-<?= e($icons[$n['type']] ?? 'bell') ?>"></i>
            </div>
            <div class="flex-1">
                <div class="font-medium text-sm"><?= e($n['title']) ?></div>
                <div class="text-sm text-gray-600"><?= e($n['message']) ?></div>
                <div class="text-xs text-gray-400 mt-1"><?= date('M d, Y H:i', strtotime($n['created_at'])) ?></div>
            </div>
            <?php if (!$n['is_read']): ?><span class="w-2 h-2 bg-blue-600 rounded-full flex-shrink-0 mt-2"></span><?php endif; ?>
        </div>
        <?php endwhile; ?>
        <?php if (!$notifs->rowCount()): ?><div class="p-8 text-center text-gray-400">No notifications</div><?php endif; ?>
    </div>
</div>
