<?php
return [
    'create_session' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO chat_sessions (id,admin_id,visitor_name,visitor_email,visitor_phone,visitor_ip,page_url,status) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['visitor_name'] ?? '', $inp['visitor_email'] ?? '', $inp['visitor_phone'] ?? '', $inp['visitor_ip'] ?? '', $inp['page_url'] ?? '', 'active']);
        return ['session_id' => $id];
    },
    'send_message' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO chat_messages (id,session_id,sender_type,message,message_type,is_read) VALUES (?,?,?,?,?,?)")
            ->execute([$id, $inp['session_id'], $inp['sender_type'] ?? 'visitor', $inp['message'], $inp['message_type'] ?? 'text', 0]);
        $reply = checkChatRules($inp['session_id'], $inp['message'], $adminId, $pdo);
        if ($reply) {
            $pdo->prepare("INSERT INTO chat_messages (id,session_id,sender_type,message,message_type,is_read) VALUES (?,?,?,?,?,?)")
                ->execute([uuid(), $inp['session_id'], 'bot', $reply, 'text', 1]);
        }
        return ['id' => $id, 'bot_reply' => $reply];
    },
    'get_messages' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC LIMIT 200");
        $s->execute([$inp['session_id']]);
        return ['messages' => $s->fetchAll()];
    },
    'list_sessions' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT cs.*, COUNT(cm.id) as message_count FROM chat_sessions cs LEFT JOIN chat_messages cm ON cm.session_id=cs.id WHERE cs.admin_id = ? GROUP BY cs.id ORDER BY cs.created_at DESC LIMIT 100");
        $s->execute([$adminId]);
        return ['sessions' => $s->fetchAll()];
    },
    'create_rule' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO chat_rules (id,admin_id,name,trigger_type,trigger_value,response,actions) VALUES (?,?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['name'], $inp['trigger_type'] ?? 'keyword', $inp['trigger_value'] ?? '', $inp['response'], $inp['actions'] ?? '[]']);
        return ['id' => $id];
    },
    'list_rules' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM chat_rules WHERE admin_id = ? ORDER BY sort_order");
        $s->execute([$adminId]);
        return ['rules' => $s->fetchAll()];
    },
    'update_rule' => function($inp, $pdo, $adminId) {
        $fields = ['name','trigger_type','trigger_value','response','actions','is_active'];
        $sets = $params = [$adminId, $inp['id']];
        foreach ($fields as $f) if (isset($inp[$f])) { $sets[] = "$f = ?"; $params[] = $inp[$f]; }
        if ($sets) $pdo->prepare("UPDATE chat_rules SET " . implode(', ', $sets) . " WHERE admin_id = ? AND id = ?")->execute($params);
        return ['status' => 'updated'];
    },
    'delete_rule' => function($inp, $pdo, $adminId) {
        $pdo->prepare("DELETE FROM chat_rules WHERE admin_id = ? AND id = ?")->execute([$adminId, $inp['id']]);
        return ['status' => 'deleted'];
    },
];
