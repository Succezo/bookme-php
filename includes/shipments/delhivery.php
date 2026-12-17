<?php
/**
 * Delhivery Courier Integration
 * Docs: https://docs.delhivery.com/
 */
class DelhiveryGateway
{
    private $apiKey;
    private $env; // 'production' or 'testing'
    private $baseUrl;

    public function __construct($apiKey, $env = 'testing')
    {
        $this->apiKey = $apiKey;
        $this->env = $env;
        $this->baseUrl = $env === 'production'
            ? 'https://track.delhivery.com'
            : 'https://track.delhivery.com';
    }

    public function createShipment($order)
    {
        $payload = [
            'shipments' => [[
                'name' => $order['customer_name'] ?? '',
                'add' => $order['address'] ?? '',
                'pin' => $order['pincode'] ?? '',
                'city' => $order['city'] ?? '',
                'state' => $order['state'] ?? '',
                'country' => $order['country'] ?? 'India',
                'phone' => preg_replace('/[^0-9]/', '', $order['phone'] ?? ''),
                'order' => $order['order_id'] ?? bin2hex(random_bytes(8)),
                'payment_mode' => 'PREPAID',
                'cod_amount' => $order['cod_amount'] ?? 0,
                'client' => $order['seller_invoice'] ?? '',
                'return_pin' => $order['return_pincode'] ?? '',
                'return_city' => $order['return_city'] ?? '',
                'return_state' => $order['return_state'] ?? '',
                'return_country' => 'India',
                'return_add' => $order['return_address'] ?? '',
                'weight' => $order['weight'] ?? 0.5,
                'length' => $order['length'] ?? 10,
                'breadth' => $order['breadth'] ?? 10,
                'height' => $order['height'] ?? 10,
                'waybill' => ''
            ]],
            'pickup_location' => [
                'name' => $order['pickup_name'] ?? 'Warehouse',
                'add' => $order['pickup_address'] ?? '',
                'city' => $order['pickup_city'] ?? 'Mumbai',
                'pin' => $order['pickup_pincode'] ?? '400001',
                'country' => 'India',
                'phone' => preg_replace('/[^0-9]/', '', $order['pickup_phone'] ?? '')
            ]
        ];

        $response = $this->request('POST', '/api/cmu/create.json', $payload);
        return $this->formatShipmentResponse($response);
    }

    public function getTracking($waybill)
    {
        $response = $this->request('GET', '/api/v1/packages/json/?waybill=' . $waybill . '&token=' . $this->apiKey);
        return $response;
    }

    public function cancelShipment($waybill)
    {
        return $this->request('POST', '/api/v1/cancel/pickup', [
            'waybill' => $waybill
        ]);
    }

    public function getPincodes($pincode)
    {
        $response = $this->request('GET', '/api/v1/find/using/pincode?code=' . $pincode);
        return $response;
    }

    public function createReturn($waybill, $reason = '')
    {
        return $this->request('POST', '/api/p/edit.json', [
            'waybill' => $waybill,
            'data' => [
                'return' => 1,
                'return_note' => $reason ?: 'Return requested'
            ]
        ]);
    }

    private function formatShipmentResponse($response)
    {
        $result = ['success' => false];

        if (isset($response['shipments']) && count($response['shipments']) > 0) {
            $s = $response['shipments'][0];
            $result = [
                'success' => true,
                'awb_number' => $s['waybill'] ?? '',
                'ref_number' => $s['reference_no'] ?? '',
                'status' => $s['status'] ?? 'created',
                'carrier' => 'Delhivery',
                'tracking_url' => 'https://track.delhivery.com/p/' . ($s['waybill'] ?? ''),
                'estimated_delivery' => $s['etd'] ?? '',
                'cod_enabled' => ($s['cod_amount'] ?? 0) > 0
            ];
        } elseif (isset($response['rmk'])) {
            $result['error'] = $response['rmk'];
        }

        return $result;
    }

    private function request($method, $path, $data = [])
    {
        $url = $this->baseUrl . $path;
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Token ' . $this->apiKey
            ]
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }
}
