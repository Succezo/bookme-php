<?php
/**
 * India Post Courier Integration
 * Docs: https://www.indiapost.gov.in/VAS/Pages/delhiverytracking.aspx
 * Uses India Post official tracking API
 */
class IndiaPostGateway
{
    private $apiKey;
    private $baseUrl = 'https://weblanding.cept.gov.in/';

    public function __construct($apiKey = '')
    {
        $this->apiKey = $apiKey;
    }

    public function createShipment($order)
    {
        $payload = [
            'consigner' => [
                'name' => $order['pickup_name'] ?? 'Warehouse',
                'address' => $order['pickup_address'] ?? '',
                'pincode' => preg_replace('/[^0-9]/', '', $order['pickup_pincode'] ?? '400001'),
                'phone' => preg_replace('/[^0-9]/', '', $order['pickup_phone'] ?? ''),
                'email' => $order['pickup_email'] ?? ''
            ],
            'consignee' => [
                'name' => $order['customer_name'],
                'address' => $order['address'],
                'pincode' => preg_replace('/[^0-9]/', '', $order['pincode']),
                'phone' => preg_replace('/[^0-9]/', '', $order['phone']),
                'email' => $order['email'] ?? ''
            ],
            'article' => [
                'type' => $order['article_type'] ?? 'PARCEL',
                'weight' => $order['weight'] ?? 0.5,
                'declared_value' => $order['declared_value'] ?? 0,
                'content' => $order['content'] ?? 'General Items'
            ],
            'cod_amount' => $order['cod_amount'] ?? 0,
            'insurance' => $order['insurance'] ?? 0
        ];

        $response = $this->apiCall('/create_booking', $payload);

        if (isset($response['booking_id'])) {
            return [
                'success' => true,
                'booking_id' => $response['booking_id'],
                'article_number' => $response['article_number'],
                'tracking_id' => $response['article_number'],
                'status' => 'created',
                'carrier' => 'India Post',
                'tracking_url' => 'https://www.indiapost.gov.in/_layouts/15/dop.portal.tracking/trackconsignment.aspx?consignmentno=' . $response['article_number'],
                'estimated_delivery' => $response['expected_delivery'] ?? ''
            ];
        }

        return ['success' => false, 'error' => $response['error'] ?? 'Unknown error'];
    }

    public function getTracking($articleNumber)
    {
        $response = $this->apiCall('/track', ['article_number' => $articleNumber]);

        $events = [];
        if (isset($response['events'])) {
            foreach ($response['events'] as $event) {
                $events[] = [
                    'datetime' => $event['date'] . ' ' . ($event['time'] ?? ''),
                    'location' => $event['office'] ?? '',
                    'status' => $event['status'] ?? '',
                    'description' => $event['remarks'] ?? ''
                ];
            }
        }

        return [
            'tracking_id' => $articleNumber,
            'carrier' => 'India Post',
            'status' => $response['status'] ?? 'in_transit',
            'estimated_delivery' => $response['expected_delivery'] ?? '',
            'events' => $events,
            'tracking_url' => 'https://www.indiapost.gov.in/_layouts/15/dop.portal.tracking/trackconsignment.aspx?consignmentno=' . $articleNumber
        ];
    }

    public function getPincodes()
    {
        return $this->apiCall('/pincodes', ['limit' => 1000]);
    }

    private function apiCall($endpoint, $data = [])
    {
        $url = $this->baseUrl . $endpoint;

        if ($this->apiKey) {
            $data['api_key'] = $this->apiKey;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json']
        ]);

        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
    }
}
