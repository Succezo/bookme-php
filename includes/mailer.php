<?php
/**
 * BookMe — SMTP Email Sender
 * Works on shared hosting with simple SMTP authentication.
 * Falls back to PHP mail() if no SMTP configured.
 */

class Mailer {
    private $host, $port, $user, $pass, $secure, $fromEmail, $fromName;

    public function __construct($settings = []) {
        $this->host = $settings['smtp_host'] ?? '';
        $this->port = (int)($settings['smtp_port'] ?? 587);
        $this->user = $settings['smtp_user'] ?? '';
        $this->pass = $settings['smtp_pass'] ?? '';
        $this->secure = $settings['smtp_secure'] ?? 'tls';
        $this->fromEmail = $settings['from_email'] ?? 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $this->fromName = $settings['from_name'] ?? 'BookMe';
    }

    /** Send email */
    public function send($to, $subject, $htmlBody, $plainBody = '', $attachments = []) {
        if (!empty($this->host) && !empty($this->user)) {
            return $this->sendSMTP($to, $subject, $htmlBody, $plainBody);
        }
        return $this->sendPHPMail($to, $subject, $htmlBody, $plainBody);
    }

    private function sendSMTP($to, $subject, $htmlBody, $plainBody) {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Invalid recipient email'];
        }
        if (!filter_var($this->fromEmail, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Invalid sender email'];
        }
        if (preg_match('/[\r\n]/', $subject)) {
            return ['success' => false, 'error' => 'Invalid subject - CRLF detected'];
        }

        $smtp = $this->connectSMTP();
        if (!$smtp) return ['success' => false, 'error' => 'SMTP connection failed'];

        $boundary = md5(uniqid(time()));
        $headers = "From: {$this->fromName} <{$this->fromEmail}>\r\n";
        $headers .= "Reply-To: {$this->fromEmail}\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";

        $body = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
        $body .= ($plainBody ?: strip_tags($htmlBody)) . "\r\n\r\n";
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
        $body .= $htmlBody . "\r\n\r\n";
        $body .= "--{$boundary}--";

        $this->smtpCommand($smtp, "MAIL FROM:<{$this->fromEmail}>\r\n");
        $this->smtpGetResponse($smtp);
        $this->smtpCommand($smtp, "RCPT TO:<{$to}>\r\n");
        $this->smtpGetResponse($smtp);
        $this->smtpCommand($smtp, "DATA\r\n");
        $r = $this->smtpGetResponse($smtp);
        if (strpos($r, '354') !== 0) { fclose($smtp); return ['success' => false, 'error' => 'DATA not accepted']; }

        fputs($smtp, $headers . "\r\n" . $body . "\r\n.\r\n");
        $r = $this->smtpGetResponse($smtp);
        $this->smtpCommand($smtp, "QUIT\r\n");
        fclose($smtp);

        return (strpos($r, '250') === 0)
            ? ['success' => true, 'method' => 'smtp']
            : ['success' => false, 'error' => 'SMTP delivery failed: ' . trim($r)];
    }

    private function connectSMTP() {
        $host = ($this->secure === 'ssl' ? 'ssl://' : '') . $this->host;
        $conn = @fsockopen($host, $this->port, $errno, $errstr, 10);
        if (!$conn) return false;
        $this->smtpGetResponse($conn);
        $this->smtpCommand($conn, "EHLO " . gethostname() . "\r\n");
        if ($this->secure === 'tls') {
            $this->smtpCommand($conn, "STARTTLS\r\n");
            stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
            $this->smtpCommand($conn, "EHLO " . gethostname() . "\r\n");
        }
        if (!empty($this->user)) {
            $this->smtpCommand($conn, "AUTH LOGIN\r\n");
            $r = $this->smtpGetResponse($conn);
            if (strpos($r, '334') !== 0) return $conn;
            $this->smtpCommand($conn, base64_encode($this->user) . "\r\n");
            $this->smtpGetResponse($conn);
            $this->smtpCommand($conn, base64_encode($this->pass) . "\r\n");
            $r = $this->smtpGetResponse($conn);
            if (strpos($r, '235') !== 0) {
                fclose($conn);
                return false;
            }
        }
        return $conn;
    }

    private function smtpCommand($conn, $cmd) {
        fputs($conn, $cmd);
        $this->smtpGetResponse($conn);
    }

    private function smtpGetResponse($conn) {
        $response = '';
        while (($line = fgets($conn, 515)) !== false) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') break;
        }
        return trim($response);
    }

    private function sendPHPMail($to, $subject, $htmlBody, $plainBody) {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Invalid recipient email'];
        }
        $from = $this->fromEmail ?: 'noreply@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        $fromName = $this->fromName ?: 'BookMe';

        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "From: " . addcslashes($fromName, "\0..\37\177..\377") . " <{$from}>\r\n";
        $headers .= "Reply-To: {$from}\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

        $sent = @mail($to, str_replace(["\r", "\n"], '', $subject), $htmlBody, $headers);
        return ['success' => $sent, 'method' => 'php_mail'];
    }
}

