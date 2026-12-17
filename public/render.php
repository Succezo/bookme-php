<?php if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
?>
<?php
require_once __DIR__ . "/../config/config.php";
/**
 * BookMe Landing Platform — PHP Version
 * Public Page Renderer Helpers
 */

function render_section($section) {
    $type = $section['type'] ?? 'default';
    $content = json_decode($section['content'] ?? '{}', true) ?: [];
    $styles = json_decode($section['styles'] ?? '{}', true) ?: [];
    $customClass = $styles['class'] ?? '';

    echo "<section id='{$section['id']}' class='section-{$type} {$customClass} py-12 px-4'>";

    switch ($type) {
        case 'hero':
            render_hero($content, $styles);
            break;
        case 'features':
            render_features($content, $styles);
            break;
        case 'about':
            render_about($content, $styles);
            break;
        case 'services':
            render_services_section($section, $content, $styles);
            break;
        case 'pricing':
            render_pricing($content, $styles);
            break;
        case 'testimonials':
            render_testimonials($content, $styles);
            break;
        case 'gallery':
            render_gallery($content, $styles);
            break;
        case 'contact-form':
            render_contact_form($section, $styles);
            break;
        case 'booking-form':
            render_booking_form($section, $content, $styles);
            break;
        case 'faq':
            render_faq($content, $styles);
            break;
        case 'cta':
            render_cta($content, $styles);
            break;
        case 'footer':
            render_footer($content, $styles);
            break;
        case 'video':
            render_video($content, $styles);
            break;
        case 'countdown':
            render_countdown($content, $styles);
            break;
        case 'lead-capture':
            render_lead_capture($content, $styles);
            break;
        case 'product-list':
            render_product_list($content, $styles);
            break;
        case 'blog-list':
            render_blog_list($content, $styles);
            break;
        case 'map':
            render_map($content, $styles);
            break;
        case 'social-proof':
            render_social_proof($content, $styles);
            break;
        case 'comparison':
            render_comparison($content, $styles);
            break;
        case 'team':
            render_team_section($content, $styles);
            break;
        case 'stats':
            render_stats($content, $styles);
            break;
        case 'testimonial-slider':
            render_testimonial_slider($content, $styles);
            break;
        default:
            echo '<div class="text-gray-500">Unknown section</div>';
    }

    echo '</section>';
}

function render_hero($c, $s) {
    $bg = $s['background'] ?? 'bg-primary';
    $heading = $c['heading'] ?? 'Welcome';
    $subheading = $c['subheading'] ?? '';
    $ctaText = $c['ctaText'] ?? '';
    $ctaLink = $c['ctaLink'] ?? '#';
    $image = $c['image'] ?? '';
    $bgImage = $s['background_image'] ?? '';
    $bgStyle = $bgImage ? "style='background-image:url($bgImage);background-size:cover;'" : '';
    echo "<div class='$bg text-white py-20 px-4 text-center' $bgStyle>";
    echo "<div class='max-w-3xl mx-auto'>";
    if ($image) echo "<img src='$image' class='w-24 h-24 rounded-full mx-auto mb-6 object-cover'>";
    echo "<h1 class='text-4xl md:text-6xl font-bold mb-4'>" . e($heading) . "</h1>";
    if ($subheading) echo "<p class='text-lg md:text-xl mb-8 opacity-90'>" . e($subheading) . "</p>";
    if ($ctaText) echo "<a href='$ctaLink' class='inline-block bg-white text-primary px-8 py-3 rounded-lg font-semibold hover:shadow-lg transition'>" . e($ctaText) . "</a>";
    echo "</div></div>";
}

function render_features($c, $s) {
    $title = $c['title'] ?? 'Features';
    $items = $c['items'] ?? [];
    echo "<div class='max-w-6xl mx-auto'>";
    echo "<h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>" . e($title) . "</h2>";
    echo "<div class='grid grid-cols-1 md:grid-cols-3 gap-6'>";
    foreach ($items as $item) {
        echo "<div class='bg-white p-6 rounded-xl shadow-sm text-center'>
            <i class='fas {$item['icon']} text-3xl text-primary mb-3'></i>
            <h3 class='font-semibold text-gray-800 mb-2'>" . e($item['title']) . "</h3>
            <p class='text-gray-600 text-sm'>" . e($item['desc'] ?? '') . "</p>
        </div>";
    }
    echo "</div></div>";
}

