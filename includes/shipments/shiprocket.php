<?php
/**
 * Shiprocket Integration
 * Docs: https://docs.shiprocket.in/
 */
class ShiprocketGateway
{
    private $email;
    private $password;
    private $baseUrl = 'https://apiv2.shiprocket.in/v1/external';
    private $token = null;

    public function __construct($email, $password)
    {
        $this->email = $email;
        $this->password = $password;
    }

    private function authenticate()
    {
        $ch = curl_init($this->baseUrl . '/auth/login');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode([
                'email' => $this->email,
                'password' => $this->password
            ]),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json']
        ]);

        $response = curl_exec($ch);
        curl_close($ch);
        $data = json_decode($response, true);

        if (isset($data['token'])) {
            $this->token = $data['token'];
            return true;
        }
        return false;
    }

    private function request($endpoint, $method = 'GET', $data = [])
    {
        if (!$this->token && !$this->authenticate()) {
            return ['success' => false, 'error' => 'Authentication failed'];
        }

        $url = $this->baseUrl . $endpoint;
        $ch = curl_init($url);

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->token
        ];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode === 401) {
            $this->token = null;
            return $this->request($endpoint, $method, $data);
        }

        return json_decode($response, true);
    }

    public function createOrder($order)
    {
        $shipmentData = [
            'order_id' => $order['order_id'],
            'order_date' => date('Y-m-d H:i:s'),
            'billing_customer_name' => $order['customer_name'],
            'billing_last_name' => '',
            'billing_address' => $order['address'],
            'billing_city' => $order['city'],
            'billing_pincode' => $order['pincode'],
            'billing_state' => $order['state'],
            'billing_country' => 'India',
            'billing_email' => $order['email'] ?? '',
            'billing_phone' => preg_replace('/[^0-9]/', '', $order['phone']),
            'shipping_is_billing' => true,
            'order_items' => $order['items'] ?? [],
            'payment_method' => $order['payment_method'] ?? 'PREPAID',
            'sub_total' => $order['subtotal'],
            'length' => $order['length'] ?? 10,
            'breadth' => $order['breadth'] ?? 10,
            'height' => $order['height'] ?? 10,
            'weight' => $order['weight'] ?? 0.5,
            'pickup_location' => $order['pickup_code'] ?? 'Primary'
        ];

        $response = $this->request('/orders/create/adhoc', 'POST', $shipmentData);

        if (isset($response['order_id']) || isset($response['shipment_id'])) {
            return [
                'success' => true,
                'shipment_id' => $response['shipment_id'] ?? '',
                'awb_number' => $response['awb_code'] ?? '',
                'status' => $response['status'] ?? 'created',
                'carrier' => 'Shiprocket',
                'tracking_url' => 'https://shiprocket.co/tracking/' . ($response['awb_code'] ?? '')
            ];
        }

        return ['success' => false, 'error' => $response['message'] ?? 'Unknown error'];
    }

    public function getTracking($shipmentId)
    {
        return $this->request('/courier/track?order_id=' . $shipmentId);
    }

    public function getAwb($shipmentId)
    {
        return $this->request('/orders/printAwb?ids=' . $shipmentId);
    }

    public function cancelOrder($shipmentId)
    {
        return $this->request('/orders/cancel', 'POST', [
            'ids' => [$shipmentId]
        ]);
    }

    public function getCouriers($deliveryPincode, $pickupPincode)
    {
        return $this->request('/couriers/serviceability?pincode=' . $deliveryPincode . '&pincode=' . $pickupPincode);
    }

    public function getPickupLocations()
    {
        return $this->request('/settings/company/pickup');
    }

    public function addPickupLocation($location)
    {
        return $this->request('/settings/company/pickup', 'POST', $location);
    }
}
