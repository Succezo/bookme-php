<?php
return [
    'list_leads' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM sales_leads WHERE admin_id = ? ORDER BY score DESC, created_at DESC LIMIT 200");
        $s->execute([$adminId]);
        return ['leads' => $s->fetchAll()];
    },
    'create_lead' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO sales_leads (id,admin_id,name,email,phone,company,source,status,score,value,notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['name'], $inp['email'] ?? '', $inp['phone'] ?? '', $inp['company'] ?? '', $inp['source'] ?? 'website', $inp['status'] ?? 'new', $inp['score'] ?? 0, $inp['value'] ?? null, $inp['notes'] ?? '']);
        return ['id' => $id];
    },
    'update_lead' => function($inp, $pdo, $adminId) {
        $fields = ['status','score','value','notes','assigned_to','company','phone','email'];
        $sets = $params = [$adminId, $inp['id']];
        foreach ($fields as $f) if (isset($inp[$f])) { $sets[] = "$f = ?"; $params[] = $inp[$f]; }
        if ($sets) $pdo->prepare("UPDATE sales_leads SET " . implode(', ', $sets) . " WHERE admin_id = ? AND id = ?")->execute($params);
        return ['status' => 'updated'];
    },
    'delete_lead' => function($inp, $pdo, $adminId) {
        $pdo->prepare("DELETE FROM sales_leads WHERE admin_id = ? AND id = ?")->execute([$adminId, $inp['id']]);
        return ['status' => 'deleted'];
    },
    'list_templates' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM email_templates WHERE admin_id = ? ORDER BY category, name");
        $s->execute([$adminId]);
        return ['templates' => $s->fetchAll()];
    },
    'create_template' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO email_templates (id,admin_id,name,subject,body,variables,category) VALUES (?,?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['name'], $inp['subject'], $inp['body'], $inp['variables'] ?? '[]', $inp['category'] ?? 'general']);
        return ['id' => $id];
    },
    'update_template' => function($inp, $pdo, $adminId) {
        $fields = ['name','subject','body','variables','category','is_active'];
        $sets = $params = [$adminId, $inp['id']];
        foreach ($fields as $f) if (isset($inp[$f])) { $sets[] = "$f = ?"; $params[] = $inp[$f]; }
        if ($sets) $pdo->prepare("UPDATE email_templates SET " . implode(', ', $sets) . " WHERE admin_id = ? AND id = ?")->execute($params);
        return ['status' => 'updated'];
    },
    'list_notification_history' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM notification_history WHERE admin_id = ? ORDER BY created_at DESC LIMIT 200");
        $s->execute([$adminId]);
        return ['history' => $s->fetchAll()];
    },
    'analytics' => function($inp, $pdo, $adminId) {
        $days = $inp['days'] ?? 30;
        $s = $pdo->prepare("SELECT DATE(visited_at) as d, COUNT(*) as cnt, COUNT(DISTINCT session_id) as uv FROM page_visits WHERE admin_id = ? AND visited_at >= DATE_SUB(NOW(), INTERVAL ? DAY) GROUP BY DATE(visited_at) ORDER BY d ASC");
        $s->execute([$adminId, $days]);
        $visits = $s->fetchAll();
        $b = $pdo->prepare("SELECT COUNT(*) as t FROM bookings WHERE admin_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)");
        $b->execute([$adminId, $days]);
        $bk = $b->fetchColumn();
        $o = $pdo->prepare("SELECT COUNT(*) as t FROM orders WHERE admin_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)");
        $o->execute([$adminId, $days]);
        $ord = $o->fetchColumn();
        return ['visits' => $visits, 'bookings' => (int)$bk, 'orders' => (int)$ord];
    },
    'track_visit' => function($inp, $pdo, $adminId) {
        $pdo->prepare("INSERT INTO page_visits (admin_id,page_id,page_slug,session_id,visitor_ip,user_agent,referrer,device_type,browser) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$adminId, $inp['page_id'] ?? null, $inp['page_slug'] ?? '', session_id() ?: uniqid(), $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', $_SERVER['HTTP_REFERER'] ?? '', detectDevice($_SERVER['HTTP_USER_AGENT'] ?? ''), 'Other']);
        return ['status' => 'tracked'];
    },
    'list_tickets' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT t.*, (SELECT COUNT(*) FROM ticket_replies WHERE ticket_id=t.id) as reply_count FROM support_tickets t WHERE t.admin_id = ? ORDER BY t.created_at DESC LIMIT 100");
        $s->execute([$adminId]);
        return ['tickets' => $s->fetchAll()];
    },
    'create_ticket' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $num = 'TKT-' . date('Ymd') . '-' . strtoupper(substr($id, 0, 4));
        $pdo->prepare("INSERT INTO support_tickets (id,admin_id,ticket_number,customer_name,customer_email,subject,priority,category) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$id, $adminId, $num, $inp['customer_name'], $inp['customer_email'] ?? '', $inp['subject'], $inp['priority'] ?? 'normal', $inp['category'] ?? 'general']);
        return ['id' => $id, 'ticket_number' => $num];
    },
    'update_ticket' => function($inp, $pdo, $adminId) {
        $fields = ['status','priority','assigned_to','subject'];
        $sets = $params = [$adminId, $inp['id']];
        foreach ($fields as $f) if (isset($inp[$f])) { $sets[] = "$f = ?"; $params[] = $inp[$f]; }
        if ($sets) $pdo->prepare("UPDATE support_tickets SET " . implode(', ', $sets) . " WHERE admin_id = ? AND id = ?")->execute($params);
        return ['status' => 'updated'];
    },
    'add_ticket_reply' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO ticket_replies (id,ticket_id,sender_type,message) VALUES (?,?,?,?)")
            ->execute([$id, $inp['ticket_id'], $inp['sender_type'] ?? 'admin', $inp['message']]);
        $pdo->prepare("UPDATE support_tickets SET last_reply_at = NOW() WHERE id = ?")->execute([$inp['ticket_id']]);
        return ['id' => $id];
    },
];
