<?php
$month = $pdo->prepare("SELECT DATE(date) as d, COUNT(*) as bookings FROM bookings WHERE admin_id = ? AND date >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY DATE(date) ORDER BY d");
$month->execute([$user['id']]); $bookingsData = $month->fetchAll();
$services = $pdo->prepare("SELECT s.name, COUNT(b.id) as bookings, COALESCE(SUM(s.price),0) as revenue FROM services s LEFT JOIN bookings b ON s.id = b.service_id AND b.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) WHERE s.admin_id = ? GROUP BY s.id ORDER BY bookings DESC LIMIT 10");
$services->execute([$user['id']]); $svcData = $services->fetchAll();
$stats = ['total' => 0, 'revenue' => 0, 'rate' => 0];
foreach ($bookingsData as $d) $stats['total'] += $d['bookings'];
foreach ($svcData as $s) $stats['revenue'] += $s['revenue'];
$totalAll = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE admin_id = ?"); $totalAll->execute([$user['id']]);
$confirmed = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE admin_id = ? AND status IN ('confirmed','completed')"); $confirmed->execute([$user['id']]);
$stats['rate'] = $totalAll->fetchColumn() > 0 ? round($confirmed->fetchColumn() / $totalAll->fetchColumn() * 100) : 0;
?>
<div class="space-y-6">
    <h3 class="font-semibold text-gray-700">Reports (Last 30 Days)</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-xl shadow-sm p-6"><div class="text-sm text-gray-500">Total Bookings</div><div class="text-3xl font-bold text-blue-600"><?= $stats['total'] ?></div></div>
        <div class="bg-white rounded-xl shadow-sm p-6"><div class="text-sm text-gray-500">Revenue</div><div class="text-3xl font-bold text-green-600">$<?= number_format($stats['revenue'], 0) ?></div></div>
        <div class="bg-white rounded-xl shadow-sm p-6"><div class="text-sm text-gray-500">Confirmation Rate</div><div class="text-3xl font-bold text-purple-600"><?= $stats['rate'] ?>%</div></div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h4 class="font-semibold mb-3">Bookings Over Time</h4>
        <canvas id="bookingsChart" height="60"></canvas>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h4 class="font-semibold mb-3">Top Services</h4>
        <table class="table">
            <thead><tr><th>Service</th><th>Bookings</th><th>Revenue</th></tr></thead>
            <tbody><?php foreach($svcData as $s): ?>
            <tr><td><?= e($s['name']) ?></td><td><?= $s['bookings'] ?></td><td>$<?= number_format($s['revenue'], 2) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.0/dist/chart.umd.js" integrity="sha384-iU8HYtnGQ8Cy4zl7gbNMOhsDTTKX02BTXptVP/vqAWIaTfM7isw76iyZCsjL2eVi" crossorigin="anonymous"></script>
<script>
new Chart(document.getElementById('bookingsChart'), {
    type: 'line',
    data: {labels: <?= json_encode(array_map(function($d){return $d['d'];}, $bookingsData)) ?>, datasets: [{label: 'Bookings', data: <?= json_encode(array_map(function($d){return $d['bookings'];}, $bookingsData)) ?>, borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.1)', fill: true, tension: 0.4}]},
    options: {responsive: true, maintainAspectRatio: false}
});
</script>
