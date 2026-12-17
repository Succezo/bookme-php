<?php
/**
 * Blue Dart Courier Integration
 * Docs: https://bluedart.com/developers/
 */
class BlueDartGateway
{
    private $apiKey;
    private $licenseKey;
    private $loginId;
    private $env;
    private $baseUrl;

    public function __construct($apiKey, $licenseKey, $loginId, $env = 'testing')
    {
        $this->apiKey = $apiKey;
        $this->licenseKey = $licenseKey;
        $this->loginId = $loginId;
        $this->env = $env;
        $this->baseUrl = $env === 'production'
            ? 'https://netconnect.bluedart.com/ver1.13'
            : 'https://netconnect.bluedart.com/ver1.13';
    }

    public function createShipment($order)
    {
        $xml = '<?xml version="1.0"?>
<printeLebel>
    <consignee>
        <consigneeName>' . htmlspecialchars($order['customer_name']) . '</consigneeName>
        <address1>' . htmlspecialchars($order['address']) . '</address1>
        <address2>' . htmlspecialchars($order['address2'] ?? '') . '</address2>
        <address3>' . htmlspecialchars($order['landmark'] ?? '') . '</address3>
        <pincode>' . preg_replace('/[^0-9]/', '', $order['pincode']) . '</pincode>
        <city>' . htmlspecialchars($order['city']) . '</city>
        <state>' . htmlspecialchars($order['state']) . '</state>
        <country>India</country>
        <telephone>' . preg_replace('/[^0-9]/', '', $order['phone']) . '</telephone>
        <mobile>' . preg_replace('/[^0-9]/', '', $order['phone']) . '</mobile>
        <email>' . htmlspecialchars($order['email'] ?? '') . '</email>
        <gstin>' . htmlspecialchars($order['gstin'] ?? '') . '</gstin>
    </consignee>
    <shipper>
        <shipperName>' . htmlspecialchars($order['pickup_name'] ?? 'Warehouse') . '</shipperName>
        <address1>' . htmlspecialchars($order['pickup_address'] ?? '') . '</address1>
        <pincode>' . preg_replace('/[^0-9]/', '', $order['pickup_pincode'] ?? '400001') . '</pincode>
        <city>' . htmlspecialchars($order['pickup_city'] ?? 'Mumbai') . '</city>
        <state>' . htmlspecialchars($order['pickup_state'] ?? 'Maharashtra') . '</state>
        <telephone>' . preg_replace('/[^0-9]/', '', $order['pickup_phone'] ?? '') . '</telephone>
    </shipper>
    <services>
        <productCode>D</productCode>
        <productType>' . ($order['product_type'] ?? 'Documents') . '</productType>
        <invoiceValue>' . ($order['invoice_value'] ?? 0) . '</invoiceValue>
        <pieces>' . ($order['pieces'] ?? 1) . '</pieces>
        <actualWeight>' . ($order['weight'] ?? 0.5) . '</actualWeight>
        <collectValue>' . ($order['collect_value'] ?? 0) . '</collectValue>
        <declaredValue>' . ($order['declared_value'] ?? 0) . '</declaredValue>
    </services>
</printeLebel>';

        $response = $this->apiCall('/waybill/generate', [
            'xml' => $xml,
            'profile' => $this->loginId
        ]);

        return $this->formatResponse($response);
    }

    public function getTracking($awbNumber)
    {
        $response = $this->apiCall('/Tracking/TrackConsignment', [
            'awb' => $awbNumber
        ]);
        return $response;
    }

    public function cancelShipment($awbNumber)
    {
        return $this->apiCall('/Consignment/CancelConsignment', [
            'awb' => $awbNumber
        ]);
    }

    public function checkServiceability($origin, $destination)
    {
        return $this->apiCall('/Consignment/ServicesAvailability', [
            'origin' => $origin,
            'destination' => $destination,
            'profile' => $this->loginId
        ]);
    }

    private function apiCall($endpoint, $params = [])
    {
        $params['licenceKey'] = $this->licenseKey;
        $params['api'] = $this->apiKey;
        $params['awb'] = $params['awb'] ?? '';

        $url = $this->baseUrl . $endpoint;
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $params,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded']
        ]);

        $response = curl_exec($ch);
        curl_close($ch);

        if ($response) {
            $xml = simplexml_load_string($response);
            return json_decode(json_encode($xml), true);
        }

        return ['error' => 'No response'];
    }

    private function formatResponse($response)
    {
        $result = ['success' => false, 'carrier' => 'BlueDart'];

        if (isset($response['AWBNo'])) {
            $result = array_merge($result, [
                'success' => true,
                'awb_number' => (string)$response['AWBNo'],
                'ref_number' => (string)($response['ReferenceNo'] ?? ''),
                'status' => 'created',
                'tracking_url' => 'https://bluedart.com/tracking/' . $response['AWBNo']
            ]);
        }

        return $result;
    }
}
