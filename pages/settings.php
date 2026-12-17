<?php
$saved = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $section = sanitize($_POST['section'] ?? '') ?? 'general';
    $updates = [];
    foreach ($_POST as $k => $v) { if ($k !== 'section' && $k !== 'csrf_token') $updates[$k] = $v; }
    foreach ($updates as $k => $v) {
        if ($v === '_delete_') {
            $pdo->prepare("DELETE FROM settings WHERE admin_id = ? AND key_name = ?")->execute([$user['id'], $k]);
        } else {
            upsert_setting($pdo, $user['id'], $k, $v);
        }
    }
    $saved = "Settings saved successfully!";
    audit_log($user['id'], 'settings.update', 'settings', implode(',', array_keys($updates)));
}
$settingsArr = [];
$stmt = $pdo->prepare("SELECT key_name, value FROM settings WHERE admin_id = ?");
$stmt->execute([$user['id']]);
foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $k => $v) $settingsArr[$k] = $v;
$section = $_GET['tab'] ?? 'general';

function opt($key, $arr, $default='') { return $arr[$key] ?? $default; }
?>
<div class="space-y-6">
  <h3 class="text-xl font-bold text-gray-800">Settings</h3>
  <?php if ($saved): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><i class="fas fa-check-circle mr-1"></i><?= e($saved) ?></div><?php endif; ?>

  <div class="flex gap-1 bg-gray-100 p-1 rounded-lg w-fit flex-wrap">
    <?php foreach(['general','branding','booking','notifications','whatsapp','email','integrations','advanced'] as $t): ?>
      <a href="?page=settings&tab=<?= $t ?>" class="px-4 py-2 rounded-md text-sm font-medium <?= $section===$t ? 'bg-white text-gray-800 shadow-sm' : 'text-gray-600 hover:text-gray-800' ?>"><?= ucfirst(str_replace('_',' ', $t)) ?></a>
    <?php endforeach; ?>
  </div>

  <form method="post" id="settingsForm">
    <?= csrf_field() ?>
    <input type="hidden" name="section" value="<?= e($section) ?>">

    <?php if ($section === 'general'): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
      <h4 class="font-semibold text-gray-700">General Settings</h4>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Site Name</label><input type="text" name="site_name" value="<?= e(opt('site_name',$settingsArr,'BookMe')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Default Language</label>
        <select name="default_language" class="w-full px-3 py-2 border rounded-lg text-sm">
          <?php foreach(['en'=>'English','es'=>'Spanish','fr'=>'French','de'=>'German','hi'=>'Hindi','ar'=>'Arabic','pt'=>'Portuguese','zh'=>'Chinese','ja'=>'Japanese'] as $code=>$label): ?>
            <option value="<?= $code ?>" <?= opt('default_language',$settingsArr,'en')===$code?'selected':'' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Timezone</label>
        <select name="timezone" class="w-full px-3 py-2 border rounded-lg text-sm">
          <?php $tz = opt('timezone',$settingsArr,'UTC'); ?>
          <?php foreach(['UTC','America/New_York','America/Los_Angeles','America/Chicago','Europe/London','Europe/Paris','Europe/Berlin','Asia/Kolkata','Asia/Tokyo','Asia/Shanghai','Asia/Dubai','Australia/Sydney','Africa/Johannesburg','Pacific/Auckland'] as $z): ?>
            <option value="<?= $z ?>" <?= $tz===$z?'selected':'' ?>><?= $z ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Date Format</label><select name="date_format" class="w-full px-3 py-2 border rounded-lg text-sm">
          <?php foreach(['Y-m-d'=>'YYYY-MM-DD','d/m/Y'=>'DD/MM/YYYY','m/d/Y'=>'MM/DD/YYYY','d M Y'=>'DD MMM YYYY'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= opt('date_format',$settingsArr,'Y-m-d')===$v?'selected':'' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Time Format</label><select name="time_format" class="w-full px-3 py-2 border rounded-lg text-sm">
          <?php foreach(['H:i'=>'24h (14:00)','h:i A'=>'12h (2:00 PM)'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= opt('time_format',$settingsArr,'H:i')===$v?'selected':'' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select></div>
      </div>
    </div>

    <?php elseif ($section === 'branding'): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
      <h4 class="font-semibold text-gray-700">Branding</h4>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Primary Color</label><input type="color" name="primaryColor" value="<?= e(opt('primaryColor',$settingsArr,'#2563eb')) ?>" class="w-full h-10 rounded-lg cursor-pointer"></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Secondary Color</label><input type="color" name="secondaryColor" value="<?= e(opt('secondaryColor',$settingsArr,'#1d4ed8')) ?>" class="w-full h-10 rounded-lg cursor-pointer"></div>
      </div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Logo URL</label><input type="text" name="logo" value="<?= e(opt('logo',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="/uploads/logo.png"></div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Favicon URL</label><input type="text" name="favicon" value="<?= e(opt('favicon',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="/uploads/favicon.ico"></div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Custom CSS</label><textarea name="custom_css" rows="4" class="w-full px-3 py-2 border rounded-lg text-sm font-mono" placeholder=".my-class { color: red; }"><?= e(opt('custom_css',$settingsArr,'')) ?></textarea></div>
    </div>

    <?php elseif ($section === 'booking'): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
      <h4 class="font-semibold text-gray-700">Booking Settings</h4>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Slot Duration (minutes)</label><select name="slotDuration" class="w-full px-3 py-2 border rounded-lg text-sm">
          <?php foreach([15,20,30,45,60,90,120] as $d): ?>
            <option value="<?= $d ?>" <?= opt('slotDuration',$settingsArr,'30')==$d?'selected':'' ?>><?= $d ?> min</option>
          <?php endforeach; ?>
        </select></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Advance Notice (hours)</label><select name="advanceNotice" class="w-full px-3 py-2 border rounded-lg text-sm">
          <?php foreach([0,1,2,4,6,12,24] as $h): ?>
            <option value="<?= $h ?>" <?= opt('advanceNotice',$settingsArr,'0')==$h?'selected':'' ?>><?= $h ?> hours</option>
          <?php endforeach; ?>
        </select></div>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Max Booking Days Ahead</label><input type="number" name="maxBookingDays" value="<?= e(opt('maxBookingDays',$settingsArr,'30')) ?>" min="1" max="365" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Business Hours</label><input type="text" name="business_hours" value="<?= e(opt('business_hours',$settingsArr,'09:00-17:00')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="09:00-17:00"></div>
      </div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Reminder Before (hours)</label><input type="number" name="reminder_hours_before" value="<?= e(opt('reminder_hours_before',$settingsArr,'24')) ?>" min="1" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
      <div class="flex items-center gap-2">
        <input type="checkbox" name="enable_payments" value="1" id="payments" <?= opt('enable_payments',$settingsArr,'0')?'checked':'' ?> class="w-4 h-4">
        <label for="payments" class="text-sm text-gray-600">Enable Online Payments</label>
      </div>
      <div class="flex items-center gap-2">
        <input type="checkbox" name="enable_cancellation" value="1" id="cancel" <?= opt('enable_cancellation',$settingsArr,'0')?'checked':'' ?> class="w-4 h-4">
        <label for="cancel" class="text-sm text-gray-600">Allow Customer Cancellation</label>
      </div>
      <?php if (opt('enable_payments',$settingsArr,'0')): ?>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Payment Currency</label><select name="currency" class="w-full px-3 py-2 border rounded-lg text-sm">
          <?php foreach(['USD'=>'$ USD','EUR'=>'€ EUR','GBP'=>'£ GBP','INR'=>'₹ INR','CAD'=>'$ CAD','AUD'=>'$ AUD'] as $c=>$l): ?>
            <option value="<?= $c ?>" <?= opt('currency',$settingsArr,'USD')==$c?'selected':'' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Stripe Publishable Key</label><input type="text" name="stripe_pk" value="<?= e(opt('stripe_pk',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
      </div>
      <?php endif; ?>
    </div>

    <?php elseif ($section === 'notifications'): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
      <h4 class="font-semibold text-gray-700">Notifications</h4>
      <div class="flex items-center gap-2">
        <input type="checkbox" name="enableNotifications" value="1" id="notif_en" <?= opt('enableNotifications',$settingsArr,'1')?'checked':'' ?> class="w-4 h-4">
        <label for="notif_en" class="text-sm text-gray-600">Enable Email Notifications</label>
      </div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Admin Notification Email</label><input type="email" name="notification_email" value="<?= e(opt('notification_email',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="admin@example.com"></div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Send reminders before (hours)</label><input type="number" name="reminder_hours_before" value="<?= e(opt('reminder_hours_before',$settingsArr,'24')) ?>" min="1" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
    </div>

    <?php elseif ($section === 'whatsapp'): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
      <h4 class="font-semibold text-gray-700">WhatsApp Settings</h4>
      <div class="flex items-center gap-2">
        <input type="checkbox" name="enableWhatsapp" value="1" id="wa_en" <?= opt('enableWhatsapp',$settingsArr,'1')?'checked':'' ?> class="w-4 h-4">
        <label for="wa_en" class="text-sm text-gray-600">Enable WhatsApp Notifications</label>
      </div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">WhatsApp Number</label><input type="text" name="whatsapp" value="<?= e(opt('whatsapp',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="+1234567890"></div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Default Message</label><textarea name="whatsappMessage" rows="3" class="w-full px-3 py-2 border rounded-lg text-sm"><?= e(opt('whatsappMessage',$settingsArr,'Hi! I have a question about your services.')) ?></textarea></div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Provider</label>
        <select name="wa_provider" class="w-full px-3 py-2 border rounded-lg text-sm">
          <option value="">-- Select --</option>
          <?php foreach(['ultramsg'=>'UltraMsg','twilio'=>'Twilio','whatsapp_cloud'=>'Meta WhatsApp Cloud','custom'=>'Custom'] as $p=>$l): ?>
            <option value="<?= $p ?>" <?= opt('wa_provider',$settingsArr,'')===$p?'selected':'' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div id="wa-ultramsg" style="display:<?= opt('wa_provider',$settingsArr,'')==='ultramsg'?'block':'none' ?>">
        <div class="grid grid-cols-2 gap-4">
          <div><label class="block text-sm font-medium text-gray-600 mb-1">UltraMsg Instance</label><input type="text" name="wa_ultramsg_instance" value="<?= e(opt('wa_ultramsg_instance',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
          <div><label class="block text-sm font-medium text-gray-600 mb-1">UltraMsg Token</label><input type="password" name="wa_ultramsg_token" value="<?= e(opt('wa_ultramsg_token',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        </div>
      </div>
      <div id="wa-twilio" style="display:<?= opt('wa_provider',$settingsArr,'')==='twilio'?'block':'none' ?>">
        <div class="grid grid-cols-2 gap-4">
          <div><label class="block text-sm font-medium text-gray-600 mb-1">Twilio Account SID</label><input type="text" name="twilio_sid" value="<?= e(opt('twilio_sid',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
          <div><label class="block text-sm font-medium text-gray-600 mb-1">Twilio Auth Token</label><input type="password" name="twilio_token" value="<?= e(opt('twilio_token',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        </div>
      </div>
      <div id="wa-meta" style="display:<?= opt('wa_provider',$settingsArr,'')==='whatsapp_cloud'?'block':'none' ?>">
        <div class="grid grid-cols-2 gap-4">
          <div><label class="block text-sm font-medium text-gray-600 mb-1">Phone Number ID</label><input type="text" name="wa_phone_id" value="<?= e(opt('wa_phone_id',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
          <div><label class="block text-sm font-medium text-gray-600 mb-1">Access Token</label><input type="password" name="wa_access_token" value="<?= e(opt('wa_access_token',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        </div>
      </div>
    </div>

    <?php elseif ($section === 'email'): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
      <h4 class="font-semibold text-gray-700">Email Settings (SMTP)</h4>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">SMTP Host</label><input type="text" name="smtp_host" value="<?= e(opt('smtp_host',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="smtp.gmail.com"></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">SMTP Port</label><input type="number" name="smtp_port" value="<?= e(opt('smtp_port',$settingsArr,'587')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">SMTP User</label><input type="text" name="smtp_user" value="<?= e(opt('smtp_user',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">SMTP Password</label><input type="password" name="smtp_pass" value="<?= e(opt('smtp_pass',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
      </div>
      <div class="grid grid-cols-2 gap-4">
        <div><label class="block text-sm font-medium text-gray-600 mb-1">From Email</label><input type="email" name="smtp_from" value="<?= e(opt('smtp_from',$settingsArr,'noreply@yourdomain.com')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">From Name</label><input type="text" name="smtp_from_name" value="<?= e(opt('smtp_from_name',$settingsArr,'BookMe')) ?>" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
      </div>
      <div><label class="block text-sm font-medium text-gray-600 mb-1">Encryption</label>
        <select name="smtp_secure" class="w-full px-3 py-2 border rounded-lg text-sm">
          <option value="tls" <?= opt('smtp_secure',$settingsArr,'tls')==='tls'?'selected':'' ?>>TLS</option>
          <option value="ssl" <?= opt('smtp_secure',$settingsArr,'')==='ssl'?'selected':'' ?>>SSL</option>
          <option value="" <?= opt('smtp_secure',$settingsArr,'')===''?'selected':'' ?>>None</option>
        </select>
      </div>
    </div>

    <?php elseif ($section === 'integrations'): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
      <h4 class="font-semibold text-gray-700">Integrations</h4>
      <div class="space-y-6">
        <?php $ints = ['zoom'=>'Zoom','google_calendar'=>'Google Calendar','mailchimp'=>'Mailchimp','slack'=>'Slack','stripe'=>'Stripe']; foreach($ints as $k=>$l): ?>
        <div class="border rounded-lg p-4">
          <h5 class="font-medium text-gray-700"><?= $l ?></h5>
          <p class="text-xs text-gray-500 mb-2">Configure your <?= $l ?> API credentials below.</p>
          <?php if ($k === 'zoom'): ?>
            <input type="text" name="zoom_api_key" placeholder="API Key" value="<?= e(opt('zoom_api_key',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded text-sm mb-2">
            <input type="password" name="zoom_api_secret" placeholder="API Secret" value="<?= e(opt('zoom_api_secret',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded text-sm">
          <?php elseif ($k === 'stripe'): ?>
            <input type="text" name="stripe_secret" placeholder="Secret Key" value="<?= e(opt('stripe_secret',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded text-sm mb-2">
            <input type="text" name="stripe_pk" placeholder="Publishable Key" value="<?= e(opt('stripe_pk',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded text-sm">
          <?php elseif ($k === 'mailchimp'): ?>
            <input type="text" name="mailchimp_key" placeholder="API Key" value="<?= e(opt('mailchimp_key',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded text-sm mb-2">
            <input type="text" name="mailchimp_list" placeholder="List ID" value="<?= e(opt('mailchimp_list',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded text-sm">
          <?php elseif ($k === 'slack'): ?>
            <input type="text" name="slack_webhook" placeholder="Webhook URL" value="<?= e(opt('slack_webhook',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded text-sm">
          <?php elseif ($k === 'google_calendar'): ?>
            <input type="text" name="gcal_api" placeholder="API Key" value="<?= e(opt('gcal_api',$settingsArr,'')) ?>" class="w-full px-3 py-2 border rounded text-sm">
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <?php elseif ($section === 'advanced'): ?>
    <div class="bg-white rounded-xl shadow-sm p-6 space-y-4">
      <h4 class="font-semibold text-red-600">Advanced Settings</h4>
      <p class="text-sm text-gray-500">These settings can affect your site's functionality. Be careful.</p>
      <div class="space-y-3">
        <div class="flex items-center justify-between py-2 border-b">
          <div><p class="font-medium">Enable Chat Wizard</p><p class="text-xs text-gray-500">Allow visitors to chat with you</p></div>
          <input type="checkbox" name="enableChat" value="1" <?= opt('enableChat',$settingsArr,'1')?'checked':'' ?> class="w-5 h-5">
        </div>
        <div class="flex items-center justify-between py-2 border-b">
          <div><p class="font-medium">Show Header</p><p class="text-xs text-gray-500">Display site header on landing pages</p></div>
          <input type="checkbox" name="showHeader" value="1" <?= opt('showHeader',$settingsArr,'1')?'checked':'' ?> class="w-5 h-5">
        </div>
        <div class="flex items-center justify-between py-2 border-b">
          <div><p class="font-medium">Show Footer</p><p class="text-xs text-gray-500">Display site footer on landing pages</p></div>
          <input type="checkbox" name="showFooter" value="1" <?= opt('showFooter',$settingsArr,'1')?'checked':'' ?> class="w-5 h-5">
        </div>
        <div class="flex items-center justify-between py-2 border-b">
          <div><p class="font-medium">Enable Google Analytics</p><p class="text-xs text-gray-500">Track page views with GA4</p></div>
          <input type="checkbox" name="enableAnalytics" value="1" <?= opt('enableAnalytics',$settingsArr,'0')?'checked':'' ?> class="w-5 h-5">
        </div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">GA4 Measurement ID</label><input type="text" name="ga_id" value="<?= e(opt('ga_id',$settingsArr,'')) ?>" placeholder="G-XXXXXXXXXX" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Custom Head HTML</label><textarea name="custom_head" rows="3" class="w-full px-3 py-2 border rounded-lg text-sm font-mono" placeholder="<!-- Custom code -->"><?= e(opt('custom_head',$settingsArr,'')) ?></textarea></div>
        <div class="flex items-center justify-between py-2 border-b">
          <div><p class="font-medium">Maintenance Mode</p><p class="text-xs text-gray-500">Show maintenance page to visitors</p></div>
          <input type="checkbox" name="maintenance_mode" value="1" <?= opt('maintenance_mode',$settingsArr,'0')?'checked':'' ?> class="w-5 h-5">
        </div>
        <div><label class="block text-sm font-medium text-gray-600 mb-1">Maintenance Message</label><textarea name="maintenance_msg" rows="3" class="w-full px-3 py-2 border rounded-lg text-sm"><?= e(opt('maintenance_msg',$settingsArr,'We will be back soon!')) ?></textarea></div>
      </div>
    </div>
    <?php endif; ?>

    <div class="flex justify-end gap-3 pt-4">
      <a href="/admin.php?view=settings" class="px-4 py-2 bg-gray-100 rounded-lg text-sm">Reset</a>
      <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Settings</button>
    </div>
  </form>
</div>

<script>
const provider = document.querySelector('select[name="wa_provider"]');
if (provider) {
    const map = {'ultramsg':'wa-ultramsg','twilio':'wa-twilio','whatsapp_cloud':'wa-meta'};
    provider.addEventListener('change', function() {
        ['wa-ultramsg','wa-twilio','wa-meta'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.style.display = (map[this.value] === id) ? 'block' : 'none';
        });
    });
}
</script>