function render_about($c, $s) {
    $title = $c['title'] ?? 'About Us';
    echo "<div class='max-w-4xl mx-auto text-center'>
        <h2 class='text-3xl font-bold mb-4 text-gray-800'>" . e($title) . "</h2>
        <p class='text-gray-600 text-lg'>" . nl2br(e($c['content'] ?? '')) . "</p>
    </div>";
}

function render_services_section($section, $c, $s) {
    global $pdo;
    $title = $c['title'] ?? 'Our Services';
    $pageId = $section['page_id'];
    $stmt = $pdo->prepare("SELECT * FROM services WHERE page_id = ? AND is_active = 1 ORDER BY sort_order ASC");
    $stmt->execute([$pageId]);
    $services = $stmt->fetchAll();

    echo "<div class='max-w-6xl mx-auto'>";
    echo "<h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>" . e($title) . "</h2>";
    if (empty($services)) {
        echo "<p class='text-center text-gray-400'>No services available yet.</p>";
    } else {
        echo "<div class='grid grid-cols-1 md:grid-cols-3 gap-6'>";
        foreach ($services as $svc) {
            echo "<div class='bg-white p-6 rounded-xl shadow-sm border border-gray-200 hover:shadow-md transition'>
                <div class='w-12 h-12 rounded-lg flex items-center justify-center text-white mb-4' style='background:{$svc['color']}'><i class='fas fa-check text-xl'></i></div>
                <h3 class='font-semibold text-lg mb-2 text-gray-800'>" . e($svc['name']) . "</h3>";
            if ($svc['description']) echo "<p class='text-gray-600 text-sm mb-4'>" . e($svc['description']) . "</p>";
            echo "<div class='flex items-center justify-between text-sm'>
                <span class='text-gray-500'><i class='fas fa-clock mr-1'></i>{$svc['duration']} min</span>";
            if ($svc['price'] > 0) echo "<span class='font-bold text-primary'>\${$svc['price']}</span>";
            echo "</div></div>";
        }
        echo "</div>";
    }
    echo "</div>";
}

function render_pricing($c, $s) {
    $title = $c['title'] ?? 'Pricing';
    $plans = $c['plans'] ?? [];
    echo "<div class='max-w-5xl mx-auto'>";
    echo "<h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>" . e($title) . "</h2>";
    echo "<div class='grid grid-cols-1 md:grid-cols-3 gap-6'>";
    foreach ($plans as $plan) {
        $popular = $plan['popular'] ?? false;
        echo "<div class='bg-white p-6 rounded-xl shadow-sm border-2 " . ($popular ? 'border-primary' : 'border-gray-200') . " " . ($popular ? 'transform scale-105' : '') . "'>";
        if ($popular) echo "<div class='text-center text-primary text-sm font-semibold mb-2'>MOST POPULAR</div>";
        echo "<h3 class='text-xl font-bold text-center text-gray-800'>" . e($plan['name']) . "</h3>";
        echo "<div class='text-center text-3xl font-bold text-primary my-4'>" . ($plan['price'] == 0 ? 'Free' : '$' . $plan['price']) . "</div>";
        echo "<ul class='space-y-2 mb-6'>";
        foreach ($plan['features'] ?? [] as $feat) echo "<li class='text-sm text-gray-600'><i class='fas fa-check text-green-500 mr-2'></i>" . e($feat) . "</li>";
        echo "</ul>";
        echo "<button class='w-full py-2 rounded-lg " . ($popular ? 'bg-primary text-white' : 'bg-gray-100 text-gray-800') . " font-semibold'>Choose Plan</button></div>";
    }
    echo "</div></div>";
}

