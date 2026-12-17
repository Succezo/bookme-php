<?php
require_once __DIR__ . "/_init.php";
$pdo = Database::getConnection();
$currentView = 'roles'; $pageTitle = 'Roles & Permissions';
$csrfToken = csrf_token();
include __DIR__ . '/../templates/layout.php';
?>
<div class="bg-white rounded-xl border p-5">
  <h3 class="font-semibold mb-3"><i class="fas fa-user-shield mr-2 text-brand-600"></i>Roles & Permissions</h3>
  <p class="text-gray-500 text-sm mb-4">Manage team roles and access control for your admin panel.</p>
  <div class="space-y-3" id="rolesList"></div>
</div>
<script>
let roles = [
  {name:'Admin', perms:'All permissions', count:1},
  {name:'Manager', perms:'Bookings, Customers, Reports', count:0},
  {name:'Staff', perms:'Calendar, Bookings only', count:0}
];
document.getElementById('rolesList').innerHTML = roles.map(r => '<div class="border rounded-lg p-4 flex justify-between items-center"><div><div class="font-medium">'+r.name+'</div><div class="text-xs text-gray-500">'+r.perms+'</div></div><div class="text-xs text-gray-400">'+r.count+' users</div></div>').join('');
</script>
