<?php
return [
    'create_meeting' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $meetingId = generateMeetingId($pdo, $adminId);
        $join = $inp['join_url'] ?: jitsiUrl($meetingId);
        $host = $inp['host_url'] ?: jitsiUrl($meetingId, true);
        $pwd = $inp['password'] ?: bin2hex(random_bytes(8));
        $pdo->prepare("INSERT INTO meeting_records (id,admin_id,booking_id,provider,join_url,host_url,password,start_time,end_time,meeting_id) VALUES (?,?,?,?,?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['booking_id'] ?? null, $inp['provider'] ?? 'jitsi', $join, $host, $pwd, $inp['start_time'], $inp['end_time'], $meetingId]);
        queueNotification($pdo, $adminId, 'meeting_scheduled', $inp['booking_id'] ?? null, ['join_url' => $join, 'host_url' => $host, 'start_time' => $inp['start_time'], 'password' => $pwd]);
        return ['id' => $id, 'meeting_id' => $meetingId, 'join_url' => $join, 'host_url' => $host, 'password' => $pwd];
    },
    'list_meetings' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM meeting_records WHERE admin_id = ? ORDER BY start_time DESC LIMIT 100");
        $s->execute([$adminId]);
        return ['meetings' => $s->fetchAll()];
    },
    'get_meeting' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM meeting_records WHERE id = ? AND admin_id = ?");
        $s->execute([$inp['id'], $adminId]);
        return ['meeting' => $s->fetch()];
    },
    'update_meeting' => function($inp, $pdo, $adminId) {
        $pdo->prepare("UPDATE meeting_records SET join_url = ?, host_url = ?, password = ?, start_time = ?, end_time = ?, status = ?, recording_url = ?, meeting_notes = ? WHERE id = ? AND admin_id = ?")
            ->execute([$inp['join_url'] ?? null, $inp['host_url'] ?? null, $inp['password'] ?? null, $inp['start_time'] ?? null, $inp['end_time'] ?? null, $inp['status'] ?? 'scheduled', $inp['recording_url'] ?? null, $inp['meeting_notes'] ?? '', $inp['id'], $adminId]);
        return ['status' => 'updated'];
    },
    'list_video_widgets' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM video_widgets WHERE admin_id = ? ORDER BY created_at DESC");
        $s->execute([$adminId]);
        return ['widgets' => $s->fetchAll()];
    },
    'create_video_widget' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $embed = generateVideoEmbed($inp['video_url'], $inp['platform'] ?? 'youtube', $inp['width'] ?? '100%', $inp['height'] ?? '400px');
        $pdo->prepare("INSERT INTO video_widgets (id,admin_id,name,video_url,platform,embed_code,width,height,autoplay,controls) VALUES (?,?,?,?,?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['name'], $inp['video_url'], $inp['platform'] ?? 'youtube', $embed, $inp['width'] ?? '100%', $inp['height'] ?? '400px', $inp['autoplay'] ?? 0, $inp['controls'] ?? 1]);
        return ['id' => $id, 'embed_code' => $embed];
    },
];

function generateVideoEmbed($url, $platform, $width, $height) {
    switch ($platform) {
        case 'youtube':
            preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]+)/', $url, $m);
            if ($m) return '<iframe width="'.$width.'" height="'.$height.'" src="https://www.youtube.com/embed/'.$m[1].'" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen style="border-radius:12px"></iframe>';
            break;
        case 'vimeo':
            preg_match('/vimeo\.com\/(\d+)/', $url, $m);
            if ($m) return '<iframe width="'.$width.'" height="'.$height.'" src="https://player.vimeo.com/video/'.$m[1].'" frameborder="0" allowfullscreen style="border-radius:12px"></iframe>';
            break;
        case 'google_meet':
            return '<iframe width="'.$width.'" height="'.$height.'" src="'.htmlspecialchars($url).'" style="border-radius:12px"></iframe>';
    }
    return '<iframe width="'.$width.'" height="'.$height.'" src="'.htmlspecialchars($url).'" frameborder="0" allowfullscreen style="border-radius:12px"></iframe>';
}
