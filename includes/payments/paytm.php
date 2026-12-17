<?php
/**
 * Paytm Gateway
 * Docs: https://developer.paytm.com/
 */
class PaytmGateway
{
    private $merchantId;
    private $merchantKey;
    private $merchantWebsite;
    private $env; // 'sandbox' or 'production'
    private $baseUrl;
    private $callbackUrl;

    public function __construct($merchantId, $merchantKey, $merchantWebsite, $env = 'sandbox')
    {
        $this->merchantId = $merchantId;
        $this->merchantKey = $merchantKey;
        $this->merchantWebsite = $merchantWebsite;
        $this->env = $env;

        if ($env === 'production') {
            $this->baseUrl = 'https://securegw.paytm.in';
        } else {
            $this->baseUrl = 'https://securegw-stage.paytm.in';
        }
        $this->callbackUrl = APP_URL . '/payment/callback/paytm';
    }

    public function initiateTransaction($orderId, $amount, $customer)
    {
        $payload = [
            'body' => [
                'requestType' => 'Payment',
                'mid' => $this->merchantId,
                'websiteName' => $this->merchantWebsite,
                'orderId' => $orderId,
                'callbackUrl' => $this->callbackUrl,
                'txnAmount' => [
                    'value' => number_format($amount, 2, '.', ''),
                    'currency' => 'INR'
                ],
                'userInfo' => [
                    'custId' => $customer['id'],
                    'mobile' => preg_replace('/[^0-9]/', '', $customer['phone'] ?? ''),
                    'email' => $customer['email'] ?? ''
                ]
            ]
        ];

        $checksum = $this->generateChecksum($payload['body']);
        $payload['head'] = ['signature' => $checksum];

        $ch = curl_init($this->baseUrl . '/theia/api/v1/initiateTransaction?mid=' . $this->merchantId . '&orderId=' . $orderId);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json']
        ]);

        $response = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($response, true);

        if (isset($data['body']['resultInfo']['resultCode']) && $data['body']['resultInfo']['resultCode'] === '0000') {
            return [
                'success' => true,
                'txn_token' => $data['body']['txnToken'],
                'order_id' => $orderId
            ];
        }

        return ['success' => false, 'error' => $data['body']['resultInfo']['resultMsg'] ?? 'Initiation failed'];
    }

    public function verifyChecksum($response, $receivedChecksum)
    {
        $calculated = $this->generateChecksum($response);
        return hash_equals($calculated, $receivedChecksum);
    }

    public function checkStatus($orderId)
    {
        $payload = [
            'body' => [
                'requestType' => 'CheckStatus',
                'mid' => $this->merchantId,
                'orderId' => $orderId
            ]
        ];
        $checksum = $this->generateChecksum($payload['body']);
        $payload['head'] = ['signature' => $checksum];

        $ch = curl_init($this->baseUrl . '/v3/order/status');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json']
        ]);

        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    public function initiateRefund($orderId, $transactionId, $refundAmount, $refundId)
    {
        $payload = [
            'body' => [
                'requestType' => 'REFUND',
                'mid' => $this->merchantId,
                'orderId' => $orderId,
                'txnType' => 'REFUND',
                'txnId' => $transactionId,
                'refId' => $refundId,
                'refundAmount' => number_format($refundAmount, 2, '.', '')
            ]
        ];
        $checksum = $this->generateChecksum($payload['body']);
        $payload['head'] = ['signature' => $checksum];

        $ch = curl_init($this->baseUrl . '/v3/refund');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json']
        ]);

        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }

    private function generateChecksum($data)
    {
        $checksum = '';
        ksort($data);
        $plainText = '';
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $plainText .= $key . '|' . $this->generateChecksum($value) . '|';
            } else {
                $plainText .= $key . '|' . $value . '|';
            }
        }
        return hash_hmac('sha256', $plainText, $this->merchantKey);
    }
}