function render_testimonials($c, $s) {
    $title = $c['title'] ?? 'Testimonials';
    $items = $c['items'] ?? [];
    echo "<div class='max-w-4xl mx-auto'>";
    echo "<h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>" . e($title) . "</h2>";
    foreach ($items as $item) {
        echo "<div class='bg-white p-6 rounded-xl shadow-sm mb-4'>
            <div class='flex mb-3'>";
        for ($i = 0; $i < ($item['rating'] ?? 5); $i++) echo "<i class='fas fa-star text-yellow-400'></i>";
        echo "</div><p class='text-gray-600 mb-3'>" . e($item['text']) . "</p>";
        echo "<div class='font-semibold text-gray-800'>" . e($item['name']) . "</div>";
        if ($item['role']) echo "<div class='text-sm text-gray-500'>" . e($item['role']) . "</div>";
        echo "</div>";
    }
    echo "</div>";
}

function render_gallery($c, $s) {
    $title = $c['title'] ?? 'Gallery';
    $images = $c['images'] ?? [];
    echo "<div class='max-w-6xl mx-auto'>";
    echo "<h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>" . e($title) . "</h2>";
    echo "<div class='grid grid-cols-2 md:grid-cols-4 gap-4'>";
    foreach ($images as $img) echo "<img src='" . e($img) . "' class='w-full h-48 object-cover rounded-xl'>";
    echo "</div></div>";
}

function render_contact_form($section, $s) {
    $c = json_decode($section['content'] ?? '{}', true) ?: [];
    $title = $c['title'] ?? 'Contact Us';
    echo "<div class='max-w-xl mx-auto'>";
    echo "<h2 class='text-3xl font-bold text-center mb-8 text-gray-800'>" . e($title) . "</h2>";
    echo "<form onsubmit='submitContact(event, \"{$section['id']}\")' class='bg-white p-6 rounded-xl shadow-sm space-y-4'>
        <div class='grid grid-cols-2 gap-4'><input type='text' name='name' placeholder='Name' required class='px-3 py-2 border rounded-lg'><input type='email' name='email' placeholder='Email' required class='px-3 py-2 border rounded-lg'></div>
        <input type='tel' name='phone' placeholder='Phone' class='w-full px-3 py-2 border rounded-lg'>
        <textarea name='message' placeholder='Message' rows='4' required class='w-full px-3 py-2 border rounded-lg'></textarea>
        <button type='submit' class='w-full bg-primary text-white py-3 rounded-lg font-semibold'>Send Message</button>
    </form></div>";
}

function render_booking_form($section, $c, $s) {
    global $pdo;
    $pageId = $section['page_id'];
    $stmt = $pdo->prepare("SELECT * FROM services WHERE page_id = ? AND is_active = 1");
    $stmt->execute([$pageId]);
    $services = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT * FROM staff WHERE page_id = ? AND is_active = 1");
    $stmt->execute([$pageId]);
    $staff = $stmt->fetchAll();

    echo "<div class='max-w-xl mx-auto'>";
    echo "<form onsubmit='submitBooking(event, \"{$section['id']}\")' class='bg-white p-6 rounded-xl shadow-sm space-y-4'>
        <div class='grid grid-cols-2 gap-4'>
            <select name='service_id' required class='px-3 py-2 border rounded-lg'><option value=''>Select Service</option>";
    foreach ($services as $svc) echo "<option value='{$svc['id']}'>" . e($svc['name']) . " ({$svc['duration']}min)</option>";
    echo "</select>
            <select name='staff_id' required class='px-3 py-2 border rounded-lg'><option value=''>Select Staff</option>";
    foreach ($staff as $st) echo "<option value='{$st['id']}'>" . e($st['name']) . "</option>";
    echo "</select></div>
        <input type='date' name='date' required min='" . date('Y-m-d') . "' class='w-full px-3 py-2 border rounded-lg' onchange='loadSlots(this.value)'>
        <select name='time_slot' id='time-slot' required class='w-full px-3 py-2 border rounded-lg'><option value=''>Select Time</option></select>
        <div class='grid grid-cols-2 gap-4'>
            <input type='text' name='visitor_name' placeholder='Your Name' required class='px-3 py-2 border rounded-lg'>
            <input type='email' name='visitor_email' placeholder='Your Email' required class='px-3 py-2 border rounded-lg'>
        </div>
        <input type='tel' name='visitor_phone' placeholder='Phone' class='w-full px-3 py-2 border rounded-lg'>
        <textarea name='notes' placeholder='Notes' rows='2' class='w-full px-3 py-2 border rounded-lg'></textarea>
        <button type='submit' class='w-full bg-primary text-white py-3 rounded-lg font-semibold'>Book Now</button>
    </form></div>";
}

