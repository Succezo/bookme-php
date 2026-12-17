<?php
$sessions = $pdo->prepare("SELECT cs.*, p.title as page_title FROM chat_sessions cs LEFT JOIN pages p ON cs.page_id = p.id WHERE cs.page_id IN (SELECT id FROM pages WHERE admin_id = ? AND deleted_at IS NULL) ORDER BY cs.started_at DESC");
$sessions->execute([$user['id']]);
$chatData = $sessions->fetchAll();
?>
<div class="space-y-4">
    <h3 class="font-semibold text-gray-700">Live Chat Sessions</h3>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-1 bg-white rounded-xl shadow-sm divide-y max-h-[600px] overflow-y-auto">
            <?php foreach($chatData as $s): ?>
            <div class="p-3 cursor-pointer hover:bg-gray-50 <?= $s['id'] === ($_GET['session'] ?? '') ? 'bg-blue-50' : '' ?>" onclick="location.href='/admin?page=chat&session=<?= e($s['id']) ?>'">
                <div class="font-medium text-sm"><?= e($s['visitor_name'] ?: 'Visitor') ?></div>
                <div class="text-xs text-gray-500"><?= e($s['page_title'] ?? '') ?> · <?= date('H:i', strtotime($s['started_at'])) ?></div>
            </div>
            <?php endforeach; ?>
            <?php if (!$chatData): ?><div class="p-4 text-center text-gray-400 text-sm">No chat sessions yet</div><?php endif; ?>
        </div>
        <?php if ($_GET['session'] ?? ''): 
            $msgs = $pdo->prepare("SELECT * FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC");
            $msgs->execute([$_GET['session']]);
            $allMsgs = $msgs->fetchAll();
            $pdo->prepare("UPDATE chat_sessions SET last_read_at = NOW() WHERE id = ?")->execute([$_GET['session']]);
        ?>
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm flex flex-col h-[600px]">
            <div class="p-4 border-b font-medium">Chat Session</div>
            <div id="chat-messages" class="flex-1 overflow-y-auto p-4 space-y-3">
                <?php foreach($allMsgs as $m): ?>
                <div class="flex <?= $m['sender_type'] === 'admin' ? 'justify-end' : 'justify-start' ?>">
                    <div class="max-w-[70%] rounded-xl p-3 text-sm <?= $m['sender_type'] === 'admin' ? 'bg-blue-600 text-white' : 'bg-gray-100' ?>"><?= e($m['message']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <form class="p-3 border-t flex gap-2" onsubmit="sendReply(event)">
                <input type="text" id="reply" placeholder="Type a message..." class="flex-1"><button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i></button>
            </form>
        </div>
        <?php else: ?>
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm flex items-center justify-center h-[600px] text-gray-400">
            <div class="text-center"><i class="fas fa-comments text-4xl mb-3"></i><p>Select a chat session to view messages</p></div>
        </div>
        <?php endif; ?>
    </div>
</div>
<script>
function sendReply(e) {
    e.preventDefault();
    var input = document.getElementById('reply');
    var msg = input.value.trim();
    if (!msg) return;
    fetch('/api/chat.php/<?= e($_GET['session'] ?? '') ?>/messages', {method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({message:msg})}).then(function(){input.value='';});
}
</script>
