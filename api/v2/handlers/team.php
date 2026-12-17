<?php
return [
    'list_workers' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM service_workers WHERE admin_id = ? ORDER BY name");
        $s->execute([$adminId]);
        return ['workers' => $s->fetchAll()];
    },
    'create_worker' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO service_workers (id,admin_id,name,email,phone,color,bio,skills,buffer_minutes) VALUES (?,?,?,?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['name'], $inp['email'] ?? '', $inp['phone'] ?? '', $inp['color'] ?? '#3b82f6', $inp['bio'] ?? '', $inp['skills'] ?? '', $inp['buffer_minutes'] ?? 0]);
        return ['id' => $id];
    },
    'update_worker' => function($inp, $pdo, $adminId) {
        $fields = ['name','email','phone','color','bio','skills','buffer_minutes','is_active'];
        $sets = $params = [$adminId, $inp['id']];
        foreach ($fields as $f) if (isset($inp[$f])) { $sets[] = "$f = ?"; $params[] = $inp[$f]; }
        if ($sets) $pdo->prepare("UPDATE service_workers SET " . implode(', ', $sets) . " WHERE admin_id = ? AND id = ?")->execute($params);
        return ['status' => 'updated'];
    },
    'delete_worker' => function($inp, $pdo, $adminId) {
        $pdo->prepare("DELETE FROM service_workers WHERE admin_id = ? AND id = ?")->execute([$adminId, $inp['id']]);
        return ['status' => 'deleted'];
    },
    'get_schedule' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM worker_schedules WHERE worker_id = ? ORDER BY day_of_week, start_time");
        $s->execute([$inp['worker_id']]);
        return ['schedule' => $s->fetchAll()];
    },
    'update_schedule' => function($inp, $pdo, $adminId) {
        $pdo->prepare("DELETE FROM worker_schedules WHERE worker_id = ? AND day_of_week = ?")->execute([$inp['worker_id'], $inp['day_of_week']]);
        $st = $pdo->prepare("INSERT INTO worker_schedules (id,worker_id,day_of_week,start_time,end_time,is_available) VALUES (?,?,?,?,?,?)");
        foreach ($inp['items'] ?? [] as $item) $st->execute([uuid(), $inp['worker_id'], $inp['day_of_week'], $item['start'], $item['end'], $item['available'] ?? 1]);
        return ['status' => 'updated'];
    },
    'list_time_off' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM worker_time_off WHERE worker_id = ? ORDER BY date DESC");
        $s->execute([$inp['worker_id']]);
        return ['time_off' => $s->fetchAll()];
    },
    'add_time_off' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO worker_time_off (id,worker_id,reason,date,start_datetime,end_datetime) VALUES (?,?,?,?,?,?)")
            ->execute([$id, $inp['worker_id'], $inp['reason'] ?? '', $inp['date'] ?? null, $inp['start_datetime'] ?? null, $inp['end_datetime'] ?? null]);
        return ['id' => $id];
    },
];
