<?php
return [
    'upload_file' => function($inp, $pdo, $adminId) {
        if (empty($_FILES['file'])) return ['status'=>'error','message'=>'No file'];
        $f = $_FILES['file'];
        $dir = __DIR__ . '/../../../../uploads/' . ($inp['folder'] ?? 'general');
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
        $fn = uniqid() . '.' . $ext;
        if (move_uploaded_file($f['tmp_name'], $dir . '/' . $fn)) {
            $rel = '/uploads/' . ($inp['folder'] ?? 'general') . '/' . $fn;
            $pdo->prepare("INSERT INTO file_uploads (id,admin_id,original_name,file_name,file_path,file_size,mime_type,folder) VALUES (?,?,?,?,?,?,?,?)")
                ->execute([uuid(), $adminId, $f['name'], $fn, $rel, $f['size'], $f['type'], $inp['folder'] ?? 'general']);
            return ['id' => $id, 'url' => $rel];
        }
        return ['status' => 'error', 'message' => 'Upload failed'];
    },
    'list_files' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM file_uploads WHERE admin_id = ? ORDER BY created_at DESC LIMIT 100");
        $s->execute([$adminId]);
        return ['files' => $s->fetchAll()];
    },
    'delete_file' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT file_path FROM file_uploads WHERE id = ? AND admin_id = ?");
        $s->execute([$inp['id'], $adminId]);
        $f = $s->fetch();
        if ($f) { @unlink(__DIR__ . '/../../../../' . ltrim($f['file_path'], '/')); $pdo->prepare("DELETE FROM file_uploads WHERE id = ?")->execute([$inp['id']]); }
        return ['status' => 'deleted'];
    },
    'create_note' => function($inp, $pdo, $adminId) {
        $id = uuid();
        $pdo->prepare("INSERT INTO user_notes (id,admin_id,user_type,user_id,note,note_type) VALUES (?,?,?,?,?,?)")
            ->execute([$id, $adminId, $inp['user_type'] ?? 'customer', $inp['user_id'], $inp['note'], $inp['note_type'] ?? 'general']);
        return ['id' => $id];
    },
    'list_notes' => function($inp, $pdo, $adminId) {
        $s = $pdo->prepare("SELECT * FROM user_notes WHERE admin_id = ? AND user_type = ? AND user_id = ? ORDER BY created_at DESC");
        $s->execute([$adminId, $inp['user_type'], $inp['user_id']]);
        return ['notes' => $s->fetchAll()];
    },
    'send_test_email' => function($inp, $pdo, $adminId) {
        $ok = send_email($inp['to'], '', $inp['subject'], $inp['body']);
        return ['sent' => $ok];
    },
    'send_test_sms' => function($inp, $pdo, $adminId) {
        $ok = sendSMS($adminId, $inp['to'], $inp['message'], $pdo);
        return ['sent' => $ok];
    },
    'send_test_whatsapp' => function($inp, $pdo, $adminId) {
        $ok = sendWhatsApp($inp['to'], $inp['message'], $adminId, $pdo);
        return ['sent' => $ok];
    },
    'export_csv' => function($inp, $pdo, $adminId) {
        $tables = ['bookings'=>'SELECT * FROM bookings WHERE admin_id = ?','customers'=>'SELECT * FROM contacts WHERE admin_id = ?','orders'=>'SELECT * FROM orders WHERE admin_id = ?','invoices'=>'SELECT * FROM invoices WHERE admin_id = ?','leads'=>'SELECT * FROM sales_leads WHERE admin_id = ?'];
        $q = $tables[$inp['type']] ?? null;
        if (!$q) return ['error' => 'Unknown type'];
        $s = $pdo->prepare($q); $s->execute([$adminId]);
        $rows = $s->fetchAll();
        if (!empty($rows)) {
            $h = array_keys($rows[0]);
            $csv = implode(',', array_map(function($h){return '"'.str_replace('"','""',$h).'"';}, $h)) . "\n";
            foreach ($rows as $r) $csv .= implode(',', array_map(function($v){return '"'.str_replace('"','""',(string)$v).'"';}, $r)) . "\n";
            return ['csv' => $csv, 'filename' => 'export_' . $inp['type'] . '_' . date('Y-m-d') . '.csv'];
        }
        return ['csv' => '', 'filename' => 'empty.csv'];
    },
];
