<?php
return [
    'list' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM integrations WHERE admin_id = ? ORDER BY provider");
        $s->execute([$adminId]);
        return ['integrations' => $s->fetchAll()];
    },
    'connect' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT id FROM integrations WHERE admin_id = ? AND provider = ? LIMIT 1");
        $s->execute([$adminId, $inp['provider']]);
        $ex = $s->fetch();
        $cfg = json_encode($inp['config'] ?? []);
        if ($ex) {
            $pdo->prepare("UPDATE integrations SET config = ?, api_key = ?, webhook_url = ?, is_active = 1 WHERE id = ?")->execute([$cfg, $inp['api_key'] ?? '', $inp['webhook_url'] ?? '', $ex['id']]);
            return ['id' => $ex['id'], 'status' => 'updated'];
        } else {
            $id = uuid();
            $pdo->prepare("INSERT INTO integrations (id,admin_id,provider,type,name,config,api_key,webhook_url,is_active) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$id, $adminId, $inp['provider'], $inp['type'] ?? 'other', $inp['name'] ?: $inp['provider'], $cfg, $inp['api_key'] ?? '', $inp['webhook_url'] ?? '', 1]);
            return ['id' => $id, 'status' => 'connected'];
        }
    },
    'disconnect' => function($inp, $pdo, $adminId) {
        $pdo->prepare("UPDATE integrations SET is_active = 0 WHERE admin_id = ? AND id = ?")->execute([$adminId, $inp['id']]);
        return ['status' => 'disconnected'];
    },
    'sync_calendar' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM integrations WHERE admin_id = ? AND provider IN ('google','microsoft') AND is_active = 1 LIMIT 1");
        $s->execute([$adminId]);
        $int = $s->fetch();
        if (!$int) return ['status' => 'error', 'message' => 'No calendar integration'];
        $bk = $pdo->prepare("SELECT b.*, s.name as service_name, st.name as staff_name FROM bookings b LEFT JOIN services s ON s.id=b.service_id LEFT JOIN staff st ON st.id=b.staff_id WHERE b.admin_id=? AND b.booking_date>=CURDATE() AND b.status NOT IN ('cancelled') ORDER BY b.booking_date ASC LIMIT 50")->execute([$adminId])->fetchAll();
        $synced = 0;
        foreach ($bk as $b) {
            $pld = ['booking_id'=>$b['id'],'service'=>$b['service_name'],'date'=>$b['booking_date'],'time'=>$b['start_time'],'end_time'=>$b['end_time'],'customer'=>$b['customer_name'],'email'=>$b['customer_email'],'phone'=>$b['customer_phone'],'staff'=>$b['staff_name'],'notes'=>$b['notes'] ?? ''];
            $ch = curl_init($int['webhook_url']);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>json_encode($pld), CURLOPT_HTTPHEADER=>['Content-Type: application/json'], CURLOPT_TIMEOUT=>15]);
            curl_exec($ch); curl_close($ch);
            $synced++;
        }
        $pdo->prepare("UPDATE integrations SET last_sync = NOW() WHERE id = ?")->execute([$int['id']]);
        return ['status' => 'synced', 'count' => $synced];
    },
    'list_automation_rules' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM automation_rules WHERE admin_id = ? ORDER BY created_at DESC");
        $s->execute([$adminId]);
        return ['rules' => $s->fetchAll()];
    },
    'create_automation_rule' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO automation_rules (id,admin_id,name,trigger_event,trigger_conditions,actions) VALUES (?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['name'], $inp['trigger_event'], $inp['trigger_conditions'] ?? '{}', $inp['actions'] ?? '[]']);
        return ['id' => $id];
    },
    'update_automation_rule' => function($inp, $pdo, $adminId) {
        $fields = ['name','trigger_event','trigger_conditions','actions','is_active'];
        $sets = $params = [$adminId, $inp['id']];
        foreach ($fields as $f) if (isset($inp[$f])) { $sets[] = "$f = ?"; $params[] = $inp[$f]; }
        if ($sets) $pdo->prepare("UPDATE automation_rules SET " . implode(', ', $sets) . " WHERE admin_id = ? AND id = ?")->execute($params);
        return ['status' => 'updated'];
    },
    'delete_automation_rule' => function($inp, $pdo, $adminId) {
        $pdo->prepare("DELETE FROM automation_rules WHERE admin_id = ? AND id = ?")->execute([$adminId, $inp['id']]);
        return ['status' => 'deleted'];
    },
    'list_workflows' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM workflow_templates WHERE admin_id = ? ORDER BY usage_count DESC");
        $s->execute([$adminId]);
        return ['workflows' => $s->fetchAll()];
    },
    'create_workflow' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO workflow_templates (id,admin_id,name,description,steps,trigger_event) VALUES (?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['name'], $inp['description'] ?? '', json_encode($inp['steps'] ?? []), $inp['trigger_event'] ?? '']);
        return ['id' => $id];
    },
];
