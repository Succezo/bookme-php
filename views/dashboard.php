<?php
require_once __DIR__ . "/_init.php";

$today = today();
$todayBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE admin_id = ? AND date = ?");
$todayBookings->execute([$user['id'], $today]);
$todayCount = $todayBookings->fetchColumn();

$pendingBookings = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE admin_id = ? AND status = 'pending'");
$pendingBookings->execute([$user['id']]);
$pendingCount = $pendingBookings->fetchColumn();

$totalRevenue = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) FROM invoices WHERE admin_id = ? AND paid_at IS NOT NULL");
$totalRevenue->execute([$user['id']]);
$revenue = $totalRevenue->fetchColumn();

$activeServices = $pdo->prepare("SELECT COUNT(*) FROM services WHERE admin_id = ? AND active = 1");
$activeServices->execute([$user['id']]);
$serviceCount = $activeServices->fetchColumn();

$recent = $pdo->prepare("SELECT b.*, s.name as service_name FROM bookings b LEFT JOIN services s ON b.service_id=s.id WHERE b.admin_id = ? ORDER BY b.created_at DESC LIMIT 10");
$recent->execute([$user['id']]);
$recentBookings = $recent->fetchAll();

$currentView = 'dashboard'; $pageTitle = 'Dashboard';
include __DIR__ . '/../templates/layout.php';
?>
<div class="space-y-4">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">Dashboard</h1>
        <p class="text-sm text-gray-500">Welcome back, <?= htmlspecialchars($user['name']) ?></p>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl p-4 border border-gray-100">
            <p class="text-xs text-gray-500">Today's Bookings</p>
            <p class="text-2xl font-bold text-blue-600"><?= (int)$todayCount ?></p>
        </div>
        <div class="bg-white rounded-xl p-4 border border-gray-100">
            <p class="text-xs text-gray-500">Pending</p>
            <p class="text-2xl font-bold text-amber-600"><?= (int)$pendingCount ?></p>
        </div>
        <div class="bg-white rounded-xl p-4 border border-gray-100">
            <p class="text-xs text-gray-500">Revenue</p>
            <p class="text-2xl font-bold text-green-600"><?= format_currency($revenue) ?></p>
        </div>
        <div class="bg-white rounded-xl p-4 border border-gray-100">
            <p class="text-xs text-gray-500">Active Services</p>
            <p class="text-2xl font-bold text-purple-600"><?= (int)$serviceCount ?></p>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-100">
            <h3 class="font-semibold text-gray-800">Recent Bookings</h3>
        </div>
        <?php if (empty($recentBookings)): ?>
        <div class="p-8 text-center text-gray-400 text-sm">No bookings yet</div>
        <?php else: ?>
        <div class="divide-y divide-gray-100">
        <?php foreach ($recentBookings as $b): ?>
        <div class="px-5 py-3 flex items-center justify-between hover:bg-gray-50">
            <div>
                <p class="text-sm font-medium text-gray-800"><?= htmlspecialchars($b['visitor_name']) ?></p>
                <p class="text-xs text-gray-500"><?= htmlspecialchars($b['service_name'] ?? 'N/A') ?> &middot; <?= htmlspecialchars($b['date']) ?> at <?= htmlspecialchars($b['time_slot']) ?></p>
            </div>
            <span class="px-2 py-1 rounded-full text-xs font-medium
                <?= $b['status'] === 'confirmed' ? 'bg-green-100 text-green-700' : ($b['status'] === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600') ?>">
                <?= htmlspecialchars(ucfirst($b['status'])) ?>
            </span>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
