<?php
require_once __DIR__ . "/../_init.php";
$settings = get_admin_settings($user['id']);
$currentView = 'google';
$pageTitle = 'Google Workspace';
include __DIR__ . '/../../templates/layout.php';
?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">
<style>

    .integration-card {
        background: white; border-radius: 12px; border: 1px solid #e5e7eb;
        padding: 20px; transition: all 0.2s;
    }
    .integration-card:hover { border-color: #3b82f6; box-shadow: 0 2px 8px rgba(59,130,246,0.1); }
    .integration-card.connected { border-left: 4px solid #22c55e; }
    .integration-card.disconnected { border-left: 4px solid #e2e8f0; }
    .service-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }
    .service-icon {
        width: 48px; height: 48px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 22px; flex-shrink: 0;
    }
    .btn-google {
        background: #4285f4; color: white; padding: 8px 16px; border-radius: 8px;
        font-size: 13px; font-weight: 600; border: none; cursor: pointer; display: inline-flex;
        align-items: center; gap: 6px;
    }
    .btn-google:hover { background: #3367d6; }
    .btn-google.connected {
        background: #22c55e;
    }
    .status-dot {
        width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 6px;
    }
    .status-dot.online { background: #22c55e; }
    .status-dot.offline { background: #94a3b8; }
    .tab-btn {
        padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 500;
        border: 1px solid #e5e7eb; background: white; cursor: pointer; transition: all 0.2s;
    }
    .tab-btn.active { background: #3b82f6; color: white; border-color: #3b82f6; }
    .review-card {
        background: #f8fafc; border-radius: 10px; padding: 16px;
        border: 1px solid #e5e7eb; margin-bottom: 12px;
    }
    .star-rating { color: #fbbf24; }
</style>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Google Workspace</h1>
            <p class="text-sm text-gray-500">Connect Gmail, Calendar, Drive, Meet & Google My Business</p>
        </div>
        <div class="flex gap-2">
            <span class="text-sm text-gray-500">
                <span class="status-dot <?= $settings['google_access_token'] ? 'online' : 'offline' 