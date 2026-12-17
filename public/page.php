<?php if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}
?>
<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';

$slug = $_GET['slug'] ?? '';
$pdo = Database::getConnection();

$stmt = $pdo->prepare("SELECT * FROM pages WHERE slug = ? AND is_published = 1 AND deleted_at IS NULL");
$stmt->execute([$slug]);
$page = $stmt->fetch();

if (!$page) { http_response_code(404); echo '<h1>Page Not Found</h1>'; exit; }
$pdo->prepare("UPDATE pages SET views = views + 1 WHERE id = ?")->execute([$page['id']]);

// Fetch services & staff for this admin
$services = $pdo->prepare("SELECT * FROM services WHERE admin_id = ? AND is_active = 1 ORDER BY sort_order");
$services->execute([$page['admin_id']]);
$serviceList = $services->fetchAll();

$staff = $pdo->prepare("SELECT * FROM staff WHERE admin_id = ? AND is_active = 1");
$staff->execute([$page['admin_id']]);
$staffList = $staff->fetchAll();

$settings = $pdo->prepare("SELECT key_name, value FROM settings WHERE admin_id = ?");
$settings->execute([$page['admin_id']]);
$s = [];
foreach ($settings->fetchAll() as $r) $s[$r['key_name']] = $r['value'];

$primary = $s['primary_color'] ?? '#2563eb';
$secondary = $s['secondary_color'] ?? '#1e40af';
$content = json_decode($page['content'] ?? '[]', true) ?: [];
$seo = json_decode($page['seo'] ?? '{}', true) ?: [];
$pageSlug = $page['slug'];
$pageId = $page['id'];
$pageTitle = $page['title'];

