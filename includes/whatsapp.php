<?php
/**
 * BookMe — WhatsApp Integration
 * Supports UltraMsg, Meta Cloud API, and Twilio.
 */

class WhatsApp {
    private $settings;

    public function __construct($settings = []) {
        $this->settings = is_array($settings) ? $settings : [];
    }

    public function send($to, $message, $template = null) {
        if (strlen(preg_replace("/[^0-9]/", "", $to)) < 7) return ["success" => false, "error" => "Invalid phone number"];
        if (strlen(trim($message)) > 4096) $message = substr(trim($message), 0, 4096);

        $provider = $this->settings["wa_provider"] ?? "";
        switch ($provider) {
            case "ultramsg": return $this->sendUltraMsg($to, $message);
            case "meta": return $this->sendMeta($to, $message, $template);
            case "twilio": return $this->sendTwilio($to, $message);
            default: return ["success" => false, "error" => "No WhatsApp provider configured"];
        }
    }

    private function sendUltraMsg($to, $message) {
        $s = $this->settings;
        $instance = preg_replace("/[^A-Za-z0-9_-]/", "", $s["wa_ultramsg_instance"] ?? "");
        $token = $s["wa_ultramsg_token"] ?? "";
        if (!$instance || !$token) return ["success" => false, "error" => "UltraMsg not configured"];

        $url = "https://api.ultramsg.com/" . urlencode($instance) . "/messages/chat";
        $payload = http_build_query(["to" => preg_replace("/[^0-9]/", "", $to), "body" => $message, "priority" => "1"]);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ["Authorization: Bearer " . $token, "Content-Type: application/x-www-form-urlencoded"]
        ]);
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($code >= 200 && $code < 300) ? ["success" => true, "response" => json_decode($response, true)] : ["success" => false, "error" => "HTTP " . $code . ": " . $response];
    }

    private function sendMeta($to, $message, $template) {
        $s = $this->settings;
        $phoneId = preg_replace("/[^0-9]/", "", $s["wa_phone_id"] ?? "");
        $token = $s["wa_meta_token"] ?? "";
        $version = preg_replace("/[^0-9.]/", "", $s["wa_meta_version"] ?? "v18.0");
        $templateName = preg_replace("/[^a-zA-Z0-9_]/", "", $template ?? $s["wa_meta_template"] ?? "");
        if (!$phoneId || !$token) return ["success" => false, "error" => "Meta WhatsApp not configured"];

        $url = "https://graph.facebook.com/" . urlencode($version) . "/" . urlencode($phoneId) . "/messages";
        $body = ["messaging_product" => "whatsapp", "to" => preg_replace("/[^0-9]/", "", $to)];
        if ($templateName) {
            $body["type"] = "template";
            $body["template"] = ["name" => $templateName, "language" => ["code" => "en_US"]];
            if ($message) $body["template"]["components"] = [["type" => "body", "parameters" => [["type" => "text", "text" => $message]]]];
        } else {
            $body["type"] = "text";
            $body["text"] = ["body" => $message];
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ["Authorization: Bearer " . $token, "Content-Type: application/json"]
        ]);
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode($response, true);
        return ($code >= 200 && $code < 300 && empty($decoded["error"])) ? ["success" => true, "response" => $decoded] : ["success" => false, "error" => "HTTP " . $code . ": " . ($decoded["error"]["message"] ?? $response)];
    }

    private function sendTwilio($to, $message) {
        $s = $this->settings;
        $sid = preg_replace("/[^A-Za-z0-9]/", "", $s["wa_twilio_sid"] ?? "");
        $token = $s["wa_twilio_token"] ?? "";
        $from = preg_replace("/[^0-9+]/", "", $s["wa_twilio_from"] ?? "");
        if (!$sid || !$token || !$from) return ["success" => false, "error" => "Twilio WhatsApp not configured"];
        $url = "https://api.twilio.com/2010-04-01/Accounts/" . urlencode($sid) . "/Messages.json";
        $payload = ["To" => "whatsapp:" . preg_replace("/[^0-9]/", "", $to), "From" => "whatsapp:" . $from, "Body" => $message];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERPWD => $sid . ":" . $token
        ]);
        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($code >= 200 && $code < 300) ? ["success" => true, "response" => json_decode($response, true)] : ["success" => false, "error" => "HTTP " . $code . ": " . $response];
    }

    public function verifyWebhook($mode, $token, $verifyToken) {
        if (!hash_equals($verifyToken, $this->settings["wa_verify_token"] ?? "")) return false;
        return $mode === "subscribe";
    }
}
