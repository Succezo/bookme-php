<?php
/**
 * Shipment Manager — unified interface for Indian courier services
 * Supports: Delhivery, Shiprocket, Blue Dart, India Post
 */
class ShipmentManager
{
    private $pdo;
    private $adminId;
    private $couriers = [];

    public function __construct($pdo, $adminId)
    {
        $this->pdo = $pdo;
        $this->adminId = $adminId;
        $this->loadCouriers();
    }

    private function loadCouriers()
    {
        $settings = get_admin_settings($this->adminId);

        // Delhivery
        if (!empty($settings['delhivery_api_key'])) {
            $this->couriers['delhivery'] = new DelhiveryGateway(
                $settings['delhivery_api_key'],
                $settings['delhivery_env'] ?? 'testing'
            );
        }

        // Shiprocket
        if (!empty($settings['shiprocket_email']) && !empty($settings['shiprocket_password'])) {
            $this->couriers['shiprocket'] = new ShiprocketGateway(
                $settings['shiprocket_email'],
                $settings['shiprocket_password']
            );
        }

        // BlueDart
        if (!empty($settings['bluedart_api_key']) && !empty($settings['bluedart_license_key'])) {
            $this->couriers['bluedart'] = new BlueDartGateway(
                $settings['bluedart_api_key'],
                $settings['bluedart_license_key'],
                $settings['bluedart_login_id'] ?? '',
                $settings['bluedart_env'] ?? 'testing'
            );
        }

        // India Post (no auth needed for basic tracking)
        $this->couriers['indiapost'] = new IndiaPostGateway($settings['indiapost_api_key'] ?? '');
    }

    public function getAvailableCouriers()
    {
        return array_keys($this->couriers);
    }

    public function createShipment($courier, $orderData)
    {
        $gw = $this->couriers[$courier] ?? null;
        if (!$gw) return ['success' => false, 'error' => 'Courier not configured'];

        $result = $gw->createShipment($orderData);

        if ($result['success']) {
            // Save shipment to DB
            $this->recordShipment($orderData, $courier, $result);
        }

        return $result;
    }

    public function getTracking($courier, $trackingId)
    {
        $gw = $this->couriers[$courier] ?? null;
        if (!$gw) return ['success' => false, 'error' => 'Courier not configured'];

        $result = $gw->getTracking($trackingId);

        // Save tracking events
        if ($result['success'] ?? false) {
            $this->updateTrackingStatus($trackingId, $result);
        }

        return $result;
    }

    public function checkServiceability($originPincode, $destinationPincode)
    {
        $results = [];

        foreach ($this->couriers as $name => $gw) {
            $serviceable = false;
            $estimate = null;

            if ($name === 'delhivery') {
                $res = $gw->getPincodes($destinationPincode);
                $serviceable = isset($res['delivery_codes']);
            } elseif ($name === 'shiprocket') {
                $res = $gw->getCouriers($destinationPincode, $originPincode);
                $serviceable = isset($res['data']) && count($res['data']) > 0;
            } elseif ($name === 'bluedart') {
                $res = $gw->checkServiceability($originPincode, $destinationPincode);
                $serviceable = isset($res['Serviceable']);
            }

            $results[] = [
                'courier' => $name,
                'serviceable' => $serviceable,
                'estimated_days' => $estimate,
                'is_default' => ($name === 'delhivery')
            ];
        }

        return $results;
    }

    public function cancelShipment($courier, $trackingId)
    {
        $gw = $this->couriers[$courier] ?? null;
        if (!$gw) return ['success' => false, 'error' => 'Courier not configured'];

        $result = $gw->cancelShipment($trackingId);

        if ($result['success'] ?? false) {
            $stmt = $this->pdo->prepare("UPDATE shipments SET status='cancelled', cancelled_at=NOW() WHERE tracking_id=? AND admin_id=?");
            $stmt->execute([$trackingId, $this->adminId]);
        }

        return $result;
    }

