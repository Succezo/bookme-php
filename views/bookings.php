<?php
require_once __DIR__ . "/_init.php";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    if ($_POST['action'] === 'create') {
        $id = bin2hex(random_bytes(16));
        $pdo->prepare("INSERT INTO bookings (id, customer_id, customer_name, service_id, service_name, staff_id, date, time, duration, status, notes, color) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$id, $_POST['customer_id'] ?: null, $_POST['customer_name'] ?: 'Walk-in', $_POST['service_id'] ?: null, $_POST['service_name'] ?: 'General', $_POST['staff_id'] ?: null, $_POST['date'], $_POST['time'], $_POST['duration'] ?: 60, $_POST['status'] ?: 'confirmed', $_POST['notes'] ?: '', ($_POST['color'] ?: '#3b82f6')]);
        $msg = 'Booking created!';
    }
    if ($_POST['action'] === 'update') {
        $allowed = ['customer_name', 'service_name', 'staff_id', 'date', 'time', 'duration', 'status', 'notes', 'color'];
        $updates = []; $params = [];
        foreach ($allowed as $f) { if (isset($_POST[$f])) { $updates[] = "$f = ?"; $params[] = $_POST[$f]; } }
        if ($updates) { $params[] = $_POST['id']; $pdo->prepare("UPDATE bookings SET " . implode(',', $updates) . " WHERE id = ?")->execute($params); }
        $msg = 'Booking updated';
    }
    if ($_POST['action'] === 'delete') {
        // Verify booking belongs to this admin (IDOR protection)
        $_id = sanitize($_POST['id'] ?? '');
        $_stmt = $pdo->prepare('SELECT admin_id FROM bookings WHERE id = ?');
        $_stmt->execute([$_id]);
        $_owner = (int)$_stmt->fetchColumn();
        if (!$_owner) { json_response(['error' => 'Not found'], 404); }
        if ($_owner !== (int)$user['id']) { json_response(['error' => 'Unauthorized'], 403); }
        $pdo->prepare('DELETE FROM bookings WHERE id = ?')->execute([$_id]);
        $msg = 'Booking deleted';
    }
    if ($_POST['action'] === 'create_service') {
        $id = bin2hex(random_bytes(16));
        $pdo->prepare("INSERT INTO services (id, name, description, duration, price, color) VALUES (?,?,?,?,?,?)")->execute([$id, $_POST['name'], $_POST['description'] ?? '', $_POST['duration'], $_POST['price'], $_POST['color'] ?: '#3b82f6']);
        $msg = 'Service created';
    }
    if ($_POST['action'] === 'create_staff') {
        $id = bin2hex(random_bytes(16));
        $pdo->prepare("INSERT INTO staff (id, name, email, phone, role, color, available) VALUES (?,?,?,?,?,?,1)")->execute([$id, $_POST['name'], $_POST['email'] ?? '', $_POST['phone'] ?? '', $_POST['role'] ?? 'Staff', $_POST['color'] ?: '#10b981']);
        $msg = 'Staff member created';
    }
}