function render_faq($c, $s) {
    $title = $c['title'] ?? 'FAQ';
    $items = $c['items'] ?? [];
    echo "<div class='max-w-3xl mx-auto'>";
    echo "<h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>" . e($title) . "</h2>";
    echo "<div class='space-y-3'>";
    foreach ($items as $i => $item) {
        echo "<div class='bg-white rounded-xl shadow-sm overflow-hidden'>
            <button onclick='toggleFaq(this)' class='w-full px-6 py-4 text-left font-semibold text-gray-800 flex justify-between items-center'>
                " . e($item['question']) . " <i class='fas fa-chevron-down text-gray-400'></i>
            </button>
            <div class='hidden px-6 pb-4 text-gray-600'>" . e($item['answer']) . "</div>
        </div>";
    }
    echo "</div></div>";
}

function render_cta($c, $s) {
    $heading = $c['heading'] ?? 'Get Started';
    $btnText = $c['buttonText'] ?? 'Sign Up';
    $btnLink = $c['buttonLink'] ?? '#';
    echo "<div class='bg-primary text-white py-16 px-4 text-center'>";
    echo "<h2 class='text-3xl md:text-4xl font-bold mb-4'>" . e($heading) . "</h2>";
    if ($btnText) echo "<a href='$btnLink' class='inline-block bg-white text-primary px-8 py-3 rounded-lg font-semibold hover:shadow-lg transition'>" . e($btnText) . "</a>";
    echo "</div>";
}

function render_footer($c, $s) {
    $copyright = $c['copyright'] ?? '© ' . date('Y');
    echo "<footer class='bg-gray-900 text-white py-8 px-4 text-center'><p>" . e($copyright) . "</p></footer>";
}

function render_video($c, $s) {
    $title = $c['title'] ?? '';
    $url = $c['url'] ?? '';
    echo "<div class='max-w-4xl mx-auto'>";
    if ($title) echo "<h2 class='text-3xl font-bold text-center mb-6 text-gray-800'>" . e($title) . "</h2>";
    echo "<div class='aspect-video bg-gray-200 rounded-xl flex items-center justify-center'><p class='text-gray-500'>Video embed: " . e($url) . "</p></div>";
    echo "</div>";
}

function render_countdown($c, $s) {
    $title = $c['title'] ?? 'Limited Time Offer';
    $target = $c['targetDate'] ?? date('Y-m-d', strtotime('+30 days'));
    echo "<div class='max-w-2xl mx-auto text-center py-12'>
        <h2 class='text-3xl font-bold text-gray-800 mb-2'>" . e($title) . "</h2>";
    if ($c['description']) echo "<p class='text-gray-600 mb-6'>" . e($c['description']) . "</p>";
    echo "<div id='countdown' data-target='$target' class='flex justify-center gap-4 text-2xl font-bold text-primary'></div>
    </div><script>function countdownTimer() {
        const el = document.getElementById('countdown'); if (!el) return;
        const target = new Date(el.dataset.target);
        const diff = target - Date.now();
        if (diff < 0) { el.textContent = 'Offer Expired'; return; }
        el.textContent = Math.floor(diff / 86400000) + 'd ' + Math.floor((diff % 86400000) / 3600000) + 'h ' + Math.floor((diff % 3600000) / 60000) + 'm ' + Math.floor((diff % 60000) / 1000) + 's';
        setTimeout(countdownTimer, 1000);
    } countdownTimer();</script>";
}

