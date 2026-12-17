<?php
/**
 * PhonePe Gateway
 * Docs: https://developer.phonepe.com/
 */
class PhonePeGateway
{
    private $clientId;
    private $clientVersion;
    private $clientSecret;
    private $env; // 'sandbox' or 'production'
    private $baseUrl;

    public function __construct($clientId, $clientVersion, $clientSecret, $env = 'sandbox')
    {
        $this->clientId = $clientId;
        $this->clientVersion = $clientVersion;
        $this->clientSecret = $clientSecret;
        $this->env = $env;
        $this->baseUrl = $env === 'production'
            ? 'https://api.phonepe.com/apis/hermes'
            : 'https://api-preprod.phonepe.com/apis/hermes';
    }

    public function createPaymentLink($amount, $userId, $customerPhone = '', $customerName = '', $invoiceId = '')
    {
        $payload = [
            'merchantId' => $this->clientId,
            'merchantUserId' => (string)$userId,
            'amount' => (int)($amount * 100),
            'transactionId' => 'txn_' . bin2hex(random_bytes(12)),
            'message' => 'Payment for Invoice ' . $invoiceId,
            'expiresIn' => 1800,
            'redirectUrl' => APP_URL . '/payment/success',
            'redirectMode' => 'POST',
            'notifyUrl' => APP_URL . '/api/payments/webhook/phonepe',
            'paymentInstrument' => [
                'type' => 'PAY_PAGE'
            ]
        ];

        if ($customerPhone) {
            $payload['mobileNumber'] = preg_replace('/[^0-9]/', '', $customerPhone);
        }
        if ($customerName) {
            $payload['name'] = $customerName;
        }

        $response = $this->apiCall('/pg/v1/pay', $payload);

        if ($response['success'] && $response['data']['instrumentResponse']['redirectInfo']['url']) {
            return [
                'success' => true,
                'payment_url' => $response['data']['instrumentResponse']['redirectInfo']['url'],
                'transaction_id' => $response['data']['merchantId']
            ];
        }

        return ['success' => false, 'error' => $response['message'] ?? 'Unknown error'];
    }

    public function checkStatus($transactionId)
    {
        $response = $this->apiCall('/pg/v1/status/' . $this->clientId . '/' . $transactionId);
        return $response;
    }

    public function refund($transactionId, $amount = null, $merchantId = '')
    {
        $payload = [
            'merchantId' => $this->clientId,
            'merchantTransactionId' => $transactionId
        ];
        if ($amount) {
            $payload['amount'] = (int)($amount * 100);
            $payload['id'] = 'refn_' . bin2hex(random_bytes(8));
        }
        $response = $this->apiCall('/pg/v1/refund', $payload);
        return $response;
    }

    public function verifyWebhook($body, $signature)
    {
        $expected = base64_encode(
            hash('sha256', $this->clientSecret . 'pg/v1/notify/' . $body, true)
        );
        return hash_equals($expected, $signature);
    }

    private function apiCall($endpoint, $payload)
    {
        $url = $this->baseUrl . $endpoint;
        $jsonPayload = json_encode(array_merge(['request' => base64_encode(json_encode($payload))], $payload));

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonPayload,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'X-VERIFY: ' . hash('sha256', json_encode($payload) . '/pg/v1/pay' . $this->clientSecret) . '###' . $this->clientVersion
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 400) {
            return ['success' => false, 'message' => 'HTTP ' . $httpCode];
        }

        return json_decode($response, true);
    }
}