$bookings = $pdo->query("SELECT * FROM bookings ORDER BY date DESC, time DESC LIMIT 100")->fetchAll();
$services = $pdo->query("SELECT * FROM services ORDER BY name")->fetchAll();
$staff = $pdo->query("SELECT * FROM staff WHERE available = 1 ORDER BY name")->fetchAll();
$currentView = 'bookings'; $pageTitle = 'Booking Management';
include __DIR__ . '/../templates/layout.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/main.min.css">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/main.min.js"></script>
<style>
.calendar-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem}
.cal-badge{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:50%;font-size:.75rem;font-weight:600;color:white}
.cal-dot{width:8px;height:8px;border-radius:50%;display:inline-block}
</style>
<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div><h1 class="text-2xl font-bold text-gray-800">Booking & Appointment System</h1>
        <p class="text-sm text-gray-500">Calendar, services, staff, and bookings</p></div>
        <button onclick="openBookingModal()" class="bg-brand-600 text-white px-4 py-2 rounded-lg text-sm"><i class="fas fa-plus mr-1"></i> New Booking</button>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Total Bookings</p><p class="text-2xl font-bold"><?= count($bookings) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Confirmed</p><p class="text-2xl font-bold text-green-600"><?= count(array_filter($bookings, fn($b)=>$b['status']==='confirmed')) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Pending</p><p class="text-2xl font-bold text-amber-600"><?= count(array_filter($bookings, fn($b)=>$b['status']==='pending')) ?></p></div>
        <div class="bg-white rounded-xl p-4 border border-gray-100"><p class="text-xs text-gray-500">Completed</p><p class="text-2xl font-bold text-blue-600"><?= count(array_filter($bookings, fn($b)=>$b['status']==='completed')) ?></p></div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="lg:col-span-2 bg-white rounded-xl p-4 border border-gray-100">
            <div class="calendar-header">
                <h3 class="font-semibold">Calendar</h3>
                <div class="flex gap-2">
                    <button onclick="calendar.prev()" class="p-2 border rounded-lg hover:bg-gray-50"><i class="fas fa-chevron-left"></i></button>
                    <button onclick="calendar.next()" class="p-2 border rounded-lg hover:bg-gray-50"><i class="fas fa-chevron-right"></i></button>
                    <button onclick="calendar.today()" class="px-3 py-2 border rounded-lg text-sm hover:bg-gray-50">Today</button>
                </div>
            </div>
            <div id="bookingCalendar"></div>
        </div>
        <div class="space-y-4">
            <div class="bg-white rounded-xl p-4 border border-gray-100">
                <div class="flex items-center justify-between mb-3"><h3 class="font-semibold text-sm">Services</h3><button onclick="openServiceModal()" class="text-brand-600 text-xs"><i class="fas fa-plus"></i></button></div>
                <div class="space-y-1">
                    <?php foreach ($services as $s): ?>
                    <div class="flex items-center gap-2 p-2 bg-gray-50 rounded-lg"><span class="cal-dot" style="background:<?= htmlspecialchars($s['color']) ?>"></span><span class="text-sm flex-1"><?= htmlspecialchars($s['name']) ?></span><span class="text-xs text-gray-500"><?= $s['duration'] ?>m</span></div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="bg-white rounded-xl p-4 border border-gray-100">
                <div class="flex items-center justify-between mb-3"><h3 class="font-semibold text-sm">Staff</h3><button onclick="openStaffModal()" class="text-brand-600 text-xs"><i class="fas fa-plus"></i></button></div>
                <div class="space-y-1">
                    <?php foreach ($staff as $s): ?>
                    <div class="flex items-center gap-2 p-2 bg-gray-50 rounded-lg"><span class="cal-dot" style="background:<?= htmlspecialchars($s['color']) ?>"></span><span class="text-sm flex-1"><?= htmlspecialchars($s['name']) ?></span><span class="text-xs text-gray-500"><?= htmlspecialchars($s['role']) ?></span></div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-gray-100 overflow-hidden">
        <h3 class="font-semibold p-4 border-b border-gray-100">All Bookings</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50"><tr><th class="text-left px-4 py-3 font-medium">Customer</th><th class="text-left px-4 py-3 font-medium">Service</th><th class="text-left px-4 py-3 font-medium">Date/Time</th><th class="text-left px-4 py-3 font-medium">Staff</th><th class="text-center px-4 py-3 font-medium">Status</th><th class="text-center px-4 py-3 font-medium">Actions</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($bookings as $b): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium"><?= htmlspecialchars($b['customer_name']) ?></td>
                        <td class="px-4 py-3"><?= htmlspecialchars($b['service_name']) ?></td>
                        <td class="px-4 py-3"><?= date('M d, Y', strtotime($b['date'])) ?> at <?= date('H:i', strtotime($b['time'])) ?></td>
                        <td class="px-4 py-3"><?= htmlspecialchars($b['staff_id'] ?: '-') ?></td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-1 rounded-full text-xs font-medium <?= $b['status']==='confirmed'?'bg-green-100 text-green-700':($b['status']==='pending'?'bg-amber-100 text-amber-700':'bg-gray-100 text-gray-700') ?>"><?= ucfirst($b['status']) ?></span></td>
                        <td class="px-4 py-3 text-center">
                            <button onclick="editBooking('<?= htmlspecialchars(addslashes(json_encode($b))) ?>')" class="text-blue-600 hover:bg-blue-50 p-1.5 rounded-lg"><i class="fas fa-edit"></i></button>
                            <form method="post" onsubmit="return confirm('Delete?')" class="inline"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= htmlspecialchars($b['id']) ?>"><button class="text-red-600 hover:bg-red-50 p-1.5 rounded-lg"><i class="fas fa-trash"></i></button></form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="bookingModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md mx-4">
        <div class="bg-brand-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold" id="bModalTitle">New Booking</h3><button onclick="closeModal('bookingModal')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <form method="post" id="bookingForm" class="p-5 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="action" id="bFormAction" value="create">
            <input type="hidden" name="id" id="bFormId">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Customer Name</label><input type="text" name="customer_name" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Date</label><input type="date" name="date" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Time</label><input type="time" name="time" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            </div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Duration (min)</label><input type="number" name="duration" value="60" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Status</label><select name="status" class="w-full px-3 py-2 border rounded-lg text-sm"><option value="confirmed">Confirmed</option><option value="pending">Pending</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Notes</label><textarea name="notes" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea></div>
            <div class="flex gap-3 pt-2">
                <button type="button" onclick="closeModal('bookingModal')" class="flex-1 py-2.5 border rounded-xl text-gray-600 hover:bg-gray-50">Cancel</button>
                <button type="submit" class="flex-1 py-2.5 bg-brand-600 text-white rounded-xl font-medium">Save</button>
            </div>
        </form>
    </div>
