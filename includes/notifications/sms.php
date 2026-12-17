<?php
/**
 * Indian SMS Provider Integration
 * Supports: MSG91, TextLocal, Twilio, Vonage (Nexmo)
 */
class SmsProvider
{
    private $provider;
    private $apiKey;
    private $apiSecret;
    private $senderId;
    private $baseUrl;

    public function __construct($provider, $apiKey, $apiSecret, $senderId = '')
    {
        $this->provider = $provider;
        $this->apiKey = $apiKey;
        $this->apiSecret = $apiSecret;
        $this->senderId = $senderId;

        switch ($provider) {
            case 'msg91':
                $this->baseUrl = 'https://api.msg91.com/api/v5/flow';
                break;
            case 'textlocal':
                $this->baseUrl = 'https://api.textlocal.in/send/';
                break;
            case 'twilio':
                $this->baseUrl = 'https://api.twilio.com/2010-04-01';
                break;
            case 'vonage':
                $this->baseUrl = 'https://rest.nexmo.com/sms/json';
                break;
        }
    }

    public function send($phone, $message, $templateId = null, $variables = [])
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        if (strlen($phone) === 10) $phone = '91' . $phone;

        switch ($this->provider) {
            case 'msg91': return $this->sendMsg91($phone, $message, $templateId, $variables);
            case 'textlocal': return $this->sendTextLocal($phone, $message);
            case 'twilio': return $this->sendTwilio($phone, $message);
            case 'vonage': return $this->sendVonage($phone, $message);
            default: return ['success' => true, 'note' => 'Logged only, no SMS provider configured'];
        }
    }

    // ─── MSG91 ───
    private function sendMsg91($phone, $message, $templateId, $variables)
    {
        if ($templateId) {
            $payload = json_encode([
                'template_id' => $templateId,
                'recipients' => [[
                    'mobiles' => $phone,
                    'var' => $variables
                ]]
            ]);
            $url = 'https://api.msg91.com/api/v5/flow/' . $templateId . '?authkey=' . $this->apiKey;
        } else {
            $payload = json_encode([
                'sender' => substr($this->senderId ?: 'MSGIND', 0, 6),
                'route' => '4',
                'country' => '91',
                'sms' => [[
                    'message' => $message,
                    'to' => [$phone]
                ]]
            ]);
            $url = 'https://api.msg91.com/api/v5/flow/send?authkey=' . $this->apiKey;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    // ─── TextLocal ───
    private function sendTextLocal($phone, $message)
    {
        $payload = http_build_query([
            'apikey' => $this->apiKey,
            'numbers' => $phone,
            'sender' => substr($this->senderId ?: 'TXTMSG', 0, 6),
            'message' => $message
        ]);
        $ch = curl_init('https://api.textlocal.in/send/');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    // ─── Twilio ───
    private function sendTwilio($phone, $message)
    {
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . $this->apiKey . '/Messages.json';
        $payload = http_build_query([
            'From' => $this->senderId,
            'To' => 'whatsapp:' . $phone,
            'Body' => $message
        ]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_USERPWD => $this->apiKey . ':' . $this->apiSecret, CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    // ─── Vonage ───
    private function sendVonage($phone, $message)
    {
        $payload = http_build_query([
            'api_key' => $this->apiKey,
            'api_secret' => $this->apiSecret,
            'to' => $phone,
            'from' => substr($this->senderId ?: 'BOOKME', 0, 11),
            'text' => $message
        ]);
        $ch = curl_init('https://rest.nexmo.com/sms/json');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload]);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    public static function send_sms($phone, $message, $adminId)
    {
        $provider = get_admin_settings($adminId)['sms_provider'] ?? '';
        $apiKey = get_admin_settings($adminId)['sms_api_key'] ?? '';
        $apiSecret = get_admin_settings($adminId)['sms_api_secret'] ?? '';
        $senderId = get_admin_settings($adminId)['sms_sender_id'] ?? '';

        if (!$provider || !$apiKey) return ['success' => false, 'note' => 'SMS provider not configured'];

        $sms = new SmsProvider($provider, $apiKey, $apiSecret, $senderId);
        return $sms->send($phone, $message);
    }
}