/** Render email template from DB template name (guarded) */
if (!function_exists('render_email_template')) {
function render_email_template($templateName, $data = [], $adminSettings = []) {
    $siteTitle = htmlspecialchars($adminSettings['siteTitle'] ?? 'BookMe', ENT_QUOTES, 'UTF-8');
    $primary = htmlspecialchars($adminSettings['primaryColor'] ?? '#2563eb', ENT_QUOTES, 'UTF-8');
    $logo = htmlspecialchars($adminSettings['logo'] ?? '', ENT_QUOTES, 'UTF-8');

    $na = function($k) { return htmlspecialchars($k ?? '', ENT_QUOTES, 'UTF-8'); };

    $content = '';
    switch ($templateName) {
        case 'booking_confirmed':
            $content = "<h2 style='color:#111827;font-size:24px;margin:0 0 16px'>Booking Confirmed</h2>
            <p>Hi <strong>{$na($data['name'])}</strong>,</p>
            <p>Your booking has been confirmed. Here are the details:</p>
            <table style='width:100%;margin:24px 0;border-collapse:collapse'>
                <tr><td style='padding:8px 0;color:#6b7280'>Service</td><td style='padding:8px 0;font-weight:600'>{$na($data['service'])}</td></tr>
                <tr><td style='padding:8px 0;color:#6b7280'>Date</td><td style='padding:8px 0;font-weight:600'>{$na($data['date'])}</td></tr>
                <tr><td style='padding:8px 0;color:#6b7280'>Time</td><td style='padding:8px 0;font-weight:600'>{$na($data['time'])}</td></tr>
            </table>
            <p><a href='{$na($data['link'])}' style='background:$primary;color:#fff;padding:12px 24px;border-radius:8px;text-decoration:none;display:inline-block'>Manage Booking</a></p>";
            break;
        case 'booking_reminder':
            $content = "<h2 style='color:#111827;font-size:24px;margin:0 0 16px'>Reminder: Your appointment is tomorrow</h2>
            <p>Hi <strong>{$na($data['name'])}</strong>,</p>
            <p>This is a reminder about your appointment:</p>
            <p><strong>{$na($data['service'])}</strong> on <strong>{$na($data['date'])}</strong> at <strong>{$na($data['time'])}</strong></p>
            <p>We look forward to seeing you!</p>";
            break;
        case 'booking_cancelled':
            $content = "<h2 style='color:#111827;font-size:24px;margin:0 0 16px'>Booking Cancelled</h2>
            <p>Hi <strong>{$na($data['name'])}</strong>,</p>
            <p>Your booking has been cancelled as requested.</p>";
            break;
        case 'contact_form':
            $content = "<h2 style='color:#111827;font-size:24px;margin:0 0 16px'>New Contact Message</h2>
            <p><strong>{$na($data['name'])}</strong> sent you a message:</p>
            <blockquote style='border-left:3px solid $primary;padding-left:16px;margin:16px 0;color:#374151'>" . nl2br($na($data['message'])) . "</blockquote>
            <p>Email: {$na($data['email'])}<br>Phone: {$na($data['phone'])}</p>";
            break;
        default:
            $content = "<p>" . nl2br($na($data['message'] ?? '')) . "</p>";
    }

    $logoHtml = $logo ? "<img src='$logo' style='height:32px;margin-bottom:8px' alt='" . htmlspecialchars($siteTitle, ENT_QUOTES, 'UTF-8') . "'>" : '';
    return "<!DOCTYPE html><html><head><meta charset='UTF-8'></head>
<body style='margin:0;padding:0;background:#f3f4f6;font-family:system-ui,-apple-system,sans-serif'>
<table width='100%' cellpadding='0' cellspacing='0'><tr><td align='center' style='padding:32px 16px'>
<table width='600' cellpadding='0' cellspacing='0' style='max-width:600px;background:#fff;border-radius:12px;overflow:hidden'>
<tr><td style='background:$primary;padding:24px;text-align:center;color:#fff;font-size:20px;font-weight:700'>" . $logoHtml . " $siteTitle</td></tr>
<tr><td style='padding:32px;color:#374151;line-height:1.6'>$content</td></tr>
<tr><td style='background:#f9fafb;padding:16px;text-align:center;color:#9ca3af;font-size:12px'>Sent by $siteTitle • Powered by BookMe</td></tr>
</table></td></tr></table></body></html>";
}
}

/** Send email with admin context (guarded - returns admin context) */
if (!function_exists('send_email_with_admin')) {
function send_email_with_admin($adminId, $to, $subject, $templateName, $data = []) {
    $pdo = Database::getConnection();
    $settings = get_admin_settings($adminId);
    $htmlBody = render_email_template($templateName, $data, $settings);

    $mailer = new Mailer($settings);
    $result = $mailer->send($to, $subject, $htmlBody, strip_tags($htmlBody));

    $logId = generate_token(16);
    $status = $result['success'] ? 'sent' : 'failed';
    $stmt = $pdo->prepare("INSERT INTO notification_log (id, admin_id, type, channel, recipient, subject, status, sent_at) VALUES (?,?,?,?,?,?,?,NOW())");
    $stmt->execute([$logId, $adminId, $templateName, 'email', $to, $subject, $status]);
    return $result;
}
}
