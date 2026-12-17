<?php
/**
 * Layout wrapper with output-buffer capture.
 *
 * Buffer nesting (outer → inner):
 *   Buffer A — starts here, captures chrome header + starts chrome body
 *   Buffer B — starts in chrome, captures chrome body (up to <main>)
 *   View content — emitted by the view after include, captured in Buffer A
 *   Buffer B closed first → chrome body printed
 *   Buffer A closed last → view content printed, then chrome footer
 *
 * Views use: include __DIR__ . '/../templates/layout.php';
 * View content after the include is captured automatically.
 */
$siteName = $siteName ?? get_setting('site_name', 'BookMe');
$currentView = $currentView ?? 'dashboard';
$pageTitle = $pageTitle ?? 'Dashboard';
$csrfToken = $csrfToken ?? csrf_token();
$_SESSION['csrf'] = $csrfToken;

// ── Buffer A: captures chrome header + body chrome + view content ──────────────
ob_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> - <?= htmlspecialchars($siteName) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<script>tailwind.config={theme:{extend:{colors:{brand:{50:'#eff6ff',100:'#dbeafe',200:'#bfdbfe',300:'#93c5fd',400:'#60a5fa',500:'#3b82f6',600:'#2563eb',700:'#1d4ed8',800:'#1e40af',900:'#1e3a8a'}}}}}</script>
<style>body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif}::-webkit-scrollbar{width:6px}::-webkit-scrollbar-track{background:#f1f5f9}::-webkit-scrollbar-thumb{background:#cbd5e1;border-radius:3px}.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:100;display:flex;align-items:center;justify-content:center;backdrop-filter:blur(4px)}</style>
</head>
<body class="bg-gray-50 min-h-screen">
<?php
// ── Buffer B: captures chrome body up to <main> ───────────────────────────────
ob_start();
?>
<div class="flex h-screen overflow-hidden">
  <?php
  $navItems = [
    'dashboard' => ['icon' => 'fa-home', 'label' => 'Dashboard', 'url' => '/admin.php'],
  ];
  $navGroups = [
    'Business' => [
      ['view'=>'bookings','icon'=>'fa-calendar-check','label'=>'Bookings','url'=>'/admin.php?view=bookings'],
      ['view'=>'pos','icon'=>'fa-cash-register','label'=>'POS','url'=>'/pos/index.php'],
      ['view'=>'shop','icon'=>'fa-store','label'=>'Shop','url'=>'/admin.php?view=shop'],
      ['view'=>'customers','icon'=>'fa-users','label'=>'Customers','url'=>'/admin.php?view=customers'],
      ['view'=>'inventory','icon'=>'fa-boxes','label'=>'Inventory','url'=>'/admin.php?view=inventory'],
    ],
    'Finance' => [
      ['view'=>'finance','icon'=>'fa-coins','label'=>'Finance','url'=>'/admin.php?view=finance'],
      ['view'=>'billing','icon'=>'fa-file-invoice','label'=>'Billing','url'=>'/admin.php?view=billing'],
      ['view'=>'payments','icon'=>'fa-credit-card','label'=>'Payments','url'=>'/admin.php?view=payments'],
      ['view'=>'shipments','icon'=>'fa-truck','label'=>'Shipments','url'=>'/admin.php?view=shipments'],
    ],
    'Team & HR' => [
      ['view'=>'team','icon'=>'fa-users-gear','label'=>'Team','url'=>'/admin.php?view=team'],
      ['view'=>'roles','icon'=>'fa-user-shield','label'=>'Roles','url'=>'/admin.php?view=roles'],
    ],
    'Communication' => [
      ['view'=>'chat_wizard','icon'=>'fa-comments','label'=>'Chat','url'=>'/admin.php?view=chat_wizard'],
      ['view'=>'whatsapp','icon'=>'fa-whatsapp','label'=>'WhatsApp','url'=>'/admin.php?view=whatsapp'],
      ['view'=>'meetings','icon'=>'fa-video','label'=>'Meetings','url'=>'/admin.php?view=meetings'],
    ],
    'Marketing' => [
      ['view'=>'marketing','icon'=>'fa-bullhorn','label'=>'Marketing','url'=>'/admin.php?view=marketing'],
      ['view'=>'landing_builder','icon'=>'fa-palette','label'=>'Landing Pages','url'=>'/admin.php?view=landing_builder','url'=>'/admin.php?view=landing_builder'],
      ['view'=>'themes','icon'=>'fa-swatchbook','label'=>'Themes','url'=>'/admin.php?view=themes'],
      ['view'=>'form_builder','icon'=>'fa-wpforms','label'=>'Forms','url'=>'/admin.php?view=form_builder'],
      ['view'=>'integrations','icon'=>'fa-plug','label'=>'Integrations','url'=>'/admin.php?view=integrations'],
    ],
    'Resources' => [
      ['view'=>'resources','icon'=>'fa-building','label'=>'Resources','url'=>'/admin.php?view=resources'],
      ['view'=>'tools','icon'=>'fa-toolbox','label'=>'Tools','url'=>'/admin.php?view=tools'],
    ],
    'System' => [
      ['view'=>'reports','icon'=>'fa-chart-bar','label'=>'Reports','url'=>'/admin.php?view=reports'],
      ['view'=>'industry_templates','icon'=>'fa-puzzle-piece','label'=>'Templates','url'=>'/admin.php?view=industry_templates'],
      ['view'=>'google','icon'=>'fab fa-google','label'=>'Google','url'=>'/admin.php?view=google'],
      ['view'=>'microsoft','icon'=>'fab fa-microsoft','label'=>'MS 365','url'=>'/admin.php?view=microsoft'],
      ['view'=>'settings','icon'=>'fa-cog','label'=>'Settings','url'=>'/admin.php?view=settings'],
    ],
  ];
  $currentNav = $_GET['view'] ?? 'dashboard';
  $currentNav = $_GET['view'] ?? 'dashboard';
  ?>
  <aside class="w-56 bg-white border-r border-gray-200 flex-shrink-0 flex flex-col">
    <div class="px-4 py-4 border-b border-gray-200">
      <a href="/admin.php" class="flex items-center gap-2">
        <div class="w-8 h-8 bg-brand-600 rounded-lg flex items-center justify-center"><i class="fas fa-bolt text-white text-sm"></i></div>
        <div><h1 class="font-bold text-gray-800 text-sm leading-none"><?= htmlspecialchars($siteName) ?></h1><p class="text-xs text-gray-400">Admin</p></div>
      </a>
    </div>
    <nav class="flex-1 overflow-y-auto py-1">
      <?php foreach ($navGroups as $group => $items): ?>
        <div class="px-3 py-2">
          <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1 px-1"><?= htmlspecialchars($group) ?></div>
          <?php foreach ($items as $item): ?>
          <a href="<?= $item['url'] ?>" class="flex items-center gap-3 px-3 py-1.5 text-sm rounded-lg mb-0.5 <?= $currentNav === $item['view'] ? 'bg-brand-50 text-brand-700 font-medium' : 'text-gray-600 hover:bg-gray-50' ?>"><i class="fas <?= $item['icon'] ?> w-4 text-xs"></i> <?= $item['label'] ?></a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </nav>
    <div class="p-3 border-t border-gray-200">
      <div class="text-xs text-gray-500 mb-2"><?= htmlspecialchars($user['name'] ?? '') ?></div>
      <a href="/login.php?logout=1" class="text-xs text-red-600 hover:text-red-700"><i class="fas fa-sign-out-alt mr-1"></i> Logout</a>
    </div>
  </aside>
  <div class="flex-1 overflow-y-auto">
    <header class="bg-white border-b border-gray-200 px-6 py-3 flex items-center justify-between">
      <h2 class="text-lg font-semibold text-gray-800"><?= htmlspecialchars($pageTitle) ?></h2>
      <div class="flex items-center gap-2 text-sm text-gray-500">
        <i class="fas fa-clock"></i><span id="topbarClock"></span>
      </div>
    </header>
    <main class="p-6">
<?php
// Flush Buffer B: chrome body (sidebar, header, <main>)
echo ob_get_clean();

// ── View content is emitted HERE by the view file (Buffer A captures it) ─────

// ── Flush Buffer A: view content + chrome footer ─────────────────────────────
echo ob_get_clean();
?>
    </main>
  </div>
</div>
<script>
(function(){
  const el = document.getElementById('topbarClock');
  if (!el) return;
  function tick(){
    const d = new Date();
    el.textContent = d.toLocaleString();
  }
  tick(); setInterval(tick, 30000);
})();
window.BOOKME_CSRF = '<?= $csrfToken ?? "" ?>';
window.BOOKME_BASE = '';
</script>
</body>
</html>
