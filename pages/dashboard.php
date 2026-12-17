<?php
// Dashboard stats already in admin.php - this is the content section
$period = $_GET['period'] ?? 'week';
$since = match($period) { 'day' => '1 DAY', 'week' => '7 DAY', 'month' => '30 DAY', 'year' => '365 DAY' };
?>
<div class="space-y-6">
  <div class="flex items-center justify-between">
    <h3 class="text-xl font-bold text-gray-800">Dashboard</h3>
    <div class="flex gap-2">
      <?php foreach(['day','week','month','year'] as $p): ?>
        <a href="?page=dashboard&period=<?= $p ?>" class="px-3 py-1 rounded-lg text-sm font-medium <?= $period===$p ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>"><?= ucfirst($p) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-xl shadow-sm"><div class="text-gray-500 text-xs uppercase tracking-wide mb-1">Bookings</div><div class="text-2xl font-bold text-gray-800" id="stat-bookings"><?= $stats['bookings_total'] ?? 0 ?></div><div class="text-xs text-gray-400 mt-1">All time</div></div>
    <div class="bg-white p-5 rounded-xl shadow-sm"><div class="text-gray-500 text-xs uppercase tracking-wide mb-1">Pending</div><div class="text-2xl font-bold text-yellow-600" id="stat-pending"><?= $stats['bookings_pending'] ?? 0 ?></div><div class="text-xs text-gray-400 mt-1">Awaiting action</div></div>
    <div class="bg-white p-5 rounded-xl shadow-sm"><div class="text-gray-500 text-xs uppercase tracking-wide mb-1">Completed</div><div class="text-2xl font-bold text-green-600" id="stat-completed"><?= $stats['bookings_completed'] ?? 0 ?></div><div class="text-xs text-gray-400 mt-1">This period</div></div>
    <div class="bg-white p-5 rounded-xl shadow-sm"><div class="text-gray-500 text-xs uppercase tracking-wide mb-1">Contacts</div><div class="text-2xl font-bold text-purple-600" id="stat-contacts"><?= $stats['contacts'] ?? 0 ?></div><div class="text-xs text-gray-400 mt-1">Inquiries</div></div>
  </div>
  <div class="bg-white p-6 rounded-xl shadow-sm">
    <h4 class="font-semibold text-gray-700 mb-4">Booking Trends (Last 7 Days)</h4>
    <div style="height: 250px; position: relative;">
      <canvas id="bookingsChart"></canvas>
    </div>
  </div>
  <div class="grid md:grid-cols-2 gap-6">
    <div class="bg-white p-6 rounded-xl shadow-sm">
      <h4 class="font-semibold text-gray-700 mb-3">Recent Bookings</h4>
      <div class="overflow-x-auto">
        <table class="table">
          <thead><tr><th>Customer</th><th>Service</th><th>Date</th><th>Status</th></tr></thead>
          <tbody>
            <?php
            $stmt = $pdo->prepare("SELECT b.*, s.name as service_name FROM bookings b LEFT JOIN services s ON b.service_id=s.id WHERE b.admin_id=? ORDER BY b.created_at DESC LIMIT 8");
            $stmt->execute([$user['id']]);
            foreach ($stmt->fetchAll() as $rb):
            $statusColors = ['pending'=>'bg-yellow-100 text-yellow-700','confirmed'=>'bg-green-100 text-green-700','completed'=>'bg-blue-100 text-blue-700','cancelled'=>'bg-red-100 text-red-700'];
            $sc = $statusColors[$rb['status']] ?? 'bg-gray-100 text-gray-700';
            ?>
            <tr><td class="font-medium"><?= e($rb['visitor_name']) ?></td><td class="text-sm"><?= e($rb['service_name'] ?? '-') ?></td><td class="text-sm"><?= e($rb['date']) ?></td><td><span class="badge <?= $sc ?>"><?= ucfirst($rb['status']) ?></span></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="bg-white p-6 rounded-xl shadow-sm">
      <h4 class="font-semibold text-gray-700 mb-3">Quick Actions</h4>
      <div class="grid grid-cols-2 gap-3">
        <a href="?page=page-editor" class="p-4 rounded-lg border-2 border-dashed border-blue-200 text-center hover:border-blue-400 hover:bg-blue-50 transition"><i class="fas fa-plus text-blue-600 text-xl mb-1"></i><div class="text-sm font-medium text-gray-700">New Page</div></a>
        <a href="?page=services" class="p-4 rounded-lg border-2 border-dashed border-purple-200 text-center hover:border-purple-400 hover:bg-purple-50 transition"><i class="fas fa-plus text-purple-600 text-xl mb-1"></i><div class="text-sm font-medium text-gray-700">New Service</div></a>
        <a href="?page=staff" class="p-4 rounded-lg border-2 border-dashed border-green-200 text-center hover:border-green-400 hover:bg-green-50 transition"><i class="fas fa-user-plus text-green-600 text-xl mb-1"></i><div class="text-sm font-medium text-gray-700">Add Staff</div></a>
        <a href="?page=integrations" class="p-4 rounded-lg border-2 border-dashed border-yellow-200 text-center hover:border-yellow-400 hover:bg-yellow-50 transition"><i class="fas fa-plug text-yellow-600 text-xl mb-1"></i><div class="text-sm font-medium text-gray-700">Integrations</div></a>
      </div>
      <div class="mt-6">
        <h4 class="font-semibold text-gray-700 mb-3">Published Pages</h4>
        <?php
        $ps = $pdo->prepare("SELECT * FROM pages WHERE admin_id = ? AND is_published = 1 AND deleted_at IS NULL LIMIT 5");
        $ps->execute([$user['id']]);
        $pages = $ps->fetchAll();
        if ($pages):
        ?>
        <div class="space-y-2">
          <?php foreach ($pages as $p): ?>
            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
              <div><div class="text-sm font-medium text-gray-700"><?= e($p['title']) ?></div><div class="text-xs text-gray-400"><?= e($p['slug']) ?></div></div>
              <div class="flex gap-2">
                <a href="/p/<?= urlencode($p['slug']) ?>" target="_blank" class="text-xs px-2 py-1 bg-blue-100 text-blue-600 rounded">View</a>
                <a href="?page=page-editor&id=<?= e($p['id']) ?>" class="text-xs px-2 py-1 bg-gray-100 text-gray-600 rounded">Edit</a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
          <p class="text-sm text-gray-400">No published pages yet. <a href="?page=page-editor" class="text-blue-600">Create one</a>.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script>
<?php if (isset($stats['chart'])): ?>
var ctx = document.getElementById('bookingsChart');
if (ctx) {
  new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode(array_column($stats['chart'], 'date')) ?>,
      datasets: [{ label: 'Bookings', data: <?= json_encode(array_column($stats['chart'], 'count')) ?>, backgroundColor: 'rgba(37,99,235,0.8)', borderRadius: 6, borderSkipped: false }]
    },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
    }
  });
}
<?php endif; ?>
</script>