    private function recordShipment($orderData, $courier, $result)
    {
        $shipmentId = bin2hex(random_bytes(16));
        $trackingId = $result['awb_number'] ?? $result['article_number'] ?? $result['shipment_id'] ?? '';

        $stmt = $this->pdo->prepare("
            INSERT INTO shipments (id, admin_id, order_id, invoice_id, customer_id, courier, tracking_id,
            awb_number, origin, destination, weight, dimensions, declared_value, cod_amount,
            status, tracking_url, estimated_delivery, created_at)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
        ");

        $stmt->execute([
            $shipmentId,
            $this->adminId,
            $orderData['order_id'] ?? '',
            $orderData['invoice_id'] ?? '',
            $orderData['customer_id'] ?? '',
            $courier,
            $trackingId,
            $result['awb_number'] ?? $result['article_number'] ?? '',
            $orderData['pickup_pincode'] ?? '',
            $orderData['pincode'] ?? '',
            $orderData['weight'] ?? 0.5,
            json_encode([
                'length' => $orderData['length'] ?? 10,
                'breadth' => $orderData['breadth'] ?? 10,
                'height' => $orderData['height'] ?? 10
            ]),
            $orderData['declared_value'] ?? 0,
            $orderData['cod_amount'] ?? 0,
            $result['status'] ?? 'created',
            $result['tracking_url'] ?? '',
            $result['estimated_delivery'] ?? null
        ]);

        $this->addTrackingEvent($shipmentId, 'Shipment created', 'Order placed with ' . ucfirst($courier));
    }

    private function updateTrackingStatus($trackingId, $trackingData)
    {
        $stmt = $this->pdo->prepare("SELECT id, status FROM shipments WHERE tracking_id = ? AND admin_id = ?");
        $stmt->execute([$trackingId, $this->adminId]);
        $shipment = $stmt->fetch();

        if (!$shipment) return;

        $newStatus = $this->mapTrackingStatus($trackingData['status'] ?? '');

        if ($newStatus && $newStatus !== $shipment['status']) {
            $stmt = $this->pdo->prepare("UPDATE shipments SET status = ?, last_tracked_at = NOW() WHERE id = ?");
            $stmt->execute([$newStatus, $shipment['id']]);
        }

        // Update tracking events
        if (isset($trackingData['events']) && is_array($trackingData['events'])) {
            foreach ($trackingData['events'] as $event) {
                $this->addTrackingEvent($shipment['id'], $event['status'] ?? '', $event['description'] ?? '', $event['location'] ?? '', $event['datetime'] ?? '');
            }
        }

        // Notify customer if delivered
        if ($newStatus === 'delivered') {
            $this->notifyDelivery($shipment['id']);
        }
    }

    private function addTrackingEvent($shipmentId, $status, $description, $location = '', $datetime = '')
    {
        if (!$datetime) $datetime = date('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare("
            INSERT INTO shipment_tracking_events (id, shipment_id, status, description, location, event_time)
            VALUES (?,?,?,?,?,?)
        ");
        $stmt->execute([bin2hex(random_bytes(16)), $shipmentId, $status, $description, $location, $datetime]);
    }

    private function notifyDelivery($shipmentId)
    {
        $stmt = $this->pdo->prepare("
            SELECT s.customer_id, s.tracking_id, c.name, c.phone
            FROM shipments s
            LEFT JOIN customers c ON s.customer_id = c.id
            WHERE s.id = ?
        ");
        $stmt->execute([$shipmentId]);
        $data = $stmt->fetch();

        if ($data && $data['phone']) {
            $msg = "Your shipment (AWB: " . $data['tracking_id'] . ") has been delivered!";
            send_sms($data['phone'], $msg, $this->adminId);
        }
    }

    private function mapTrackingStatus($externalStatus)
    {
        $map = [
            'pending' => 'pending',
            'picked' => 'picked',
            'in_transit' => 'in_transit',
            'out_for_delivery' => 'out_for_delivery',
            'delivered' => 'delivered',
            'cancelled' => 'cancelled',
            'returned' => 'returned',
            'failed' => 'failed'
        ];

        $lower = strtolower($externalStatus);
        foreach ($map as $key => $val) {
            if (stripos($lower, $key) !== false) return $val;
        }
        return 'in_transit';
    }
}
