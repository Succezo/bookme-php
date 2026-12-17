<?php
require_once __DIR__ . '/sms.php';

/**
 * Global SMS sender function
 */
function send_sms($phone, $message, $adminId = '')
{
    return SmsProvider::send_sms($phone, $message, $adminId);
}

/**
 * Send notification (auto-detects channel)
 */
function send_notification($adminId, $phone, $message, $email = null, $subject = null)
{
    $result = ['sms' => null, 'email' => null];

    if ($phone) {
        $result['sms'] = send_sms($phone, $message, $adminId);
    }

    if ($email && $subject) {
        $result['email'] = send_email_with_admin($adminId, $email, $subject, '', [], $message);
    }

    return $result;
}
