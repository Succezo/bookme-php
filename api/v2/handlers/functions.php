<?php
function uuid() {
    return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff),
        mt_rand(0,0x0fff)|0x4000, mt_rand(0,0x3fff)|0x8000,
        mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff));
}

function get_current_admin_id() {
    return $_SESSION['admin_id'] ?? ($_GET['admin_id'] ?? ($_POST['admin_id'] ?? 'system'));
}

function validateRequired($inp, $fields) {
    $missing = array_filter($fields, fn($f) => empty($inp[$f]));
    if ($missing) throw new Exception("Missing: " . implode(', ', $missing));
    return $inp;
}

function queueEmail($pdo, $aid, $to, $name, $subj, $body) {
    $st = $pdo->prepare("INSERT INTO email_queue (id,admin_id,to_email,to_name,subject,body,status) VALUES (?,?,?,?,?,?,'queued')");
    $st->execute([uuid(), $aid, $to, $name, $subj, $body]);
    return true;
}

function generateInvoiceNumber($pdo, $adminId) {
    try {
        $pdo->prepare("INSERT INTO invoice_counter (admin_id, current_number, prefix) VALUES (?, 1, 'INV') ON DUPLICATE KEY UPDATE current_number = current_number + 1")->execute([$adminId]);
        $row = $pdo->prepare("SELECT current_number FROM invoice_counter WHERE admin_id = ?")->fetch();
        return 'INV-' . date('Ymd') . '-' . str_pad($row['current_number'], 4, '0', STR_PAD_LEFT);
    } catch (Exception $e) { return 'INV-' . date('Ymd') . '-' . strtoupper(substr(uuid(), 0, 6)); }
}

function generateMeetingId($pdo, $adminId) {
    $row = $pdo->prepare("SELECT COUNT(*) as c FROM meeting_records WHERE admin_id = ?")->fetch();
    return 'meet-' . date('ymd') . '-' . str_pad($row['c'] + 1, 4, '0', STR_PAD_LEFT);
}

function jitsiUrl($id, $mod = false) {
    return "https://meet.jit.si/{$id}#" . ($mod ? 'moderator' : 'participant') . "=true";
}

function sendWhatsApp($to, $msg, $adminId, $pdo) {
    $int = $pdo->prepare("SELECT config FROM integrations WHERE admin_id = ? AND provider = 'whatsapp' AND is_active = 1 LIMIT 1")->fetch();
    if (!$int) return false;
    $cfg = json_decode($int['config'], true) ?: [];
    $token = $cfg['access_token'] ?? '';
    $phoneId = $cfg['phone_number_id'] ?? '';
    if (!$token || !$phoneId) return false;
    $ch = curl_init("https://graph.facebook.com/v18.0/{$phoneId}/messages");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode(['messaging_product'=>'whatsapp','to'=>preg_replace('/[^0-9]/','',$to),'type'=>'text','text'=>['body'=>$msg]]),
        CURLOPT_HTTPHEADER => ["Authorization: Bearer $token","Content-Type: application/json"],
        CURLOPT_TIMEOUT => 10,
    ]);
    $r = curl_exec($ch); curl_close($ch);
    return $r !== false;
}

function sendSMS($adminId, $to, $msg, $pdo) {
    $int = $pdo->prepare("SELECT config FROM integrations WHERE admin_id = ? AND provider = 'twilio' AND is_active = 1 LIMIT 1")->fetch();
    if (!$int) return false;
    $cfg = json_decode($int['config'], true) ?: [];
    $ch = curl_init("https://api.twilio.com/2010-04-01/Accounts/{$cfg['account_sid']}/Messages.json");
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_POST=>true, CURLOPT_POSTFIELDS=>http_build_query(['From'=>$cfg['from_number'],'To'=>preg_replace('/[^0-9]/','',$to),'Body'=>$msg]), CURLOPT_USERPWD=>"{$cfg['account_sid']}:{$cfg['api_key']}", CURLOPT_TIMEOUT=>10]);
    curl_exec($ch); curl_close($ch);
    return true;
}

function queueNotification($pdo, $adminId, $event, $bookingId, $data = []) {
    $tpls = $pdo->prepare("SELECT * FROM notification_templates WHERE admin_id = ? AND event_type = ? AND is_active = 1")->execute([$adminId, $event])->fetchAll();
    foreach ($tpls as $tpl) {
        $body = $tpl['body']; $subj = $tpl['subject'];
        foreach ($data as $k=>$v) { $body = str_replace("{{$k}}", $v, $body); $subj = str_replace("{{$k}}", $v, $subj); }
        $hid = uuid();
        $pdo->prepare("INSERT INTO notification_history (id,admin_id,template_id,booking_id,channel,recipient,subject,body,status) VALUES (?,?,?,?,?,?,?,?,'pending')")
            ->execute([$hid, $adminId, $tpl['id'], $bookingId, $tpl['channel'], $data['email'] ?? '', $subj, $body]);
        if ($tpl['channel'] === 'email') queueEmail($pdo, $adminId, $data['email'] ?? '', $data['name'] ?? '', $subj, $body);
        elseif ($tpl['channel'] === 'whatsapp') {
            $pdo->prepare("INSERT INTO wa_queue (id,admin_id,to_number,message,booking_id,status) VALUES (?,?,?,?,'queued')")
                ->execute([uuid(), $adminId, $data['phone'] ?? '', $body, $bookingId]);
        }
    }
    return true;
}

function checkChatRules($sessionId, $msg, $adminId, $pdo) {
    $rules = $pdo->prepare("SELECT * FROM chat_rules WHERE admin_id = ? AND is_active = 1 ORDER BY sort_order")->execute([$adminId])->fetchAll();
    $m = strtolower($msg);
    foreach ($rules as $r) {
        if ($r['trigger_type'] === 'keyword' && str_contains($m, strtolower($r['trigger_value'] ?? ''))) return $r['response'];
        if ($r['trigger_type'] === 'greeting') {
            $g = ['hi','hello','hey','good morning','good afternoon','good evening'];
            if (in_array($m, $g) || in_array(explode(' ', $m)[0], $g)) return $r['response'];
        }
    }
    return null;
}

function detectDevice($ua) {
    if (stripos($ua, 'mobile') !== false) return 'mobile';
    if (stripos($ua, 'tablet') !== false) return 'tablet';
    return 'desktop';
}
