<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") { http_response_code(204); exit; }

require_once __DIR__ . "/../../config/config.php";
require_once __DIR__ . "/../../includes/functions.php";
require_once __DIR__ . "/../../includes/security.php";
require_once __DIR__ . "/../../includes/landing.php";
require_once __DIR__ . "/../../includes/notifications.php";
require_once __DIR__ . "/../../includes/whatsapp.php";

$pdo = Database::getConnection();
if (!$pdo) { http_response_code(503); echo json_encode(["error" => "Database error"]); exit; }

$in = json_decode(file_get_contents("php://input"), true) ?: $_POST ?: [];
$endpoint = sanitize($in["endpoint"] ?? "");
$action = sanitize($in["action"] ?? "");

$user = null;
if (!empty($_SESSION["user_id"])) {
    $stmt = $pdo->prepare("SELECT id, email, name, role FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION["user_id"]]);
    $user = $stmt->fetch();
}

// Administrative operations require an authenticated session.
$publicBooking = $endpoint === "bookings" && in_array($action, ["create_booking", "submit-booking", "create"], true);
if ($_SERVER["REQUEST_METHOD"] !== "POST") json_response(["error" => "POST required"], 405);
if (stripos($_SERVER["CONTENT_TYPE"] ?? "", "application/json") !== 0) json_response(["error" => "JSON required"], 415);
if (!$user && !$publicBooking) json_response(["error" => "Authentication required"], 401);

try {
    if ($endpoint === "pages" || $endpoint === "landing_pages") {
        switch ($action) {
            case "create_landing":
            case "create_page":
                $id = generate_token(16);
                $title = sanitize($in["title"] ?? "Untitled");
                $slug = sanitize($in["slug"] ?? slugify($title));
                $adminId = $user["id"] ?? "system";
                $blocks = $in["blocks"] ?? "[]";
                $customCss = sanitize($in["custom_css"] ?? "");
                $theme = sanitize($in["theme"] ?? "{}");
                if (!empty($in["publish"])) { $status = "published"; $publishedAt = date("Y-m-d H:i:s"); }
                else { $status = "draft"; $publishedAt = null; }
                $stmt = $pdo->prepare("INSERT INTO landing_pages (id, title, slug, blocks, custom_css, theme, status, is_published, published_at, admin_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$id, $title, $slug, $blocks, $customCss, $theme, $status, $in["publish"] ? 1 : 0, $publishedAt, $adminId]);
                json_response(["success" => true, "id" => $id, "slug" => $slug]);
                break;

            case "update_landing":
            case "update_page":
                $id = sanitize($in["id"] ?? "");
                if (!$id) json_response(["error" => "Missing id"], 400);
                $sets = []; $params = [];
                $map = ["title", "slug", "description", "blocks", "custom_css", "theme", "seo_title", "seo_description", "og_image"];
                foreach ($map as $k) {
                    if (!empty($in[$k])) { $sets[] = "$k = ?"; $params[] = sanitize($in[$k]); }
                }
                if (!empty($in["publish"])) { $sets[] = "status = 'published', is_published = 1, published_at = NOW()"; }
                $params[] = $id;
                $pdo->prepare("UPDATE landing_pages SET " . implode(", ", $sets) . " WHERE id = ?")->execute($params);
                json_response(["success" => true]);
                break;

            case "publish":
                $id = sanitize($in["id"] ?? "");
                $pdo->prepare("UPDATE landing_pages SET is_published = 1, status = 'published', published_at = NOW() WHERE id = ?")->execute([$id]);
                json_response(["success" => true]);
                break;

            case "unpublish":
                $id = sanitize($in["id"] ?? "");
                $pdo->prepare("UPDATE landing_pages SET is_published = 0, status = 'draft' WHERE id = ?")->execute([$id]);
                json_response(["success" => true]);
                break;

            case "delete":
                $id = sanitize($in["id"] ?? "");
                $pdo->prepare("UPDATE landing_pages SET deleted_at = NOW() WHERE id = ?")->execute([$id]);
                json_response(["success" => true]);
                break;

            case "list":
                $adminId = $user["id"] ?? null;
                $q = "SELECT * FROM landing_pages WHERE deleted_at IS NULL";
                $params = [];
                if ($adminId) { $q .= " AND admin_id = ?"; $params[] = $adminId; }
                $q .= " ORDER BY updated_at DESC";
                $pages = $pdo->prepare($q)->execute($params) ? $pdo->fetchAll(PDO::FETCH_ASSOC) : [];
                foreach ($pages as &$p) {
                    if ($p["blocks"]) $p["blocks_count"] = count(json_decode($p["blocks"], true) ?: []);
                    else $p["blocks_count"] = 0;
                    $p["pub_url"] = ($p["is_published"] ? "/p/" . $p["slug"] : "");
                }
                json_response(["pages" => $pages]);
                break;

            case "get":
                $id = sanitize($in["id"] ?? "");
                $slug = sanitize($in["slug"] ?? "");
                if ($slug) $page = $pdo->prepare("SELECT * FROM landing_pages WHERE slug = ? AND deleted_at IS NULL")->execute([$slug]) ? $pdo->fetch(PDO::FETCH_ASSOC) : null;
                else $page = $pdo->prepare("SELECT * FROM landing_pages WHERE id = ? AND deleted_at IS NULL")->execute([$id]); $page = $stmt->fetch(PDO::FETCH_ASSOC);
                json_response(["page" => $page]);
                break;

            default:
                json_response(["error" => "Unknown action", "endpoint" => $endpoint, "action" => $action], 400);
        }
    }

    // ============ BOOKINGS ============
    if ($endpoint === "bookings") {
        $in = json_decode(file_get_contents("php://input"), true) ?: $_POST ?: [];
        if ($action === "list") {
            $stmt = $pdo->query("SELECT b.*, s.name as service_name, c.name as customer_name FROM bookings b LEFT JOIN services s ON b.service_id = s.id LEFT JOIN customers c ON b.customer_id = c.id ORDER BY b.booking_date DESC, b.start_time DESC");
            json_response(["bookings" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }
        if ($action === "create_booking" || $action === "submit-booking" || $action === "create") {
            $serviceId = (string) ($in["service_id"] ?? $in["service"] ?? "");
            $date = (string) ($in["date"] ?? "");
            $time = (string) ($in["time_slot"] ?? $in["time"] ?? "");
            $name = trim((string) ($in["visitor_name"] ?? $in["name"] ?? ""));
            $email = trim((string) ($in["visitor_email"] ?? $in["email"] ?? ""));
            $phone = trim((string) ($in["visitor_phone"] ?? $in["phone"] ?? ""));
            if (!$name || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
                json_response(["error" => "A name, valid date and time are required"], 400);
            }
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT s.id, s.page_id, s.admin_id FROM services s JOIN pages p ON p.id = s.page_id WHERE s.id = ? AND s.is_active = 1 AND p.is_published = 1 AND p.deleted_at IS NULL FOR UPDATE");
            $stmt->execute([$serviceId]);
            $service = $stmt->fetch();
            if (!$service || ($user && $service["admin_id"] !== $user["id"])) {
                $pdo->rollBack();
                json_response(["error" => "Service unavailable"], 404);
            }
            $adminId = $service["admin_id"];
            $stmt = $pdo->prepare("SELECT id FROM staff WHERE admin_id = ? AND is_active = 1 ORDER BY name LIMIT 1 FOR UPDATE");
            $stmt->execute([$adminId]);
            $staff = $stmt->fetch();
            if (!$staff) {
                $pdo->rollBack();
                json_response(["error" => "No staff available"], 409);
            }
            $stmt = $pdo->prepare("SELECT id FROM bookings WHERE staff_id = ? AND date = ? AND time_slot = ? AND status != 'cancelled'");
            $stmt->execute([$staff["id"], $date, $time]);
            if ($stmt->fetch()) {
                $pdo->rollBack();
                json_response(["error" => "This time slot is already booked"], 409);
            }
            $bookingId = generate_token(32);
            $manageToken = bin2hex(random_bytes(32));
            $stmt = $pdo->prepare("INSERT INTO bookings (id, page_id, service_id, staff_id, admin_id, date, time_slot, visitor_name, visitor_email, visitor_phone, notes, status, manage_token) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', ?)");
            $stmt->execute([$bookingId, $service["page_id"], $serviceId, $staff["id"], $adminId, $date, $time, $name, $email, $phone, (string) ($in["notes"] ?? ""), $manageToken]);
            $pdo->commit();
            json_response(["success" => true, "booking_id" => $bookingId, "manage_token" => $manageToken]);
        }
        if ($action === "cancel") {
            $id = sanitize($in["id"] ?? "");
            $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?")->execute([$id]);
            json_response(["success" => true]);
        }
        if ($action === "list_slots") {
            $date = sanitize($in["date"] ?? "");
            $staffId = sanitize($in["staff_id"] ?? "");
            if (!$date) json_response(["slots" => []]);
            $q = "SELECT start_time, end_time FROM bookings WHERE booking_date = ? AND status != 'cancelled'";
            $p = [$date];
            if ($staffId) { $q .= " AND staff_id = ?"; $p[] = $staffId; }
            $stmt = $pdo->prepare($q); $stmt->execute($p);
            $booked = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $slots = [];
            for ($h = 9; $h < 18; $h++) {
                $t = sprintf("%02d:00", $h);
                $available = true;
                foreach ($booked as $b) { if ($t >= $b["start_time"] && $t < $b["end_time"]) { $available = false; break; } }
                $slots[] = ["time" => $t, "available" => $available];
            }
            json_response(["slots" => $slots]);
        }
    }

    // ============ WHATSAPP ============
    if ($endpoint === "whatsapp") {
        if ($action === "send_message") {
            $phone = sanitize($in["phone"] ?? "");
            $message = sanitize($in["message"] ?? "");
            if (!$phone) json_response(["error" => "Phone required"], 400);
            if (function_exists("send_whatsapp")) {
                $r = send_whatsapp($phone, $message);
                json_response(["success" => true, "result" => $r]);
            } else {
                json_response(["success" => false, "note" => "WhatsApp API not configured. Connect via Integrations panel."]);
            }
        }
        if ($action === "send_reminder") {
            $bookingId = sanitize($in["booking_id"] ?? "");
            $booking = $pdo->prepare("SELECT b.*, c.name as c_name, c.phone as c_phone FROM bookings b LEFT JOIN customers c ON b.customer_id = c.id WHERE b.id = ?")->execute([$bookingId]) ? $pdo->fetch(PDO::FETCH_ASSOC) : null;
            if (!$booking) json_response(["error" => "Booking not found"], 404);
            $msg = "Reminder: Your appointment is on " . date("F j, Y", strtotime($booking["booking_date"])) . " at " . $booking["start_time"] . ". Reply to confirm or cancel.";
            if (function_exists("send_whatsapp")) send_whatsapp($booking["c_phone"], $msg);
            json_response(["success" => true]);
        }
        if ($action === "webhook") {
            $data = file_get_contents("php://input");
            $entry = json_decode($data, true);
            if ($entry) {
                $stmt = $pdo->prepare("INSERT INTO chat_messages (id, phone, direction, body, meta) VALUES (?, ?, 'inbound', ?, ?)");
                $stmt->execute([generate_token(16), "", json_encode($entry), $data]);
                json_response(["success" => true]);
            }
            json_response(["success" => true]);
        }
        if ($action === "config") {
            if ($_SERVER["REQUEST_METHOD"] === "POST") {
                $cfg = ["access_token" => sanitize($in["access_token"] ?? ""), "phone_id" => sanitize($in["phone_id"] ?? ""), "verify_token" => sanitize($in["verify_token"] ?? ""), "base_url" => sanitize($in["base_url"] ?? "https://graph.facebook.com/v19.0")];
                set_setting($pdo, "whatsapp_access_token", $cfg["access_token"]);
                set_setting($pdo, "whatsapp_phone_id", $cfg["phone_id"]);
                set_setting($pdo, "whatsapp_verify_token", $cfg["verify_token"]);
                set_setting($pdo, "whatsapp_base_url", $cfg["base_url"]);
                json_response(["success" => true]);
            }
            $cfg = [
                "access_token" => get_setting("whatsapp_access_token", ""),
                "phone_id" => get_setting("whatsapp_phone_id", ""),
                "verify_token" => get_setting("whatsapp_verify_token", ""),
                "base_url" => get_setting("whatsapp_base_url", "https://graph.facebook.com/v19.0"),
            ];
            json_response(["config" => $cfg]);
        }
    }

    // ============ MEETINGS ============
    if ($endpoint === "meetings") {
        if ($action === "schedule") {
            $bookingId = sanitize($in["booking_id"] ?? "");
            $type = sanitize($in["meet_type"] ?? "video_call");
            $scheduled = sanitize($in["scheduled_at"] ?? "");
            $staffId = $in["staff_id"] ?? null;
            $meetingId = generate_token(16);
            $link = "/meeting.php?m=" . $meetingId;
            if ($type === "google_meet") $link = "https://meet.google.com/" . strtoupper(substr($meetingId, 0, 3) . "-" . substr($meetingId, 3, 4) . "-" . substr($meetingId, 7, 3));
            $stmt = $pdo->prepare("INSERT INTO meetings (id, booking_id, staff_id, meet_type, meeting_url, status, scheduled_at, duration_minutes) VALUES (?, ?, ?, ?, ?, 'scheduled', ?, 60)");
            $stmt->execute([$meetingId, $bookingId, $staffId, $type, $link, $scheduled]);
            // Update booking meeting_id if needed
            if ($bookingId) {
                $pdo->prepare("UPDATE bookings SET meeting_id = ?, staff_id = ? WHERE id = ?")->execute([$meetingId, $staffId, $bookingId]);
                // Send invitations
                $b = $pdo->prepare("SELECT b.*, c.name as c_name, c.email as c_email, c.phone as c_phone FROM bookings b LEFT JOIN customers c ON b.customer_id = c.id WHERE b.id = ?"); $stmt->execute([$bookingId]); $booking = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($b) {
                    $adminEmails = $pdo->query("SELECT email FROM admins WHERE role IN ('admin','super_admin')")->fetchAll();
                    foreach ($adminEmails as $ad) { if ($ad["email"]) notify_meeting_invited($pdo, $meetingId, $ad["email"], $b["c_name"], $link); }
                    if ($b["c_email"]) notify_meeting_invited($pdo, $meetingId, $b["c_email"], "Customer", $link);
                    if (function_exists("send_whatsapp") && $b["c_phone"]) send_whatsapp($b["c_phone"], "Your meeting has been scheduled. Join here: " . $link);
                }
            }
            json_response(["success" => true, "meeting_id" => $meetingId, "link" => $link]);
        }
        if ($action === "start") {
            $id = sanitize($in["id"] ?? "");
            $stmt = $pdo->prepare("UPDATE meetings SET status = 'active', started_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            $m = $pdo->prepare("SELECT * FROM meetings WHERE id = ?")->execute([$id]) ? $pdo->fetch() : null;
            json_response(["success" => true, "link" => $m["meeting_url"] ?? ""]);
        }
        if ($action === "end") {
            $id = sanitize($in["id"] ?? "");
            $pdo->prepare("UPDATE meetings SET status = 'completed', ended_at = NOW() WHERE id = ?")->execute([$id]);
            json_response(["success" => true]);
        }
        if ($action === "reschedule") {
            $id = sanitize($in["id"] ?? "");
            $newDate = sanitize($in["scheduled_at"] ?? "");
            $pdo->prepare("UPDATE meetings SET scheduled_at = ? WHERE id = ?")->execute([$newDate, $id]);
            json_response(["success" => true]);
        }
    }

    // ============ FORMS ============
    if ($endpoint === "forms") {
        if ($action === "submit") {
            $formId = sanitize($in["form_id"] ?? "");
            $name = sanitize($in["name"] ?? "");
            $email = sanitize($in["email"] ?? "");
            $phone = sanitize($in["phone"] ?? "");
            $message = sanitize($in["message"] ?? "");
            $submissionId = generate_token(16);
            $pdo->prepare("INSERT INTO form_submissions (id, form_id, name, email, phone, message, submitted_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")->execute([$submissionId, $formId, $name, $email, $phone, $message]);
            // Notify admin
            notify_form_submission($pdo, $formId, $name, $email, $message);
            // WhatsApp if phone given
            if (function_exists("send_whatsapp") && $phone) {
                send_whatsapp($phone, "Hi " . $name . "! We received your message. We'll get back to you shortly.");
            }
            json_response(["success" => true, "id" => $submissionId]);
        }
        if ($action === "list") {
            $stmt = $pdo->prepare("SELECT * FROM form_submissions ORDER BY submitted_at DESC LIMIT 200");
            $stmt->execute();
            json_response(["submissions" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }
    }

    // ============ CONTACTS ============
    if ($endpoint === "contacts") {
        if ($action === "submit") {
            $name = sanitize($in["name"] ?? "");
            $email = sanitize($in["email"] ?? "");
            $phone = sanitize($in["phone"] ?? "");
            $subject = sanitize($in["subject"] ?? "");
            $message = sanitize($in["message"] ?? "");
            $id = generate_token(16);
            $pdo->prepare("INSERT INTO form_submissions (id, form_id, name, email, phone, message, submitted_at) VALUES (?, ?, ?, ?, ?, ?, NOW())")->execute([$id, "contact", $name, $email, $phone, $subject . " | " . $message]);
            json_response(["success" => true]);
        }
    }

    // ============ NOTIFICATIONS ============
    if ($endpoint === "notifications") {
        if ($action === "list") {
            $stmt = $pdo->prepare("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 100"); $stmt->execute();
            json_response(["notifications" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        }
        if ($action === "unread_count") {
            $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM notifications WHERE is_read = 0 AND recipient_id = ?");
            $stmt->execute([$user["id"] ?? ""]);
            json_response(["count" => $stmt->fetchColumn()]);
        }
        if ($action === "mark_read") {
            $id = sanitize($in["id"] ?? "");
            $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = ?")->execute([$id]);
            json_response(["success" => true]);
        }
    }

    
    // ============ THEMES ============
    if ($endpoint === "themes") {
        if ($action === "list") {
            $themesFile = __DIR__ . "/../../data/themes.php";
            $themes = file_exists($themesFile) ? require $themesFile : [];
            json_response(["themes" => $themes]);
        }
        if ($action === "apply") {
            $slug = preg_replace('/[^a-z0-9-]/', '', $in["slug"] ?? "");
            $themesFile = __DIR__ . "/../../data/themes.php";
            $themes = file_exists($themesFile) ? require $themesFile : [];
            if (!isset($themes[$slug])) json_response(["error" => "Invalid theme"], 400);
            $t = $themes[$slug];
            $userId = $user["id"] ?? "";
            try {
                $pdo->beginTransaction();
                $stmt = $pdo->prepare("SELECT value FROM settings WHERE key_name='active_industry' AND admin_id=?");
                $stmt->execute([$userId]);
                if ($stmt->fetch()) {
                    $pdo->prepare("UPDATE settings SET value=? WHERE key_name='active_industry' AND admin_id=?")->execute([$slug, $userId]);
                } else {
                    $pdo->prepare("INSERT INTO settings (key_name, value, admin_id) VALUES ('active_industry',?,?)")->execute([$slug, $userId]);
                }
                foreach ($t["services"] ?? [] as $svc) {
                    $sid = bin2hex(random_bytes(16));
                    $pdo->prepare("INSERT INTO services (id, admin_id, name, duration, price, status, created_at) VALUES (?,?,?,?,?,1,NOW())")
                        ->execute([$sid, $userId, $svc["name"], $svc["duration"], $svc["price"]]);
                }
                $pdo->commit();
                json_response(["success" => true, "theme" => $t, "services_created" => count($t["services"] ?? [])]);
            } catch (Exception $e) {
                $pdo->rollBack();
                json_response(["error" => "Failed: " . $e->getMessage()], 500);
            }
        }
    }

    
    // ============ AVAILABILITY ============
    if ($endpoint === "availability") {
        if ($action === "get_slots" || $action === "list_slots") {
            $date = sanitize($in["date"] ?? "");
            $serviceId = sanitize($in["service_id"] ?? "");
            $staffId = sanitize($in["staff_id"] ?? "");
            if (!$date) json_response(["slots" => [], "error" => "Date required"], 400);
            
            // Get existing bookings for this date
            $q = "SELECT start_time, end_time FROM bookings WHERE booking_date = ? AND status != 'cancelled'";
            $p = [$date];
            if ($staffId) { $q .= " AND staff_id = ?"; $p[] = $staffId; }
            $stmt = $pdo->prepare($q);
            $stmt->execute($p);
            $booked = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get service duration if specified
            $duration = 60;
            if ($serviceId) {
                $svcStmt = $pdo->prepare("SELECT duration FROM services WHERE id = ?");
                $svcStmt->execute([$serviceId]);
                $svc = $svcStmt->fetch();
                if ($svc) $duration = (int)($svc["duration"] ?? 60);
            }
            
            // Get business hours from settings
            $hoursStart = 9;
            $hoursEnd = 18;
            $adminStmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = 'business_hours_start' LIMIT 1");
            $adminStmt->execute();
            $start = $adminStmt->fetchColumn();
            if ($start) $hoursStart = (int)$start;
            $adminStmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = 'business_hours_end' LIMIT 1");
            $adminStmt->execute();
            $end = $adminStmt->fetchColumn();
            if ($end) $hoursEnd = (int)$end;
            
            $slots = [];
            $interval = 30; // minutes
            for ($h = $hoursStart; $h < $hoursEnd; $h++) {
                for ($m = 0; $m < 60; $m += $interval) {
                    $t = sprintf("%02d:%02d", $h, $m);
                    $tEnd = date("H:i", strtotime($t . " + " . $duration . " minutes"));
                    $available = true;
                    foreach ($booked as $b) {
                        if ($t < $b["end_time"] && $tEnd > $b["start_time"]) { $available = false; break; }
                    }
                    $slots[] = ["time" => $t, "available" => $available];
                }
            }
            json_response(["slots" => $slots, "date" => $date]);
        }
    }

    
    // ============ AVAILABILITY ============
    if ($endpoint === "availability") {
        if ($action === "get_slots" || $action === "list_slots") {
            $date = sanitize($in["date"] ?? "");
            $serviceId = sanitize($in["service_id"] ?? "");
            $staffId = sanitize($in["staff_id"] ?? "");
            if (!$date) json_response(["slots" => [], "error" => "Date required"], 400);
            
            // Get existing bookings for this date
            $q = "SELECT start_time, end_time FROM bookings WHERE booking_date = ? AND status != 'cancelled'";
            $p = [$date];
            if ($staffId) { $q .= " AND staff_id = ?"; $p[] = $staffId; }
            $stmt = $pdo->prepare($q);
            $stmt->execute($p);
            $booked = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Get service duration if specified
            $duration = 60;
            if ($serviceId) {
                $svcStmt = $pdo->prepare("SELECT duration FROM services WHERE id = ?");
                $svcStmt->execute([$serviceId]);
                $svc = $svcStmt->fetch();
                if ($svc) $duration = (int)($svc["duration"] ?? 60);
            }
            
            // Get business hours from settings
            $hoursStart = 9;
            $hoursEnd = 18;
            $adminStmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = 'business_hours_start' LIMIT 1");
            $adminStmt->execute();
            $start = $adminStmt->fetchColumn();
            if ($start) $hoursStart = (int)$start;
            $adminStmt = $pdo->prepare("SELECT value FROM settings WHERE key_name = 'business_hours_end' LIMIT 1");
            $adminStmt->execute();
            $end = $adminStmt->fetchColumn();
            if ($end) $hoursEnd = (int)$end;
            
            $slots = [];
            $interval = 30; // minutes
            for ($h = $hoursStart; $h < $hoursEnd; $h++) {
                for ($m = 0; $m < 60; $m += $interval) {
                    $t = sprintf("%02d:%02d", $h, $m);
                    $tEnd = date("H:i", strtotime($t . " + " . $duration . " minutes"));
                    $available = true;
                    foreach ($booked as $b) {
                        if ($t < $b["end_time"] && $tEnd > $b["start_time"]) { $available = false; break; }
                    }
                    $slots[] = ["time" => $t, "available" => $available];
                }
            }
            json_response(["slots" => $slots, "date" => $date]);
        }
    }

    json_response(["error" => "Invalid endpoint or action", "endpoint" => $endpoint, "action" => $action], 400);
} catch (PDOException $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log("BookMe API database error: " . $e->getMessage());
    json_response(["error" => "Database error"], 500);
}
