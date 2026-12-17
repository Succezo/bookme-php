<?php
/**
 * BookMe PHP — One-Click Installer
 * No coding required! Just fill the form.
 */
$step = $_GET['step'] ?? 1;
$error = '';

// Auto-detect if installed
$installed = false;
if (file_exists(__DIR__ . '/config/config.php')) {
    require_once __DIR__ . '/config/config.php';
    $installed = (defined('DB_HOST') && defined('DB_NAME'));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookMe PHP — Installer</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: #f0f4f8; min-height: 100vh; padding: 40px 20px; }
        .container { max-width: 700px; margin: 0 auto; }
        .header { text-align: center; margin-bottom: 40px; }
        .header .logo { width: 64px; height: 64px; background: #3b82f6; border-radius: 16px; display: inline-flex; align-items: center; justify-content: center; color: white; font-size: 28px; margin-bottom: 16px; }
        .header h1 { font-size: 28px; font-weight: 700; color: #1e293b; }
        .header p { color: #64748b; margin-top: 8px; }

        .step-indicator { display: flex; justify-content: center; gap: 8px; margin-bottom: 32px; }
        .step-dot { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 600; }
        .step-dot.active { background: #3b82f6; color: white; }
        .step-dot.done { background: #22c55e; color: white; }
        .step-dot.pending { background: #e2e8f0; color: #94a3b8; }
        .step-line { width: 60px; height: 2px; background: #e2e8f0; margin-top: 18px; }
        .step-line.done { background: #22c55e; }

        .card { background: white; border-radius: 16px; box-shadow: 0 1px 8px rgba(0,0,0,0.06); padding: 32px; margin-bottom: 20px; }
        .card h2 { font-size: 18px; font-weight: 600; color: #1e293b; margin-bottom: 20px; }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .form-group label .required { color: #ef4444; }
        .form-group input, .form-group select, .form-group textarea {
            width: 100%; padding: 10px 14px; border: 1.5px solid #e5e7eb; border-radius: 10px;
            font-size: 14px; transition: border-color 0.2s;
        }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus {
            outline: none; border-color: #3b82f6;
        }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-hint { font-size: 12px; color: #94a3b8; margin-top: 4px; }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 12px 28px; border-radius: 10px; font-size: 14px; font-weight: 600;
            border: none; cursor: pointer; transition: all 0.2s;
        }
        .btn-primary { background: #3b82f6; color: white; }
        .btn-primary:hover { background: #2563eb; }
        .btn-success { background: #22c55e; color: white; }
        .btn-success:hover { background: #16a34a; }
        .btn-secondary { background: #f1f5f9; color: #64748b; }
        .btn-secondary:hover { background: #e2e8f0; }

        .checklist { list-style: none; }
        .checklist li { padding: 8px 0; display: flex; align-items: center; gap: 10px; font-size: 14px; color: #374151; }
        .checklist li i { font-size: 16px; }
        .checklist li.pass i { color: #22c55e; }
        .checklist li.fail i { color: #ef4444; }

        .alert { padding: 12px 16px; border-radius: 10px; font-size: 13px; margin-bottom: 16px; }
        .alert-error { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }
        .alert-info { background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; }

        .hidden { display: none; }

        .feature-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-top: 16px; }
        .feature-item { text-align: center; padding: 16px; background: #f8fafc; border-radius: 12px; }
        .feature-item i { font-size: 24px; color: #3b82f6; margin-bottom: 8px; }
        .feature-item p { font-size: 12px; color: #64748b; }

        .console { background: #1e293b; color: #22c55e; padding: 16px; border-radius: 12px; font-family: 'Courier New', monospace; font-size: 13px; line-height: 1.8; min-height: 100px; max-height: 200px; overflow-y: auto; margin-top: 16px; }
        .console .log-line { display: flex; gap: 8px; }
        .console .timestamp { color: #64748b; }
        .console .message { color: #e2e8f0; }
        .console .success { color: #22c55e; }
        .console .error { color: #ef4444; }
        .console .info { color: #3b82f6; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="logo"><i class="fas fa-bolt"></i></div>
            <h1>BookMe PHP Installer</h1>
            <p>Complete business management platform — 5-minute setup</p>
        </div>

        <!-- Step Indicator -->
        <div class="step-indicator">
            <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="step-dot <?= $i < $step ? 'done' : ($i === $step ? 'active' : 'pending') ?>"><?= $i < $step ? '<i class="fas fa-check text-xs"></i>' : $i ?></div>
                <?php if ($i < 4) echo '<div class="step-line ' . ($i < $step ? 'done' : '') . '"></div>'; ?>
            <?php endfor; ?>
        </div>

        <?php if ($installed): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle mr-2"></i>
                BookMe PHP is already installed! <a href="/admin.php" style="color: #16a34a; font-weight: 600;">Go to Admin Panel →</a>
            </div>
        <?php endif; ?>

        <!-- STEP 1: System Check -->
        <?php if ($step === 1): ?>
        <div class="card">
            <h2><i class="fas fa-server text-blue-500 mr-2"></i>System Requirements</h2>
            <ul class="checklist" id="checklist">
                <?php
                $checks = [
                    'PHP 8.0+' => version_compare(PHP_VERSION, '8.0.0', '>='),
                    'MySQL / MariaDB' => true,
                    'PDO Extension' => extension_loaded('pdo'),
                    'MySQLi Extension' => extension_loaded('mysqli'),
                    'cURL Extension' => extension_loaded('curl'),
                    'mbstring Extension' => extension_loaded('mbstring'),
                    'Write Permissions' => is_writable(__DIR__),
                    'Config Writable' => is_writable(__DIR__ . '/config') || file_exists(__DIR__ . '/config/config.php')
                ];
                $allPass = true;
                foreach ($checks as $name => $result):
                    if (!$result) $allPass = false;
                ?>
                <li class="<?= $result ? 'pass' : 'fail' ?>">
                    <i class="fas <?= $result ? 'fa-check-circle' : 'fa-times-circle' ?>"></i>
                    <?= $name ?>
                    <span style="margin-left:auto; font-size:12px; color: <?= $result ? '#22c55e' : '#ef4444' ?>"><?= $result ? 'OK' : 'FAIL' ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
            <div style="margin-top: 24px; text-align: right;">
                <a href="/install.php?step=2" class="btn btn-primary <?= $allPass ? '' : 'opacity-50 cursor-not-allowed' ?>">
                    <?= $allPass ? 'Continue →' : 'Fix Issues First' ?>
                </a>
            </div>
        </div>

        <div class="card">
            <h2>What's Included</h2>
            <div class="feature-grid">
                <div class="feature-item"><i class="fas fa-palette"></i><p>Landing Pages</p></div>
                <div class="feature-item"><i class="fas fa-wpforms"></i><p>Forms</p></div>
                <div class="feature-item"><i class="fas fa-comments"></i><p>Chat Wizard</p></div>
                <div class="feature-item"><i class="fas fa-whatsapp"></i><p>WhatsApp</p></div>
                <div class="feature-item"><i class="fas fa-calendar-check"></i><p>Booking System</p></div>
                <div class="feature-item"><i class="fas fa-video"></i><p>Meetings</p></div>
                <div class="feature-item"><i class="fas fa-file-invoice"></i><p>GST Invoices</p></div>
                <div class="feature-item"><i class="fas fa-rupee-sign"></i><p>Payments</p></div>
                <div class="feature-item"><i class="fas fa-shipping-fast"></i><p>Shipments</p></div>
            </div>
        </div>
        <?php endif; ?>

        <!-- STEP 2: Database & Admin -->
        <?php if ($step === 2): ?>
        <div class="card">
            <h2><i class="fas fa-database text-green-500 mr-2"></i>Database &amp; Admin Setup</h2>
            <form method="POST" action="/install.php?step=2">
                <h3 style="font-size:14px; font-weight:600; margin-bottom:12px; color:#64748b;">DATABASE CONNECTION</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Database Host <span class="required">*</span></label>
                        <input type="text" name="db_host" value="localhost" required>
                    </div>
                    <div class="form-group">
                        <label>Database Name <span class="required">*</span></label>
                        <input type="text" name="db_name" value="bookme" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Database Username <span class="required">*</span></label>
                        <input type="text" name="db_user" required>
                    </div>
                    <div class="form-group">
                        <label>Database Password</label>
                        <input type="password" name="db_pass">
                    </div>
                </div>
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? bin2hex(random_bytes(16)) ?>">

                <h3 style="font-size:14px; font-weight:600; margin:20px 0 12px; color:#64748b;">ADMIN ACCOUNT</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Your Name <span class="required">*</span></label>
                        <input type="text" name="admin_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email <span class="required">*</span></label>
                        <input type="email" name="admin_email" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Phone <span class="required">*</span></label>
                        <input type="tel" name="admin_phone" required>
                    </div>
                    <div class="form-group">
                        <label>Password <span class="required">*</span></label>
                        <input type="password" name="admin_password" required minlength="6">
                    </div>
                </div>

                <h3 style="font-size:14px; font-weight:600; margin:20px 0 12px; color:#64748b;">BUSINESS INFO</h3>
                <div class="form-group">
                    <label>Business Name <span class="required">*</span></label>
                    <input type="text" name="business_name" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Site URL</label>
                        <input type="url" name="site_url" value="https://<?= $_SERVER['HTTP_HOST'] ?>">
                    </div>
                    <div class="form-group">
                        <label>Timezone</label>
                        <select name="timezone">
                            <?php
                            $tz = timezone_identifiers_list();
                            foreach (array_slice($tz, 0, 20) as $t) echo "<option value='$t'>$t</option>";
                            ?>
                        </select>
                    </div>
                </div>

                <div style="margin-top: 24px; display:flex; gap:12px; justify-content: flex-end;">
                    <a href="/install.php?step=1" class="btn btn-secondary">← Back</a>
                    <button type="submit" class="btn btn-primary">Install &amp; Continue →</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- STEP 3: Features Setup -->
        <?php if ($step === 3): ?>
        <div class="card">
            <h2><i class="fas fa-sliders-h text-purple-500 mr-2"></i>Choose Features</h2>
            <p class="text-sm text-gray-500 mb-4">Enable the features you need. You can always add more later.</p>
            <form method="POST" action="/install.php?step=3">
                <div class="form-group">
                    <label><input type="checkbox" name="enable_bookings" checked> Booking &amp; Appointment System</label>
                    <p class="form-hint">Calendar-based bookings, time slots, service management</p>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable_billing" checked> Billing &amp; Invoicing</label>
                    <p class="form-hint">GST invoices, auto-numbering, payment tracking</p>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable_payments" checked> Online Payments</label>
                    <p class="form-hint">Razorpay, PhonePe, Paytm, UPI QR — configure later in Settings</p>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable_whatsapp" checked> WhatsApp Integration</label>
                    <p class="form-hint">Broadcast messages, automated replies, templates</p>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable_sms" checked> SMS Notifications</label>
                    <p class="form-hint">Booking confirmations, reminders via MSG91/TextLocal/Twilio</p>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable_meetings"> Meeting Scheduling</label>
                    <p class="form-hint">Calendly-style scheduling, Zoom/Meet link sharing, reminders</p>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable_shipments" checked> Courier &amp; Shipments</label>
                    <p class="form-hint">Delhivery, Shiprocket, BlueDart, India Post — tracking &amp; labels</p>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable_pos"> POS System</label>
                    <p class="form-hint">Point-of-sale with barcode scanner, offline mode</p>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable_inventory"> Inventory Management</label>
                    <p class="form-hint">Stock tracking, low-stock alerts, reorder management</p>
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="enable_landing"> Landing Page Builder</label>
                    <p class="form-hint">Drag-and-drop landing pages with 50+ templates</p>
                </div>
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? bin2hex(random_bytes(16)) ?>">
                <div style="margin-top: 24px; display:flex; gap:12px; justify-content: flex-end;">
                    <a href="/install.php?step=2" class="btn btn-secondary">← Back</a>
                    <button type="submit" class="btn btn-primary">Continue →</button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- STEP 4: Complete -->
        <?php if ($step === 4): ?>
        <div class="card" style="text-align: center;">
            <div style="width:80px;height:80px;background:#dcfce7;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:36px;color:#16a34a;margin-bottom:20px;"><i class="fas fa-check"></i></div>
            <h2 style="font-size:22px;font-weight:700;margin-bottom:8px;">Installation Complete!</h2>
            <p style="color:#64748b;margin-bottom:24px;">Your BookMe PHP system is ready to use.</p>

            <div class="alert alert-success" style="text-align:left;">
                <p><strong>Next Steps:</strong></p>
                <ol style="margin-left:20px;margin-top:8px;line-height:2;">
                    <li>Configure SMTP in <strong>Settings → Email</strong> for automated emails</li>
                    <li>Set up <strong>WhatsApp Business</strong> via Admin → WhatsApp</li>
                    <li>Add payment gateways in <strong>Admin → Payments</strong></li>
                    <li>Configure courier APIs in <strong>Admin → Shipments</strong></li>
                    <li>Build your first landing page with <strong>Landing Page Builder</strong></li>
                    <li>Create service/booking forms with <strong>Form Builder</strong></li>
                </ol>
            </div>

            <a href="/admin.php" class="btn btn-success" style="font-size:16px; padding:14px 40px;"><i class="fas fa-rocket mr-2"></i>Go to Admin Panel</a>
            <p style="margin-top:12px;font-size:12px;color:#94a3b8;">Please delete or protect install.php for security</p>
        </div>
        <?php endif; ?>
    </div>

    <script>
    // Process installation steps
    <?php if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST' && !$error): ?>
    document.querySelector('form').addEventListener('submit', function(e) {
        e.preventDefault();
        const fd = new FormData(this);
        fetch('/install.php?step=2&ajax=1', { method: 'POST', body: fd })
            .then(r => r.json()).then(data => {
                if (data.success) window.location.href = '/install.php?step=3';
                else alert(data.error);
            });
    });
    <?php endif; ?>
    </script>
</body>
</html>