function render_lead_capture($c, $s) {
    $heading = $c['heading'] ?? 'Get a Free Quote';
    echo "<div class='max-w-xl mx-auto bg-white p-8 rounded-xl shadow-sm'>
        <h2 class='text-2xl font-bold text-center mb-6 text-gray-800'>" . e($heading) . "</h2>
        <form onsubmit='submitLead(event)' class='space-y-4'>
            <input type='text' name='name' placeholder='Your Name' required class='w-full px-3 py-2 border rounded-lg'>
            <input type='email' name='email' placeholder='Your Email' required class='w-full px-3 py-2 border rounded-lg'>
            <input type='tel' name='phone' placeholder='Phone' class='w-full px-3 py-2 border rounded-lg'>
            <button type='submit' class='w-full bg-primary text-white py-3 rounded-lg font-semibold'>Submit</button>
        </form></div>";
}

function render_product_list($c, $s) {
    echo "<div class='max-w-6xl mx-auto'><h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>Products</h2><p class='text-center text-gray-500'>Product catalog coming soon.</p></div>";
}

function render_blog_list($c, $s) {
    echo "<div class='max-w-6xl mx-auto'><h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>Latest Posts</h2><p class='text-center text-gray-500'>Blog posts coming soon.</p></div>";
}

function render_map($c, $s) {
    $address = $c['address'] ?? '';
    echo "<div class='max-w-4xl mx-auto'><div class='bg-gray-200 rounded-xl h-80 flex items-center justify-center'><p class='text-gray-500'><i class='fas fa-map-marker-alt mr-2'></i>" . e($address) . "</p></div></div>";
}

function render_social_proof($c, $s) {
    $stats = $c['stats'] ?? [];
    echo "<div class='max-w-5xl mx-auto'><div class='grid grid-cols-2 md:grid-cols-4 gap-6'>";
    foreach ($stats as $stat) {
        echo "<div class='text-center'><div class='text-3xl font-bold text-primary'>" . e($stat['value']) . "</div><div class='text-gray-500'>" . e($stat['label']) . "</div></div>";
    }
    echo "</div></div>";
}

function render_comparison($c, $s) {
    $title = $c['title'] ?? 'Compare';
    $plans = $c['plans'] ?? [];
    echo "<div class='max-w-5xl mx-auto'><h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>" . e($title) . "</h2>";
    echo "<div class='overflow-x-auto'><table class='w-full text-sm'><thead><tr class='border-b-2 border-gray-200'><th class='py-3 px-2'></th>";
    foreach ($plans as $plan) echo "<th class='py-3 px-2 text-center font-semibold'>" . e($plan['name']) . "</th>";
    echo "</tr></thead><tbody>";
    $features = $plans[0]['features'] ?? [];
    foreach ($features as $i => $feat) {
        echo "<tr class='border-b border-gray-100'><td class='py-3 px-2'>" . e($feat) . "</td>";
        foreach ($plans as $plan) echo "<td class='py-3 px-2 text-center'>" . ($plan['features'][$i] ?? '✗') . "</td>";
        echo "</tr>";
    }
    echo "</tbody></table></div></div>";
}

function render_team($c, $s) {
    $title = $c['title'] ?? 'Our Team';
    echo "<div class='max-w-5xl mx-auto'><h2 class='text-3xl font-bold text-center mb-10 text-gray-800'>" . e($title) . "</h2></div>";
}

function render_stats($c, $s) {
    $items = $c['items'] ?? [];
    echo "<div class='bg-primary text-white py-12 px-4'><div class='max-w-5xl mx-auto grid grid-cols-2 md:grid-cols-4 gap-6 text-center'>";
    foreach ($items as $stat) {
        echo "<div><div class='text-3xl font-bold'>" . e($stat['value']) . "</div><div class='text-white/80'>" . e($stat['label']) . "</div></div>";
    }
    echo "</div></div>";
}

function render_testimonial_slider($c, $s) {
    render_testimonials($c, $s);
}

