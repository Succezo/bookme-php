<?php
return [
    'list_rooms' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM resource_rooms WHERE admin_id = ? ORDER BY name");
        $s->execute([$adminId]);
        return ['rooms' => $s->fetchAll()];
    },
    'create_room' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO resource_rooms (id,admin_id,name,description,capacity,location,color) VALUES (?,?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['name'], $inp['description'] ?? '', $inp['capacity'] ?? null, $inp['location'] ?? '', $inp['color'] ?? '#10b981']);
        return ['id' => $id];
    },
    'update_room' => function($inp, $pdo, $adminId) {
        $fields = ['name','description','capacity','location','color','is_active'];
        $sets = $params = [$adminId, $inp['id']];
        foreach ($fields as $f) if (isset($inp[$f])) { $sets[] = "$f = ?"; $params[] = $inp[$f]; }
        if ($sets) $pdo->prepare("UPDATE resource_rooms SET " . implode(', ', $sets) . " WHERE admin_id = ? AND id = ?")->execute($params);
        return ['status' => 'updated'];
    },
    'delete_room' => function($inp, $pdo, $adminId) {
        $pdo->prepare("DELETE FROM resource_rooms WHERE admin_id = ? AND id = ?")->execute([$adminId, $inp['id']]);
        return ['status' => 'deleted'];
    },
    'list_resource_bookings' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT rb.*, r.name as room_name FROM resource_bookings rb LEFT JOIN resource_rooms r ON r.id=rb.resource_id WHERE r.admin_id = ? ORDER BY rb.date DESC LIMIT 100");
        $s->execute([$adminId]);
        return ['resource_bookings' => $s->fetchAll()];
    },
    'create_resource_booking' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO resource_bookings (id,resource_id,booking_id,date,start_time,end_time,purpose,notes) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$id, $inp['resource_id'], $inp['booking_id'] ?? null, $inp['date'], $inp['start_time'], $inp['end_time'], $inp['purpose'] ?? '', $inp['notes'] ?? '']);
        return ['id' => $id];
    },
];
