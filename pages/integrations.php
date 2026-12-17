<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $section = sanitize($_POST['section'] ?? '') ?? '';
    foreach ($_POST as $k => $v) {
        if ($k !== 'section' && $k !== 'csrf_token') {
            if ($v === '_delete_') {
                $pdo->prepare("DELETE FROM settings WHERE admin_id = ? AND key_name = ?")->execute([$user['id'], $k]);
            } else {
                upsert_setting($pdo, $user['id'], $k, $v);
            }
        }
    }
    $saved = true;
}

$settings = get_admin_settings($user['id']);
?>
<div class="space-y-6">
    <h3 class="text-xl font-bold text-gray-800">Integrations</h3>
    <p class="text-sm text-gray-500">Connect external services to enhance your BookMe platform.</p>

    <?php if (!empty($saved)): ?><div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><i class="fas fa-check-circle mr-1"></i>Integration settings saved!</div><?php endif; ?>

    <form method="post">
        <?= csrf_field() ?>

        <div class="bg-white rounded-xl shadow-sm p-6 space-y-6">
            <h4 class="font-semibold text-gray-700">Video Conferencing</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-600 mb-1">Zoom API Key</label><input type="text" name="zoom_api_key" value="<?= e($settings['zoom_api_key'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="Zoom API Key"></div>
                <div><label class="block text-sm font-medium text-gray-600 mb-1">Zoom API Secret</label><input type="password" name="zoom_api_secret" value="<?= e($settings['zoom_api_secret'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="API Secret"></div>
            </div>
            <p class="text-xs text-gray-400">Creates Zoom links automatically for confirmed bookings.</p>

            <h4 class="font-semibold text-gray-700 pt-4 border-t">Payment Processing</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-600 mb-1">Stripe Publishable Key</label><input type="text" name="stripe_pk" value="<?= e($settings['stripe_pk'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="pk_test_..."></div>
                <div><label class="block text-sm font-medium text-gray-600 mb-1">Stripe Secret Key</label><input type="password" name="stripe_secret" value="<?= e($settings['stripe_secret'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="sk_test_..."></div>
            </div>
            <p class="text-xs text-gray-400">Accept payments at time of booking.</p>

            <h4 class="font-semibold text-gray-700 pt-4 border-t">Email Marketing</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div><label class="block text-sm font-medium text-gray-600 mb-1">Mailchimp API Key</label><input type="text" name="mailchimp_key" value="<?= e($settings['mailchimp_key'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="API Key"></div>
                <div><label class="block text-sm font-medium text-gray-600 mb-1">Mailchimp List ID</label><input type="text" name="mailchimp_list" value="<?= e($settings['mailchimp_list'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="List ID"></div>
            </div>
            <p class="text-xs text-gray-400">Sync new contacts to your Mailchimp list.</p>

            <h4 class="font-semibold text-gray-700 pt-4 border-t">Calendar</h4>
            <div><label class="block text-sm font-medium text-gray-600 mb-1">Google Calendar API Key</label><input type="text" name="gcal_api" value="<?= e($settings['gcal_api'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="AIzaSy..."></div>
            <p class="text-xs text-gray-400">Push bookings to Google Calendar.</p>

            <h4 class="font-semibold text-gray-700 pt-4 border-t">Notifications</h4>
            <div><label class="block text-sm font-medium text-gray-600 mb-1">Slack Webhook URL</label><input type="text" name="slack_webhook" value="<?= e($settings['slack_webhook'] ?? '') ?>" class="w-full px-3 py-2 border rounded-lg text-sm" placeholder="https://hooks.slack.com/..."></div>
            <p class="text-xs text-gray-400">Get booking alerts in Slack.</p>

            <div class="flex justify-end">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Save Integrations</button>
            </div>
        </div>
    </form>
</div>