</div>

<div id="serviceModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4">
        <div class="bg-brand-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold">New Service</h3><button onclick="closeModal('serviceModal')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <form method="post" class="p-5 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><input type="hidden" name="action" value="create_service">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Name</label><input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Description</label><textarea name="description" rows="2" class="w-full px-3 py-2 border rounded-lg text-sm"></textarea></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Duration (min)</label><input type="number" name="duration" value="60" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
                <div><label class="block text-sm font-medium text-gray-700 mb-1">Price</label><input type="number" step="0.01" name="price" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            </div>
            <button type="submit" class="w-full bg-brand-600 text-white py-2 rounded-lg text-sm">Save Service</button>
        </form>
    </div>
</div>

<div id="staffModal" class="modal-overlay hidden">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm mx-4">
        <div class="bg-brand-600 p-4 rounded-t-2xl flex items-center justify-between"><h3 class="text-white font-bold">New Staff</h3><button onclick="closeModal('staffModal')" class="text-white/80"><i class="fas fa-times"></i></button></div>
        <form method="post" class="p-5 space-y-3">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>"><input type="hidden" name="action" value="create_staff">
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Name *</label><input type="text" name="name" required class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Email</label><input type="email" name="email" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Phone</label><input type="text" name="phone" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <div><label class="block text-sm font-medium text-gray-700 mb-1">Role</label><input type="text" name="role" value="Staff" class="w-full px-3 py-2 border rounded-lg text-sm"></div>
            <button type="submit" class="w-full bg-brand-600 text-white py-2 rounded-lg text-sm">Save Staff</button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
    var calEl = document.getElementById('bookingCalendar');
    var events = <?= json_encode(array_map(function($b){return ['id'=>$b['id'],'title'=>$b['customer_name'].' - '.$b['service_name'],'start'=>$b['date'].'T'.$b['time'],'color'=>$b['color']?:"#3b82f6",'extendedProps'=>['id'=>$b['id'],'status'=>$b['status']]];}, $bookings)) ?>;
    window.calendar = new FullCalendar.Calendar(calEl, {
        initialView: 'dayGridMonth', headerToolbar: false, events: events,
        dateClick: function(info){
            var dateStr = info.dateStr;
            document.querySelector('#bookingForm input[name=date]').value = dateStr;
            openBookingModal();
        },
        eventClick: function(info){
            var ev = info.event;
            if(confirm('Edit booking: ' + ev.title + '?')) {
                var props = ev.extendedProps;
                document.getElementById('bModalTitle').textContent = 'Edit Booking';
                document.getElementById('bFormAction').value = 'update';
                document.getElementById('bFormId').value = props.id;
                var f = document.getElementById('bookingForm');
                f.querySelectorAll('input[name=customer_name]').forEach(function(el){el.value=ev.title.split(' - ')[0]||''});
                f.querySelectorAll('input[name=date]').forEach(function(el){el.value=ev.start.toISOString().split('T')[0]});
                f.querySelectorAll('input[name=time]').forEach(function(el){el.value=ev.start.toTimeString().substring(0,5)});
                document.getElementById('bookingModal').classList.remove('hidden');
            }
        }
    });
    calendar.render();
});
function openBookingModal(){document.getElementById('bModalTitle').textContent='New Booking';document.getElementById('bFormAction').value='create';document.getElementById('bookingForm').reset();document.getElementById('bookingModal').classList.remove('hidden')}
function editBooking(b){var obj=JSON.parse(b);document.getElementById('bModalTitle').textContent='Edit: '+obj.customer_name;document.getElementById('bFormAction').value='update';document.getElementById('bFormId').value=obj.id;var f=document.getElementById('bookingForm');f.querySelectorAll('input[name=customer_name]').forEach(function(el){el.value=obj.customer_name});f.querySelectorAll('input[name=date]').forEach(function(el){el.value=obj.date});f.querySelectorAll('input[name=time]').forEach(function(el){el.value=obj.time});f.querySelectorAll('input[name=duration]').forEach(function(el){el.value=obj.duration});f.querySelectorAll('select[name=status]').forEach(function(el){el.value=obj.status});document.getElementById('bookingModal').classList.remove('hidden')}
function openServiceModal(){document.getElementById('serviceModal').classList.remove('hidden')}
function openStaffModal(){document.getElementById('staffModal').classList.remove('hidden')}
function closeModal(id){document.getElementById(id).classList.add('hidden')}
</script>
<?php include __DIR__ . '/../templates/layout_end.php'; ?>
