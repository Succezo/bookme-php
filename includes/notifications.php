<?php
/**
 * BookMe — Notifications
 * Handles email and in-app notifications for bookings, meetings, and form submissions.
 */

function notify_booking_confirmed($pdo, $bookingId, $date, $time) {
    $b = $pdo->prepare("SELECT b.*, c.name as c_name, c.email as c_email FROM bookings b LEFT JOIN customers c ON b.customer_id = c.id WHERE b.id = ?");
    $b->execute([$bookingId]);
    $booking = $b->fetch();
    if (!$booking) return;
    $subject = "Booking Confirmed — " . date("F j, Y", strtotime($date));
    $body = "Dear " . ($booking["c_name"] ?: "Customer") . ",\n\nYour booking is confirmed.\n\nDate: " . date("l, F j, Y", strtotime($date)) . "\nTime: " . $time . "\n\nYou'll receive a meeting link shortly.\n\nThank you!";
    // In-app notification
    $stmt = $pdo->prepare("INSERT INTO notifications (id, recipient_id, type, title, message, meta) VALUES (?, ?, 'booking', ?, ?, ?)");
    $stmt->execute([generate_token(16), $booking["customer_id"], "Booking Confirmed", $subject, json_encode(["booking_id" => $bookingId])]);
    // Email
    if (!empty($booking["c_email"])) {
        $headers = "From: " . get_setting("site_name", "BookMe") . " <" . (get_setting("admin_email", "") ?: "noreply@bookme.com") . ">\r\nContent-Type: text/plain; charset=UTF-8";
        @mail($booking["c_email"], $subject, $body, $headers);
    }
}

function notify_meeting_invited($pdo, $meetingId, $recipientEmail, $recipientName, $link) {
    $subject = "Meeting Invitation";
    $body = "Dear " . $recipientName . ",\n\nYou have been invited to a meeting.\n\nJoin: " . $link . "\n\nThis meeting will be active when the admin starts it.";
    $stmt = $pdo->prepare("INSERT INTO notifications (id, recipient_id, type, title, message, meta) VALUES (?, ?, 'meeting', ?, ?, ?)");
    $stmt->execute([generate_token(16), "", "Meeting Invitation", $subject, json_encode(["meeting_id" => $meetingId])]);
    if ($recipientEmail) {
        $headers = "From: " . get_setting("site_name", "BookMe") . " <" . (get_setting("admin_email", "") ?: "noreply@bookme.com") . ">\r\nContent-Type: text/plain; charset=UTF-8";
        @mail($recipientEmail, $subject, $body, $headers);
    }
}

function notify_form_submission($pdo, $formId, $name, $email, $message) {
    $adminEmails = $pdo->query("SELECT email FROM admins WHERE role IN ('admin','super_admin')")->fetchAll();
    $subject = "New Form Submission";
    $body = "New submission from " . $name . " (" . $email . "):\n\n" . $message;
    foreach ($adminEmails as $a) {
        if ($a["email"]) {
            @mail($a["email"], $subject, $body);
            $stmt = $pdo->prepare("INSERT INTO notifications (id, recipient_id, type, title, message, meta) VALUES (?, ?, 'form', ?, ?, ?)");
            $stmt->execute([generate_token(16), "", $subject, $body, json_encode(["form_id" => $formId])]);
        }
    }
}

function notify_cancelled($pdo, $bookingId) {
    $b = $pdo->prepare("SELECT b.*, c.name as c_name, c.email as c_email FROM bookings b LEFT JOIN customers c ON b.customer_id = c.id WHERE b.id = ?");
    $b->execute([$bookingId]);
    $booking = $b->fetch();
    if (!$booking) return;
    $subject = "Booking Cancelled";
    $body = "Dear " . ($booking["c_name"] ?: "Customer") . ",\n\nYour booking has been cancelled as requested.";
    $stmt = $pdo->prepare("INSERT INTO notifications (id, recipient_id, type, title, message, meta) VALUES (?, ?, 'booking', ?, ?, ?)");
    $stmt->execute([generate_token(16), $booking["customer_id"], "Booking Cancelled", $subject, json_encode(["booking_id" => $bookingId])]);
    if ($booking["c_email"]) {
        $headers = "From: " . get_setting("site_name", "BookMe") . "\r\nContent-Type: text/plain; charset=UTF-8";
        @mail($booking["c_email"], $subject, $body, $headers);
    }
}
