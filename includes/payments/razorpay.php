<?php
/**
 * Razorpay Gateway
 * Docs: https://razorpay.com/docs/
 */
class RazorpayGateway
{
    private $keyId;
    private $keySecret;
    private $baseUrl;

    public function __construct($keyId, $keySecret, $baseUrl = 'https://api.razorpay.com/v1')
    {
        $this->keyId = $keyId;
        $this->keySecret = $keySecret;
        $this->baseUrl = $baseUrl;
    }

    public function createOrder($amount, $currency = 'INR', $receipt = '', $notes = [])
    {
        $payload = [
            'amount' => (int)($amount * 100),
            'currency' => $currency,
            'receipt' => $receipt ?: 'ord_' . bin2hex(random_bytes(8)),
            'payment_capture' => 1,
            'notes' => $notes
        ];
        return $this->request('POST', '/orders', $payload);
    }

    public function capturePayment($paymentId, $amount)
    {
        return $this->request('POST', '/payments/' . $paymentId . '/capture', [
            'amount' => (int)($amount * 100),
            'currency' => 'INR'
        ]);
    }

    public function refundPayment($paymentId, $amount = null)
    {
        $payload = $amount ? ['amount' => (int)($amount * 100)] : [];
        return $this->request('POST', '/payments/' . $paymentId . '/refund', $payload);
    }

    public function verifyWebhook($body, $signature, $webhookSecret)
    {
        $expected = hash_hmac('sha256', $body, $webhookSecret);
        return hash_equals($expected, $signature);
    }

    public function parseWebhook($body)
    {
        return json_decode($body, true);
    }

    public function getPayment($paymentId)
    {
        return $this->request('GET', '/payments/' . $paymentId);
    }

    private function request($method, $path, $data = [])
    {
        $url = $this->baseUrl . $path;
        $ch = curl_init($url);
        $payload = json_encode($data);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode($this->keyId . ':' . $this->keySecret)
            ]
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        }

        $response = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code >= 400) {
            throw new Exception('Razorpay error: ' . $response);
        }

        return json_decode($response, true);
    }
}
