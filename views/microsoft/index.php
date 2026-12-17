<?php
require_once __DIR__ . "/../_init.php";
$currentView = 'microsoft';
$pageTitle = 'Microsoft 365';
include __DIR__ . '/../../templates/layout.php';
?>
<style>

    .ms-service { background: white; border-radius: 12px; border: 1px solid #e5e7eb; padding: 20px; transition: all 0.2s; }
    .ms-service:hover { border-color: #2b579a; box-shadow: 0 2px 8px rgba(43,87,154,0.1); }
    .ms-service.connected { border-left: 4px solid #2b579a; }
    .ms-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
    .ms-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 16px; }
    .btn-ms { background: #2b579a; color: white; padding: 8px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; }
    .btn-ms:hover { background: #1d3d6e; }
    .btn-ms.connected { background: #107c10; }
    .status-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 6px; }
    .status-dot.online { background: #107c10; }
    .status-dot.offline { background: #94a3b8; }
</style>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Microsoft 365</h1>
            <p class="text-sm text-gray-500">Connect Outlook, Teams, OneDrive & SharePoint</p>
        </div>
        <div class="flex gap-2 items-center">
            <span class="text-sm text-gray-500">
                <span class="status-dot <?= $settings['ms_access_token'] ? 'online' : 'offline' 