<?php
/**
 * BookMe — Installer
 * Run this once at yourdomain.com/install
 */
header('Content-Type: text/html; charset=utf-8');
$step = $_GET['step'] ?? '1';

// Prevent re-running
if (file_exists(__DIR__ . '/../.installed')) {
    header('Location: /');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = $_POST['db_host'] ?? 'localhost';
    $name = $_POST['db_name'] ?? '';
    $user = $_POST['db_user'] ?? '';
    $pass = $_POST['db_pass'] ?? '';
    $siteName = $_POST['site_name'] ?? 'BookMe';
    $adminEmail = $_POST['admin_email'] ?? '';
    $adminName = $_POST['admin_name'] ?? '';
    $adminPass = $_POST['admin_password'] ?? '';

    if (empty($name) || empty($user) || empty($adminEmail)) {
        $error = 'All fields are required';
    } else {
        try {
            $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$name`");

            // Read schema file
            $schema = file_get_contents(__DIR__ . '/schema.sql');
            $queries = array_filter(array_map('trim', explode(';', $schema)));
            foreach ($queries as $query) {
                if ($query) $pdo->exec($query);
            }

            // Create admin
            $adminId = bin2hex(random_bytes(8));
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO admins (id, email, password, name, role, plan) VALUES (?, ?, ?, ?, 'super_admin', 'enterprise')")
                ->execute([$adminId, strtolower($adminEmail), $hash, $adminName]);

            // Default settings
            $settings = [
                'site_name' => $siteName,
                'timezone' => 'UTC',
                'primary_color' => '#3b82f6',
                'currency' => 'USD',
                'whatsapp_enabled' => '1',
                'chat_enabled' => '1',
                'booking_confirmation_email' => '1',
                'booking_confirmation_whatsapp' => '1',
                'auto_cancel_no_show' => '0',
                'default_booking_duration' => '30',
                'buffer_time' => '0',
                'allow_rescheduling' => '1',
                'allow_cancellation' => '1',
                'cancellation_hours' => '24',
            ];
            $stmt = $pdo->prepare("INSERT INTO settings (key_name, value) VALUES (?, ?)");
            foreach ($settings as $k => $v) $stmt->execute([$k, $v]);

            // Create default page template
            $pageId = bin2hex(random_bytes(8));
            $defaultContent = json_encode([
                ['type' => 'header', 'badge' => 'Book Now', 'title' => 'Welcome to ' . $siteName, 'subtitle' => 'Professional booking & scheduling platform', 'cta_text' => 'Book Appointment', 'cta_link' => '#contact', 'background_type' => 'gradient', 'background_color' => '#3b82f6'],
                ['type' => 'services', 'title' => 'Our Services', 'services' => [
                    ['name' => 'Consultation', 'description' => 'One-on-one consultation session', 'duration' => '30', 'price' => '0'],
                    ['name' => 'Follow-up', 'description' => 'Regular follow-up session', 'duration' => '15', 'price' => '0'],
                ]],
                ['type' => 'about', 'title' => 'About Us', 'description' => 'We are dedicated to providing the best service experience with a team of professionals.'],
                ['type' => 'testimonials', 'title' => 'What Our Clients Say', 'items' => [
                    ['text' => 'Excellent service! Highly recommended.', 'name' => 'John Doe'],
                    ['text' => 'Professional and friendly team.', 'name' => 'Jane Smith'],
                ]],
                ['type' => 'faq', 'title' => 'Frequently Asked Questions', 'items' => [
                    ['question' => 'How do I book an appointment?', 'answer' => 'Select a service, choose a date and time, and fill in your details.'],
                    ['question' => 'Can I cancel my booking?', 'answer' => 'Yes, you can cancel up to 24 hours before your appointment.'],
                    ['question' => 'What payment methods do you accept?', 'answer' => 'We accept all major credit cards, PayPal, and bank transfers.'],
                ]],
                ['type' => 'contact', 'title' => 'Contact Us', 'cta_text' => 'Get in Touch'],
                ['type' => 'footer', 'copyright' => $siteName . ' - All rights reserved'],
            ], JSON_UNESCAPED_UNICODE);

            $slug = 'home';
            $pdo->prepare("INSERT INTO pages (id, admin_id, title, slug, content, theme, is_published) VALUES (?, ?, ?, ?, ?, '{}', 1)")
                ->execute([$pageId, $adminId, $siteName . ' - Home', $slug, $defaultContent]);

            // Create a second demo page
            $page2Id = bin2hex(random_bytes(8));
            $pdo->prepare("INSERT INTO pages (id, admin_id, title, slug, content, theme, is_published) VALUES (?, ?, ?, ?, ?, '{}', 0)")
                ->execute([$page2Id, $adminId, 'Services Page', 'services', $defaultContent]);

            $pdo->prepare("INSERT INTO admin_pages (admin_id, page_id) VALUES (?, ?), (?, ?)")
                ->execute([$adminId, $pageId, $adminId, $page2Id]);

            // Create installer lock
            file_put_contents(__DIR__ . '/../.installed', date('Y-m-d H:i:s'));
            file_put_contents(__DIR__ . '/../.env', json_encode([
                'db_host' => $host, 'db_name' => $name, 'db_user' => $user, 'db_pass' => $pass,
                'site_url' => 'http://' . $_SERVER['HTTP_HOST'],
                'app_name' => $siteName
            ], JSON_PRETTY_PRINT));

            header('Location: /login?installed=1');
            exit;
        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install — BookMe</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .glass { background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); }
    </style>
</head>
<body class="flex items-center justify-center p-4">
    <div class="glass rounded-2xl shadow-2xl w-full max-w-lg p-8">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">BookMe</h1>
            <p class="text-gray-500 mt-1">Landing Page & Booking Platform</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-50 text-red-700 p-4 rounded-lg mb-6 text-sm"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            <h2 class="font-semibold text-gray-700">Database Setup</h2>
            <div class="grid grid-cols-2 gap-4">
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Database Host</label><input name="db_host" value="localhost" class="w-full px-3 py-2 border rounded-lg"></div>
                <div class="col-span-2"><label class="block text-sm font-medium text-gray-700 mb-1">Database Name</label><input name="db_name" required class="w-full px-3 py-2 border rounded-lg" placeholder="bookme_db"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Username</label><input name="db_user" required class="w-full px-3 py-2 border rounded-lg"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Password</label><input name="db_pass" type="password" class="w-full px-3 py-2 border rounded-lg"></div>
            </div>
            <hr class="my-6">
            <h2 class="font-semibold text-gray-700">Admin Account</h2>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Site Name</label><input name="site_name" required value="<?= e($_POST['site_name'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg" placeholder="My Business"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Admin Name</label><input name="admin_name" required class="w-full px-3 py-2 border rounded-lg" placeholder="John Doe"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Admin Email</label><input name="admin_email" type="email" required class="w-full px-3 py-2 border rounded-lg" placeholder="admin@example.com"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Admin Password</label><input name="admin_password" type="password" required minlength="8" class="w-full px-3 py-2 border rounded-lg"><p class="text-xs text-gray-500 mt-1">At least 8 characters</p></div>
            <button type="submit" class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white py-3 rounded-lg font-semibold text-lg hover:from-blue-700 hover:to-indigo-700">Install BookMe</button>
        </form>
    </div>
</body>
</html>
