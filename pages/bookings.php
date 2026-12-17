<?php
$status = $_GET['status'] ?? '';
$date = $_GET['date'] ?? '';
$sql = "SELECT b.*, s.name as service_name, st.name as staff_name FROM bookings b LEFT JOIN services s ON b.service_id=s.id LEFT JOIN staff st ON b.staff_id=st.id WHERE b.admin_id=? AND b.deleted_at IS NULL";
$params = [$user['id']];
if ($status) { $sql .= " AND b.status=?"; $params[] = $status; }
if ($date) { $sql .= " AND b.date=?"; $params[] = $date; }
$sql .= " ORDER BY b.created_at DESC LIMIT 200";
$stmt = $pdo->prepare($sql); $stmt->execute($params); $bookings = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = sanitize($_POST['action'] ?? '') ?? '';
    if ($action === 'bulk') {
        $ids = array_slice(is_array($_POST['bulk_ids'] ?? null) ? $_POST['bulk_ids'] : [], 0, 50);
        $newStatus = sanitize($_POST['bulk_status'] ?? '') ?? '';
        if ($ids && $newStatus) {
            $in = str_repeat('?,', count($ids) - 1) . '?';
            $params2 = array_merge([$newStatus, $user['id']], $ids);
            $pdo->prepare("UPDATE bookings SET status=? WHERE admin_id=? AND id IN ($in)")->execute($params2);
            audit_log($user['id'], 'bookings.bulk_update', 'booking', implode(',', $ids), ['status' => $newStatus]);
            $_SESSION['flash_success'] = count($ids) . ' bookings updated!';
        }
    } elseif ($action === 'update') {
        $id = sanitize($_POST['id'] ?? '') ?? '';
        $newStatus = sanitize($_POST['status'] ?? '') ?? '';
        if ($id && $newStatus) {
            complete_booking_lifecycle($id, $user['id'], $newStatus);
            $_SESSION['flash_success'] = 'Booking updated!';
        }
    } elseif ($action === 'delete') {
        $id = sanitize($_POST['id'] ?? '') ?? '';
        $pdo->prepare("UPDATE bookings SET deleted_at=NOW() WHERE id=? AND admin_id=?")->execute([$id, $user['id']]);
        audit_log($user['id'], 'booking.delete', 'booking', $id);
        $_SESSION['flash_success'] = 'Booking deleted!';
    }
    header('Location: /admin.php?view=bookings');
    exit;
}
?>
<div class="space-y-4">
  <div class="flex flex-wrap items-center gap-3 justify-between">
    <h3 class="text-xl font-bold text-gray-800">Bookings</h3>
    <div class="flex gap-2 items-center flex-wrap">
      <form method="get" class="flex gap-2">
        <input type="hidden" name="view" value="bookings">
        <select name="status" onchange="this.form.submit()" class="px-3 py-2 border rounded-lg text-sm">
          <option value="">All Status</option>
          <?php foreach(['pending'=>'Pending','confirmed'=>'Confirmed','completed'=>'Completed','cancelled'=>'Cancelled','no_show'=>'No Show'] as $v=>$l): ?>
          <option value="<?= $v ?>" <?= $status===$v?'selected':'' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
        <input type="date" name="date" value="<?= e($date) ?>" onchange="this.form.submit()" class="px-3 py-2 border rounded-lg text-sm">
      </form>
      <a href="/admin.php?view=bookings" class="px-3 py-2 bg-gray-100 rounded-lg text-sm">Clear</a>
    </div>
  </div>

  <?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="bg-green-50 text-green-700 p-3 rounded-lg text-sm"><?= htmlspecialchars($_SESSION['flash_success']) ?><?php unset($_SESSION['flash_success']); ?></div>
  <?php endif; ?>

  <div class="bg-white rounded-xl shadow-sm overflow-hidden">
    <form method="post" id="bulkForm">
      <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
      <input type="hidden" name="action" value="bulk">
      <div class="p-3 border-b bg-gray-50 flex items-center gap-2">
        <select name="bulk_status" class="px-3 py-2 border rounded text-sm">
          <option value="">Bulk action...</option>
          <?php foreach(['confirmed','completed','cancelled','no_show'] as $s): ?>
            <option value="<?= $s ?>">Mark <?= ucfirst($s) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-primary">Apply</button>
        <span class="text-sm text-gray-500 ml-2"><span id="selectedCount">0</span> selected</span>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead class="bg-gray-50 text-gray-600 text-xs uppercase">
            <tr>
              <th class="px-4 py-3 w-8"><input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)"></th>
              <th class="px-4 py-3 text-left">Customer</th>
              <th class="px-4 py-3 text-left">Service</th>
              <th class="px-4 py-3 text-left">Staff</th>
              <th class="px-4 py-3 text-left">Date / Time</th>
              <th class="px-4 py-3 text-left">Status</th>
              <th class="px-4 py-3 text-left">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y">
            <?php foreach($bookings as $b):
              $stColors = ['pending'=>'bg-yellow-100 text-yellow-700','confirmed'=>'bg-green-100 text-green-700','completed'=>'bg-blue-100 text-blue-700','cancelled'=>'bg-red-100 text-red-700','no_show'=>'bg-gray-100 text-gray-700'];
              $sc = $stColors[$b['status']] ?? 'bg-gray-100 text-gray-700';
            ?>
            <tr class="hover:bg-gray-50">
              <td class="px-4 py-3"><input type="checkbox" name="bulk_ids[]" value="<?= e($b['id']) ?>" class="row-checkbox"></td>
              <td class="px-4 py-3">
                <div class="font-medium text-gray-800"><?= e($b['visitor_name']) ?></div>
                <div class="text-xs text-gray-500"><?= e($b['visitor_email']) ?></div>
                <?php if ($b['visitor_phone']): ?><div class="text-xs text-gray-400"><?= e($b['visitor_phone']) ?></div><?php endif; ?>
              </td>
              <td class="px-4 py-3"><?= e($b['service_name'] ?? '-') ?></td>
              <td class="px-4 py-3"><?= e($b['staff_name'] ?? '-') ?></td>
              <td class="px-4 py-3">
                <div class="font-medium"><?= $b['date'] ? date('M d, Y', strtotime($b['date'])) : '-' ?></div>
                <div class="text-xs text-gray-500"><?= e($b['time_slot']) ?></div>
              </td>
              <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs font-medium <?= $sc ?>"><?= ucfirst($b['status']) ?></span></td>
              <td class="px-4 py-3">
                <div class="flex gap-1">
                  <select onchange="updateStatus('<?= e($b['id']) ?>', this.value)" class="px-2 py-1 border rounded text-xs">
                    <option value="">Change</option>
                    <option value="confirmed" <?= $b['status']==='confirmed'?'selected':'' ?>>Confirm</option>
                    <option value="completed" <?= $b['status']==='completed'?'selected':'' ?>>Complete</option>
                    <option value="cancelled" <?= $b['status']==='cancelled'?'selected':'' ?>>Cancel</option>
                  </select>
                  <form method="post" onsubmit="return confirm('Delete this booking?')" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= e($b['id']) ?>">
                    <button type="submit" class="text-red-600 hover:text-red-800 px-1" title="Delete"><i class="fas fa-trash text-xs"></i></button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$bookings): ?>
            <tr><td colspan="7" class="px-4 py-12 text-center text-gray-400"><i class="fas fa-calendar-times text-4xl mb-3"></i><p>No bookings yet</p></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </form>
  </div>
</div>
<script>
function toggleSelectAll(cb) {
  document.querySelectorAll('.row-checkbox').forEach(c => c.checked = cb.checked);
  updateCount();
}
document.addEventListener('change', e => { if (e.target.classList.contains('row-checkbox')) updateCount(); });
function updateCount() {
  document.getElementById('selectedCount').textContent = document.querySelectorAll('.row-checkbox:checked').length;
}
function updateStatus(id, status) {
  const form = document.createElement('form');
  form.method = 'post';
  form.innerHTML = '<input name="csrf_token" value="' + CSRF_TOKEN + '"><input name="action" value="update"><input name="id" value="' + id + '"><input name="status" value="' + status + '">';
  document.body.appendChild(form);
  form.submit();
}
</script>