header('Content-Type: text/html; charset=UTF-8');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($seo['title'] ?? $page['title']) ?></title>
<?php if ($seo['description']): ?><meta name="description" content="<?= htmlspecialchars($seo['description']) ?>"><?php endif; ?>
<?php if ($seo['keywords']): ?><meta name="keywords" content="<?= htmlspecialchars($seo['keywords']) ?>"><?php endif; ?>
<meta property="og:title" content="<?= htmlspecialchars($seo['title'] ?? $page['title']) ?>">
<meta property="og:description" content="<?= htmlspecialchars($seo['description'] ?? '') ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= $_SERVER['HTTP_HOST'] . '/p/' . $pageSlug ?>">
<style>
:root { --primary: <?= $primary ?>; --secondary: <?= $secondary ?>; }
* { box-sizing: border-box; }
body { margin: 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #1f2937; line-height: 1.6; }
.container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
.btn { display: inline-block; padding: 12px 28px; border-radius: 8px; font-weight: 600; text-decoration: none; transition: all 0.2s; border: none; cursor: pointer; font-size: 1rem; }
.btn-primary { background: var(--primary); color: #fff; }
.btn-primary:hover { background: var(--secondary); transform: translateY(-2px); }
.btn-secondary { background: #fff; color: var(--primary); border: 2px solid var(--primary); }
.btn-secondary:hover { background: var(--primary); color: #fff; }
input, select, textarea { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 1rem; font-family: inherit; }
input:focus, select:focus, textarea:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
.hero { background: linear-gradient(135deg, var(--primary), var(--secondary)); color: #fff; padding: 80px 20px; text-align: center; }
.hero h1 { font-size: 3rem; margin: 0 0 16px; }
.hero p { font-size: 1.25rem; opacity: 0.9; margin: 0 0 32px; }
section { padding: 60px 20px; }
.section-title { text-align: center; font-size: 2.25rem; margin: 0 0 48px; color: #111827; }
.services-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px; }
.service-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 24px; transition: all 0.3s; }
.service-card:hover { transform: translateY(-4px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
.service-card .icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 1.25rem; margin-bottom: 16px; }
.testimonials-grid, .gallery-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; }
.testimonial-card { background: #f9fafb; padding: 24px; border-radius: 12px; border-left: 4px solid var(--primary); }
.gallery-grid { grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); }
.gallery-item { aspect-ratio: 1; background: #f3f4f6; border-radius: 12px; overflow: hidden; }
.booking-form { background: #f9fafb; padding: 32px; border-radius: 12px; max-width: 600px; margin: 0 auto; }
.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
.contact-form { max-width: 600px; margin: 0 auto; }
.faq-item { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 12px; }
.faq-item summary { font-weight: 600; cursor: pointer; padding: 4px 0; }
.chat-button { position: fixed; bottom: 20px; right: 20px; width: 60px; height: 60px; border-radius: 50%; background: #25D366; color: #fff; border: none; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 100; font-size: 1.5rem; }
.chat-window { position: fixed; bottom: 90px; right: 20px; width: 360px; height: 500px; background: #fff; border-radius: 12px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); display: none; flex-direction: column; z-index: 100; }
.chat-window.open { display: flex; }
.chat-header { background: var(--primary); color: #fff; padding: 16px; border-radius: 12px 12px 0 0; display: flex; justify-content: space-between; align-items: center; }
.chat-body { flex: 1; overflow-y: auto; padding: 16px; }
.chat-message { margin-bottom: 12px; }
.chat-message.bot { background: #f3f4f6; padding: 12px; border-radius: 12px; }
.chat-message.user { background: var(--primary); color: #fff; padding: 12px; border-radius: 12px; text-align: right; margin-left: auto; max-width: 80%; }
.chat-input { padding: 16px; border-top: 1px solid #e5e7eb; display: flex; gap: 8px; }
@media (max-width: 768px) { .hero h1 { font-size: 2rem; } .form-row { grid-template-columns: 1fr; } .chat-window { width: 100%; right: 0; border-radius: 12px 12px 0 0; } }
.cta-section { background: var(--primary); color: #fff; text-align: center; padding: 80px 20px; }
.countdown { display: flex; gap: 16px; justify-content: center; }
.countdown-box { background: #fff; color: var(--primary); padding: 16px 24px; border-radius: 8px; text-align: center; }
.countdown-box .num { font-size: 2rem; font-weight: 700; display: block; }
</style>
<?php if (!empty($page['custom_css'])): ?><style><?= $page['custom_css'] ?></style><?php endif; ?>
</head>
<body>
<?php
foreach ($content as $element):
    $type = $element['type'] ?? '';
    $c = $element['content'] ?? [];
    ?>
    <?php if ($type === 'hero'): ?>
        <section class="hero" style="background: <?= htmlspecialchars($c['bg_color'] ?? 'linear-gradient(135deg, var(--primary), var(--secondary))') ?>;">
            <div class="container">
                <h1><?= htmlspecialchars($c['heading'] ?? 'Welcome') ?></h1>
                <?php if ($c['subheading']): ?><p><?= htmlspecialchars($c['subheading']) ?></p><?php endif; ?>
                <?php if ($c['cta_text']): ?><a href="#booking" class="btn btn-secondary"><?= htmlspecialchars($c['cta_text']) ?></a><?php endif; ?>
            </div>
        </section>
    <?php elseif ($type === 'text'): ?>
        <section><div class="container"><p style="font-size:1.1rem;"><?= nl2br(htmlspecialchars($c['text'] ?? '')) ?></p></div></section>
    <?php elseif ($type === 'services'): ?>
        <section id="services" style="background:<?= htmlspecialchars($c['bg_color'] ?? '#fff') ?>">
            <div class="container">
                <h2 class="section-title"><?= htmlspecialchars($c['title'] ?? 'Our Services') ?></h2>
                <div class="services-grid">
                    <?php foreach ($serviceList as $svc): ?>
                    <div class="service-card">
                        <div class="icon" style="background:<?= htmlspecialchars($svc['color']) ?>"><i class="fas fa-list-check"></i></div>
                        <h3><?= htmlspecialchars($svc['name']) ?></h3>
                        <p><?= htmlspecialchars($svc['description'] ?? '') ?></p>
                        <div style="margin-top:16px"><strong>$<?= number_format($svc['price'], 2) ?></strong> · <?= $svc['duration'] ?> min</div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (!$serviceList): ?><p style="text-align:center;color:#9ca3af;">No services configured yet.</p><?php endif; ?>
                </div>
            </div>
        </section>
    <?php elseif ($type === 'form'): ?>
        <section id="contact" style="background:#f9fafb">
            <div class="container">
                <h2 class="section-title"><?= htmlspecialchars($c['title'] ?? 'Contact Us') ?></h2>
                <form class="contact-form" id="contactForm" onsubmit="return submitContact(event)">
                    <div class="form-row">
                        <?php if (empty($c['hide_name'])): ?><div><label>Name</label><input type="text" name="name" required></div><?php endif; ?>
                        <?php if (empty($c['hide_email'])): ?><div><label>Email</label><input type="email" name="email" required></div><?php endif; ?>
                    </div>
                    <?php if (empty($c['hide_phone'])): ?><label>Phone</label><input type="tel" name="phone"><?php endif; ?>
                    <label>Message</label><textarea name="message" rows="4" required></textarea>
                    <button type="submit" class="btn btn-primary" style="margin-top:16px;width:100%">Send Message</button>
                    <div id="contact-result" style="margin-top:16px"></div>
                </form>
            </div>
        </section>
    <?php elseif ($type === 'booking'): ?>
        <section id="booking">
            <div class="container">
                <h2 class="section-title"><?= htmlspecialchars($c['title'] ?? 'Book an Appointment') ?></h2>
                <form class="booking-form" id="bookingForm" onsubmit="return submitBooking(event)">
                    <div class="form-row">
                        <div><label>Service</label><select name="service_id" id="b-service" required onchange="loadSlots()"><option value="">Select...</option>
                            <?php foreach ($serviceList as $svc): ?><option value="<?= $svc['id'] ?>" data-duration="<?= $svc['duration'] ?>"><?= htmlspecialchars($svc['name']) ?> - $<?= $svc['price'] ?></option><?php endforeach; ?>
                        </select></div>
                        <div><label>Staff (optional)</label><select name="staff_id"><option value="">Any staff</option>
                            <?php foreach ($staffList as $st): ?><option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['name']) ?></option><?php endforeach; ?>
                        </select></div>
                    </div>
                    <div class="form-row">
                        <div><label>Date</label><input type="date" name="date" id="b-date" required onchange="loadSlots()"></div>
                        <div><label>Time Slot</label><select name="time_slot" id="b-slot" required><option value="">Select date first</option></select></div>
                    </div>
                    <div class="form-row">
                        <div><label>Your Name</label><input type="text" name="name" required></div>
                        <div><label>Email</label><input type="email" name="email" required></div>
                    </div>
                    <label>Phone</label><input type="tel" name="phone" required>
                    <label>Notes</label><textarea name="notes" rows="2"></textarea>
                    <button type="submit" class="btn btn-primary" style="margin-top:16px;width:100%">Confirm Booking</button>
                    <div id="booking-result" style="margin-top:16px"></div>
                </form>
            </div>
        </section>
    <?php elseif ($type === 'cta'): ?>
        <section class="cta-section">
            <div class="container">
                <h2 style="font-size:2.25rem;margin:0 0 16px;"><?= htmlspecialchars($c['text'] ?? 'Ready to get started?') ?></h2>
                <?php if ($c['button_text']): ?><a href="<?= htmlspecialchars($c['button_link'] ?? '#') ?>" class="btn btn-secondary"><?= htmlspecialchars($c['button_text']) ?></a><?php endif; ?>
            </div>
        </section>
    <?php elseif ($type === 'image'): ?>
        <section><div class="container" style="text-align:center">
            <?php if ($c['src']): ?><img src="<?= htmlspecialchars($c['src']) ?>" alt="<?= htmlspecialchars($c['caption'] ?? '') ?>" style="max-width:100%;border-radius:12px;"><?php endif; ?>
            <?php if ($c['caption']): ?><p style="margin-top:12px;color:#6b7280;"><?= htmlspecialchars($c['caption']) ?></p><?php endif; ?>
        </div></section>
    <?php elseif ($type === 'video'): ?>
        <section><div class="container" style="text-align:center">
            <?php
            $url = $c['url'] ?? '';
            $embed = $url;
            if (preg_match('/youtube\.com\/watch\?v=([^&]+)/', $url, $m)) $embed = "https://www.youtube.com/embed/{$m[1]}";
            elseif (preg_match('/youtu\.be\/([^&]+)/', $url, $m)) $embed = "https://www.youtube.com/embed/{$m[1]}";
            elseif (preg_match('/vimeo\.com\/(\d+)/', $url, $m)) $embed = "https://player.vimeo.com/video/{$m[1]}";
            ?>
            <?php if ($embed): ?><iframe src="<?= htmlspecialchars($embed) ?>" width="100%" height="450" frameborder="0" allowfullscreen style="border-radius:12px;"></iframe><?php else: ?><p>Please add a YouTube or Vimeo URL</p><?php endif; ?>
        </div></section>
    <?php elseif ($type === 'gallery'): ?>
        <section><div class="container">
            <h2 class="section-title">Gallery</h2>
            <div class="gallery-grid">
                <?php foreach (($c['images'] ?? []) as $img): ?><div class="gallery-item"><img src="<?= htmlspecialchars($img) ?>" style="width:100%;height:100%;object-fit:cover;"></div><?php endforeach; ?>
                <?php if (empty($c['images'])): for ($i = 0; $i < 6; $i++): ?><div class="gallery-item" style="background:#e5e7eb;display:flex;align-items:center;justify-content:center;color:#9ca3af;"><i class="fas fa-image fa-3x"></i></div><?php endfor; endif; ?>
            </div>
        </div></section>
    <?php elseif ($type === 'testimonials'): ?>
        <section style="background:#f9fafb"><div class="container">
            <h2 class="section-title"><?= htmlspecialchars($c['title'] ?? 'What Clients Say') ?></h2>
            <div class="testimonials-grid">
                <?php foreach (($c['items'] ?? [['name'=>'Happy Client','text'=>'Excellent service!','rating'=>5]]) as $t): ?>
                <div class="testimonial-card">
                    <div style="color:#fbbf24;margin-bottom:8px;"><?= str_repeat('★', (int)($t['rating'] ?? 5)) ?></div>
                    <p>"<?= htmlspecialchars($t['text'] ?? '') ?>"</p>
                    <strong><?= htmlspecialchars($t['name'] ?? '') ?></strong>
                </div>
                <?php endforeach; ?>
            </div>
        </div></section>
    <?php elseif ($type === 'faq'): ?>
        <section><div class="container">
            <h2 class="section-title"><?= htmlspecialchars($c['title'] ?? 'FAQ') ?></h2>
            <?php foreach (($c['items'] ?? [['q'=>'Question?','a'=>'Answer here.']]) as $faq): ?>
            <div class="faq-item"><details><summary><?= htmlspecialchars($faq['q'] ?? '') ?></summary><p><?= htmlspecialchars($faq['a'] ?? '') ?></p></details></div>
            <?php endforeach; ?>
        </div></section>
    <?php elseif ($type === 'chat'): ?>
        <button class="chat-button" onclick="toggleChat()" id="chat-btn"><i class="fas fa-comments"></i></button>
        <div class="chat-window" id="chat-window">
            <div class="chat-header"><span><?= htmlspecialchars($c['title'] ?? 'Chat with us') ?></span><button onclick="toggleChat()" style="background:none;border:none;color:#fff;font-size:1.2rem;cursor:pointer;">×</button></div>
            <div class="chat-body" id="chat-body">
                <div class="chat-message bot"><strong>👋 Hi! How can I help you?</strong><br><br>What would you like to do?<br><button onclick="chatOption('services')" class="btn btn-primary" style="margin-top:8px;font-size:0.9rem;padding:8px 16px;">View Services</button> <button onclick="chatOption('booking')" class="btn btn-primary" style="margin-top:8px;font-size:0.9rem;padding:8px 16px;">Book Now</button> <button onclick="chatOption('contact')" class="btn btn-primary" style="margin-top:8px;font-size:0.9rem;padding:8px 16px;">Contact</button></div>
            </div>
            <form class="chat-input" onsubmit="sendChatMsg(event)"><input type="text" id="chat-input" placeholder="Type message..." required><button type="submit" class="btn btn-primary">Send</button></form>
        </div>
    <?php elseif ($type === 'countdown'): ?>
        <section><div class="container" style="text-align:center">
            <h2><?= htmlspecialchars($c['title'] ?? 'Limited Time Offer') ?></h2>
            <div class="countdown" id="countdown-timer" data-target="<?= htmlspecialchars($c['target_date'] ?? '') ?>">
                <div class="countdown-box"><span class="num" id="cd-days">00</span><small>Days</small></div>
                <div class="countdown-box"><span class="num" id="cd-hours">00</span><small>Hours</small></div>
                <div class="countdown-box"><span class="num" id="cd-mins">00</span><small>Mins</small></div>
                <div class="countdown-box"><span class="num" id="cd-secs">00</span><small>Secs</small></div>
            </div>
        </div></section>
    <?php elseif ($type === 'social'): ?>
        <section style="padding:32px 20px"><div class="container" style="text-align:center">
            <div style="display:flex;gap:16px;justify-content:center;flex-wrap:wrap;">
                <?php if (!empty($c['facebook'])): ?><a href="<?= htmlspecialchars($c['facebook']) ?>" class="btn" style="background:#1877F2;color:#fff;"><i class="fab fa-facebook-f"></i></a><?php endif; ?>
                <?php if (!empty($c['twitter'])): ?><a href="<?= htmlspecialchars($c['twitter']) ?>" class="btn" style="background:#1DA1F2;color:#fff;"><i class="fab fa-twitter"></i></a><?php endif; ?>
                <?php if (!empty($c['instagram'])): ?><a href="<?= htmlspecialchars($c['instagram']) ?>" class="btn" style="background:#E4405F;color:#fff;"><i class="fab fa-instagram"></i></a><?php endif; ?>
                <?php if (!empty($c['linkedin'])): ?><a href="<?= htmlspecialchars($c['linkedin']) ?>" class="btn" style="background:#0A66C2;color:#fff;"><i class="fab fa-linkedin-in"></i></a><?php endif; ?>
                <?php if (!empty($c['youtube'])): ?><a href="<?= htmlspecialchars($c['youtube']) ?>" class="btn" style="background:#FF0000;color:#fff;"><i class="fab fa-youtube"></i></a><?php endif; ?>
                <?php if (!empty($c['whatsapp'])): ?><a href="https://wa.me/<?= preg_replace('/[^0-9]/','',$c['whatsapp']) ?>" class="btn" style="background:#25D366;color:#fff;"><i class="fab fa-whatsapp"></i></a><?php endif; ?>
            </div>
        </div></section>
    <?php elseif ($type === 'html'): ?>
        <section><div class="container"><?= $c['code'] ?? '' ?></div></section>
    <?php elseif ($type === 'map'): ?>
        <section><div class="container" style="text-align:center">
            <?php if (!empty($c['address'])): ?><iframe src="https://www.google.com/maps?q=<?= urlencode($c['address']) ?>&output=embed" width="100%" height="400" style="border:0;border-radius:12px;" allowfullscreen></iframe><?php endif; ?>
        </div></section>
    <?php elseif ($type === 'staff'): ?>
        <section><div class="container">
            <h2 class="section-title"><?= htmlspecialchars($c['title'] ?? 'Our Team') ?></h2>
            <div class="services-grid">
                <?php foreach ($staffList as $st): ?>
                <div class="service-card" style="text-align:center">
                    <div class="icon" style="background:<?= htmlspecialchars($st['color'] ?? '#3b82f6') ?>;margin:0 auto 16px;"><?= strtoupper(substr($st['name'],0,1)) ?></div>
                    <h3><?= htmlspecialchars($st['name']) ?></h3>
                    <p style="color:#6b7280;"><?= htmlspecialchars($st['role'] ?? '') ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div></section>
    <?php endif; ?>
<?php endforeach; ?>

<footer style="background:#111827;color:#9ca3af;padding:40px 20px;text-align:center">
    <div class="container">
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($s['business_name'] ?? $pageTitle) ?>. All rights reserved.</p>
        <p style="font-size:0.875rem;margin-top:8px;">Powered by <a href="/" style="color:#fff;">BookMe</a></p>
    </div>
</footer>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script>
const pageId = '<?= $pageId ?>';
const API_BASE = '/api';

function submitContact(e) {
    e.preventDefault();
    var form = e.target;
    var data = Object.fromEntries(new FormData(form));
    data.page_id = pageId;
    fetch(API_BASE + '/contacts.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(data)})
        .then(r => r.json()).then(d => {
            document.getElementById('contact-result').innerHTML = '<div style="background:#dcfce7;color:#166534;padding:12px;border-radius:8px;">Thanks! We received your message.</div>';
            form.reset();
        });
    return false;
}

function submitBooking(e) {
    e.preventDefault();
    var form = e.target;
    var data = Object.fromEntries(new FormData(form));
    data.page_id = pageId;
    data.service_name = document.querySelector('#b-service option:checked')?.textContent || '';
    fetch(API_BASE + '/bookings.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(data)})
        .then(r => r.json()).then(d => {
            if (d.success) {
                document.getElementById('booking-result').innerHTML = '<div style="background:#dcfce7;color:#166534;padding:12px;border-radius:8px;"><strong>✓ Booking confirmed!</strong><br>Check your email for details.<br><a href="/manage/' + d.manage_token + '" target="_blank">Manage booking</a></div>';
                form.reset();
            } else {
                document.getElementById('booking-result').innerHTML = '<div style="background:#fee2e2;color:#991b1b;padding:12px;border-radius:8px;">Error: ' + (d.error || 'Something went wrong') + '</div>';
            }
        });
    return false;
}

function loadSlots() {
    var date = document.getElementById('b-date').value;
    var serviceId = document.getElementById('b-service').value;
    if (!date || !serviceId) return;
    var staffId = document.querySelector('[name=staff_id]').value;
    var params = new URLSearchParams({date, service_id: serviceId});
    if (staffId) params.set('staff_id', staffId);
    fetch(API_BASE + '/availability.php?' + params).then(r => r.json()).then(d => {
        var select = document.getElementById('b-slot');
        select.innerHTML = '<option value="">Select...</option>';
        (d.slots || []).forEach(s => select.innerHTML += '<option value="' + s + '">' + s + '</option>');
    });
}

function toggleChat() { document.getElementById('chat-window').classList.toggle('open'); }

function chatOption(opt) {
    var body = document.getElementById('chat-body');
    if (opt === 'services') {
        body.innerHTML += '<div class="chat-message user">View Services</div>';
        var html = '<div class="chat-message bot"><strong>Our Services:</strong><br>';
        <?php foreach ($serviceList as $s): ?>
        html += '<div style="margin:8px 0;padding:8px;background:#fff;border-radius:6px;"><strong><?= addslashes($s['name']) ?></strong> - $<?= $s['price'] ?></div>';
        <?php endforeach; ?>
        html += '<button onclick="chatOption(\'booking\')" class="btn btn-primary" style="margin-top:8px;font-size:0.9rem;padding:8px 16px;">Book Now</button></div>';
        body.innerHTML += html;
    } else if (opt === 'booking') {
        body.innerHTML += '<div class="chat-message user">Book Now</div><div class="chat-message bot">Great! <a href="#booking" onclick="document.getElementById(\'chat-window\').classList.remove(\'open\')" class="btn btn-primary" style="margin-top:8px;font-size:0.9rem;padding:8px 16px;">Open Booking Form</a></div>';
    } else if (opt === 'contact') {
        body.innerHTML += '<div class="chat-message user">Contact</div><div class="chat-message bot"><a href="#contact" onclick="document.getElementById(\'chat-window\').classList.remove(\'open\')" class="btn btn-primary" style="margin-top:8px;font-size:0.9rem;padding:8px 16px;">Open Contact Form</a></div>';
    }
    body.scrollTop = body.scrollHeight;
}

function sendChatMsg(e) {
    e.preventDefault();
    var input = document.getElementById('chat-input');
    var msg = input.value.trim();
    if (!msg) return;
    var body = document.getElementById('chat-body');
    body.innerHTML += '<div class="chat-message user">' + msg.replace(/</g,'&lt;') + '</div>';
    input.value = '';
    fetch(API_BASE + '/chat.php', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({page_id: pageId, message: msg, sender_type: 'visitor'})})
        .then(r => r.json()).then(d => {
            body.innerHTML += '<div class="chat-message bot">' + (d.reply || 'Thanks! Our team will follow up.') + '</div>';
            body.scrollTop = body.scrollHeight;
        });
}

// Countdown timer
var cd = document.getElementById('countdown-timer');
if (cd && cd.dataset.target) {
    var target = new Date(cd.dataset.target).getTime();
    setInterval(function() {
        var now = new Date().getTime();
        var diff = target - now;
        if (diff < 0) return;
        document.getElementById('cd-days').textContent = Math.floor(diff / (1000 * 60 * 60 * 24));
        document.getElementById('cd-hours').textContent = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        document.getElementById('cd-mins').textContent = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
        document.getElementById('cd-secs').textContent = Math.floor((diff % (1000 * 60)) / 1000);
    }, 1000);
}
</script>
<?php if (!empty($page['custom_js'])): ?><script><?= $page['custom_js'] ?></script><?php endif; ?>
</body>
</html>
