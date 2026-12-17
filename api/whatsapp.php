<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/security_guard.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

$pdo = Database::getConnection();
$res = $pdo->prepare("SELECT key_name, value FROM settings WHERE key_name LIKE 'wa_%'"); $res->execute();
$settings = [];
while ($r = $res->fetch()) $settings[$r['key_name']] = $r['value'];

$token = $settings['wa_token'] ?? '';
$phoneId = $settings['wa_phone_id'] ?? '';

function waSend($to, $message, $template = false) {
    global $token, $phoneId;
    if (!$token || !$phoneId) return ['success' => false, 'error' => 'Not configured'];
    $url = "https://graph.facebook.com/v18.0/$phoneId/messages";
    $data = [
        'messaging_product' => 'whatsapp',
        'to' => preg_replace('/[^0-9]/', '', $to),
        'type' => $template ? 'template' : 'text',
        $template ? 'template' : 'text' => $template ? ['name' => $message, 'language' => ['code' => 'en_US']] : ['body' => ['text' => $message]]
    ];
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $token, 'Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    curl_close($ch);
    return ['success' => true, 'response' => json_decode($res, true)];
}

$action = $_GET['action'] ?? '';
$body = json_decode(file_get_contents('php://input'), true);

try {
    switch ($action) {
case 'send':
            guard_public_booking();
            $phone = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? $_GET['phone'] ?? '');
            $message = substr(sanitize($_POST['message'] ?? ''), 0, 1000);
            if (!$phone || !$message) { json_response(['error' => 'phone and message required'], 400); }
            if (function_exists('check_rate_limit')) check_rate_limit("wa_send:" . ($_SERVER['REMOTE_ADDR'] ?? ''), 10, 60);
            $result = waSend($phone, $message);
            json_response($result);
            break;

        case 'webhook_verify':
            // Meta verification
            $mode = $_GET['hub.mode'] ?? '';
            $token = $_GET['hub.verify_token'] ?? '';
            $challenge = $_GET['hub.challenge'] ?? '';
            if ($mode === 'subscribe' && $token === ($settings['wa_webhook_token'] ?? '')) {
                echo $challenge;
                exit;
            }
            http_response_code(403);
            echo json_encode(['error' => 'Invalid verify token']);
            exit;
            break;
        case 'webhook':
            // Verify webhook via query param
            $webhookToken = $_GET['verify_token'] ?? '';
            if ($webhookToken && $webhookToken !== ($settings['wa_webhook_token'] ?? '')) { http_response_code(403); echo json_encode(['error' => 'Invalid token']); exit; }
            $entry = $body['entry'][0]['changes'][0]['value'] ?? [];
            if ($entry['messages'] ?? false) {
                $msg = $entry['messages'][0];
                $from = $msg['from'];
                $text = $msg['text']['body'] ?? '';
                $flowsFile = __DIR__ . '/../data/chat_flows.json';
                $chatData = json_decode(@file_get_contents($flowsFile), true);
                $flows = $chatData['flows'] ?? [];
                $matchedFlow = null;
                foreach ($flows as $f) {
                    if (stripos($text, $f['trigger'] ?? '') !== false) { $matchedFlow = $f; break; }
                }
                if ($matchedFlow) {
                    foreach ($matchedFlow['steps'] ?? [] as $i => $step) {
                        $responseText = $step['message'] ?? '';
                        if (!empty($step['options'])) {
                            $responseText .= "\nOptions:\n";
                            foreach ($step['options'] as $opt) $responseText .= "- $opt\n";
                        }
                        waSend($from, $responseText);
                        usleep(500000);
                    }
                } else {
                    waSend($from, "Thanks for messaging! How can I help you? Send 'book' for bookings or 'help' for options.");
                }
            }
            echo json_encode(['success' => true]);
            break;
case 'send_template':
            guard_public_booking();
            $phone = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
            $templateIdx = preg_replace('/[^0-9]/', '', $_POST['template'] ?? '1');
            $vars = is_array($_POST['vars'] ?? null) ? array_map('sanitize', $_POST['vars']) : [];
            if (function_exists('check_rate_limit')) check_rate_limit("wa_tpl:" . ($_SERVER['REMOTE_ADDR'] ?? ''), 20, 60);
            $res2 = $pdo->prepare("SELECT key_name, value FROM settings WHERE key_name LIKE 'wa_template_%'"); $res2->execute();
            $templates = [];
            while ($r = $res2->fetch()) $templates[$r['key_name']] = $r['value'];
            $templateBody = $templates["wa_template_$templateIdx"] ?? 'Hello {{name}}!';
            foreach ($vars as $k => $v) $templateBody = str_replace("{{$k}}", sanitize($v), $templateBody);
            $result = waSend($phone, $templateBody, true);
            json_response($result);
            break;
        default:
            echo json_encode(['success' => true, 'endpoints' => ['send', 'webhook', 'send_template']]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
