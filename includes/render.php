<?php
/**
 * BookMe — Rich Page Renderer
 * Renders all block types with full customization support.
 */

if (!function_exists('render_block')) {
function render_block($type, $content, $styles = [], $services = [], $staff = [], $settings = []) {
    $c = (array)$content;
    $s = (array)$styles;

    switch ($type) {
        case 'hero':
            $bg = !empty($s['backgroundImage']) ? "url('" . htmlspecialchars($s['backgroundImage']) . "') center/cover" : ($s['bg'] ?? 'linear-gradient(135deg, var(--primary), var(--secondary))');
            $ta = $s['textAlign'] ?? 'center';
            $_height = preg_replace('/[^0-9]/', '', (string)($s['height'] ?? '500px'));
            echo "<section style='background:$bg;min-height:" . $_height . "px;display:flex;align-items:center;color:#fff;text-align:center;padding:64px 20px;'><div class='container'><div style='max-width:800px;margin:0 auto;'>";
            if (!empty($c['badge'])) echo "<span class='inline-block bg-white/20 px-3 py-1 rounded-full text-xs font-medium mb-4'>" . e($c['badge']) . "</span>";
            echo "<h1 style='font-size:clamp(2rem,5vw,3.5rem);margin:0 0 16px;font-weight:800;'>" . e($c['title'] ?? '') . "</h1>";
            echo "<p style='font-size:1.25rem;opacity:0.95;margin:0 0 24px;'>" . e($c['subtitle'] ?? '') . "</p>";
            echo "<div class='flex flex-wrap gap-3 justify-$ta'>";
            if (!empty($c['buttonText'])) echo "<a href='" . htmlspecialchars($c['buttonUrl'] ?? '#') . "' class='btn btn-secondary'>" . e($c['buttonText']) . "</a>";
            if (!empty($c['buttonText2'])) echo "<a href='" . htmlspecialchars($c['buttonUrl2'] ?? '#') . "' class='btn btn-outline-white'>" . e($c['buttonText2']) . "</a>";
            echo "</div></div></div></section>";
            break;

        case 'services':
            echo "<section class='py-16 px-4 bg-white'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='grid gap-6' style='grid-template-columns:repeat(auto-fit,minmax(280px,1fr));'>";
            $items = !empty($services) ? $services : ($c['items'] ?? []);
            foreach ($items as $svc) {
                if (is_object($svc)) $svc = (array)$svc;
                $col = $svc['color'] ?? '#3b82f6';
                echo "<div class='p-6 rounded-xl border border-gray-200 bg-white hover:shadow-lg transition'><div class='w-14 h-14 rounded-xl flex items-center justify-center text-white text-2xl mb-4' style='background:$col'><i class='" . ($svc['icon'] ?? 'fas fa-check') . "'></i></div>";
                echo "<h3 class='text-lg font-bold mb-2'>" . e($svc['name'] ?? '') . "</h3>";
                echo "<p class='text-sm text-gray-600 mb-4'>" . e($svc['description'] ?? '') . "</p>";
                if (isset($svc['price'])) echo "<div class='text-xl font-bold mb-1'>" . format_currency($svc['price'], $svc['currency'] ?? 'USD') . "</div>";
                if (!empty($svc['duration'])) echo "<div class='text-xs text-gray-500 mb-4'><i class='far fa-clock'></i> " . $svc['duration'] . " min</div>";
                echo "<a href='#booking' class='btn btn-sm'>Book Now</a></div>";
            }
            echo "</div></div></section>";
            break;

        case 'about':
            echo "<section class='py-16 px-4 bg-gray-50'><div class='container'><div class='grid md:grid-cols-2 gap-12 items-center'>";
            if (($s['imagePosition'] ?? 'left') === 'left' && !empty($c['image'])) echo "<div><img src='" . htmlspecialchars($c['image']) . "' class='rounded-xl w-full'></div>";
            echo "<div>";
            if (!empty($c['subtitle'])) echo "<div class='text-sm text-blue-600 font-semibold uppercase mb-2'>" . e($c['subtitle']) . "</div>";
            if (!empty($c['title'])) echo "<h2 class='text-3xl font-bold mb-4'>" . e($c['title']) . "</h2>";
            echo "<div class='text-gray-600 mb-6 leading-relaxed'>" . nl2br(e($c['content'] ?? '')) . "</div>";
            if (!empty($c['buttonText'])) echo "<a href='" . htmlspecialchars($c['buttonUrl'] ?? '#') . "' class='btn btn-primary'>" . e($c['buttonText']) . "</a>";
            echo "</div>";
            if (($s['imagePosition'] ?? 'left') !== 'left' && !empty($c['image'])) echo "<div><img src='" . htmlspecialchars($c['image']) . "' class='rounded-xl w-full'></div>";
            echo "</div></div></section>";
            break;

        case 'staff':
            echo "<section class='py-16 px-4'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='grid gap-6 md:grid-cols-2 lg:grid-cols-3'>";
            foreach ($staff as $st) {
                if (is_object($st)) $st = (array)$st;
                $col = $st['color'] ?? '#3b82f6';
                echo "<div class='text-center bg-white rounded-xl border border-gray-200 overflow-hidden hover:shadow-xl transition'>";
                if (!empty($st['photo'])) echo "<img src='" . htmlspecialchars($st['photo']) . "' class='w-full h-48 object-cover'>";
                else echo "<div class='w-full h-48 flex items-center justify-center text-white text-5xl' style='background:$col'>" . strtoupper(substr($st['name'] ?? 'U', 0, 1)) . "</div>";
                echo "<div class='p-4'><h3 class='font-bold'>" . e($st['name'] ?? '') . "</h3><p class='text-sm text-gray-500'>" . e($st['role'] ?? '') . "</p>";
                if (!empty($st['bio'])) echo "<p class='text-xs text-gray-400 mt-2'>" . e($st['bio']) . "</p></div></div>";
            }
            echo "</div></div></section>";
            break;

        case 'pricing':
            echo "<section class='py-16 px-4 bg-white'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='grid gap-6 md:grid-cols-3'>";
            foreach ($c['plans'] ?? [] as $p) {
                if (is_string($p)) $p = ['name'=>$p,'price'=>'','features'=>[],'buttonText'=>'Get Started'];
                $feat = $p['featured'] ?? false;
                $cls = $feat ? 'border-2 border-blue-500' : 'border border-gray-200';
                $ribbon = $feat ? "<div class='absolute top-0 right-0 bg-blue-500 text-white px-3 py-1 text-xs rounded-bl-lg font-medium'>POPULAR</div>" : "";
                echo "<div class='rounded-xl p-6 bg-white relative $cls'>$ribbon<h3 class='text-2xl font-bold'>" . e($p['name'] ?? '') . "</h3>";
                echo "<div class='text-4xl font-extrabold my-4'>" . ($p['currency'] ?? '$') . e($p['price'] ?? '') . "<span class='text-base text-gray-500 font-normal'>/" . e($p['period'] ?? 'mo') . "</span></div>";
                echo "<ul class='space-y-2 mb-6 text-sm'>";
                foreach (($p['features'] ?? []) as $f) echo "<li><i class='fas fa-check text-green-500'></i> " . e($f) . "</li>";
                echo "</ul><a href='" . htmlspecialchars($p['buttonUrl'] ?? '#') . "' class='btn " . ($feat ? 'btn-primary' : 'btn-secondary') . " w-full'>" . e($p['buttonText'] ?? 'Get Started') . "</a></div>";
            }
            echo "</div></div></section>";
            break;

        case 'testimonials':
            echo "<section class='py-16 px-4 bg-gray-50'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='grid gap-6 md:grid-cols-2 lg:grid-cols-3'>";
            foreach ($c['items'] ?? [] as $t) {
                if (is_string($t)) $t = ['name'=>$t,'text'=>'','rating'=>5];
                $r = (int)($t['rating'] ?? 5);
                echo "<div class='bg-white rounded-xl p-6 shadow-sm border-l-4 border-blue-500'><div class='text-yellow-400 mb-3'>" . str_repeat('★', $r) . str_repeat('☆', max(0, 5 - $r)) . "</div>";
                echo "<p class='italic mb-4'>\"" . e($t['text'] ?? '') . "\"</p>";
                echo "<div class='font-bold'>" . e($t['name'] ?? '') . "</div>";
                if (!empty($t['role'])) echo "<div class='text-xs text-gray-500'>" . e($t['role']) . "</div></div>";
            }
            echo "</div></div></section>";
            break;

        case 'gallery':
            echo "<section class='py-16 px-4'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='grid gap-4 grid-cols-2 md:grid-cols-4'>";
            foreach ($c['images'] ?? [] as $img) {
                if (is_array($img)) $img = $img['url'] ?? '';
                echo "<a href='" . htmlspecialchars($img) . "' target='_blank' class='aspect-square rounded-lg overflow-hidden'><img src='" . htmlspecialchars($img) . "' class='w-full h-full object-cover hover:scale-110 transition duration-500' loading='lazy'></a>";
            }
            if (empty($c['images'])) { for ($i = 0; $i < 8; $i++) echo "<div class='aspect-square bg-gray-100 rounded-lg flex items-center justify-center text-gray-300'><i class='fas fa-image fa-3x'></i></div>"; }
            echo "</div></div></section>";
            break;

        case 'faq':
            echo "<section class='py-16 px-4 bg-white'><div class='container max-w-3xl'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='space-y-3'>";
            foreach ($c['items'] ?? [] as $faq) {
                if (is_string($faq)) $faq = ['q'=>$faq,'a'=>''];
                echo "<details class='bg-white border border-gray-200 rounded-lg p-4'><summary class='font-semibold cursor-pointer flex justify-between'>" . e($faq['q'] ?? '') . " <i class='fas fa-chevron-down text-sm text-gray-400'></i></summary><p class='mt-3 text-gray-600 text-sm'>" . e($faq['a'] ?? '') . "</p></details>";
            }
            echo "</div></div></section>";
            break;

        case 'cta':
            echo "<section class='py-20 px-4 text-center text-white' style='background:" . ($s['bg'] ?? 'var(--primary)') . ";'><div class='container'><h2 class='text-3xl font-bold mb-4'>" . e($c['text'] ?? 'Ready?') . "</h2>";
            if (!empty($c['subtext'])) echo "<p class='mb-6 text-lg opacity-90'>" . e($c['subtext']) . "</p>";
            if (!empty($c['buttonText'])) echo "<a href='" . htmlspecialchars($c['buttonUrl'] ?? '#') . "' class='bg-white text-gray-900 px-8 py-3 rounded-lg font-medium hover:bg-gray-100 transition'>" . e($c['buttonText']) . "</a>";
            echo "</div></section>";
            break;

        case 'contact':
            echo "<section class='py-16 px-4 bg-white'><div class='container max-w-4xl'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='grid md:grid-cols-2 gap-8'>";
            echo "<div><form id='contactForm' onsubmit='return submitContact(event)'>";
            foreach (['name'=>'Your Name','email'=>'Email','phone'=>'Phone'] as $fn => $fl) {
                $req = ($fn !== 'phone') ? ' required' : '';
                $tp = $fn === 'email' ? 'email' : ($fn === 'phone' ? 'tel' : 'text');
                echo "<input type='" . e($tp) . "' name='" . e($fn) . "' placeholder='" . e($fl) . "' class='w-full p-3 border rounded-lg mb-3$req'>";
            }
            echo "<textarea name='message' placeholder='Message' rows='5' class='w-full p-3 border rounded-lg mb-3' required></textarea>";
            echo "<button type='submit' class='btn btn-primary w-full'>Send Message</button><div id='contactResult' class='mt-3'></div></form></div>";
            echo "<div class='space-y-4'>";
            if (!empty($c['address'])) echo "<div><i class='fas fa-map-marker-alt text-blue-600 mr-2'></i>" . nl2br(e($c['address'])) . "</div>";
            if (!empty($c['phone'])) echo "<div><i class='fas fa-phone text-blue-600 mr-2'></i>" . e($c['phone']) . "</div>";
            if (!empty($c['email'])) echo "<div><i class='fas fa-envelope text-blue-600 mr-2'></i>" . e($c['email']) . "</div>";
            if (!empty($c['hours'])) echo "<div><i class='fas fa-clock text-blue-600 mr-2'></i>" . nl2br(e($c['hours'])) . "</div>";
            echo "</div></div></div></section>";
            break;

        case 'booking':
            $svcOpts = "<option value=''>Select...</option>";
            foreach ($services as $svc) {
                $svcOpts .= "<option value='" . htmlspecialchars($svc['id']) . "' data-duration='" . (int)$svc['duration'] . "'>" . e($svc['name']) . " - " . format_currency($svc['price'], $svc['currency'] ?? 'USD') . "</option>";
            }
            $stOpts = "<option value=''>Any staff</option>";
            foreach ($staff as $st) {
                if (is_object($st)) $st = (array)$st;
                $stOpts .= "<option value='" . htmlspecialchars($st['id'] ?? '') . "'>" . e($st['name'] ?? '') . "</option>";
            }
            echo "<section id='booking' class='py-16 px-4 bg-gray-50'><div class='container max-w-2xl'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='bg-white rounded-xl shadow-sm border p-6'>";
            echo "<form id='bookingForm' onsubmit='return submitBooking(event)'>";
            echo "<div class='grid md:grid-cols-2 gap-3 mb-3'>";
            echo "<div><label class='text-sm text-gray-600'>Service</label><select name='service_id' class='w-full p-3 border rounded-lg' required onchange='loadSlots()'>$svcOpts</select></div>";
            echo "<div><label class='text-sm text-gray-600'>Staff</label><select name='staff_id' class='w-full p-3 border rounded-lg'>$stOpts</select></div>";
            echo "</div>";
            echo "<div class='grid md:grid-cols-2 gap-3 mb-3'>";
            echo "<div><label class='text-sm text-gray-600'>Date</label><input type='date' name='date' required class='w-full p-3 border rounded-lg' onchange='loadSlots()' min='" . date('Y-m-d') . "'></div>";
            echo "<div><label class='text-sm text-gray-600'>Time</label><select name='time_slot' required class='w-full p-3 border rounded-lg'><option value=''>Select date first</option></select></div>";
            echo "</div>";
            echo "<div class='grid md:grid-cols-2 gap-3 mb-3'>";
            echo "<div><label class='text-sm text-gray-600'>Name</label><input type='text' name='name' required class='w-full p-3 border rounded-lg'></div>";
            echo "<div><label class='text-sm text-gray-600'>Email</label><input type='email' name='email' required class='w-full p-3 border rounded-lg'></div>";
            echo "</div>";
            echo "<div class='mb-3'><label class='text-sm text-gray-600'>Phone</label><input type='tel' name='phone' required class='w-full p-3 border rounded-lg'></div>";
            echo "<div class='mb-3'><label class='text-sm text-gray-600'>Notes</label><textarea name='notes' rows='2' class='w-full p-3 border rounded-lg'></textarea></div>";
            echo "<button type='submit' class='btn btn-primary w-full'>Confirm Booking</button><div id='bookingResult' class='mt-3'></div></form></div></div></section>";
            break;

        case 'countdown':
            echo "<section class='py-16 px-4 text-center text-white' style='background:" . ($s['bg'] ?? 'linear-gradient(135deg,#1e40af,#2563eb)') . ";'><div class='container'>";
            echo "<h2 class='text-3xl font-bold mb-6'>" . e($c['title'] ?? '') . "</h2>";
            echo "<div class='flex justify-center gap-4'>";
            foreach (['days'=>'Days','hours'=>'Hours','mins'=>'Mins','secs'=>'Secs'] as $id => $label) {
                echo "<div class='bg-white/10 px-4 py-3 rounded-lg min-w-[80px]'><div class='text-3xl font-bold' id='cd-$id'>00</div><div class='text-xs uppercase'>$label</div></div>";
            }
            echo "</div>";
            if (!empty($c['subtitle'])) echo "<p class='mt-6'>" . e($c['subtitle']) . "</p>";
            echo "</div></section>";
            break;

        case 'video':
            echo "<section class='py-12 px-4'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            $url = $c['url'] ?? '';
            $embed = $url;
            if (preg_match('/youtube\.com\/watch\?v=([^&]+)/', $url, $m)) $embed = "https://www.youtube.com/embed/{$m[1]}";
            elseif (preg_match('/youtu\.be\/([^&]+)/', $url, $m)) $embed = "https://www.youtube.com/embed/{$m[1]}";
            elseif (preg_match('/vimeo\.com\/(\d+)/', $url, $m)) $embed = "https://player.vimeo.com/video/{$m[1]}";
            if ($embed) echo "<div class='aspect-video rounded-xl overflow-hidden'><iframe src='" . htmlspecialchars($embed) . "' class='w-full h-full' frameborder='0' allowfullscreen></iframe></div>";
            echo "</div></section>";
            break;

        case 'map':
            echo "<section><div class='container'>";
            if (!empty($c['address'])) {
                echo "<iframe src='https://www.google.com/maps?q=" . urlencode($c['address']) . "&output=embed' class='w-full rounded-xl' style='height:" . ($s['height'] ?? '400px') . ";border:0;' loading='lazy'></iframe>";
            }
            echo "</div></section>";
            break;

        case 'social':
            echo "<section class='py-8 px-4'><div class='container text-center'><div class='flex gap-3 justify-center flex-wrap'>";
            $sm = ['facebook'=>'#1877F2','twitter'=>'#1DA1F2','instagram'=>'#E4405F','linkedin'=>'#0A66C2','youtube'=>'#FF0000','telegram'=>'#0088cc','pinterest'=>'#E60023'];
            foreach ($sm as $k => $col) {
                $url = $c[$k] ?? '';
                if (!$url) continue;
                $icon = 'fab fa-' . ($k === 'linkedin' ? 'linkedin-in' : ($k === 'telegram' ? 'telegram-plane' : $k));
                echo "<a href='" . htmlspecialchars($url) . "' target='_blank' rel='noopener' class='w-11 h-11 rounded-full flex items-center justify-center text-white hover:scale-110 transition' style='background:$col'><i class='$icon'></i></a>";
            }
            if (!empty($c['whatsapp'])) {
                $wa = preg_replace('/[^0-9]/', '', $c['whatsapp']);
                echo "<a href='https://wa.me/$wa?text=" . urlencode($c['whatsappMessage'] ?? 'Hi!') . "' target='_blank' class='w-11 h-11 bg-green-500 rounded-full flex items-center justify-center text-white hover:scale-110 transition'><i class='fab fa-whatsapp'></i></a>";
            }
            echo "</div></div></section>";
            break;

        case 'image':
            echo "<section class='py-12 px-4'><div class='container text-center'>";
            if (!empty($c['image'])) echo "<img src='" . htmlspecialchars($c['image']) . "' class='mx-auto " . ($s['shape'] ?? 'rounded-xl') . " max-w-full shadow-lg'>";
            if (!empty($c['caption'])) echo "<p class='mt-3 text-gray-600 italic'>" . e($c['caption']) . "</p>";
            echo "</div></section>";
            break;

        case 'html':
            echo "<section class='py-12 px-4'><div class='container'>" . e($c['html'] ?? '') . "</div></section>";
            break;

        case 'features_grid':
            echo "<section class='py-16 px-4'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='grid gap-6' style='grid-template-columns:repeat(auto-fit,minmax(220px,1fr));'>";
            foreach ($c['items'] ?? [] as $f) {
                if (is_string($f)) $f = ['title'=>$f,'description'=>'','icon'=>'fas fa-check'];
                echo "<div class='text-center p-6'><div class='w-16 h-16 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl' style='background:" . ($f['iconColor'] ?? '#3b82f6') . "20;color:" . ($f['iconColor'] ?? '#3b82f6') . ";'><i class='" . ($f['icon'] ?? 'fas fa-check') . "'></i></div>";
                echo "<h3 class='font-bold mb-2'>" . e($f['title'] ?? '') . "</h3>";
                echo "<p class='text-sm text-gray-600'>" . e($f['description'] ?? '') . "</p></div>";
            }
            echo "</div></div></section>";
            break;

        case 'stats':
            echo "<section class='py-16 px-4 text-white' style='background:" . ($s['bg'] ?? 'var(--primary)') . ";'><div class='container'><div class='grid gap-6 md:grid-cols-" . max(1, count($c['items'] ?? [])) . "'>";
            foreach ($c['items'] ?? [] as $st) {
                echo "<div class='text-center'><div class='text-5xl font-extrabold mb-2'>" . e($st['number'] ?? '') . "</div><div class='text-sm uppercase opacity-90'>" . e($st['label'] ?? '') . "</div></div>";
            }
            echo "</div></div></section>";
            break;

        case 'newsletter':
            echo "<section class='py-16 px-4 bg-gray-50'><div class='container max-w-2xl text-center'>";
            if (!empty($c['title'])) echo "<h2 class='text-3xl font-bold mb-4'>" . e($c['title']) . "</h2>";
            if (!empty($c['subtitle'])) echo "<p class='text-gray-600 mb-6'>" . e($c['subtitle']) . "</p>";
            echo "<form class='flex gap-2 justify-center flex-wrap' onsubmit='event.preventDefault();this.querySelector(\"button\").textContent=\"Done!\";this.querySelector(\"input\").disabled=true;'>";
            echo "<input type='email' placeholder='your@email.com' class='px-4 py-3 border rounded-lg flex-1 max-w-md' required>";
            echo "<button class='btn btn-primary'>Subscribe</button></form></div></section>";
            break;

        case 'spacer':
            echo "<div style='height:" . ($s['height'] ?? '40px') . "'></div>";
            break;

        case 'logo_cloud':
            echo "<section class='py-12 px-4 bg-gray-50'><div class='container text-center'>";
            if (!empty($c['title'])) echo "<p class='text-sm text-gray-500 uppercase tracking-wider mb-6'>" . e($c['title']) . "</p>";
            echo "<div class='flex flex-wrap justify-center items-center gap-8'>";
            foreach ($c['logos'] ?? [] as $l) {
                $u = is_array($l) ? $l['url'] : $l;
                echo "<img src='" . htmlspecialchars($u) . "' alt='logo' class='h-10 opacity-40 grayscale hover:grayscale-0 hover:opacity-100 transition' onerror='this.style.display=\"none\"'>";
            }
            echo "</div></div></section>";
            break;

        case 'shop': {
            $cat = $c['category'] ?? '';
            $showCats = !empty($c['show_categories']) ? '1' : '0';
            $adminId = $settings['adminId'] ?? '';
            echo "<section id='shop' class='py-16 px-4 bg-gray-50'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='flex flex-wrap justify-center gap-2 mb-6' id='shop-filters'></div>";
            echo "<div id='shop-grid' class='grid gap-6 md:grid-cols-2 lg:grid-cols-4' data-admin-id='" . htmlspecialchars($adminId) . "' data-category='" . htmlspecialchars($cat) . "' data-show-categories='" . $showCats . "'></div>";
            echo "</div></section>";
            break;
        }

        case 'product_grid': {
            $adminId = $settings['adminId'] ?? '';
            $cat = $c['category'] ?? '';
            $limit = (int)($c['limit'] ?? 8);
            $showFilter = !empty($c['show_filter']) ? '1' : '0';
            echo "<section class='py-12 px-4'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            if ($showFilter) echo "<div class='flex flex-wrap gap-2 justify-center mb-6' id='pg-filters'></div>";
            echo "<div id='product-grid-" . htmlspecialchars($adminId) . "-" . htmlspecialchars($cat) . "' class='grid gap-6 md:grid-cols-2 lg:grid-cols-4' data-admin-id='" . htmlspecialchars($adminId) . "' data-category='" . htmlspecialchars($cat) . "' data-limit='" . $limit . "'></div>";
            echo "</div></section>";
            break;
        }

        case 'featured_products': {
            $adminId = $settings['adminId'] ?? '';
            $limit = (int)($c['limit'] ?? 4);
            echo "<section class='py-16 px-4 bg-white'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div id='featured-products-" . htmlspecialchars($adminId) . "' class='grid gap-6 md:grid-cols-2 lg:grid-cols-4' data-admin-id='" . htmlspecialchars($adminId) . "' data-limit='" . $limit . "'></div>";
            echo "</div></section>";
            break;
        }

        case 'product_categories': {
            $adminId = $settings['adminId'] ?? '';
            echo "<section class='py-12 px-4 bg-gray-50'><div class='container'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div id='product-categories-" . htmlspecialchars($adminId) . "' class='grid gap-4 grid-cols-2 md:grid-cols-4 lg:grid-cols-6' data-admin-id='" . htmlspecialchars($adminId) . "'></div>";
            echo "</div></section>";
            break;
        }

        case 'cart_summary': {
            echo "<section class='py-12 px-4'><div class='container max-w-4xl'>";
            echo "<div id='cart-summary' class='bg-white rounded-xl shadow-sm border p-6'></div>";
            echo "</div></section>";
            break;
        }

        case 'checkout': {
            echo "<section class='py-12 px-4 bg-gray-50'><div class='container max-w-4xl'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div id='checkout-form-container'></div>";
            echo "</div></section>";
            break;
        }

        case 'custom_form':
            echo "<section class='py-12 px-4'><div class='container max-w-2xl'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<form class='bg-white rounded-xl shadow-sm border p-6 space-y-4' onsubmit=";
            echo chr(34);
            echo "event.preventDefault();this.querySelector('button').textContent='Sent!';this.querySelectorAll('input,textarea').forEach(e=>e.disabled=true);";
            echo chr(34);
            echo '>';
            if (!empty($c['fields'])):
                foreach ($c['fields'] as $f):
                    $type = $f['type'] ?? 'text';
                    $name = htmlspecialchars($f['name'] ?? 'field');
                    $label = htmlspecialchars($f['label'] ?? $name);
                    if ($type == 'textarea'):
                        echo '<textarea name="' . $name . '" placeholder="' . $label . '" class="w-full px-4 py-3 border rounded-lg" required></textarea>';
                    elseif ($type == 'select'):
                        echo '<select name="' . $name . '" class="w-full px-4 py-3 border rounded-lg"><option value="">' . $label . '</option></select>';
                    else:
                        echo '<input type="' . $type . '" name="' . $name . '" placeholder="' . $label . '" class="w-full px-4 py-3 border rounded-lg" required />';
                    endif;
                endforeach;
            endif;
            echo '<button type="submit" class="w-full btn btn-primary py-3">' . e($c['button_text'] ?? 'Submit') . '</button></form></div></section>';
            break;

        case 'booking_wizard':
            echo "<section class='py-16 px-4 bg-gray-50'><div class='container max-w-2xl'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div id='booking-wizard-widget' class='bg-white rounded-xl shadow-sm border p-6'>";
            $steps = $c['steps'] ?? ['Choose Service','Pick Date','Your Details','Confirm'];
            echo "<div class='mb-6'><div class='flex gap-1'>";
            foreach ($steps as $i => $st) echo "<div class='wizard-step-ind flex-1 text-center py-2 text-xs border-b-2' data-s='".$i."'>".($i+1).". ".e($st)."</div>";
            echo "</div></div><div id='wizard-content-area'>";
            echo "<div id='ws-0' class='ws'><div class='grid gap-3'>";
            foreach (array_slice($services, 0, 6) as $svc):
                echo '<button type="button" onclick="wizSvc(' . htmlspecialchars(json_encode((string) $svc['id'], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ',' . htmlspecialchars(json_encode((string) $svc['name'], JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . ')" class="p-4 border-2 rounded-lg text-left hover:border-brand-500"><div class="font-medium text-sm">' . e($svc['name']) . '</div></button>';
            endforeach;
            echo "</div></div>";
            echo "<div id='ws-1' class='ws' style='display:none'><input type='date' id='wz-date' class='w-full mb-3 px-4 py-3 border rounded-lg'><select id='wz-time' class='w-full px-4 py-3 border rounded-lg'><option value=''>Select time</option>";
            foreach (range(9, 18) as $hr):
                echo "<option value='" . sprintf('%02d', $hr) . ":00'>" . date('g A', strtotime($hr . ':00')) . "</option>";
                echo "<option value='" . sprintf('%02d', $hr) . ":30'>" . date('g:ia', strtotime($hr . ':30')) . "</option>";
            endforeach;
            echo "</select></div>";
            echo "<div id='ws-2' class='ws' style='display:none'><div class='space-y-3'><input id='wz-name' placeholder='Full name' class='w-full px-4 py-3 border rounded-lg'><input id='wz-email' type='email' placeholder='Email' class='w-full px-4 py-3 border rounded-lg'><input id='wz-phone' placeholder='Phone' class='w-full px-4 py-3 border rounded-lg'></div></div>";
            echo "<div id='ws-3' class='ws' style='display:none'><div id='wz-summary' class='bg-gray-50 rounded p-4 text-sm'></div></div>";
            echo "</div>";
            echo "<div class='flex justify-between mt-4'><button type='button' onclick='wizPrev()' class='btn btn-secondary' id='wz-prev' style='display:none'>Back</button><button type='button' onclick='wizNext()' class='btn btn-primary ml-auto' id='wz-next'>Next</button></div>";
            echo "</div></div></section>";
            render_booking_wizard_script();
            break;

        case 'chat_wizard':
            echo "<section class='py-16 px-4'><div class='container max-w-3xl'>";
            if (!empty($c['title'])) echo "<h2 class='section-title'>" . e($c['title']) . "</h2>";
            echo "<div class='bg-white rounded-xl shadow-sm border p-6'>";
            $questions = $c['questions'] ?? [['question'=>'What service are you looking for?','options'=>['Consultation','Support','Sales','Custom Request']]];
            $qid = 0;
            foreach ($questions as $q):
                echo '<div class="cwq mb-4" data-q="' . $qid . '" style="display:' . ($qid === 0 ? 'block' : 'none') . '"><div class="font-semibold mb-3">' . e($q['question']) . '</div><div class="flex flex-wrap gap-2">';
                foreach ($q['options'] ?? [] as $opt):
                    echo '<button type="button" onclick="chatAns(this)" class="px-4 py-2 border rounded-full hover:bg-brand-50 text-sm">' . e($opt) . '</button>';
                endforeach;
                echo '</div></div>';
                $qid++;
            endforeach;
            echo '<div id="cw-result" style="display:none" class="mt-4 p-4 bg-green-50 rounded">' . e($c['result_message'] ?? "Thank you! We'll be in touch.") . '</div>';
            echo "</div></section>";
            break;

        case 'payment_options':
            echo "<section class='py-8 px-4'><div class='container'>";
            if (!empty($c['title'])) echo "<h3 class='text-center font-semibold mb-4'>" . e($c['title']) . "</h3>";
            $methods = $c['methods'] ?? ['stripe','paypal','razorpay','phonepe','gpay','upi','bank_transfer','cash'];
            $icons = ['stripe'=>'fab fa-stripe-s','paypal'=>'fab fa-paypal','razorpay'=>'fa-credit-card','phonepe'=>'fa-mobile-screen','gpay'=>'fab fa-google','upi'=>'fa-indian-rupee-sign','bank_transfer'=>'fa-building-columns','cash'=>'fa-money-bill'];
            echo "<div class='flex flex-wrap justify-center gap-3'>";
            foreach ($methods as $m) echo "<div class='border rounded-lg px-4 py-3 flex items-center gap-2 text-sm text-gray-600'><i class='fas " . ($icons[$m] ?? 'fa-circle') . "'></i>" . e(ucwords(str_replace('_',' ',$m))) . "</div>";
            echo "</div></div></section>";
            break;

        case 'google_meet':
            echo "<section class='py-8 px-4'><div class='container text-center'>";
            if (!empty($c['title'])) echo "<h3 class='font-semibold mb-3'>" . e($c['title']) . "</h3>";
            if (!empty($c['meeting_url'])):
                echo '<a href="' . htmlspecialchars($c['meeting_url']) . '" target="_blank" class="inline-block px-6 py-3 bg-blue-600 text-white rounded-lg mb-4"><i class="fas fa-video mr-2"></i>Join Meeting</a>';
                echo '<div><iframe src="' . htmlspecialchars($c['meeting_url']) . '" class="w-full rounded-xl" style="height:400px;border:none" allow="camera;microphone" sandbox="allow-scripts allow-same-origin allow-popups"></iframe></div>';
            else:
                echo "<div class='text-gray-500'>Meeting link auto-generated after booking.</div>";
            endif;
            echo "</div></section>";
            break;

        case 'team_members':
            $aid = $settings['adminId'] ?? '';
            echo "<section class='py-16 px-4'>";
            if (!empty($c['title'])) echo "<div class='container'><h2 class='section-title'>" . e($c['title']) . "</h2></div>";
            if ($aid):
                try {
                    $stmt = Database::getConnection()->prepare("SELECT * FROM service_workers WHERE admin_id = ? AND is_active = 1 LIMIT 12");
                    $stmt->execute([$aid]);
                    $wks = $stmt->fetchAll();
                    if ($wks):
                        echo "<div class='container'><div class='grid gap-6 grid-cols-2 md:grid-cols-3 lg:grid-cols-4'>";
                        foreach ($wks as $w):
                            echo "<div class='text-center'><div class='w-20 h-20 rounded-full flex items-center justify-center text-white text-2xl font-bold mx-auto mb-3' style='background:" . ($w['color'] ?? '#3b82f6') . "'>" . strtoupper(substr($w['name'] ?? '?', 0, 1)) . "</div><div class='font-medium'>" . e($w['name']) . "</div><div class='text-xs text-gray-500'>" . e($w['bio'] ?? '') . "</div></div>";
                        endforeach;
                        echo "</div></div>";
                    endif;
                } catch (Exception $e) {}
            endif;
            echo "</section>";
            break;

        case 'resource_rooms':
            $aid = $settings['adminId'] ?? '';
            echo "<section class='py-16 px-4 bg-gray-50'>";
            if (!empty($c['title'])) echo "<div class='container'><h2 class='section-title'>" . e($c['title']) . "</h2></div>";
            if ($aid):
                try {
                    $stmt = Database::getConnection()->prepare("SELECT * FROM resource_rooms WHERE admin_id = ? AND is_active = 1 LIMIT 6");
                    $stmt->execute([$aid]);
                    $rooms = $stmt->fetchAll();
                    if ($rooms):
                        echo "<div class='container'><div class='grid gap-6 grid-cols-2 lg:grid-cols-3'>";
                        foreach ($rooms as $r):
                            echo "<div class='border rounded-lg overflow-hidden bg-white'><div class='h-32 flex items-center justify-center' style='background:" . ($r['color'] ?? '#10b981') . "'><i class='fas fa-door-open text-3xl text-white'></i></div><div class='p-4'><div class='font-medium'>" . e($r['name']) . "</div><div class='text-sm text-gray-500'>" . e($r['description'] ?? '') . "</div><div class='text-xs text-gray-400'>Capacity: " . e($r['capacity'] ?? 'N/A') . "</div></div></div>";
                        endforeach;
                        echo "</div></div>";
                    endif;
                } catch (Exception $e) {}
            endif;
            echo "</section>";
            break;

        case 'coupon_display':
            echo "<section class='py-12 px-4'><div class='container text-center'>";
            if (!empty($c['title'])) echo "<h3 class='font-semibold mb-4'>" . e($c['title']) . "</h3>";
            echo "<div class='inline-block bg-yellow-50 border-2 border-dashed border-yellow-300 rounded-xl px-8 py-4'>";
            echo "<div class='text-xs text-yellow-600 uppercase tracking-wider'>" . e($c['label'] ?? 'Use code') . "</div>";
            echo "<div class='text-3xl font-bold text-yellow-800'>" . e($c['code'] ?? 'SAVE20') . "</div>";
            if (!empty($c['discount'])) echo "<div class='text-sm text-yellow-700'>" . e($c['discount']) . "</div>";
            echo "</div></div></section>";
            break;

        case 'invoice':
            echo "<section class='py-12 px-4'><div class='container max-w-3xl'>";
            echo "<div class='bg-white rounded-xl shadow-sm border p-6'><div class='flex justify-between items-start mb-6'><div><h2 class='text-2xl font-bold'>INVOICE</h2>" . e($c['invoice_number'] ?? '#' . date('Ymd')) . "</div><div class='text-right text-sm text-gray-500'>" . date('M d, Y') . "</div></div>";
            echo "<div class='mb-4 p-4 bg-gray-50 rounded'>Billed To: <strong>" . e($c['customer_name'] ?? '') . "</strong><br><span class='text-sm'>" . e($c['customer_email'] ?? '') . "</span></div>";
            echo "<table class='w-full text-sm mb-4'><thead><tr class='border-b'><th class='text-left p-2'>Item</th><th class='text-right p-2'>Amount</th></tr></thead><tbody><tr class='border-b'><td class='p-2'>" . e($c['description'] ?? 'Service') . "</td><td class='p-2 text-right'>$" . e($c['total'] ?? '0.00') . "</td></tr></tbody></table>";
            echo "<div class='text-right text-xl font-bold'>Total: $" . e($c['total'] ?? '0.00') . "</div>";
            echo "</div></div></section>";
            break;

        default:
            echo "<section class='py-12 px-4'><div class='container'><p class='text-gray-500'>Block type: " . e($type) . "</p></div></section>";
    }
}

function render_booking_wizard_script() {
?>
<script>
// Booking Wizard
let wizStep = 0, wizSvcData = null;
function wizSvc(id, name) {
  wizSvcData = {service_id: id, service_name: name};
  wizStep = 1;
  document.querySelectorAll("#booking-wizard-widget .ws").forEach(function(el){el.style.display="none"});
  document.getElementById("ws-1").style.display = "block";
  document.querySelectorAll(".wizard-step-ind").forEach(function(el,i){el.style.borderColor = i===1?"var(--primary, #2563eb)":"#e5e7eb";el.style.color = i<=1?"var(--primary, #2563eb)":"#9ca3af"});
}
function wizPrev() {
  wizStep--;
  document.querySelectorAll("#booking-wizard-widget .ws").forEach(function(el){el.style.display="none"});
  document.getElementById("ws-"+wizStep).style.display = "block";
  document.getElementById("wz-prev").style.display = wizStep>0?"inline-block":"none";
  document.getElementById("wz-next").innerHTML = wizStep===3?"Confirm Booking":"Next <i class="fas fa-arrow-right"></i>";
  document.querySelectorAll(".wizard-step-ind").forEach(function(el,i){el.style.borderColor = i<=wizStep?"var(--primary, #2563eb)":"#e5e7eb";el.style.color = i<=wizStep?"var(--primary, #2563eb)":"#9ca3af"});
}
function wizNext() {
  if (wizStep === 3) {
    var date = document.getElementById("wz-date").value, time = document.getElementById("wz-time").value;
    if (!wizSvcData || !date || !time) { alert("Please complete all fields"); return; }
    var name = document.getElementById("wz-name").value || "Guest", email = document.getElementById("wz-email").value, phone = document.getElementById("wz-phone").value;
    var button = document.getElementById("wz-next");
    button.textContent = "Submitting...";
    button.disabled = true;
    fetch("/api/v2/api.php", {
      method: "POST", headers: {"Content-Type": "application/json"},
      body: JSON.stringify({endpoint: "bookings", action: "create_booking", service_id: wizSvcData.service_id, name: name, email: email, phone: phone, date: date, time: time})
    }).then(function(response) {
      if (!response.ok) throw new Error("Booking could not be confirmed.");
      return response.json();
    }).then(function(result) {
      if (result.error) throw new Error(result.error);
      button.textContent = "Booking Confirmed!";
    }).catch(function(error) {
      button.textContent = "Confirm Booking";
      button.disabled = false;
      alert(error.message || "Booking could not be confirmed.");
    });
    return;
  }
  if (wizStep === 2) { var n = document.getElementById("wz-name").value; if (!n) { alert("Please enter your name"); return; } }
  if (wizStep === 1 && (!document.getElementById("wz-date").value || !document.getElementById("wz-time").value)) { alert("Select a date and time"); return; }
  if (wizStep === 2) {
    document.getElementById("wz-summary").textContent = [
      wizSvcData.service_name, document.getElementById("wz-date").value,
      document.getElementById("wz-time").value, document.getElementById("wz-name").value
    ].join(" ? ");
  }
  wizStep++;
  document.querySelectorAll("#booking-wizard-widget .ws").forEach(function(el){el.style.display="none"});
  document.getElementById("ws-"+wizStep).style.display = "block";
  document.getElementById("wz-prev").style.display = wizStep>0?"inline-block":"none";
  document.getElementById("wz-next").innerHTML = wizStep===3?"Confirm Booking":"Next <i class="fas fa-arrow-right"></i>";
  document.querySelectorAll(".wizard-step-ind").forEach(function(el,i){el.style.borderColor = i<=wizStep?"var(--primary, #2563eb)":"#e5e7eb";el.style.color = i<=wizStep?"var(--primary, #2563eb)":"#9ca3af"});
}

// Chat Wizard
function chatAns(btn) {
  var cwq = btn.closest(".cwq");
  if (cwq) {
    cwq.style.display = "none";
    var next = cwq.nextElementSibling;
    if (next && next.classList.contains("cwq")) {
      next.style.display = "block";
    } else {
      var r = document.getElementById("cw-result"); if (r) r.style.display = "block";
    }
  }
}
</script>
<?php
}
function render_chat_widget($adminId, $settings = []) {
    $title = $settings['chatTitle'] ?? 'Chat with us';
    $wa = $settings['whatsapp'] ?? '';
    $primary = $settings['primaryColor'] ?? '#2563eb';
    $welcome = $settings['chatWelcome'] ?? 'Hi! How can I help you today?';
    echo "<div id='chat-widget' class='fixed bottom-6 right-6 z-40'>";
    echo "<button id='chat-toggle' class='w-16 h-16 rounded-full text-white text-2xl shadow-2xl hover:scale-110 transition' style='background:$primary;'><i class='fas fa-comments'></i></button>";
    echo "<div id='chat-window' class='hidden absolute bottom-20 right-0 w-96 max-w-[calc(100vw-3rem)] h-[500px] max-h-[80vh] bg-white rounded-2xl shadow-2xl flex-col overflow-hidden border border-gray-200'>";
    echo "<div class='p-4 text-white flex justify-between items-center' style='background:$primary;'><div><div class='font-bold'>" . e($title) . "</div><div class='text-xs opacity-90'><span class='inline-block w-2 h-2 rounded-full bg-green-400 mr-1'></span>Online</div></div><button id='chat-close' class='text-white text-xl'>x</button></div>";
    echo "<div id='chat-body' class='flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50'><div class='flex'><div class='max-w-[80%] p-3 rounded-2xl bg-white shadow-sm'>" . nl2br(e($welcome)) . "</div></div></div>";
    if ($wa) {
        echo "<div class='p-3 border-t bg-white'><a href='https://wa.me/" . preg_replace('/[^0-9]/', '', $wa) . "?' target='_blank' class='block w-full text-center px-4 py-2 bg-green-500 text-white rounded-lg text-sm font-medium'><i class='fab fa-whatsapp mr-2'></i>Continue on WhatsApp</a></div>";
    }
    echo "<form id='chat-form' class='p-3 border-t bg-white flex gap-2'><input type='text' id='chat-input' placeholder='Type message...' class='flex-1 px-3 py-2 border rounded-full text-sm' required><button type='submit' class='px-4 py-2 rounded-full text-white' style='background:$primary;'><i class='fas fa-paper-plane'></i></button></form>";
    echo "</div></div></div>";
}

function render_whatsapp_float($settings = []) {
    $wa = $settings['whatsapp'] ?? '';
    if (!$wa) return;
    echo "<a href='https://wa.me/" . preg_replace('/[^0-9]/', '', $wa) . "?text=" . urlencode($settings['whatsappMessage'] ?? 'Hi!') . "' target='_blank' class='fixed bottom-6 left-6 z-40 w-14 h-14 bg-green-500 text-white rounded-full flex items-center justify-center text-2xl shadow-2xl hover:scale-110 transition' title='Chat on WhatsApp'><i class='fab fa-whatsapp'></i></a>";
}
}
