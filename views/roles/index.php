<?php
require_once __DIR__ . "/../_init.php";
$rm = new RoleManager($pdo);
$roles = $rm->getRoles($user['id']);
$allPermissions = RoleManager::getAllPermissions();
$currentView = 'roles';
$pageTitle = 'Roles & Permissions';
include __DIR__ . '/../../templates/layout.php';
?>
<style>

    .role-card { background: white; border-radius: 12px; border: 1px solid #e5e7eb; padding: 20px; transition: all 0.2s; }
    .role-card:hover { border-color: #3b82f6; box-shadow: 0 2px 8px rgba(59,130,246,0.1); }
    .role-card.system { border-top: 3px solid #f59e0b; }
    .permission-badge {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 500;
        background: #f3f4f6; color: #6b7280; margin: 2px;
    }
    .permission-badge.core { background: #dbeafe; color: #1d4ed8; }
    .permission-badge.google { background: #fef3c7; color: #b45309; }
    .permission-badge.microsoft { background: #ede9fe; color: #6d28d9; }
    .perm-category { font-size: 11px; font-weight: 700; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
    .staff-tag {
        display: inline-flex; align-items: center; gap: 4px;
        padding: 2px 8px; border-radius: 20px; font-size: 11px;
        background: #f3f4f6; color: #6b7280;
    }
    .btn {
        padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 500;
        border: 1px solid #e5e7eb; background: white; cursor: pointer; transition: all 0.2s;
    }
    .btn:hover { background: #f9fafb; }
    .btn-primary { background: #3b82f6; color: white; border-color: #3b82f6; }
    .btn-primary:hover { background: #2563eb; }
    .btn-danger { color: #dc2626; }
    .btn-danger:hover { background: #fef2f2; }
    .modal-overlay { background: rgba(0,0,0,0.5); backdrop-filter: blur(4px); }
</style>

<div class="space-y-6">

    <div>
        <h1 class="text-2xl font-bold text-gray-800">Roles &amp; Permissions</h1>
        <p class="text-sm text-gray-500">Review staff roles and their permissions.</p>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($roles as $role): ?>
        <div class="role-card <?= !empty($role['is_system']) ? 'system' : '' ?>">
            <h2 class="font-semibold"><?= e($role['name']) ?></h2>
            <div class="mt-3">
                <?php foreach ($role['permissions'] ?? [] as $permission): ?>
                <span class="permission-badge"><?= e($permission) ?></span>
                <?php endforeach; ?>
            </div>
            <div class="mt-3 text-sm text-gray-500">
                <?php foreach ($rm->getRoleMembers($role['id']) as $member): ?>
                <span class="staff-tag"><?= e($member['name']) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
