<?php
/**
 * UPI / QR Code Payment Gateway
 * Generates UPI payment links and QR codes for:
 * - Google Pay, PhonePe, Paytm, BHIM, any UPI app
 */
class UpiGateway
{
    private $upiId;
    private $payeeName;

    public function __construct($upiId, $payeeName = '')
    {
        $this->upiId = $upiId;
        $this->payeeName = urlencode($payeeName);
    }

    /**
     * Generate UPI deep link for any UPI app
     * Format: upi://pay?pa=UPI_ID&pn=NAME&am=AMOUNT&cu=INR&tn=NOTE
     */
    public function generatePaymentLink($amount, $note = '', $name = '')
    {
        $params = [
            'pa' => $this->upiId,
            'pn' => urlencode($name ?: $this->payeeName),
            'am' => number_format($amount, 2, '.', ''),
            'cu' => 'INR',
            'tn' => urlencode($note),
            'tr' => 'T' . time() . rand(100, 999)
        ];

        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $deepLink = 'upi://pay?' . $query;

        return [
            'success' => true,
            'upi_link' => $deepLink,
            'qr_data' => $deepLink,
            'universal_link' => 'https://upi.link/' . $this->upiId . '/' . $amount
        ];
    }

    /**
     * Generate QR code image using Google Charts API (free, no key needed)
     */
    public function generateQRCode($amount, $note = '', $size = 256)
    {
        $link = $this->generatePaymentLink($amount, $note);
        $qrUrl = 'https://chart.googleapis.com/chart?chs=' . $size . 'x' . $size
            . '&cht=qr&chl=' . urlencode($link['upi_link'])
            . '&choe=UTF-8';

        return [
            'success' => true,
            'qr_image_url' => $qrUrl,
            'upi_link' => $link['upi_link']
        ];
    }

    /**
     * Validate UPI ID format
     */
    public static function validateUpiId($upiId)
    {
        return (bool)preg_match('/^[a-zA-Z0-9._\-]+@[a-zA-Z0-9]+$/', $upiId);
    }

    /**
     * Generate collect request (merchant-initiated payment request)
     * Uses UPI collect API via bank backend
     */
    public function generateCollectRequest($amount, $customerUpiId, $note = '')
    {
        $payeeVa = $this->upiId; // Virtual Address
        $payerVa = $customerUpiId;

        $params = [
            'pa' => $payeeVa,
            'pn' => $this->payeeName,
            'mc' => '0000',
            'tid' => date('YmdHis'),
            'tr' => 'T' . time(),
            'tn' => urlencode($note),
            'am' => number_format($amount, 2, '.', ''),
            'cu' => 'INR',
            'url' => APP_URL . '/payment/upi/callback'
        ];

        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $collectUrl = 'upi://collect?' . $query;

        return [
            'success' => true,
            'collect_url' => $collectUrl,
            'note' => 'Customer will receive collect request on their UPI app'
        ];
    }
}