// Form submissions
function handle_form_submission($type, $data) {
    $pdo = Database::getConnection();
    $pageId = $data['page_id'] ?? null;
    if (!$pageId) return;

    // Check spam
    if (check_rate_limit('form:' . ($_SERVER['REMOTE_ADDR'] ?? ''), 5, 600)) {
        json_response(['error' => 'Too many submissions'], 429);
    }

    // Honeypot check
    if (!empty($data['honeypot'])) { json_response(['message' => 'OK']); return; }

    $id = generate_token(16);
    $stmt = $pdo->prepare("INSERT INTO form_submissions (id, page_id, form_type, data, ip_address) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$id, $pageId, $type, json_encode($data), $_SERVER['REMOTE_ADDR'] ?? '']);

    // Get page admin for notifications
    $stmt = $pdo->prepare("SELECT admin_id, title FROM pages WHERE id = ?");
    $stmt->execute([$pageId]);
    $pageInfo = $stmt->fetch();
    $adminId = $pageInfo['admin_id'] ?? null;

    // Notify admin
    if ($adminId) {
        $siteName = get_setting('site_name', 'BookMe');
        $body = "<h3>New $type from your page</h3><p>" . htmlspecialchars($data['name'] ?? 'Visitor') . " submitted a new $type form on <b>" . $pageInfo['title'] . "</b>.</p>";
        if (!empty($data['email'])) $body .= "<p>Email: " . $data['email'] . "</p>";
        $body .= "<p>Message: " . ($data['message'] ?? '') . "</p>";

        $adminEmail = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
        $adminEmail->execute([$adminId]);
        $email = $adminEmail->fetchColumn();
        if ($email) send_email($email, "New $type submission - $siteName", $body);

        // Create notification
        $stmt = $pdo->prepare("INSERT INTO notifications (id, admin_id, type, title, message) VALUES (?, ?, 'form', ?, ?)");
        $stmt->execute([generate_token(16), $adminId, "New $type submission", "$type submitted by " . ($data['name'] ?? 'Visitor')]);

        // WhatsApp notification
        $whatsappNumber = get_setting('whatsapp_number', '');
        if ($whatsappNumber) {
            send_whatsapp($whatsappNumber, "New $type from " . ($data['name'] ?? 'Visitor') . " on " . $pageInfo['title']);
        }
    }

    json_response(['message' => 'Submitted successfully'], 201);
}

// Handle form submissions
if ($method === 'POST' && preg_match('/submit-(.+)/', $_POST['action'] ?? '', $m)) {
    $type = $m[1];
    handle_form_submission($type, $_POST);
}

// Load availability via AJAX
if ($method === 'GET' && isset($_GET['load_availability'])) {
    $pageId = $_GET['page_id'];
    $date = $_GET['date'] ?? date('Y-m-d');
    $serviceId = $_GET['service_id'] ?? null;

    $stmt = $pdo->prepare("SELECT duration FROM services WHERE page_id = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$pageId]);
    $svc = $stmt->fetch();
    $duration = $svc ? $svc['duration'] : 30;

    $stmt = $pdo->prepare("SELECT s.*, ss.day_of_week, ss.start_time, ss.end_time FROM staff s LEFT JOIN staff_schedules ss ON s.id = ss.staff_id WHERE s.page_id = ? AND s.is_active = 1");
    $stmt->execute([$pageId]);
    $staffList = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT time_slot, staff_id, COUNT(*) as c FROM bookings WHERE page_id = ? AND date = ? AND status NOT IN ('cancelled','no_show') GROUP BY time_slot, staff_id");
    $stmt->execute([$pageId, $date]);
    $booked = [];
    while ($row = $stmt->fetch()) $booked[$row['staff_id'] . ':' . $row['time_slot']] = (int) $row['c'];

    $dayOfWeek = date('w', strtotime($date));
    $slots = [];
    foreach ($staffList as $staff) {
        if ((int)$staff['day_of_week'] !== (int)$dayOfWeek) continue;
        $start = strtotime($staff['start_time']);
        $end = strtotime($staff['end_time']);
        for ($t = $start; $t < $end - ($duration * 60); $t += 1800) {
            $slot = date('H:i', $t);
            $key = $staff['id'] . ':' . $slot;
            if (isset($booked[$key]) && $booked[$key] >= ($staff['max_attendees'] ?? 1)) continue;
            $slots[] = $slot;
        }
    }
    echo json_encode(['slots' => $slots, 'duration' => $duration]);
    exit;
}
